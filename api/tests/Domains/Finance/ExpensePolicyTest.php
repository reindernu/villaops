<?php

declare(strict_types=1);

use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseCategory;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Str;

function makeUser(Account $account, Role $role): User
{
    $user = User::factory()->create(['account_id' => $account->id]);
    $user->assignRole($role->value);

    return $user;
}

function attachUser(User $user, Property $property, PropertyAccess $access): string
{
    $property->users()->syncWithoutDetaching([$user->id => ['access' => $access->value]]);

    return $user->createToken('test', ['*'], now()->addDays(90))->plainTextToken;
}

function makeExpense(Property $property, ?User $creator = null, string $status = 'draft', string $paidBy = 'manager'): Expense
{
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    return Expense::factory()->create([
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'category_id' => $category->id,
        'status' => $status,
        'paid_by' => $paidBy,
        'created_by' => $creator?->id,
        'amount_minor' => 100000,
        'amount_base_minor' => 100000,
        'incurred_on' => now()->format('Y-m-d'),
    ]);
}

// ── Role matrix: GET /expenses ────────────────────────────────────────────────

it('superuser can list expenses', function () {
    $property = Property::factory()->create();
    $user = makeUser(Account::find($property->account_id), Role::Superuser);
    $token = $user->createToken('t')->plainTextToken;
    $month = now()->format('Y-m');

    $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk();
});

it('manager with Manage access can list expenses', function () {
    $property = Property::factory()->create();
    $user = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($user, $property, PropertyAccess::Manage);
    $month = now()->format('Y-m');

    $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk();
});

it('staff with Work access can list expenses', function () {
    $property = Property::factory()->create();
    $user = makeUser(Account::find($property->account_id), Role::Staff);
    $token = attachUser($user, $property, PropertyAccess::Work);
    $month = now()->format('Y-m');

    $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk();
});

it('owner with View access can list expenses (confirmed only)', function () {
    $property = Property::factory()->create();
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);

    $draft = makeExpense($property, status: 'draft');
    $confirmed = makeExpense($property, status: 'confirmed');

    $month = now()->format('Y-m');
    $response = $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk();

    $ids = collect($response->json('data'))->pluck('id');
    expect($ids)->toContain($confirmed->id)
        ->and($ids)->not->toContain($draft->id);
});

it('unlinked manager returns 404 on list', function () {
    $property = Property::factory()->create();
    $user = makeUser(Account::find($property->account_id), Role::Manager);
    $token = $user->createToken('t')->plainTextToken;
    $month = now()->format('Y-m');

    $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertNotFound();
});

// ── Cross-account isolation ───────────────────────────────────────────────────

it('cross-account: different account cannot see expenses', function () {
    $property = Property::factory()->create();
    makeExpense($property, status: 'confirmed');

    // Create a totally different account+user
    $otherUser = User::factory()->create();
    $otherUser->assignRole(Role::Manager->value);
    $token = $otherUser->createToken('t')->plainTextToken;
    $month = now()->format('Y-m');

    // Property is not visible to the other account (global scope + 404)
    $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertNotFound();
});

// ── Cross-villa isolation ─────────────────────────────────────────────────────

it('cross-villa: manager linked to villa A cannot see villa B expenses', function () {
    $account = Account::factory()->create();
    $villaA = Property::factory()->create(['account_id' => $account->id]);
    $villaB = Property::factory()->create(['account_id' => $account->id]);

    $user = makeUser($account, Role::Manager);
    $token = attachUser($user, $villaA, PropertyAccess::Manage);

    makeExpense($villaB, status: 'confirmed');

    $month = now()->format('Y-m');

    $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$villaB->id}&month={$month}")
        ->assertNotFound();
});

// ── Totals ────────────────────────────────────────────────────────────────────

it('totals include confirmed but not draft and not owner-paid', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($user, $property, PropertyAccess::Manage);

    $confirmed = makeExpense($property, status: 'confirmed', paidBy: 'manager');
    makeExpense($property, status: 'draft', paidBy: 'manager');
    $ownerPaid = makeExpense($property, status: 'confirmed', paidBy: 'owner');

    $month = now()->format('Y-m');
    $response = $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk();

    $totals = $response->json('meta.totals.IDR');
    expect((int) $totals['total_minor'])->toBe(100000)
        ->and((int) $totals['owner_paid_minor'])->toBe(100000);
});

