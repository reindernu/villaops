<?php

declare(strict_types=1);

use App\Domains\Booking\Enums\BookingSource;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Booking\Models\StatementImport;
use App\Domains\Booking\Services\IncomeRules;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

$fixture = __DIR__.'/fixtures/booking-com-statement.csv';

function importUser(Property $property): User
{
    $user = User::factory()->create(['account_id' => $property->account_id]);
    $user->assignRole(Role::Manager->value);
    $property->users()->attach($user->id, ['access' => PropertyAccess::Manage->value]);

    return $user;
}

function importToken(User $user): string
{
    return $user->createToken('test', ['*'], now()->addDays(90))->plainTextToken;
}

function doPreview(mixed $test, Property $property, string $token, string $fixture): TestResponse
{
    return $test->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ]);
}

function doConfirm(mixed $test, Property $property, string $token, string $fixture, string $importToken, array $answers = []): TestResponse
{
    $params = [
        'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        'token' => $importToken,
    ];

    if (! empty($answers)) {
        $params['answers'] = $answers;
    }

    return $test->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports", $params);
}

// ── Spec 10.3: same file confirmed twice writes nothing the second time ──────

it('same file confirmed twice: second run writes nothing', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    $preview = doPreview($this, $property, $token, $fixture)->assertOk();
    $importToken = $preview->json('data.token');

    doConfirm($this, $property, $token, $fixture, $importToken)->assertOk();

    expect(StatementImport::withoutGlobalScopes()->where('property_id', $property->id)->count())->toBe(1);

    $preview2 = doPreview($this, $property, $token, $fixture)->assertOk();
    $importToken2 = $preview2->json('data.token');

    $second = doConfirm($this, $property, $token, $fixture, $importToken2)->assertOk();

    expect($second->json('data.summary.created'))->toBe(0);
    expect($second->json('data.summary.changed'))->toBe(0);
    expect(StatementImport::withoutGlobalScopes()->where('property_id', $property->id)->count())->toBe(1);
});

// ── Spec 10.4: not invoiced to invoiced ──────────────────────────────────────

it('not-invoiced booking becomes invoiced on re-import', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    // Create a not-invoiced booking (booking number from fixture that has an invoice)
    // We'll seed a booking without an income to simulate "not invoiced" state
    $booking = Booking::create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'kind' => 'short_stay',
        'status' => BookingStatus::Ok,
        'source' => BookingSource::BookingCom,
        'check_in' => '2026-10-01',
        'check_out' => '2026-10-05',
        'guest_name' => null,
        'ota_reservation_number' => '6812071194',
    ]);

    expect(BookingIncome::withoutGlobalScopes()->where('booking_id', $booking->id)->exists())->toBeFalse();

    $preview = doPreview($this, $property, $token, $fixture)->assertOk();
    $importToken = $preview->json('data.token');
    doConfirm($this, $property, $token, $fixture, $importToken)->assertOk();

    $income = BookingIncome::withoutGlobalScopes()->where('booking_id', $booking->id)->first();
    expect($income)->not->toBeNull();
    expect($income->invoice_number)->not->toBeNull();
});

// ── Spec 10.5: older file after newer keeps invoiced status ──────────────────

it('older file after newer does not revert an invoiced booking', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    // Import the full fixture so 6646607659 is invoiced in the DB
    $preview1 = doPreview($this, $property, $token, $fixture)->assertOk();
    doConfirm($this, $property, $token, $fixture, $preview1->json('data.token'))->assertOk();

    $firstBooking = Booking::withoutGlobalScopes()
        ->where('property_id', $property->id)
        ->where('ota_reservation_number', '6646607659')
        ->first();
    $firstIncome = BookingIncome::withoutGlobalScopes()
        ->where('booking_id', $firstBooking->id)
        ->first();
    expect($firstIncome->invoice_number)->toBe('1662619073');
    expect($firstIncome->payment_fee_minor)->toBe(79178);

    // Build "older file": 6646607659 shown as not-invoiced
    // using the exact pattern of the November not-invoiced rows in the fixture
    $csv = file_get_contents($fixture);
    $csv = str_replace(
        '"6646607659","1662619073","2026-08-01T13:43:55","2026-08-05","2026-08-08","1","2","3","15.00","3442500.000","3442500.0000","516375.0000","79178.00","OK"',
        '"6646607659","(not invoiced)","2026-08-01T13:43:55","2026-08-05","2026-08-08","1","2","3","15.00","3442500.000","3442500.0000","516375.0000","","OK"',
        $csv,
    );
    $olderFixture = tempnam(sys_get_temp_dir(), 'bk_older_');
    file_put_contents($olderFixture, $csv);

    // Preview: invoiced-in-DB → not-invoiced-in-file is ignored; change_type is 'same'
    $preview2 = doPreview($this, $property, $token, $olderFixture)->assertOk();
    $row = collect($preview2->json('data.rows'))->firstWhere('booking_number', '6646607659');
    expect($row['change_type'])->toBe('same');
    expect($preview2->json('data.summary.created'))->toBe(0);
    expect($preview2->json('data.summary.changed'))->toBe(0);

    // Confirm: nothing written
    $confirm = doConfirm($this, $property, $token, $olderFixture, $preview2->json('data.token'))->assertOk();

    // Income is unchanged: original invoice_number and payment_fee survive
    $income = BookingIncome::withoutGlobalScopes()
        ->where('booking_id', $firstBooking->id)
        ->first();
    expect($income->invoice_number)->toBe('1662619073');
    expect($income->payment_fee_minor)->toBe(79178);

    // 2026-08 month total stays at 9 bookings, 24,140,717 — invoiced income never goes back
    $confirmMonths = collect($confirm->json('data.months'))->keyBy('month');
    expect($confirmMonths->get('2026-08')['booking_count'])->toBe(9);
    expect($confirmMonths->get('2026-08')['net_minor'])->toBe(24_140_717);
});

