<?php

declare(strict_types=1);

namespace App\Domains\Finance\Database\Factories;

use App\Domains\Finance\Enums\ExpenseBearer;
use App\Domains\Finance\Enums\ExpensePaidBy;
use App\Domains\Finance\Enums\ExpenseSource;
use App\Domains\Finance\Enums\ExpenseStatus;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseCategory;
use App\Domains\Identity\Models\Account;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Expense> */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        $amount = fake()->numberBetween(10000, 5000000);

        return [
            'account_id' => Account::factory(),
            'property_id' => Property::factory(),
            'category_id' => ExpenseCategory::factory(),
            'expense_preset_id' => null,
            'merchant_name' => null,
            'description' => null,
            'incurred_on' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'amount_minor' => $amount,
            'currency' => 'IDR',
            'fx_rate' => '1.00000000',
            'amount_base_minor' => $amount,
            'paid_by' => ExpensePaidBy::Manager,
            'bearer' => ExpenseBearer::Owner,
            'status' => ExpenseStatus::Draft,
            'source' => ExpenseSource::Manual,
            'confirmed_at' => null,
            'confirmed_by' => null,
            'created_by' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['status' => ExpenseStatus::Confirmed]);
    }
}