// ── Repeated POST id (idempotency) ────────────────────────────────────────────

it('repeated POST with same id returns existing expense', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($user, $property, PropertyAccess::Manage);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $id = (string) Str::uuid();
    $payload = [
        'id' => $id,
        'property_id' => $property->id,
        'category_id' => $category->id,
        'amount_minor' => 100000,
        'incurred_on' => now()->format('Y-m-d'),
    ];

    $this->withToken($token)->postJson('/api/v1/expenses', $payload)->assertCreated();
    $this->withToken($token)->postJson('/api/v1/expenses', $payload)->assertOk();

    expect(Expense::withoutGlobalScopes()->where('id', $id)->count())->toBe(1);
});

it('POST with soft-deleted id returns 404', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($user, $property, PropertyAccess::Manage);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $id = (string) Str::uuid();
    $expense = Expense::factory()->create([
        'id' => $id,
        'account_id' => $property->account_id,
        'property_id' => $property->id,
        'category_id' => $category->id,
        'status' => 'draft',
        'amount_minor' => 100000,
        'amount_base_minor' => 100000,
        'created_by' => $user->id,
    ]);
    $expense->delete();

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => $id,
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 100000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertNotFound();
});

// ── Soft delete leaves total unchanged ───────────────────────────────────────

// ── Status on create ──────────────────────────────────────────────────────────

it('superuser POST creates confirmed expense', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $user = makeUser(Account::find($property->account_id), Role::Superuser);
    $token = $user->createToken('t')->plainTextToken;
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 50000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'confirmed');
});

it('manager POST creates confirmed expense and counts in totals', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($manager, $property, PropertyAccess::Manage);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);
    $month = now()->format('Y-m');

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 75000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'confirmed');

    $totals = $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk()
        ->json('meta.totals.IDR');

    expect((int) $totals['total_minor'])->toBe(75000);
});

it('staff POST creates draft expense', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    $token = attachUser($staff, $property, PropertyAccess::Work);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 30000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft');
});

it('owner POST with paid_by=owner creates confirmed expense and appears in list', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);
    $month = now()->format('Y-m');
    $id = (string) Str::uuid();

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => $id,
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 20000,
            'incurred_on' => now()->format('Y-m-d'),
            'paid_by' => 'owner',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'confirmed');

    $ids = collect(
        $this->withToken($token)
            ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
            ->assertOk()
            ->json('data')
    )->pluck('id');

    expect($ids)->toContain($id);
});

// ── Manager cannot add or modify owner-paid ───────────────────────────────────

it('manager cannot POST with paid_by=owner', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($manager, $property, PropertyAccess::Manage);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 50000,
            'incurred_on' => now()->format('Y-m-d'),
            'paid_by' => 'owner',
        ])
        ->assertUnprocessable();
});

it('manager cannot PATCH owner-paid expense', function () {
    $property = Property::factory()->create();
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($manager, $property, PropertyAccess::Manage);

    $expense = makeExpense($property, paidBy: 'owner', status: 'confirmed');

    $this->withToken($token)
        ->patchJson("/api/v1/expenses/{$expense->id}", ['amount_minor' => 999])
        ->assertForbidden();
});

it('manager cannot DELETE owner-paid expense', function () {
    $property = Property::factory()->create();
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($manager, $property, PropertyAccess::Manage);

    $expense = makeExpense($property, paidBy: 'owner', status: 'confirmed');

    $this->withToken($token)
        ->deleteJson("/api/v1/expenses/{$expense->id}", ['reason' => 'mistake'])
        ->assertForbidden();
});

// ── Staff access rules ────────────────────────────────────────────────────────

it('staff cannot POST with paid_by=owner', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    $token = attachUser($staff, $property, PropertyAccess::Work);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 30000,
            'incurred_on' => now()->format('Y-m-d'),
            'paid_by' => 'owner',
        ])
        ->assertUnprocessable();
});

it('staff can PATCH their own draft', function () {
    $property = Property::factory()->create();
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    $token = attachUser($staff, $property, PropertyAccess::Work);

    $expense = makeExpense($property, creator: $staff, status: 'draft');

    $this->withToken($token)
        ->patchJson("/api/v1/expenses/{$expense->id}", ['amount_minor' => 55000])
        ->assertOk();
});

