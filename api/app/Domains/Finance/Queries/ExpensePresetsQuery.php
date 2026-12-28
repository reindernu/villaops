<?php

declare(strict_types=1);

namespace App\Domains\Finance\Queries;

use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpensePreset;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class ExpensePresetsQuery
{
    /** @return Collection<int, ExpensePreset> */
    public function run(User $actor, Property $property): Collection
    {
        Gate::forUser($actor)->authorize('viewAny', [Expense::class, $property]);

        return ExpensePreset::query()
            ->where('property_id', $property->id)
            ->whereNull('archived_at')
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
