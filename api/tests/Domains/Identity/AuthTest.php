<?php

declare(strict_types=1);

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    RateLimiter::clear('login.e_i:|');
    RateLimiter::clear('login.e:');
    RateLimiter::clear('login.i:');
});

it('issues a token on valid credentials', function () {
    $user = User::factory()->create(['password' => Hash::make('correct-password')]);
    $user->assignRole(Role::Manager->value);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'correct-password',
        'device_name' => 'test-device',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email', 'role', 'account']]]);
});

it('returns 422 for wrong password', function () {
    $user = User::factory()->create(['password' => Hash::make('correct')]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong',
        'device_name' => 'test',
    ])->assertStatus(422)->assertJsonPath('errors.email.0', 'These credentials do not match our records.');
});

it('returns 422 for unknown email', function () {
    $this->postJson('/api/v1/auth/login', [
        'email' => 'nobody@example.com',
        'password' => 'password',
        'device_name' => 'test',
    ])->assertStatus(422)->assertJsonPath('errors.email.0', 'These credentials do not match our records.');
});

it('returns 422 for inactive user', function () {
    $user = User::factory()->inactive()->create(['password' => Hash::make('password')]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'test',
    ])->assertStatus(422)->assertJsonPath('errors.email.0', 'These credentials do not match our records.');
});

it('matches email case-insensitively', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => Hash::make('password'),
    ]);
    $user->assignRole(Role::Staff->value);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'USER@EXAMPLE.COM',
        'password' => 'password',
        'device_name' => 'test',
    ])->assertOk();
});

it('enforces 5-per-minute limit per email and IP', function () {
    $email = 'rate@example.com';

    for ($i = 0; $i < 5; $i++) {
        RateLimiter::hit("login.e_i:{$email}|127.0.0.1", 60);
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => 'password',
        'device_name' => 'test',
    ])->assertStatus(429)->assertHeader('Retry-After');
});

it('enforces 20-per-hour limit per email', function () {
    $email = 'rate2@example.com';

    for ($i = 0; $i < 20; $i++) {
        RateLimiter::hit("login.e:{$email}", 3600);
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => 'password',
        'device_name' => 'test',
    ])->assertStatus(429)->assertHeader('Retry-After');
});

it('enforces 20-per-minute limit per IP', function () {
    $ip = '127.0.0.1';

    for ($i = 0; $i < 20; $i++) {
        RateLimiter::hit("login.i:{$ip}", 60);
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => 'any@example.com',
        'password' => 'password',
        'device_name' => 'test',
    ])->assertStatus(429)->assertHeader('Retry-After');
});

it('logout only deletes the current token', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    $user->assignRole(Role::Manager->value);

    $token1 = $user->createToken('device-1', ['*'], now()->addDays(90));
    $token2 = $user->createToken('device-2', ['*'], now()->addDays(90));

    $this->withToken($token1->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    // token2 still works
    $this->withToken($token2->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertOk();
});

it('returns 401 for expired token', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Staff->value);

    $token = $user->createToken('device', ['*'], now()->subSecond());

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();
});

it('returns 401 for deactivated user with valid token', function () {
    $user = User::factory()->create(['active' => true]);
    $user->assignRole(Role::Staff->value);

    $token = $user->createToken('device', ['*'], now()->addDays(90));

    $user->update(['active' => false]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();
});

it('token expires after 90 days', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    $user->assignRole(Role::Manager->value);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'test',
    ])->assertOk();

    $tokenValue = $response->json('data.token');
    [$id] = explode('|', $tokenValue);

    $token = PersonalAccessToken::find($id);

    expect($token->expires_at)->not->toBeNull();
    expect(now()->diffInDays($token->expires_at))->toBeBetween(89, 90);
});
