<?php

declare(strict_types=1);

// Golden test: Villa Agapanthus – October 2026 owner statement.
// Roadmap step 1: fixture locked, rules and expected values recorded.
// Remove ->todo() in roadmap step 5 once steps 2–4 are complete.

it('produces the correct October 2026 owner statement for Villa Agapanthus', function () {
    // ── Rules encoded in this fixture ──────────────────────────────────────
    //
    // Booking counting:
    //   Rows with Status !== 'OK' count as 0.
    //   This fixture has 8 OK and 2 CANCELLED bookings.
    //
    // Net per booking (all amounts in integer IDR minor units):
    //   net = Final amount
    //       - Commission amount
    //       - Payment fee
    //       - round(Commission amount × VAT rate)   // half-up to whole IDR
    //       - round(Payment fee × VAT rate)         // half-up to whole IDR
    //
    // VAT rate and management fee rate are per-villa settings, never constants
    // in application code. This fixture uses VAT = 11%, management fee = 15%.
    //
    // Management fee = floor(income × management fee rate).
    //
    // ── Expected totals ────────────────────────────────────────────────────
    $expectedIncome = 31_086_645; // sum of net-per-booking over all OK rows
    $expectedCosts  = 10_162_636; // sum of costs.csv (19 lines, some without a date)
    $expectedFee    = 4_662_996;  // floor(31086645 × 15%)
    $expectedResult = 16_261_013; // income − costs − fee

    // ── Steps requiring unbuilt code ───────────────────────────────────────
    //
    // Step 2 (settings model/migration):
    //   Seed a villa with VAT rate = 11% and management fee rate = 15%.
    //
    // Step 3 (BookingImporter, CostImporter):
    //   $fixtureDir = __DIR__ . '/fixtures/october-2026';
    //   $importer->importBookings($villa, "$fixtureDir/bookings.csv", '2026-10');
    //   $importer->importCosts($villa, "$fixtureDir/costs.csv", '2026-10');
    //
    // Step 4 (StatementCalculator):
    //   $statement = StatementCalculator::for($villa, '2026-10');
    //
    // Step 5 – activate: replace the four lines below with real assertions:
    //   expect($statement->income)->toBe($expectedIncome);
    //   expect($statement->costs)->toBe($expectedCosts);
    //   expect($statement->managementFee)->toBe($expectedFee);
    //   expect($statement->result)->toBe($expectedResult);

    expect($expectedIncome)->toBe(31_086_645)
        ->and($expectedCosts)->toBe(10_162_636)
        ->and($expectedFee)->toBe(4_662_996)
        ->and($expectedResult)->toBe(16_261_013);
})->todo('Activate in roadmap step 5 (ledger and statement). Needs the payout import (step 3) and expenses (step 4).');
