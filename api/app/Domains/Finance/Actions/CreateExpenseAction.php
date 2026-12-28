<?php

declare(strict_types=1);

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\DataTransferObjects\CreateExpenseData;
use App\Domains\Finance\Enums\ExpensePaidBy;
use App\Domains\Finance\Enums\ExpenseStatus;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Services\ExpenseService;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use App\Domains\Shared\Actions\BaseAction;
use Illuminate\Support\Facades\Gate;

class CreateExpenseAction extends BaseAction
{
    public function __construct(private readonly ExpenseService $service) {}

    public function handle(CreateExpenseData $data, Property $property, User $actor): Expense
    {
        Gate::forUser($actor)->authorize('create', [Expense::class, $property]);

        // Trashed id cannot be recreated; createOrFirst would re-throw the unique constraint
        if (Expense::withTrashed()->where('id', $data->id)->whereNotNull('deleted_at')->exists()) {
            abort(404, 'This expense has been deleted and cannot be recreated.');
        }

        $this->service->validatePresetsOrCategory($data->expense_preset_id, $data->category_id);

        if ($data->expense_preset_id !== null) {
            $this->service->validatePresetBelongsToProperty($data->expense_preset_id, $property->id);
        }

        $this->service->validateIncurredOn($data->incurred_on, $property);

        $statusInfo = $this->service->initialStatusFor($actor, $property->id);
        $status = $statusInfo['status'];
        $mustBeOwnerPaid = $statusInfo['must_be_owner_paid'];

        if ($status === ExpenseStatus::Confirmed) {
            $this->service->validateForConfirmedCreate($data->amount_minor, $data->expense_preset_id, $data->category_id);
        }

        $actorMaySetOwnerPaid = Gate::forUser($actor)->allows('setOwnerPaid', [Expense::class, $property]);
        $effectivePaidBy = $data->paid_by ?? ($mustBeOwnerPaid ? ExpensePaidBy::Owner->value : ExpensePaidBy::Manager->value);
        $paidBy = $this->service->validatePaidBy($effectivePaidBy, $actorMaySetOwnerPaid, $mustBeOwnerPaid);

        ['category' => $category, 'bearer' => $bearer] = $this->service->resolveCategory(
            $data->expense_preset_id,
            $data->category_id,
        );

        $source = $this->service->sourceFor($data->expense_preset_id);
        $confirmedAt = $status === ExpenseStatus::Confirmed ? now() : null;

        return $this->transact(function () use ($data, $property, $actor, $category, $bearer, $paidBy, $source, $status, $confirmedAt): Expense {
            $expense = Expense::createOrFirst(
                ['id' => $data->id],
                [
                    'account_id' => $property->account_id,
                    'property_id' => $property->id,
                    'category_id' => $category?->id,
                    'expense_preset_id' => $data->expense_preset_id,
                    'merchant_name' => $data->merchant_name,
                    'description' => $data->description,
                    'incurred_on' => $data->incurred_on,
                    'amount_minor' => $data->amount_minor,
                    'currency' => $property->base_currency,
                    'fx_rate' => '1.00000000',
                    'amount_base_minor' => $data->amount_minor,
                    'paid_by' => $paidBy,
                    'bearer' => $bearer,
                    'status' => $status->value,
                    'source' => $source->value,
                    'confirmed_at' => $confirmedAt,
                    'confirmed_by' => $confirmedAt !== null ? $actor->id : null,
                    'created_by' => $actor->id,
                ],
            );

            if (! $expense->wasRecentlyCreated) {
                Gate::forUser($actor)->authorize('view', $expense);
            }

            return $expense;
        });
    }
}
