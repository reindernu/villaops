<?php

declare(strict_types=1);

namespace App\Domains\Booking\Actions;

use App\Domains\Booking\DataTransferObjects\AnswerData;
use App\Domains\Booking\DataTransferObjects\ConfirmStatementImportData;
use App\Domains\Booking\Enums\BookingKind;
use App\Domains\Booking\Enums\BookingSource;
use App\Domains\Booking\Enums\ImportChange;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Booking\Models\StatementImport;
use App\Domains\Booking\Queries\StatementImportPreviewQuery;
use App\Domains\Booking\Services\ImportPlan;
use App\Domains\Booking\Services\ImportPlanner;
use App\Domains\Booking\Services\PlannedRow;
use App\Domains\Booking\Services\Readers\BookingComStatementReader;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use App\Domains\Shared\Actions\BaseAction;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class ConfirmResult
{
    /**
     * @param  array<string, array{count: int, net: int, closed: bool}>  $months
     */
    public function __construct(
        public readonly ImportPlan $plan,
        public readonly array $months,
        public readonly bool $nothingWritten,
    ) {}
}

class ConfirmStatementImportAction extends BaseAction
{
    public function __construct(
        private readonly BookingComStatementReader $reader,
        private readonly ImportPlanner $planner,
        private readonly StatementImportPreviewQuery $previewQuery,
    ) {}

