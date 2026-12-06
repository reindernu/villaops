<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AgapanthusSeeder extends Seeder
{
    public function run(): void
    {
        $accountName = config('villaops.account_name');
        $this->require('VILLAOPS_ACCOUNT_NAME', $accountName);

        $propertyName = config('villaops.property_name');
        $this->require('VILLAOPS_PROPERTY_NAME', $propertyName);

        $emails = [];
        foreach (['superuser', 'manager', 'staff', 'owner'] as $key) {
            $email = strtolower(trim((string) (config("villaops.{$key}.email") ?? '')));
            foreach ($emails as $otherKey => $otherEmail) {
                if ($email !== '' && $email === $otherEmail) {
                    throw new \RuntimeException("Roles {$key} and {$otherKey} share the same login email.");
                }
            }
            $emails[$key] = $email;
        }
        unset($emails);

        $account = Account::firstOrCreate(
            ['slug' => Str::slug((string) $accountName)],
            ['name' => $accountName, 'base_currency' => 'IDR', 'timezone' => 'Asia/Makassar'],
        );

        $property = Property::withoutGlobalScopes()->firstOrCreate(
            ['account_id' => $account->id, 'slug' => Str::slug((string) $propertyName)],
            [
                'name' => $propertyName,
                'base_currency' => 'IDR',
                'timezone' => 'Asia/Makassar',
                'pb1_rate_bp' => 0,
                'float_minor' => 5000000,
            ],
        );

        $definitions = [
            'superuser' => [Role::Superuser, PropertyAccess::Manage],
            'manager' => [Role::Manager, PropertyAccess::Manage],
            'staff' => [Role::Staff, PropertyAccess::Work],
            'owner' => [Role::Owner, PropertyAccess::View],
        ];

        foreach ($definitions as $key => [$role, $access]) {
            $cfg = config("villaops.{$key}");
            $name = $cfg['name'] ?? null;
            $email = $cfg['email'] ?? null;
            $password = $cfg['password'] ?? null;

            $this->require('VILLAOPS_'.strtoupper($key).'_NAME', $name);
            $this->require('VILLAOPS_'.strtoupper($key).'_EMAIL', $email);
            $this->require('VILLAOPS_'.strtoupper($key).'_PASSWORD', $password);

            if (strlen((string) $password) < 12) {
                throw new \RuntimeException("Password for {$key} must be at least 12 characters.");
            }

            $user = User::withoutGlobalScopes()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'account_id' => $account->id,
                    'password' => Hash::make((string) $password),
                    'active' => true,
                ],
            );

            $user->syncRoles([$role->value]);

            $property->users()->syncWithoutDetaching([
                $user->id => ['access' => $access->value],
            ]);
        }
    }

    private function require(string $key, mixed $value): void
    {
        if ($value === null || $value === '') {
            throw new \RuntimeException("{$key} is required but not set in config/villaops.php.");
        }
    }
}
