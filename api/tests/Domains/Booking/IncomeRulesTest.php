<?php

declare(strict_types=1);

use App\Domains\Booking\DataTransferObjects\StatementRow;
use App\Domains\Booking\Enums\BookingSource;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Enums\OutsideReceiver;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Booking\Services\IncomeRules;
use App\Domains\Booking\Services\Readers\BookingComStatementReader;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Carbon;

$fixturePath = __DIR__.'/fixtures/booking-com-statement.csv';

it('reports correct month totals from fixture', function () use ($fixturePath) {
    $property = Property::factory()->create([
        'income_vat_bp' => 1100,
        'payment_fee_bp' => 230,
        'payment_fee_tolerance_minor' => 1000,
    ]);

    $rows = (new BookingComStatementReader)->read($fixturePath);
    $rules = new IncomeRules($property);
    $totals = $rules->monthTotals($rows);

    expect($totals['2026-07']['count'])->toBe(2)
        ->and($totals['2026-07']['net'])->toBe(5_933_732)
        ->and($totals['2026-08']['count'])->toBe(9)
        ->and($totals['2026-08']['net'])->toBe(24_140_717)
        ->and($totals['2026-09']['count'])->toBe(4)
        ->and($totals['2026-09']['net'])->toBe(8_344_309)
        ->and($totals['2026-10']['count'])->toBe(8)
        ->and($totals['2026-10']['net'])->toBe(31_086_645)
        ->and($totals['2026-11']['count'])->toBe(0)
        ->and($totals['2026-11']['net'])->toBe(0);
});

it('flags exactly one row: 6812071194 with suggested outside amount 5000000', function () use ($fixturePath) {
    $property = Property::factory()->create([
        'income_vat_bp' => 1100,
        'payment_fee_bp' => 230,
        'payment_fee_tolerance_minor' => 1000,
    ]);

    $rows = (new BookingComStatementReader)->read($fixturePath);
    $rules = new IncomeRules($property);

    $flagged = array_filter($rows, fn (StatementRow $r) => $rules->isFlagged($r));

    expect($flagged)->toHaveCount(1);

    $row = array_values($flagged)[0];
    expect($row->bookingNumber)->toBe('6812071194');
    expect($rules->suggestedOutsideAmount($row))->toBe(5_000_000);
});

it('calculates correct net for the flagged row under all answer combinations', function () use ($fixturePath) {
    $property = Property::factory()->create([
        'income_vat_bp' => 1100,
        'payment_fee_bp' => 230,
        'payment_fee_tolerance_minor' => 1000,
    ]);

    $rows = (new BookingComStatementReader)->read($fixturePath);
    $rules = new IncomeRules($property);

    $row = collect($rows)->firstOrFail(fn (StatementRow $r) => $r->bookingNumber === '6812071194');

    expect($rules->net($row))->toBe(5_690_523)
        ->and($rules->net($row, OutsideReceiver::Manager))->toBe(5_690_523)
        ->and($rules->net($row, OutsideReceiver::Owner))->toBe(5_690_523)
        ->and($rules->net($row, OutsideReceiver::Nobody, 5_000_000))->toBe(690_523);
});

it('counts and flags a cancelled row that has an invoice and final amount above zero', function () {
    $property = Property::factory()->create([
        'income_vat_bp' => 1100,
        'payment_fee_bp' => 230,
        'payment_fee_tolerance_minor' => 1000,
    ]);

    $rules = new IncomeRules($property);

    $cancelled = new StatementRow(
        bookingNumber: '9999999999',
        invoiceNumber: '1234567890',
        bookedOn: Carbon::parse('2026-10-01'),
        checkIn: Carbon::parse('2026-10-10'),
        checkOut: Carbon::parse('2026-10-15'),
        status: BookingStatus::Cancelled,
        currency: 'IDR',
        hotelId: '16911186',
        originalMinor: 5_000_000,
        finalMinor: 5_000_000,
        commissionMinor: 750_000,
        paymentFeeMinor: null,
        guestName: null,
    );

    expect($rules->counts($cancelled))->toBeTrue()
        ->and($rules->isFlagged($cancelled))->toBeTrue()
        ->and($rules->flagType($cancelled))->toBe('cancelled_with_amount');
});

it('applies a vat change to an open row but not to a frozen row', function () {
    $property = Property::factory()->create([
        'income_vat_bp' => 1100,
        'payment_fee_bp' => 230,
        'payment_fee_tolerance_minor' => 1000,
    ]);

    $booking = Booking::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'source' => BookingSource::BookingCom,
    ]);

    $openIncome = BookingIncome::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'booking_id' => $booking->id,
        'currency' => 'IDR',
        'final_minor' => 1_000_000,
        'commission_minor' => 150_000,
        'payment_fee_minor' => 23_000,
        'closed_month' => null,
        'closed_net_minor' => null,
    ]);

    $frozenBooking = Booking::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'source' => BookingSource::BookingCom,
    ]);

    $frozenIncome = BookingIncome::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'booking_id' => $frozenBooking->id,
        'currency' => 'IDR',
        'final_minor' => 1_000_000,
        'commission_minor' => 150_000,
        'payment_fee_minor' => 23_000,
        'closed_month' => '2026-10',
        'closed_net_minor' => 999_999,
    ]);

    // With vat 11%: round(150000 * 0.11) = 16500, round(23000 * 0.11) = 2530
    // net = 1000000 - 150000 - 23000 - 16500 - 2530 = 807970
    $rules = new IncomeRules($property);
    expect($rules->netForIncome($openIncome))->toBe(807_970);
    expect($rules->netForIncome($frozenIncome))->toBe(999_999);

    $property->update(['income_vat_bp' => 1200]);
    $property->refresh();

    // With vat 12%: round(150000 * 0.12) = 18000, round(23000 * 0.12) = 2760
    // net = 1000000 - 150000 - 23000 - 18000 - 2760 = 806240
    $rules2 = new IncomeRules($property);
    expect($rules2->netForIncome($openIncome))->toBe(806_240);
    expect($rules2->netForIncome($frozenIncome))->toBe(999_999);
});
