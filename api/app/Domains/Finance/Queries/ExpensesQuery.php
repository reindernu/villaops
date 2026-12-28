<?php

declare(strict_types=1);

namespace App\Domains\Finance\Queries;

use App\Domains\Finance\Enums\ExpenseStatus;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Services\ExpenseService;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

final class ExpenseListResult
{
    /**
     * @param  Collection<int, Expense>  $rows
     * @param  array<string, array{total_minor: int, owner_paid_minor: int}>  $totals
     */
    public function __construct(
        public readonly Collection $rows,
        public readonly array $totals,
    ) {}
}

class ExpensesQuery
{
    public function __construct(private readonly ExpenseService $service) {}

    public function run(User $actor, ?Property $property, string $month): ExpenseListResult
    {
        if ($property !== null) {
            Gate::forUser($actor)->authorize('viewAny', [Expense::class, $property]);
        }

        $isOwnerOnly = $property !== null
            && $this->service->accessForProperty($actor, $property->id) === PropertyAccess::View;

        $query = Expense::query()
            ->whereYear('incurred_on', (int) substr($month, 0, 4))
            ->whereMonth('incurred_on', (int) substr($month, 5, 2))
            ->with(['category', 'preset']);

        if ($property !== null) {
            $query->where('property_id', $property->id);
        } elseif ($actor->hasRole('superuser')) {
            // BelongsToAccount scope already limits to the account; superuser sees everything
        } else {
            $userId = $actor->id;
            $query->whereExists(function ($sub) use ($userId) {
                $sub->selectRaw('1')
                    ->from('property_user')
                    ->whereColumn('property_user.property_id', 'expenses.property_id')
                    ->where('property_user.user_id', $userId)
                    ->where(function ($q) {
                        $q->where('property_user.access', '!=', PropertyAccess::View->value)
                            ->orWhere('expenses.status', ExpenseStatus::Confirmed->value);
                    });
            });
        }

        if ($isOwnerOnly) {
            $query->where('status', ExpenseStatus::Confirmed->value);
        }

        $rows = $query->orderBy('incurred_on')->orderBy('created_at')->get();

        return new ExpenseListResult(rows: $rows, totals: $this->service->computeTotals($rows));
    }
}