it('staff cannot PATCH another user draft', function () {
    $property = Property::factory()->create();
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    $token = attachUser($staff, $property, PropertyAccess::Work);

    $other = makeUser(Account::find($property->account_id), Role::Staff);
    attachUser($other, $property, PropertyAccess::Work);
    $expense = makeExpense($property, creator: $other, status: 'draft');

    $this->withToken($token)
        ->patchJson("/api/v1/expenses/{$expense->id}", ['amount_minor' => 55000])
        ->assertForbidden();
});

// ── Manager confirm and reject ────────────────────────────────────────────────

it('manager can confirm a staff draft', function () {
    $property = Property::factory()->create();
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $managerToken = attachUser($manager, $property, PropertyAccess::Manage);
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    attachUser($staff, $property, PropertyAccess::Work);

    $expense = makeExpense($property, creator: $staff, status: 'draft');

    $this->withToken($managerToken)
        ->postJson("/api/v1/expenses/{$expense->id}/confirm", [
            'amount_minor' => 100000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'confirmed');
});

it('manager can reject a staff draft', function () {
    $property = Property::factory()->create();
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $managerToken = attachUser($manager, $property, PropertyAccess::Manage);
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    attachUser($staff, $property, PropertyAccess::Work);

    $expense = makeExpense($property, creator: $staff, status: 'draft');

    $this->withToken($managerToken)
        ->postJson("/api/v1/expenses/{$expense->id}/reject")
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');
});

it('staff cannot confirm an expense', function () {
    $property = Property::factory()->create();
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    $token = attachUser($staff, $property, PropertyAccess::Work);

    $expense = makeExpense($property, creator: $staff, status: 'draft');

    $this->withToken($token)
        ->postJson("/api/v1/expenses/{$expense->id}/confirm", [
            'amount_minor' => 100000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertForbidden();
});

it('owner cannot confirm an expense', function () {
    $property = Property::factory()->create();
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);

    $expense = makeExpense($property, status: 'draft');

    $this->withToken($token)
        ->postJson("/api/v1/expenses/{$expense->id}/confirm", [
            'amount_minor' => 100000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertForbidden();
});

// ── Owner expense access rules ────────────────────────────────────────────────

it('owner cannot POST without paid_by=owner', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 20000,
            'incurred_on' => now()->format('Y-m-d'),
            'paid_by' => 'manager',
        ])
        ->assertUnprocessable();
});

it('owner can PATCH their own owner-paid expense', function () {
    $property = Property::factory()->create();
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);

    $expense = makeExpense($property, creator: $owner, status: 'confirmed', paidBy: 'owner');

    $this->withToken($token)
        ->patchJson("/api/v1/expenses/{$expense->id}", ['amount_minor' => 25000])
        ->assertOk();
});

it('owner cannot PATCH a manager-entered expense', function () {
    $property = Property::factory()->create();
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    attachUser($manager, $property, PropertyAccess::Manage);

    $expense = makeExpense($property, creator: $manager, status: 'confirmed', paidBy: 'manager');

    $this->withToken($token)
        ->patchJson("/api/v1/expenses/{$expense->id}", ['amount_minor' => 25000])
        ->assertForbidden();
});

// ── Finding 1: all-villas queries ────────────────────────────────────────────

it('owner all-villas query returns only confirmed expenses', function () {
    $account = Account::factory()->create();
    $villaA = Property::factory()->create(['account_id' => $account->id]);
    $villaB = Property::factory()->create(['account_id' => $account->id]);
    $owner = makeUser($account, Role::Owner);
    attachUser($owner, $villaA, PropertyAccess::View);
    attachUser($owner, $villaB, PropertyAccess::View);
    $token = $owner->createToken('t')->plainTextToken;

    $draft = makeExpense($villaA, status: 'draft');
    $confirmedA = makeExpense($villaA, status: 'confirmed');
    $confirmedB = makeExpense($villaB, status: 'confirmed');
    $month = now()->format('Y-m');

    $ids = collect(
        $this->withToken($token)
            ->getJson("/api/v1/expenses?month={$month}")
            ->assertOk()
            ->json('data')
    )->pluck('id');

    expect($ids)->toContain($confirmedA->id)
        ->and($ids)->toContain($confirmedB->id)
        ->and($ids)->not->toContain($draft->id);
});

