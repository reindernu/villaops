<?php

declare(strict_types=1);

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use Illuminate\Support\Facades\RateLimiter;

it('returns 401 for unauthenticated guest on all protected endpoints', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->getJson('/api/v1/properties')->assertUnauthorized();
    $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
});

it('allows all four roles to call protected endpoints', function (Role $role) {
    RateLimiter::clear('login.i:127.0.0.1');

    $user = User::factory()->create();
    $user->assignRole($role->value);

    $token = $user->createToken('test', ['*'], now()->addDays(90));

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertOk();

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/properties')
        ->assertOk();

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();
})->with(Role::cases());
