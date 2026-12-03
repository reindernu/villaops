<?php

declare(strict_types=1);

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;

it('returns property list shape', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Staff->value);

    $property = Property::factory()->create([
        'account_id' => $user->account_id,
    ]);

    $property->users()->attach($user->id, ['access' => PropertyAccess::Work->value]);

    $token = $user->createToken('test', ['*'], now()->addDays(90));

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/properties')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'name', 'currency', 'timezone', 'access']]])
        ->assertJsonPath('data.0.id', $property->id)
        ->assertJsonPath('data.0.access', 'work');
});

it('only returns properties the user is assigned to', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Staff->value);

    $assignedProperty = Property::factory()->create([
        'account_id' => $user->account_id,
    ]);
    $otherProperty = Property::factory()->create([
        'account_id' => $user->account_id,
    ]);

    $assignedProperty->users()->attach($user->id, ['access' => PropertyAccess::Work->value]);

    $token = $user->createToken('test', ['*'], now()->addDays(90));

    $response = $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/properties')
        ->assertOk();

    $ids = collect($response->json('data'))->pluck('id');
    expect($ids)->toContain($assignedProperty->id);
    expect($ids)->not->toContain($otherProperty->id);
});

it('superuser sees all properties of own account', function () {
    $account = Account::factory()->create(['base_currency' => 'IDR']);
    $superuser = User::factory()->create(['account_id' => $account->id]);
    $superuser->assignRole(Role::Superuser->value);

    $p1 = Property::factory()->create(['account_id' => $account->id]);
    $p2 = Property::factory()->create(['account_id' => $account->id]);

    $token = $superuser->createToken('test', ['*'], now()->addDays(90));

    $response = $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/properties')
        ->assertOk();

    $ids = collect($response->json('data'))->pluck('id');
    expect($ids)->toContain($p1->id);
    expect($ids)->toContain($p2->id);
    expect($response->json('data.0.access'))->toBe('manage');
});

it('superuser does not see properties from another account', function () {
    $accountA = Account::factory()->create(['base_currency' => 'IDR']);
    $accountB = Account::factory()->create(['base_currency' => 'IDR']);

    $superuser = User::factory()->create(['account_id' => $accountA->id]);
    $superuser->assignRole(Role::Superuser->value);

    Property::factory()->create(['account_id' => $accountA->id]);
    $otherAccountProperty = Property::factory()->create(['account_id' => $accountB->id]);

    $token = $superuser->createToken('test', ['*'], now()->addDays(90));

    $response = $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/properties')
        ->assertOk();

    $ids = collect($response->json('data'))->pluck('id');
    expect($ids)->not->toContain($otherAccountProperty->id);
});

it('returns empty list when user has no properties', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Staff->value);

    $token = $user->createToken('test', ['*'], now()->addDays(90));

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/properties')
        ->assertOk()
        ->assertJsonPath('data', []);
});

it('returns nothing when no account is resolved', function () {
    $this->getJson('/api/v1/properties')
        ->assertUnauthorized();
});
