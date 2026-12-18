<?php

declare(strict_types=1);

namespace App\Domains\Booking\Services;

use App\Domains\Booking\DataTransferObjects\StatementRow;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Enums\OutsideReceiver;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Property\Models\Property;

class IncomeRules
{
    public function __construct(private readonly Property $property) {}

    public function counts(StatementRow $row): bool
    {
        if ($row->invoiceNumber === null) {
            return false;
        }

        return match ($row->status) {
            BookingStatus::Ok => true,
            BookingStatus::Cancelled => $row->finalMinor > 0,
        };
    }

    public function incomeMonth(StatementRow $row): string
    {
        return $row->checkOut->format('Y-m');
    }

    public function net(
        StatementRow $row,
        ?OutsideReceiver $receiver = null,
        ?int $outsideAmount = null,
    ): int {
        $base = $this->calculateBase($row);

        if ($receiver === OutsideReceiver::Nobody && $outsideAmount !== null) {
            return $base - $outsideAmount;
        }

        return $base;
    }

    public function netForIncome(BookingIncome $income): int
    {
        if ($income->closed_net_minor !== null) {
            return $income->closed_net_minor;
        }

        $vatBp = $this->property->income_vat_bp;
        $fee = $income->payment_fee_minor ?? 0;

        $vatOnCommission = $this->roundBp($income->commission_minor, $vatBp);
        $vatOnFee = $this->roundBp($fee, $vatBp);

        $base = $income->final_minor
            - $income->commission_minor
            - $fee
            - $vatOnCommission
            - $vatOnFee;

        if ($income->outside_received_by === OutsideReceiver::Nobody
            && $income->outside_amount_minor !== null
        ) {
            return $base - $income->outside_amount_minor;
        }

        return $base;
    }

    public function expectedFeeMinor(StatementRow $row): int
    {
        return $this->roundBp($row->finalMinor, $this->property->payment_fee_bp);
    }

    public function isFlagged(StatementRow $row): bool
    {
        if (! $this->counts($row)) {
            return false;
        }

        if ($row->status === BookingStatus::Cancelled && $row->finalMinor > 0) {
            return true;
        }

        $feeBp = $this->property->payment_fee_bp;
        $tolerance = $this->property->payment_fee_tolerance_minor;
        $actualFee = $row->paymentFeeMinor ?? 0;
        $expectedFee = $this->roundBp($row->finalMinor, $feeBp);

        return abs($actualFee - $expectedFee) > $tolerance;
    }

    public function flagType(StatementRow $row): ?string
    {
        if (! $this->isFlagged($row)) {
            return null;
        }

        if ($row->status === BookingStatus::Cancelled && $row->finalMinor > 0) {
            return 'cancelled_with_amount';
        }

        $feeBp = $this->property->payment_fee_bp;
        $actualFee = $row->paymentFeeMinor ?? 0;
        $expectedFee = $this->roundBp($row->finalMinor, $feeBp);

        return $actualFee > $expectedFee ? 'check_fee' : 'outside_amount';
    }

    public function suggestedOutsideAmount(StatementRow $row): ?int
    {
        if ($this->flagType($row) !== 'outside_amount') {
            return null;
        }

        $feeBp = $this->property->payment_fee_bp;
        $fee = $row->paymentFeeMinor ?? 0;

        $bookingPortion = $this->roundDivision($fee * 10000, $feeBp);

        return $row->finalMinor - $bookingPortion;
    }

    /**
     * @param  StatementRow[]  $rows
     * @return array<string, array{count: int, net: int}>
     */
    public function monthTotals(array $rows): array
    {
        $totals = [];

        foreach ($rows as $row) {
            $month = $this->incomeMonth($row);

            if (! isset($totals[$month])) {
                $totals[$month] = ['count' => 0, 'net' => 0];
            }

            if ($this->counts($row)) {
                $totals[$month]['count']++;
                $totals[$month]['net'] += $this->net($row);
            }
        }

        ksort($totals);

        return $totals;
    }

    private function calculateBase(StatementRow $row): int
    {
        $vatBp = $this->property->income_vat_bp;
        $fee = $row->paymentFeeMinor ?? 0;

        $vatOnCommission = $this->roundBp($row->commissionMinor, $vatBp);
        $vatOnFee = $this->roundBp($fee, $vatBp);

        return $row->finalMinor
            - $row->commissionMinor
            - $fee
            - $vatOnCommission
            - $vatOnFee;
    }

    private function roundBp(int $amount, int $basisPoints): int
    {
        return $this->roundDivision($amount * $basisPoints, 10000);
    }

    private function roundDivision(int $numerator, int $divisor): int
    {
        $quotient = intdiv($numerator, $divisor);
        $remainder = $numerator % $divisor;

        return $remainder * 2 >= $divisor ? $quotient + 1 : $quotient;
    }
}
