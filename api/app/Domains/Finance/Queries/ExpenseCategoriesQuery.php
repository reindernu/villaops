<?php

declare(strict_types=1);

namespace App\Domains\Finance\Queries;

use App\Domains\Finance\Models\ExpenseCategory;
use App\Domains\Identity\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ExpenseCategoriesQuery
{
    /** @return Collection<int, ExpenseCategory> */
    public function run(User $actor): Collection
    {
        // No policy check: categories are account-scoped master data.
        // BelongsToAccount scope + route auth enforce cross-account isolation.
        return ExpenseCategory::query()
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
