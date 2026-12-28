<?php

declare(strict_types=1);

namespace App\Domains\Finance\Database\Factories;

use App\Domains\Finance\Models\ExpenseCategory;
use App\Domains\Finance\Models\ExpensePreset;
use App\Domains\Identity\Models\Account;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExpensePreset> */
class ExpensePresetFactory extends Factory
{
    protected $model = ExpensePreset::class;

    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'property_id' => Property::factory(),
            'category_id' => ExpenseCategory::factory(),
            'name' => fake()->words(2, true),
            'sort_order' => fake()->numberBetween(0, 10),
            'archived_at' => null,
        ];
    }
}
