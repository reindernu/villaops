<?php

declare(strict_types=1);

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\DataTransferObjects\UpdateExpenseData;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Services\ExpenseService;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use App\Domains\Shared\Actions\BaseAction;
use Illuminate\Support\Facades\Gate;

class UpdateExpenseAction extends BaseAction
{
    public function __construct(private readonly ExpenseService $service) {}

    public function handle(UpdateExpenseData $data, Expense $expense, Property $property, User $actor): Expense
    {
        Gate::forUser($actor)->authorize('update', $expense);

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
            $mustBeOwnerPaid = $this->service->initialStatusFor($actor, $expense->property_id)['must_be_owner_paid'];
            $changes['paid_by'] = $this->service->validatePaidBy($data->paid_by, $actorMaySetOwnerPaid, $mustBeOwnerPaid);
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

        if (empty($changes)) {
            return $expense;
        }

        return $this->transact(function () use ($expense, $changes): Expense {
            $expense->update($changes);

            return $expense->fresh() ?? $expense;
        });
    }
}