// ── Spec 10.6: change type classification ────────────────────────────────────

it('changed booking shows change type as changed', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    // Seed a booking with a different status to simulate "changed"
    Booking::create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'kind' => 'short_stay',
        'status' => BookingStatus::Cancelled,
        'source' => BookingSource::BookingCom,
        'check_in' => '2026-07-05',
        'check_out' => '2026-07-08',
        'guest_name' => null,
        'ota_reservation_number' => '5586168388',
    ]);

    $preview = doPreview($this, $property, $token, $fixture)->assertOk();
    $rows = $preview->json('data.rows');
    $row = collect($rows)->firstWhere('booking_number', '5586168388');

    expect($row['change_type'])->toBe('changed');
    expect($row['old_values']['status'])->toBe('cancelled');
});

// ── Spec 10.7: vat setting change applies to open but not frozen rows ─────────

it('changing VAT setting recalculates open rows but not frozen ones (via factory)', function () {
    $property = Property::factory()->create([
        'income_vat_bp' => 1100,
        'payment_fee_bp' => 230,
        'payment_fee_tolerance_minor' => 1000,
    ]);

    $user = importUser($property);
    $token = importToken($user);

    // Create an open booking+income
    $booking = Booking::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'source' => BookingSource::BookingCom,
        'check_out' => '2026-10-15',
    ]);
    $income = BookingIncome::factory()->create([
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

    // Create a frozen booking+income for the same month
    $frozenBooking = Booking::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'source' => BookingSource::BookingCom,
        'check_out' => '2026-10-20',
    ]);
    $frozenIncome = BookingIncome::factory()->frozen('2026-10', 999_999)->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'booking_id' => $frozenBooking->id,
        'currency' => 'IDR',
        'final_minor' => 1_000_000,
        'commission_minor' => 150_000,
        'payment_fee_minor' => 23_000,
    ]);

    // vat 11%: net = 1000000 - 150000 - 23000 - 16500 - 2530 = 807970
    $rules = new IncomeRules($property);
    expect($rules->netForIncome($income))->toBe(807_970);

    $property->update(['income_vat_bp' => 1200]);

    $rules2 = new IncomeRules($property);
    // vat 12%: net = 1000000 - 150000 - 23000 - 18000 - 2760 = 806240
    expect($rules2->netForIncome($income))->toBe(806_240);
    expect($rules2->netForIncome($frozenIncome))->toBe(999_999);
});

// ── Spec 10.8: stale token returns 409 ───────────────────────────────────────

it('stale token returns 409', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    $preview = doPreview($this, $property, $token, $fixture)->assertOk();
    $importToken = $preview->json('data.token');

    // Import once so DB state changes
    doConfirm($this, $property, $token, $fixture, $importToken)->assertOk();

    // Try to confirm again with the ORIGINAL token (now stale because DB changed)
    doConfirm($this, $property, $token, $fixture, $importToken)->assertStatus(409);
});

// ── Spec 10.9: resource shape ─────────────────────────────────────────────────

it('preview resource has the expected shape', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    $response = doPreview($this, $property, $token, $fixture)->assertOk();

    $response->assertJsonStructure([
        'data' => [
            'token',
            'summary' => ['created', 'changed', 'same', 'blocked'],
            'months' => [['month', 'booking_count', 'net_minor', 'closed']],
            'rows' => [[
                'booking_number',
                'guest_name',
                'check_in',
                'check_out',
                'status',
                'invoice_number',
                'final_minor',
                'commission_minor',
                'payment_fee_minor',
                'net_minor',
                'income_month',
                'counts',
                'change_type',
                'block_reason',
                'old_values',
                'closed_month_issue',
                'flag',
                'saved_answer',
            ]],
        ],
    ]);
});

