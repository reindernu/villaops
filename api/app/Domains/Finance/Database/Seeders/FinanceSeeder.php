<?php

declare(strict_types=1);

namespace App\Domains\Finance\Database\Seeders;

use App\Domains\Finance\Actions\CreateExpenseAction;
use App\Domains\Finance\DataTransferObjects\CreateExpenseData;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseCategory;
use App\Domains\Finance\Models\ExpensePreset;
use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use App\Domains\Shared\Support\CurrentAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FinanceSeeder extends Seeder
{
    public function __construct(private readonly CreateExpenseAction $createExpenseAction) {}

    public function run(): void
    {
        foreach (Account::all() as $account) {
            $categories = $this->seedCategories($account);

            foreach (Property::withoutGlobalScopes()->where('account_id', $account->id)->get() as $property) {
                $this->seedPresets($property, $categories);
            }
        }

        if (! app()->isProduction()) {
            $this->seedTestExpenses();
        }
    }

    /** @return array<string, ExpenseCategory> keyed by code */
    private function seedCategories(Account $account): array
    {
        $definitions = [
            ['code' => 'operating', 'name' => 'Operating', 'kind' => 'operating', 'bearer' => 'owner', 'sort' => 1],
            ['code' => 'utilities', 'name' => 'Utilities', 'kind' => 'utilities', 'bearer' => 'owner', 'sort' => 2],
            ['code' => 'supplies', 'name' => 'Supplies', 'kind' => 'supplies', 'bearer' => 'owner', 'sort' => 3],
            ['code' => 'maintenance', 'name' => 'Maintenance', 'kind' => 'maintenance', 'bearer' => 'owner', 'sort' => 4],
            ['code' => 'other', 'name' => 'Other', 'kind' => 'other', 'bearer' => 'owner', 'sort' => 5],
        ];

        $categories = [];
        foreach ($definitions as $def) {
            $category = ExpenseCategory::withoutGlobalScopes()->firstOrCreate(
                ['account_id' => $account->id, 'code' => $def['code']],
                [
                    'name' => $def['name'],
                    'kind' => $def['kind'],
                    'default_bearer' => $def['bearer'],
                    'sort_order' => $def['sort'],
                ],
            );
            $categories[$def['code']] = $category;
        }

        return $categories;
    }

    /** @param array<string, ExpenseCategory> $categories */
    private function seedPresets(Property $property, array $categories): void
    {
        $presets = [
            ['name' => 'Cleaning', 'category' => 'operating', 'sort' => 1],
            ['name' => 'Laundry', 'category' => 'operating', 'sort' => 2],
            ['name' => 'Pool', 'category' => 'operating', 'sort' => 3],
            ['name' => 'Garden', 'category' => 'operating', 'sort' => 4],
            ['name' => 'Electricity', 'category' => 'utilities', 'sort' => 5],
            ['name' => 'Water', 'category' => 'utilities', 'sort' => 6],
            ['name' => 'Pool chemicals', 'category' => 'supplies', 'sort' => 7],
            ['name' => 'Groceries', 'category' => 'supplies', 'sort' => 8],
            ['name' => 'Repairs', 'category' => 'maintenance', 'sort' => 9],
            ['name' => 'Water pump', 'category' => 'maintenance', 'sort' => 10],
        ];

        foreach ($presets as $preset) {
            $category = $categories[$preset['category']];
            ExpensePreset::withoutGlobalScopes()->firstOrCreate(
                ['property_id' => $property->id, 'name' => $preset['name']],
                [
                    'account_id' => $property->account_id,
                    'category_id' => $category->id,
                    'sort_order' => $preset['sort'],
                ],
            );
        }
    }

    private function seedTestExpenses(): void
    {
        $this->seedAgapanthusFromCsv();
        $this->seedMadeUpExpenses();
    }

    private function seedAgapanthusFromCsv(): void
    {
        $accountName = config('villaops.account_name');
        if (! is_string($accountName) || $accountName === '') {
            return;
        }

        $account = Account::withoutGlobalScopes()->where('slug', Str::slug($accountName))->first();
        if ($account === null) {
            return;
        }

        $propertyName = config('villaops.property_name');
        if (! is_string($propertyName) || $propertyName === '') {
            return;
        }

        $property = Property::withoutGlobalScopes()
            ->where('account_id', $account->id)
            ->where('slug', Str::slug($propertyName))
            ->first();

        if ($property === null) {
            return;
        }

        // Skip if the villa already has expenses (including deleted)
        if (Expense::withoutGlobalScopes()->withTrashed()->where('property_id', $property->id)->exists()) {
            return;
        }

        $actor = $this->resolveActor($account);
        if ($actor === null) {
            return;
        }

        $presets = $this->loadPresetsForProperty($property);
        $categories = $this->loadCategoriesForAccount($account);

        $csvPath = __DIR__.'/data/october-2026-costs.csv';
        if (! file_exists($csvPath)) {
            return;
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return;
        }

        CurrentAccount::set($account->id, $actor->id, false);

        try {
            fgetcsv($handle); // skip header
            while (($row = fgetcsv($handle)) !== false) {
                [$date, $description, $amount] = $row;

                $incurredOn = (is_string($date) && $date !== '') ? $date : '2026-10-31';
                $amountMinor = (int) str_replace([',', ' '], '', (string) $amount);

                $presetName = $this->mapDescriptionToPreset($description);
                $presetId = $presets[$presetName] ?? null;
                $categoryId = $presetId === null ? ($categories['operating'] ?? null) : null;

                $id = (string) Str::uuid();
                $data = new CreateExpenseData(
                    id: $id,
                    property_id: $property->id,
                    expense_preset_id: $presetId,
                    category_id: $categoryId,
                    amount_minor: $amountMinor,
                    incurred_on: $incurredOn,
                    merchant_name: null,
                    description: is_string($description) ? $description : null,
                    paid_by: 'manager',
                );

                $this->createExpenseAction->handle($data, $property, $actor);
            }
        } finally {
            CurrentAccount::reset();
            fclose($handle);
        }
    }

    private function mapDescriptionToPreset(mixed $description): string
    {
        if (! is_string($description)) {
            return 'other';
        }

        $lower = strtolower(trim($description));

        return match (true) {
            str_contains($lower, 'laundry') => 'Laundry',
            str_contains($lower, 'cleaning') || str_contains($lower, 'housekeeping') => 'Cleaning',
            str_contains($lower, 'pool chemicals') || str_contains($lower, 'chemicals') => 'Pool chemicals',
            str_contains($lower, 'pool') => 'Pool',
            str_contains($lower, 'garden') || str_contains($lower, 'gardener') => 'Garden',
            str_contains($lower, 'electricity') => 'Electricity',
            str_contains($lower, 'water pump') => 'Water pump',
            str_contains($lower, 'water') => 'Water',
            str_contains($lower, 'groceries') || str_contains($lower, 'grocery') => 'Groceries',
            str_contains($lower, 'repairs') || str_contains($lower, 'repair') => 'Repairs',
            default => '',
        };
    }

    private function seedMadeUpExpenses(): void
    {
        $slugsAndExpenses = [
            'test-villa-b' => [
                ['name' => 'Laundry', 'amount' => 150000, 'date' => '2026-12-01'],
                ['name' => 'Pool', 'amount' => 200000, 'date' => '2026-12-05'],
                ['name' => 'Electricity', 'amount' => 850000, 'date' => '2026-12-10'],
            ],
            'test-villa-c' => [
                ['name' => 'Cleaning', 'amount' => 300000, 'date' => '2026-12-02'],
                ['name' => 'Groceries', 'amount' => 120000, 'date' => '2026-12-08'],
            ],
        ];

        foreach ($slugsAndExpenses as $slug => $rows) {
            $property = Property::withoutGlobalScopes()->where('slug', $slug)->first();
            if ($property === null) {
                continue;
            }

            if (Expense::withoutGlobalScopes()->withTrashed()->where('property_id', $property->id)->exists()) {
                continue;
            }

            $account = Account::withoutGlobalScopes()->find($property->account_id);
            if ($account === null) {
                continue;
            }

            $actor = $this->resolveActor($account);
            if ($actor === null) {
                continue;
            }

            $presets = $this->loadPresetsForProperty($property);
            $categories = $this->loadCategoriesForAccount($account);

            CurrentAccount::set($account->id, $actor->id, false);

            try {
                foreach ($rows as $row) {
                    $presetId = $presets[$row['name']] ?? null;
                    $categoryId = $presetId === null ? ($categories['operating'] ?? null) : null;

                    $id = (string) Str::uuid();
                    $data = new CreateExpenseData(
                        id: $id,
                        property_id: $property->id,
                        expense_preset_id: $presetId,
                        category_id: $categoryId,
                        amount_minor: $row['amount'],
                        incurred_on: $row['date'],
                        merchant_name: null,
                        description: null,
                        paid_by: 'manager',
                    );

                    $this->createExpenseAction->handle($data, $property, $actor);
                }
            } finally {
                CurrentAccount::reset();
            }
        }
    }

    /** @return array<string, string> preset name => preset id */
    private function loadPresetsForProperty(Property $property): array
    {
        return ExpensePreset::withoutGlobalScopes()
            ->where('property_id', $property->id)
            ->pluck('id', 'name')
            ->all();
    }

    /** @return array<string, string> category code => category id */
    private function loadCategoriesForAccount(Account $account): array
    {
        return ExpenseCategory::withoutGlobalScopes()
            ->where('account_id', $account->id)
            ->pluck('id', 'code')
            ->all();
    }

    private function resolveActor(Account $account): ?User
    {
        return User::withoutGlobalScopes()
            ->where('account_id', $account->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'manager'))
            ->first()
            ?? User::withoutGlobalScopes()
                ->where('account_id', $account->id)
                ->first();
    }
}
