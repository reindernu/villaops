<?php

declare(strict_types=1);

use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use Database\Seeders\AgapanthusSeeder;

function agapanthusConfig(array $overrides = []): array
{
    return array_merge([
        'villaops.account_name' => 'Test Account',
        'villaops.property_name' => 'Test Villa',
        'villaops.superuser' => ['name' => 'Super', 'email' => 'super@test.com', 'password' => 'password123456'],
        'villaops.manager' => ['name' => 'Manager', 'email' => 'manager@test.com', 'password' => 'password123456'],
        'villaops.staff' => ['name' => 'Staff', 'email' => 'staff@test.com', 'password' => 'password123456'],
        'villaops.owner' => ['name' => 'Owner', 'email' => 'owner@test.com', 'password' => 'password123456'],
    ], $overrides);
}

it('throws for duplicate emails without writing to the database', function () {
    config(agapanthusConfig([
        'villaops.staff' => ['name' => 'Staff', 'email' => 'SUPER@TEST.COM', 'password' => 'password123456'],
    ]));

    expect(fn () => app(AgapanthusSeeder::class)->run())
        ->toThrow(RuntimeException::class);

    expect(Account::count())->toBe(0);
    expect(User::withoutGlobalScopes()->count())->toBe(0);
});

it('is idempotent: running twice creates one account, one property and four users each with their role', function () {
    config(agapanthusConfig());

    app(AgapanthusSeeder::class)->run();
    app(AgapanthusSeeder::class)->run();

    expect(Account::count())->toBe(1);
    expect(Property::withoutGlobalScopes()->count())->toBe(1);
    expect(User::withoutGlobalScopes()->count())->toBe(4);

    foreach (['superuser', 'manager', 'staff', 'owner'] as $role) {
        $user = User::withoutGlobalScopes()->where('email', config("villaops.{$role}.email"))->first();
        expect($user)->not->toBeNull();
        expect($user->hasRole($role))->toBeTrue();
    }
});
