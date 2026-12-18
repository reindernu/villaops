<?php

declare(strict_types=1);

namespace App\Domains\Booking\Services;

use App\Domains\Booking\DataTransferObjects\StatementRow;
use App\Domains\Booking\Enums\BookingSource;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Enums\ImportChange;
use App\Domains\Booking\Enums\OutsideReceiver;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class PlannedRow
{
    public function __construct(
        public readonly StatementRow $row,
        public readonly ImportChange $change,
        public readonly ?string $blockReason,
        public readonly ?Booking $existingBooking,
        public readonly ?BookingIncome $existingIncome,
        /** @var array<string, mixed>|null */
        public readonly ?array $oldValues,
        public readonly bool $isFlagged,
        public readonly ?string $flagType,
        public readonly ?int $expectedFeeMinor,
        public readonly ?int $suggestedOutsideAmount,
        public readonly ?OutsideReceiver $savedAnswer,
        public readonly ?int $savedOutsideAmount,
        public readonly bool $counts,
        public readonly ?int $net,
        public readonly ?string $incomeMonth,
        public readonly bool $closedMonthIssue,
    ) {}
}

final class ImportPlan
{
    /** @param PlannedRow[] $rows */
    public function __construct(
        public readonly array $rows,
        public readonly int $createdCount,
        public readonly int $changedCount,
        public readonly int $sameCount,
        public readonly int $blockedCount,
    ) {}
}

class ImportPlanner
{
    /**
     * @param  StatementRow[]  $rows
     *
     * @throws \InvalidArgumentException for file-level errors (422)
     */
    public function plan(Property $property, array $rows): ImportPlan
    {
        $this->validateFile($property, $rows);

        $rules = new IncomeRules($property);
        $bookingNumbers = array_map(fn (StatementRow $r) => $r->bookingNumber, $rows);

        /** @var Collection<string, Booking> $existing */
        $existing = Booking::query()
            ->where('property_id', $property->id)
            ->where('source', BookingSource::BookingCom->value)
            ->whereIn('ota_reservation_number', $bookingNumbers)
            ->with('income')
            ->get()
            ->keyBy('ota_reservation_number');

        $closedMonths = $this->loadClosedMonths($property->id);

        $planned = [];
        $counts = ['created' => 0, 'changed' => 0, 'same' => 0, 'blocked' => 0];

        foreach ($rows as $row) {
            $pr = $this->planRow($rules, $row, $existing, $closedMonths);
            $planned[] = $pr;
            $counts[$pr->change->value]++;
        }

        return new ImportPlan(
            rows: $planned,
            createdCount: $counts['created'],
            changedCount: $counts['changed'],
            sameCount: $counts['same'],
            blockedCount: $counts['blocked'],
        );
    }

    /**
     * @param  StatementRow[]  $rows
     *
     * @throws \InvalidArgumentException
     */
    private function validateFile(Property $property, array $rows): void
    {
        $seen = [];
        foreach ($rows as $row) {
            if ($row->blockReason !== null) {
                continue;
            }
            if (in_array($row->bookingNumber, $seen, true)) {
                throw new \InvalidArgumentException(
                    "Duplicate booking number in file: {$row->bookingNumber}"
                );
            }
            $seen[] = $row->bookingNumber;
        }

        $nonBlocked = array_filter($rows, fn (StatementRow $r) => $r->blockReason === null);

        if (! empty($nonBlocked)) {
            $first = array_values($nonBlocked)[0];
            if ($property->booking_com_hotel_id !== null
                && $first->hotelId !== $property->booking_com_hotel_id
            ) {
                throw new \InvalidArgumentException(
                    "Hotel id {$first->hotelId} does not match property hotel id {$property->booking_com_hotel_id}"
                );
            }

            foreach ($nonBlocked as $row) {
                if ($row->currency !== $property->base_currency) {
                    throw new \InvalidArgumentException(
                        "Currency {$row->currency} does not match property currency {$property->base_currency}"
                    );
                }
            }
        }
    }

    /** @return array<string, bool> month => true */
    private function loadClosedMonths(string $propertyId): array
    {
        $months = DB::table('booking_incomes')
            ->where('property_id', $propertyId)
            ->whereNotNull('closed_month')
            ->whereNotNull('closed_net_minor')
            ->distinct()
            ->pluck('closed_month');

        return array_fill_keys($months->toArray(), true);
    }