it('confirm resource has the expected shape', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    $preview = doPreview($this, $property, $token, $fixture)->assertOk();
    $importToken = $preview->json('data.token');

    $response = doConfirm($this, $property, $token, $fixture, $importToken)->assertOk();

    $response->assertJsonStructure([
        'data' => [
            'summary' => ['created', 'changed', 'same', 'blocked'],
            'months' => [['month', 'booking_count', 'net_minor', 'closed']],
        ],
    ]);
});

// ── Spec 10.10: answering a flag on re-upload of unchanged file ───────────────

it('answer is preserved on re-upload of same file', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    // First preview — find the flagged row
    $preview = doPreview($this, $property, $token, $fixture)->assertOk();
    $flaggedRow = collect($preview->json('data.rows'))->firstWhere('booking_number', '6812071194');
    expect($flaggedRow['flag'])->not->toBeNull();

    // Confirm with an answer
    doConfirm($this, $property, $token, $fixture, $preview->json('data.token'), [
        [
            'booking_number' => '6812071194',
            'received_by' => 'nobody',
            'amount' => 5_000_000,
        ],
    ])->assertOk();

    // Preview again with the same file
    $preview2 = doPreview($this, $property, $token, $fixture)->assertOk();
    $row2 = collect($preview2->json('data.rows'))->firstWhere('booking_number', '6812071194');

    // Saved answer should be present
    expect($row2['saved_answer'])->not->toBeNull();
    expect($row2['saved_answer']['received_by'])->toBe('nobody');
    expect($row2['saved_answer']['amount_minor'])->toBe(5_000_000);
});

// ── Spec 10.8 (closed month via factories) ───────────────────────────────────

it('closed month: confirm does not update closed_net_minor', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    // Create a booking that is in the fixture (invoiced, October) and mark its month as closed
    $booking = Booking::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'kind' => 'short_stay',
        'status' => BookingStatus::Ok,
        'source' => BookingSource::BookingCom,
        'check_in' => '2026-10-08',
        'check_out' => '2026-10-10',
        'guest_name' => null,
        'ota_reservation_number' => '5832696976',
    ]);

    BookingIncome::factory()->frozen('2026-10', 999_888)->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'booking_id' => $booking->id,
        'invoice_number' => 'OLD_INVOICE',
        'currency' => 'IDR',
        'final_minor' => 5_000_000,
        'commission_minor' => 750_000,
        'payment_fee_minor' => 115_000,
    ]);

    $preview = doPreview($this, $property, $token, $fixture)->assertOk();
    $importToken = $preview->json('data.token');
    doConfirm($this, $property, $token, $fixture, $importToken)->assertOk();

    $income = BookingIncome::withoutGlobalScopes()->where('booking_id', $booking->id)->first();
    // closed_net_minor must NOT be overwritten
    expect($income->closed_net_minor)->toBe(999_888);
    expect($income->closed_month)->toBe('2026-10');
});

// ── Spec 10.11: blocked rows never written, never in month totals ────────────

