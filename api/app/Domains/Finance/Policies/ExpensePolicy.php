<?php

declare(strict_types=1);

namespace App\Domains\Finance\Policies;

use App\Domains\Finance\Enums\ExpensePaidBy;
use App\Domains\Finance\Enums\ExpenseStatus;
use App\Domains\Finance\Models\Expense;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Facades\DB;

class ExpensePolicy
{
    public function viewAny(User $actor, Property $property): bool
    {
        return $this->accessFor($actor, $property->id) !== null;
    }

    public function view(User $actor, Expense $expense): bool
    {
        $access = $this->accessFor($actor, $expense->property_id);
        if ($access === null) {
            return false;
        }
        if ($access === PropertyAccess::View) {
            return $expense->status === ExpenseStatus::Confirmed;
        }

        return true;
    }

    public function create(User $actor, Property $property): bool
    {
        return $this->accessFor($actor, $property->id) !== null;
    }

    public function update(User $actor, Expense $expense): bool
    {
        $access = $this->accessFor($actor, $expense->property_id);
        if ($access === null) {
            return false;
        }

        return match ($access) {
            PropertyAccess::Manage => $expense->paid_by !== ExpensePaidBy::Owner,
            PropertyAccess::Work => $expense->created_by === $actor->id && $expense->status === ExpenseStatus::Draft,
            PropertyAccess::View => $expense->created_by === $actor->id && $expense->paid_by === ExpensePaidBy::Owner,
        };
    }

    public function delete(User $actor, Expense $expense): bool
    {
        $access = $this->accessFor($actor, $expense->property_id);
        if ($access === null) {
            return false;
        }

        return match ($access) {
            PropertyAccess::Manage => $expense->paid_by !== ExpensePaidBy::Owner,
            PropertyAccess::Work => $expense->created_by === $actor->id && $expense->status === ExpenseStatus::Draft,
            PropertyAccess::View => $expense->created_by === $actor->id && $expense->paid_by === ExpensePaidBy::Owner,
        };
    }

    /** Only non-owner-paid drafts can be confirmed. Manager (manage) only. */
    public function confirm(User $actor, Expense $expense): bool
    {
        return $this->accessFor($actor, $expense->property_id) === PropertyAccess::Manage
            && $expense->status === ExpenseStatus::Draft
            && $expense->paid_by !== ExpensePaidBy::Owner;
    }

    /** Only non-owner-paid drafts can be rejected. Manager (manage) only. */
    public function reject(User $actor, Expense $expense): bool
    {
        return $this->confirm($actor, $expense);
    }

    /** Only the owner (view access) and superuser (via Gate::before) may set paid_by=owner. */
    public function setOwnerPaid(User $actor, Property $property): bool
    {
        return $this->accessFor($actor, $property->id) === PropertyAccess::View;
    }

    private function accessFor(User $actor, string $propertyId): ?PropertyAccess
    {
        $row = DB::table('property_user')
            ->where('user_id', $actor->id)
            ->where('property_id', $propertyId)
            ->value('access');

        return $row !== null ? PropertyAccess::tryFrom((string) $row) : null;
    }
}