    /**
     * @param  Collection<string, Booking>  $existing
     * @param  array<string, bool>  $closedMonths
     */
    private function planRow(
        IncomeRules $rules,
        StatementRow $row,
        Collection $existing,
        array $closedMonths,
    ): PlannedRow {
        // Pre-blocked by reader
        if ($row->blockReason !== null) {
            return new PlannedRow(
                row: $row,
                change: ImportChange::Blocked,
                blockReason: $row->blockReason,
                existingBooking: null,
                existingIncome: null,
                oldValues: null,
                isFlagged: false,
                flagType: null,
                expectedFeeMinor: null,
                suggestedOutsideAmount: null,
                savedAnswer: null,
                savedOutsideAmount: null,
                counts: false,
                net: null,
                incomeMonth: null,
                closedMonthIssue: false,
            );
        }

        // Invoiced OK without payment fee → blocked
        if ($row->invoiceNumber !== null
            && $row->status === BookingStatus::Ok
            && $row->paymentFeeMinor === null
        ) {
            return new PlannedRow(
                row: $row,
                change: ImportChange::Blocked,
                blockReason: 'Invoiced OK row is missing payment fee',
                existingBooking: null,
                existingIncome: null,
                oldValues: null,
                isFlagged: false,
                flagType: null,
                expectedFeeMinor: null,
                suggestedOutsideAmount: null,
                savedAnswer: null,
                savedOutsideAmount: null,
                counts: false,
                net: null,
                incomeMonth: null,
                closedMonthIssue: false,
            );
        }

        /** @var Booking|null $booking */
        $booking = $existing->get($row->bookingNumber);
        /** @var BookingIncome|null $income */
        $income = $booking?->income;

        $counts = $rules->counts($row);
        $incomeMonth = $counts ? $rules->incomeMonth($row) : null;
        $isFlagged = $rules->isFlagged($row);
        $flagType = $rules->flagType($row);
        $expectedFeeMinor = $isFlagged ? $rules->expectedFeeMinor($row) : null;
        $suggestedOutsideAmount = $rules->suggestedOutsideAmount($row);

        [$savedAnswer, $savedOutsideAmount] = $this->resolveSavedAnswer($row, $income);

        $net = $counts ? $rules->net($row, $savedAnswer, $savedOutsideAmount) : null;

        $closedMonthIssue = false;
        if ($incomeMonth !== null && isset($closedMonths[$incomeMonth])) {
            if ($income === null || $income->invoice_number === null) {
                // First invoiced into a closed month
                $closedMonthIssue = true;
            }
        }

        if ($booking === null) {
            return new PlannedRow(
                row: $row,
                change: ImportChange::Created,
                blockReason: null,
                existingBooking: null,
                existingIncome: null,
                oldValues: null,
                isFlagged: $isFlagged,
                flagType: $flagType,
                expectedFeeMinor: $expectedFeeMinor,
                suggestedOutsideAmount: $suggestedOutsideAmount,
                savedAnswer: $savedAnswer,
                savedOutsideAmount: $savedOutsideAmount,
                counts: $counts,
                net: $net,
                incomeMonth: $incomeMonth,
                closedMonthIssue: $closedMonthIssue,
            );
        }

        $changeType = $this->detectChange($row, $booking, $income);

        $oldValues = null;
        if ($changeType === ImportChange::Changed) {
            $oldValues = $this->buildOldValues($booking, $income);
        }

        return new PlannedRow(
            row: $row,
            change: $changeType,
            blockReason: null,
            existingBooking: $booking,
            existingIncome: $income,
            oldValues: $oldValues,
            isFlagged: $isFlagged,
            flagType: $flagType,
            expectedFeeMinor: $expectedFeeMinor,
            suggestedOutsideAmount: $suggestedOutsideAmount,
            savedAnswer: $savedAnswer,
            savedOutsideAmount: $savedOutsideAmount,
            counts: $counts,
            net: $net,
            incomeMonth: $incomeMonth,
            closedMonthIssue: $closedMonthIssue,
        );
    }

    private function detectChange(StatementRow $row, Booking $booking, ?BookingIncome $income): ImportChange
    {
        // Invoiced never goes back
        if ($income !== null
            && $income->invoice_number !== null
            && $row->invoiceNumber === null
        ) {
            return ImportChange::Same;
        }

        $bookingChanged = $booking->status->value !== $row->status->value
            || $booking->check_in->format('Y-m-d') !== $row->checkIn->format('Y-m-d')
            || $booking->check_out->format('Y-m-d') !== $row->checkOut->format('Y-m-d')
            || $booking->guest_name !== $row->guestName;

        $incomeChanged = false;
        if ($income !== null) {
            $incomeChanged = $income->invoice_number !== $row->invoiceNumber
                || $income->final_minor !== $row->finalMinor
                || $income->commission_minor !== $row->commissionMinor
                || $income->payment_fee_minor !== $row->paymentFeeMinor;
        } elseif ($row->invoiceNumber !== null) {
            // No income yet but file has invoice → new income
            $incomeChanged = true;
        }

        if ($bookingChanged || $incomeChanged) {
            return ImportChange::Changed;
        }

        return ImportChange::Same;
    }

    /** @return array{0: ?OutsideReceiver, 1: ?int} */
    private function resolveSavedAnswer(StatementRow $row, ?BookingIncome $income): array
    {
        if ($income === null || $income->outside_received_by === null) {
            return [null, null];
        }

        // Clear saved answer if final or fee changed
        if ($income->final_minor !== $row->finalMinor
            || $income->payment_fee_minor !== $row->paymentFeeMinor
        ) {
            return [null, null];
        }

        return [$income->outside_received_by, $income->outside_amount_minor];
    }

    /** @return array<string, mixed> */
    private function buildOldValues(Booking $booking, ?BookingIncome $income): array
    {
        $old = [
            'status' => $booking->status->value,
            'check_in' => $booking->check_in->format('Y-m-d'),
            'check_out' => $booking->check_out->format('Y-m-d'),
            'guest_name' => $booking->guest_name,
        ];

        if ($income !== null) {
            $old['invoice_number'] = $income->invoice_number;
            $old['final_minor'] = $income->final_minor;
            $old['commission_minor'] = $income->commission_minor;
            $old['payment_fee_minor'] = $income->payment_fee_minor;
        }

        return $old;
    }
}
