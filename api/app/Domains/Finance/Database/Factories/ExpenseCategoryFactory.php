<?php

declare(strict_types=1);

namespace App\Domains\Finance\Database\Factories;

use App\Domains\Finance\Models\ExpenseCategory;
use App\Domains\Identity\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExpenseCategory> */
class ExpenseCategoryFactory extends Factory
{
    protected $model = ExpenseCategory::class;

    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => fake()->words(2, true),
            'code' => strtolower(fake()->lexify('????')),
            'kind' => fake()->randomElement(['operating', 'maintenance', 'utilities', 'supplies', 'other']),
            'default_bearer' => 'owner',
            'sort_order' => fake()->numberBetween(0, 10),
            'archived_at' => null,
        ];
    }
}
