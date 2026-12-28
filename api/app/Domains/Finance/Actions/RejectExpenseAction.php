<?php

declare(strict_types=1);

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Services\ExpenseService;
use App\Domains\Identity\Models\User;
use App\Domains\Shared\Actions\BaseAction;
use Illuminate\Support\Facades\Gate;

class RejectExpenseAction extends BaseAction
{
    public function __construct(private readonly ExpenseService $service) {}

    public function handle(Expense $expense, User $actor): Expense
    {
        Gate::forUser($actor)->authorize('reject', $expense);
        $this->service->validateConfirmable($expense);

        return $this->transact(function () use ($expense): Expense {
            $expense->update(['status' => 'rejected']);
            $expense->refresh();

            return $expense;
        });
    }
}
