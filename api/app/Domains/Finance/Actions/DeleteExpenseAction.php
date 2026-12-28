<?php

declare(strict_types=1);

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\DataTransferObjects\DeleteExpenseData;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Services\ExpenseService;
use App\Domains\Identity\Models\User;
use App\Domains\Shared\Actions\BaseAction;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Facades\Activity;

class DeleteExpenseAction extends BaseAction
{
    public function __construct(private readonly ExpenseService $service) {}

    public function handle(DeleteExpenseData $data, Expense $expense, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $expense);

        if ($this->service->requiresDeleteReason($expense) && empty($data->reason)) {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required when deleting a confirmed expense.',
            ]);
        }

        $this->transact(function () use ($expense, $actor, $data): void {
            Activity::causedBy($actor)
                ->performedOn($expense)
                ->event('deleted')
                ->withProperties(['reason' => $data->reason])
                ->log('deleted');

            $expense->delete();
        });
    }
}