    public function handle(
        ConfirmStatementImportData $data,
        Property $property,
        User $actor,
    ): ConfirmResult {
        Gate::forUser($actor)->authorize('manage', $property);

        /** @var string $realPath */
        $realPath = $data->file->getRealPath();

        try {
            $rows = $this->reader->read($realPath);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        try {
            $plan = $this->planner->plan($property, $rows);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $rawHash = hash_file('sha256', $realPath);
        $fileHash = $rawHash !== false ? $rawHash : '';

        $expectedToken = $this->previewQuery->buildToken($property, $fileHash, $rows);
        if (! hash_equals($expectedToken, $data->token)) {
            abort(409, 'The file, stored bookings or settings have changed since the preview. Please preview again.');
        }

        $this->validateAnswers($data->answers, $plan);

        $answerMap = [];
        foreach ($data->answers as $answer) {
            $answerMap[$answer->bookingNumber] = $answer;
        }

        $hasChanges = $plan->createdCount > 0 || $plan->changedCount > 0;

        if (! $hasChanges) {
            $months = $this->previewQuery->buildMonthTotalsPublic($property, $plan);

            return new ConfirmResult(plan: $plan, months: $months, nothingWritten: true);
        }

        $this->transact(function () use ($data, $property, $actor, $plan, $answerMap, $fileHash): void {
            $this->writeRows($property, $plan, $answerMap);
            $this->maybeSetHotelId($property, $plan);
            $this->storeImport($data, $property, $actor, $plan, $fileHash);
        });

        $property->refresh();
        $months = $this->previewQuery->buildMonthTotalsPublic($property, $plan);

        return new ConfirmResult(plan: $plan, months: $months, nothingWritten: false);
    }

    /**
     * @param  array<string, AnswerData>  $answerMap
     */
    private function writeRows(Property $property, ImportPlan $plan, array $answerMap): void
    {
        foreach ($plan->rows as $pr) {
            if ($pr->change === ImportChange::Blocked || $pr->change === ImportChange::Same) {
                continue;
            }

            /** @var AnswerData|null $answer */
            $answer = $answerMap[$pr->row->bookingNumber] ?? null;
            $receiver = $answer !== null ? $answer->receivedBy : $pr->savedAnswer;
            $outsideAmount = $answer !== null ? $answer->amount : $pr->savedOutsideAmount;

            if ($pr->change === ImportChange::Created) {
                $booking = Booking::create([
                    'account_id' => $property->account_id,
                    'property_id' => $property->id,
                    'kind' => BookingKind::ShortStay,
                    'status' => $pr->row->status,
                    'source' => BookingSource::BookingCom,
                    'check_in' => $pr->row->checkIn->format('Y-m-d'),
                    'check_out' => $pr->row->checkOut->format('Y-m-d'),
                    'guest_name' => $pr->row->guestName,
                    'ota_reservation_number' => $pr->row->bookingNumber,
                ]);

                if ($pr->row->invoiceNumber !== null) {
                    BookingIncome::create([
                        'account_id' => $property->account_id,
                        'property_id' => $property->id,
                        'booking_id' => $booking->id,
                        'invoice_number' => $pr->row->invoiceNumber,
                        'currency' => $pr->row->currency,
                        'final_minor' => $pr->row->finalMinor,
                        'commission_minor' => $pr->row->commissionMinor,
                        'payment_fee_minor' => $pr->row->paymentFeeMinor,
                        'outside_received_by' => $receiver?->value,
                        'outside_amount_minor' => $outsideAmount,
                    ]);
                }
            } elseif ($pr->change === ImportChange::Changed) {
                /** @var Booking $existingBooking */
                $existingBooking = $pr->existingBooking;

                $existingBooking->update([
                    'status' => $pr->row->status,
                    'check_in' => $pr->row->checkIn->format('Y-m-d'),
                    'check_out' => $pr->row->checkOut->format('Y-m-d'),
                    'guest_name' => $pr->row->guestName,
                ]);

                $existingIncome = $pr->existingIncome;

                if ($existingIncome !== null) {
                    $existingIncome->update([
                        'invoice_number' => $pr->row->invoiceNumber,
                        'final_minor' => $pr->row->finalMinor,
                        'commission_minor' => $pr->row->commissionMinor,
                        'payment_fee_minor' => $pr->row->paymentFeeMinor,
                        'outside_received_by' => $receiver?->value,
                        'outside_amount_minor' => $outsideAmount,
                    ]);
                } elseif ($pr->row->invoiceNumber !== null) {
                    BookingIncome::create([
                        'account_id' => $property->account_id,
                        'property_id' => $property->id,
                        'booking_id' => $existingBooking->id,
                        'invoice_number' => $pr->row->invoiceNumber,
                        'currency' => $pr->row->currency,
                        'final_minor' => $pr->row->finalMinor,
                        'commission_minor' => $pr->row->commissionMinor,
                        'payment_fee_minor' => $pr->row->paymentFeeMinor,
                        'outside_received_by' => $receiver?->value,
                        'outside_amount_minor' => $outsideAmount,
                    ]);
                }
            }
        }
    }

    private function maybeSetHotelId(Property $property, ImportPlan $plan): void
    {
        if ($property->booking_com_hotel_id !== null) {
            return;
        }

        $nonBlocked = array_filter(
            $plan->rows,
            fn (PlannedRow $r) => $r->change !== ImportChange::Blocked,
        );

        if (! empty($nonBlocked)) {
            $first = array_values($nonBlocked)[0];
            $property->update(['booking_com_hotel_id' => $first->row->hotelId]);
        }
    }

    private function storeImport(
        ConfirmStatementImportData $data,
        Property $property,
        User $actor,
        ImportPlan $plan,
        string $fileHash,
    ): void {
        $fileName = $data->file->getClientOriginalName();

        $storedPath = Storage::disk('local')->putFile(
            "statement-imports/{$property->id}",
            $data->file,
        );

        StatementImport::create([
            'account_id' => $property->account_id,
            'property_id' => $property->id,
            'user_id' => $actor->id,
            'file_name' => $fileName,
            'file_path' => (string) $storedPath,
            'file_hash' => $fileHash,
            'created_count' => $plan->createdCount,
            'changed_count' => $plan->changedCount,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  AnswerData[]  $answers
     */
    private function validateAnswers(array $answers, ImportPlan $plan): void
    {
        $flaggedRows = [];
        foreach ($plan->rows as $pr) {
            if ($pr->isFlagged) {
                $flaggedRows[$pr->row->bookingNumber] = $pr;
            }
        }

        $errors = [];
        foreach ($answers as $answer) {
            $pr = $flaggedRows[$answer->bookingNumber] ?? null;
            if ($pr === null) {
                $errors["answers.{$answer->bookingNumber}"] = 'Row is not flagged or does not exist';

                continue;
            }
            if ($answer->amount !== null && $answer->amount > $pr->row->finalMinor) {
                $errors["answers.{$answer->bookingNumber}.amount"] = "Amount exceeds final amount of {$pr->row->finalMinor}";
            }
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }
}
