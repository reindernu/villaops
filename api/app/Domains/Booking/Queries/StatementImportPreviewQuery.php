<?php

declare(strict_types=1);

namespace App\Domains\Booking\Queries;

use App\Domains\Booking\DataTransferObjects\PreviewStatementImportData;
use App\Domains\Booking\DataTransferObjects\StatementRow;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Enums\ImportChange;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Booking\Services\ImportPlan;
use App\Domains\Booking\Services\ImportPlanner;
use App\Domains\Booking\Services\IncomeRules;
use App\Domains\Booking\Services\Readers\BookingComStatementReader;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class PreviewResult
{
    /**
     * @param  array<string, array{count: int, net: int, closed: bool}>  $months
     */
    public function __construct(
        public readonly string $token,
        public readonly ImportPlan $plan,
        public readonly array $months,
    ) {}
}

class StatementImportPreviewQuery
{
    public function __construct(
        private readonly BookingComStatementReader $reader,
        private readonly ImportPlanner $planner,
    ) {}

    public function run(
        PreviewStatementImportData $data,
        Property $property,
        User $actor,
    ): PreviewResult {
        Gate::forUser($actor)->authorize('manage', $property);

        $path = $data->file->getRealPath();
        /** @var string $realPath */
        $realPath = $path;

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
        $token = $this->buildToken($property, $fileHash, $rows);

        $months = $this->buildMonthTotalsPublic($property, $plan);

        return new PreviewResult(
            token: $token,
            plan: $plan,
            months: $months,
        );
    }

    /**
     * @param  StatementRow[]  $rows
     */
    public function buildToken(Property $property, string $fileHash, array $rows): string
    {
        $bookingNumbers = array_map(fn (StatementRow $r) => $r->bookingNumber, $rows);

        $bookings = Booking::query()
            ->where('property_id', $property->id)
            ->whereIn('ota_reservation_number', $bookingNumbers)
            ->with('income')
            ->get()
            ->sortBy('ota_reservation_number')
            ->values();

        $dbState = [];
        foreach ($bookings as $b) {
            /** @var Booking $b */
            /** @var BookingIncome|null $inc */
            $inc = $b->income;
            $dbState[] = [
                'num' => $b->ota_reservation_number,
                'status' => $b->status->value,
                'check_in' => $b->check_in->format('Y-m-d'),
                'check_out' => $b->check_out->format('Y-m-d'),
                'invoice' => $inc?->invoice_number,
                'final' => $inc?->final_minor,
                'commission' => $inc?->commission_minor,
                'fee' => $inc?->payment_fee_minor,
                'receiver' => $inc?->outside_received_by?->value,
                'amount' => $inc?->outside_amount_minor,
            ];
        }

        $payload = json_encode([
            'property_id' => $property->id,
            'file_hash' => $fileHash,
            'settings' => [
                'vat_bp' => $property->income_vat_bp,
                'fee_bp' => $property->payment_fee_bp,
                'tolerance' => $property->payment_fee_tolerance_minor,
                'hotel_id' => $property->booking_com_hotel_id,
            ],
            'db_state' => $dbState,
        ]);

        return hash_hmac('sha256', (string) $payload, (string) config('app.key'));
    }

    /**
     * @return array<string, array{count: int, net: int, closed: bool}>
     */
    public function buildMonthTotalsPublic(Property $property, ImportPlan $plan): array
    {
        $rules = new IncomeRules($property);

        // Collect touched months
        $touchedMonths = [];
        foreach ($plan->rows as $pr) {
            if ($pr->incomeMonth !== null) {
                $touchedMonths[$pr->incomeMonth] = true;
            }
        }

        // Also include months from non-counting rows (they still appear in the month list)
        foreach ($plan->rows as $pr) {
            if ($pr->change !== ImportChange::Blocked && $pr->row->blockReason === null) {
                $month = $rules->incomeMonth($pr->row);
                $touchedMonths[$month] = true;
            }
        }

        $totals = [];

        foreach (array_keys($touchedMonths) as $month) {
            [$year, $m] = explode('-', $month);

            // Check if month is closed
            $isClosed = BookingIncome::query()
                ->where('property_id', $property->id)
                ->where('closed_month', $month)
                ->whereNotNull('closed_net_minor')
                ->exists();

            if ($isClosed) {
                $closedNet = (int) BookingIncome::query()
                    ->where('property_id', $property->id)
                    ->where('closed_month', $month)
                    ->whereNotNull('closed_net_minor')
                    ->sum('closed_net_minor');

                $totals[$month] = ['count' => 0, 'net' => $closedNet, 'closed' => true];

                continue;
            }

            // Build a map of booking numbers from the file for this month
            $fileRowsByNumber = [];
            foreach ($plan->rows as $pr) {
                if ($pr->change === ImportChange::Blocked) {
                    continue;
                }
                if ($rules->incomeMonth($pr->row) !== $month) {
                    continue;
                }
                $fileRowsByNumber[$pr->row->bookingNumber] = $pr;
            }

            $count = 0;
            $net = 0;

            // Existing DB rows not in the file
            $existingBookings = Booking::query()
                ->where('property_id', $property->id)
                ->whereYear('check_out', (int) $year)
                ->whereMonth('check_out', (int) $m)
                ->whereNotIn('ota_reservation_number', array_keys($fileRowsByNumber))
                ->with('income')
                ->get();

            foreach ($existingBookings as $booking) {
                /** @var Booking $booking */
                /** @var BookingIncome|null $income */
                $income = $booking->income;
                if ($income === null || $income->invoice_number === null) {
                    continue;
                }
                if (! $this->dbIncomeCounts($booking, $income)) {
                    continue;
                }
                if ($income->closed_net_minor !== null) {
                    continue;
                }
                $count++;
                $net += $rules->netForIncome($income);
            }

            // File rows for this month
            foreach ($fileRowsByNumber as $pr) {
                if ($pr->closedMonthIssue) {
                    continue; // not added to month total
                }
                if ($pr->change === ImportChange::Same && ! $pr->counts) {
                    // "Invoiced never goes back": file shows not-invoiced but DB income is invoiced.
                    // The stored income still counts, with its stored values.
                    $ei = $pr->existingIncome;
                    $eb = $pr->existingBooking;
                    if ($ei !== null
                        && $ei->invoice_number !== null
                        && $ei->closed_net_minor === null
                        && $eb !== null
                        && $this->dbIncomeCounts($eb, $ei)
                    ) {
                        $count++;
                        $net += $rules->netForIncome($ei);
                    }

                    continue;
                }
                if ($pr->counts) {
                    $count++;
                    $net += $pr->net ?? 0;
                }
            }

            $totals[$month] = ['count' => $count, 'net' => $net, 'closed' => false];
        }

        ksort($totals);

        return $totals;
    }

    private function dbIncomeCounts(Booking $booking, BookingIncome $income): bool
    {
        if ($income->invoice_number === null) {
            return false;
        }

        return match ($booking->status) {
            BookingStatus::Ok => true,
            BookingStatus::Cancelled => $income->final_minor > 0,
        };
    }
}
