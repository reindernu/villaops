<?php

declare(strict_types=1);

namespace App\Domains\Identity\Database\Factories;

use App\Domains\Identity\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Account> */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'base_currency' => 'IDR',
            'timezone' => 'Asia/Makassar',
        ];
    }
}
