<?php

declare(strict_types=1);

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\DataTransferObjects\ConfirmExpenseData;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Services\ExpenseService;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use App\Domains\Shared\Actions\BaseAction;
use Illuminate\Support\Facades\Gate;

class ConfirmExpenseAction extends BaseAction
{
    public function __construct(private readonly ExpenseService $service) {}

    public function handle(ConfirmExpenseData $data, Expense $expense, Property $property, User $actor): Expense
    {
        Gate::forUser($actor)->authorize('confirm', $expense);
        $this->service->validateConfirmable($expense);

        $changes = [];

        if ($data->expense_preset_id !== null || $data->category_id !== null) {
            $this->service->validatePresetsOrCategory($data->expense_preset_id, $data->category_id);

            if ($data->expense_preset_id !== null) {
                $this->service->validatePresetBelongsToProperty($data->expense_preset_id, $property->id);
            }

            ['category' => $category, 'bearer' => $bearer] = $this->service->resolveCategory(
                $data->expense_preset_id,
                $data->category_id,
            );
            $changes['category_id'] = $category?->id;
            $changes['expense_preset_id'] = $data->expense_preset_id;
            $changes['bearer'] = $bearer;
        }

        if ($data->incurred_on !== null) {
            $this->service->validateIncurredOn($data->incurred_on, $property);
            $changes['incurred_on'] = $data->incurred_on;
        }

        if ($data->paid_by !== null) {
            $actorMaySetOwnerPaid = Gate::forUser($actor)->allows('setOwnerPaid', [Expense::class, $property]);
            $changes['paid_by'] = $this->service->validatePaidBy($data->paid_by, $actorMaySetOwnerPaid);
        }

        if ($data->amount_minor !== null) {
            $changes['amount_minor'] = $data->amount_minor;
            $changes['amount_base_minor'] = $data->amount_minor;
        }

        if ($data->merchant_name !== null) {
            $changes['merchant_name'] = $data->merchant_name;
        }

        if ($data->description !== null) {
            $changes['description'] = $data->description;
        }

        $changes['status'] = 'confirmed';
        $changes['confirmed_at'] = now();
        $changes['confirmed_by'] = $actor->id;

        return $this->transact(function () use ($expense, $changes): Expense {
            $expense->update($changes);
            $expense->refresh();

            return $expense;
        });
    }
}
