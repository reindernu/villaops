<?php

declare(strict_types=1);

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;

it('returns the authenticated user shape', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Staff->value);

    $token = $user->createToken('test', ['*'], now()->addDays(90));

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'account' => ['id', 'name']]])
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role', Role::Staff->value)
        ->assertJsonPath('data.account.id', $user->account_id);
});

it('does not leak another account user', function () {
    $accountA = Account::factory()->create();
    $accountB = Account::factory()->create();

    $userA = User::factory()->create(['account_id' => $accountA->id]);
    $userA->assignRole(Role::Manager->value);

    $userB = User::factory()->create(['account_id' => $accountB->id]);
    $userB->assignRole(Role::Manager->value);

    $token = $userA->createToken('test', ['*'], now()->addDays(90));

    $response = $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertOk();

    expect($response->json('data.id'))->toBe($userA->id);
    expect($response->json('data.account.id'))->toBe($accountA->id);
});