it('superuser all-villas query returns all account expenses', function () {
    $property = Property::factory()->create();
    $superuser = makeUser(Account::find($property->account_id), Role::Superuser);
    $token = $superuser->createToken('t')->plainTextToken;

    $draft = makeExpense($property, status: 'draft');
    $confirmed = makeExpense($property, status: 'confirmed');
    $month = now()->format('Y-m');

    $ids = collect(
        $this->withToken($token)
            ->getJson("/api/v1/expenses?month={$month}")
            ->assertOk()
            ->json('data')
    )->pluck('id');

    expect($ids)->toContain($draft->id)
        ->and($ids)->toContain($confirmed->id);
});

// ── Finding 2: owner cannot change paid_by on update ─────────────────────────

it('owner cannot PATCH paid_by away from owner', function () {
    $property = Property::factory()->create();
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);

    $expense = makeExpense($property, creator: $owner, status: 'confirmed', paidBy: 'owner');

    $this->withToken($token)
        ->patchJson("/api/v1/expenses/{$expense->id}", ['paid_by' => 'manager'])
        ->assertUnprocessable();
});

// ── Finding 3: draft-only confirm/reject enforced for superuser too ───────────

it('superuser cannot confirm an already-confirmed expense', function () {
    $property = Property::factory()->create();
    $superuser = makeUser(Account::find($property->account_id), Role::Superuser);
    $token = $superuser->createToken('t')->plainTextToken;

    $expense = makeExpense($property, status: 'confirmed');

    $this->withToken($token)
        ->postJson("/api/v1/expenses/{$expense->id}/confirm", [
            'amount_minor' => 100000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertUnprocessable();
});

// ── Finding 4: existence validation and required fields ───────────────────────

it('POST with non-existent category_id returns 422', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($manager, $property, PropertyAccess::Manage);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => (string) Str::uuid(),
            'amount_minor' => 50000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertUnprocessable();
});

it('staff POST without amount_minor returns 422', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $staff = makeUser(Account::find($property->account_id), Role::Staff);
    $token = attachUser($staff, $property, PropertyAccess::Work);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertUnprocessable();
});

it('POST without category or preset returns 422', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($manager, $property, PropertyAccess::Manage);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'amount_minor' => 50000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertUnprocessable();
});

// ── Finding 5: owner default paid_by ─────────────────────────────────────────

it('owner POST with no paid_by defaults to paid_by=owner', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $owner = makeUser(Account::find($property->account_id), Role::Owner);
    $token = attachUser($owner, $property, PropertyAccess::View);
    $category = ExpenseCategory::factory()->create(['account_id' => $property->account_id]);

    $this->withToken($token)
        ->postJson('/api/v1/expenses', [
            'id' => (string) Str::uuid(),
            'property_id' => $property->id,
            'category_id' => $category->id,
            'amount_minor' => 20000,
            'incurred_on' => now()->format('Y-m-d'),
        ])
        ->assertCreated()
        ->assertJsonPath('data.paid_by', 'owner');
});

// ── Soft delete leaves total unchanged ───────────────────────────────────────

it('soft-deleted confirmed expense is not counted in totals', function () {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $manager = makeUser(Account::find($property->account_id), Role::Manager);
    $token = attachUser($manager, $property, PropertyAccess::Manage);

    $expense = makeExpense($property, creator: $manager, status: 'confirmed', paidBy: 'manager');
    $month = $expense->incurred_on->format('Y-m');

    // Before delete
    $before = $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk()
        ->json('meta.totals.IDR.total_minor');

    // Delete it
    $this->withToken($token)
        ->deleteJson("/api/v1/expenses/{$expense->id}", ['reason' => 'mistake'])
        ->assertNoContent();

    // After delete
    $after = $this->withToken($token)
        ->getJson("/api/v1/expenses?property_id={$property->id}&month={$month}")
        ->assertOk()
        ->json('meta.totals.IDR.total_minor');

    expect((int) $after)->toBe((int) $before - 100000);
});