it('blocked rows are excluded from writes and month totals', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    // Build a modified copy of the fixture:
    // - 6646607659: unreadable check-out date (reader catches the parse exception → blocked)
    // - 6234007315: empty payment fee on invoiced OK row (ImportPlanner blocks it)
    $csv = file_get_contents($fixture);
    $csv = str_replace(
        '"6646607659","1662619073","2026-08-01T13:43:55","2026-08-05","2026-08-08"',
        '"6646607659","1662619073","2026-08-01T13:43:55","2026-08-05","BADDATE"',
        $csv,
    );
    $csv = str_replace(
        '"6234007315","1662619073","2026-07-26T01:30:43","2026-08-09","2026-08-11","1","3","2","15.00","2295000.000","2295000.0000","344250.0000","52785.00","OK"',
        '"6234007315","1662619073","2026-07-26T01:30:43","2026-08-09","2026-08-11","1","3","2","15.00","2295000.000","2295000.0000","344250.0000","","OK"',
        $csv,
    );
    $modifiedFixture = tempnam(sys_get_temp_dir(), 'bk_');
    file_put_contents($modifiedFixture, $csv);

    $preview = doPreview($this, $property, $token, $modifiedFixture)->assertOk();
    $rows = collect($preview->json('data.rows'));

    // Both rows are blocked with reasons
    $blocked1 = $rows->firstWhere('booking_number', '6646607659');
    $blocked2 = $rows->firstWhere('booking_number', '6234007315');
    expect($blocked1['change_type'])->toBe('blocked');
    expect($blocked1['block_reason'])->not->toBeNull();
    expect($blocked2['change_type'])->toBe('blocked');
    expect($blocked2['block_reason'])->not->toBeNull();

    // Summary counts exactly 2 blocked; other rows still have normal changes
    expect($preview->json('data.summary.blocked'))->toBe(2);
    expect($preview->json('data.summary.created'))->toBeGreaterThan(0);

    // Month totals exclude the two blocked August rows (6646607659 and 6234007315)
    $previewMonths = collect($preview->json('data.months'))->keyBy('month');
    expect($previewMonths->get('2026-07')['booking_count'])->toBe(2);
    expect($previewMonths->get('2026-07')['net_minor'])->toBe(5_933_732);
    expect($previewMonths->get('2026-08')['booking_count'])->toBe(7);
    expect($previewMonths->get('2026-08')['net_minor'])->toBe(19_504_990);
    expect($previewMonths->get('2026-09')['booking_count'])->toBe(4);
    expect($previewMonths->get('2026-09')['net_minor'])->toBe(8_344_309);
    expect($previewMonths->get('2026-10')['booking_count'])->toBe(8);
    expect($previewMonths->get('2026-10')['net_minor'])->toBe(31_086_645);
    if ($previewMonths->has('2026-11')) {
        expect($previewMonths->get('2026-11')['booking_count'])->toBe(0);
        expect($previewMonths->get('2026-11')['net_minor'])->toBe(0);
    }

    // Confirm: 200, neither blocked booking number written
    $blockedCount = $rows->filter(fn ($r) => $r['change_type'] === 'blocked')->count();
    $confirm = doConfirm($this, $property, $token, $modifiedFixture, $preview->json('data.token'))->assertOk();

    expect(Booking::withoutGlobalScopes()->where('ota_reservation_number', '6646607659')->exists())->toBeFalse();
    expect(Booking::withoutGlobalScopes()->where('ota_reservation_number', '6234007315')->exists())->toBeFalse();

    // All non-blocked rows were written
    expect($confirm->json('data.summary.created'))->toBe($rows->count() - $blockedCount);

    // Month totals in confirm also exclude blocked rows
    $confirmMonths = collect($confirm->json('data.months'))->keyBy('month');
    expect($confirmMonths->get('2026-07')['booking_count'])->toBe(2);
    expect($confirmMonths->get('2026-07')['net_minor'])->toBe(5_933_732);
    expect($confirmMonths->get('2026-08')['booking_count'])->toBe(7);
    expect($confirmMonths->get('2026-08')['net_minor'])->toBe(19_504_990);
    expect($confirmMonths->get('2026-09')['booking_count'])->toBe(4);
    expect($confirmMonths->get('2026-09')['net_minor'])->toBe(8_344_309);
    expect($confirmMonths->get('2026-10')['booking_count'])->toBe(8);
    expect($confirmMonths->get('2026-10')['net_minor'])->toBe(31_086_645);
    if ($confirmMonths->has('2026-11')) {
        expect($confirmMonths->get('2026-11')['booking_count'])->toBe(0);
        expect($confirmMonths->get('2026-11')['net_minor'])->toBe(0);
    }

    // Second confirm: nothing to write, blocked rows still absent
    $preview2 = doPreview($this, $property, $token, $modifiedFixture)->assertOk();
    $second = doConfirm($this, $property, $token, $modifiedFixture, $preview2->json('data.token'))->assertOk();
    expect($second->json('data.summary.created'))->toBe(0);
    expect($second->json('data.summary.changed'))->toBe(0);
    expect(Booking::withoutGlobalScopes()->where('ota_reservation_number', '6646607659')->exists())->toBeFalse();
    expect(Booking::withoutGlobalScopes()->where('ota_reservation_number', '6234007315')->exists())->toBeFalse();
});

// ── Answering non-flagged or over-final → 422 ─────────────────────────────────

it('answering a non-flagged row returns 422', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = importUser($property);
    $token = importToken($user);

    $preview = doPreview($this, $property, $token, $fixture)->assertOk();

    // Pick any non-flagged row
    $nonFlagged = collect($preview->json('data.rows'))
        ->first(fn ($r) => $r['flag'] === null && $r['change_type'] !== 'blocked');

    $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
            'token' => $preview->json('data.token'),
            'answers' => [[
                'booking_number' => $nonFlagged['booking_number'],
                'received_by' => 'nobody',
                'amount' => 1000,
            ]],
        ])
        ->assertUnprocessable();
});
