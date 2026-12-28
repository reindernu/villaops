<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Enums\ExpensePaidBy;
use App\Domains\Finance\Enums\ExpenseSource;
use App\Domains\Finance\Enums\ExpenseStatus;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Models\ExpenseCategory;
use App\Domains\Finance\Models\ExpensePreset;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ExpenseService
{
    /**
     * Derive bearer from category's default_bearer.
     * Falls back to 'owner' if category is not resolved.
     */
    public function bearerFromCategory(?ExpenseCategory $category): string
    {
        return $category?->default_bearer->value ?? 'owner';
    }

    /**
     * Resolve category and bearer from either preset or explicit category_id.
     * Returns ['category' => ExpenseCategory|null, 'bearer' => string].
     *
     * @return array{category: ExpenseCategory|null, bearer: string}
     */
    public function resolveCategory(?string $presetId, ?string $categoryId): array
    {
        if ($presetId !== null) {
            $preset = ExpensePreset::with('category')->find($presetId);
            $category = $preset?->category;

            return ['category' => $category, 'bearer' => $this->bearerFromCategory($category)];
        }

        if ($categoryId !== null) {
            $category = ExpenseCategory::find($categoryId);
            if ($category === null) {
                throw ValidationException::withMessages([
                    'category_id' => 'This category does not exist.',
                ]);
            }

            return ['category' => $category, 'bearer' => $this->bearerFromCategory($category)];
        }

        return ['category' => null, 'bearer' => 'owner'];
    }

    /**
     * Validate incurred_on is not after today in the property's time zone.
     */
    public function validateIncurredOn(string $incurredOn, Property $property): void
    {
        $today = Carbon::today($property->timezone)->toDateString();
        if ($incurredOn > $today) {
            throw ValidationException::withMessages([
                'incurred_on' => "The incurred_on date cannot be after today ({$today}) in {$property->timezone}.",
            ]);
        }
    }

    /**
     * Validate that exactly one of preset or category is provided when setting the category.
     */
    public function validatePresetsOrCategory(?string $presetId, ?string $categoryId): void
    {
        if ($presetId !== null && $categoryId !== null) {
            throw ValidationException::withMessages([
                'expense_preset_id' => 'Provide either a preset or a category, not both.',
            ]);
        }
        if ($presetId === null && $categoryId === null) {
            throw ValidationException::withMessages([
                'category_id' => 'A preset or category is required.',
            ]);
        }
    }

    /**
     * Validate the preset belongs to the given property.
     */
    public function validatePresetBelongsToProperty(string $presetId, string $propertyId): void
    {
        $exists = ExpensePreset::where('id', $presetId)
            ->where('property_id', $propertyId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'expense_preset_id' => 'This preset does not belong to the selected property.',
            ]);
        }
    }

    public function accessForProperty(User $actor, string $propertyId): ?PropertyAccess
    {
        $row = DB::table('property_user')
            ->where('user_id', $actor->id)
            ->where('property_id', $propertyId)
            ->value('access');

        return $row !== null ? PropertyAccess::tryFrom((string) $row) : null;
    }

    /**
     * Returns the initial status and related fields for a new expense based on the actor's
     * property access. Work-access users (staff) get draft; everyone else gets confirmed.
     * Also flags when the actor must use paid_by=owner (View access only, not superuser).
     *
     * @return array{status: ExpenseStatus, must_be_owner_paid: bool}
     */
    public function initialStatusFor(User $actor, string $propertyId): array
    {
        $access = $this->accessForProperty($actor, $propertyId);

        if ($access === PropertyAccess::Work) {
            return ['status' => ExpenseStatus::Draft, 'must_be_owner_paid' => false];
        }

        return ['status' => ExpenseStatus::Confirmed, 'must_be_owner_paid' => $access === PropertyAccess::View];
    }

    /** Throws 422 if the expense is not a confirmable draft (status ≠ draft or owner-paid). */
    public function validateConfirmable(Expense $expense): void
    {
        if ($expense->status !== ExpenseStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => 'Only draft expenses can be confirmed or rejected.',
            ]);
        }
        if ($expense->paid_by === ExpensePaidBy::Owner) {
            throw ValidationException::withMessages([
                'paid_by' => 'Owner-paid expenses cannot be confirmed or rejected.',
            ]);
        }
    }

    /**
     * Validate fields required when a non-staff actor creates an expense (auto-confirmed).
     */
    public function validateForConfirmedCreate(?int $amountMinor, ?string $presetId, ?string $categoryId): void
    {
        if ($amountMinor === null) {
            throw ValidationException::withMessages([
                'amount_minor' => 'amount_minor is required.',
            ]);
        }
        if ($presetId === null && $categoryId === null) {
            throw ValidationException::withMessages([
                'category_id' => 'A preset or category is required.',
            ]);
        }
    }

    /**
     * Validate paid_by=owner is not set by manager or staff.
     * When $mustBeOwnerPaid is true (owner role), any other paid_by is rejected.
     * Returns the effective paid_by value.
     */
    public function validatePaidBy(string $paidBy, bool $actorMaySetOwnerPaid, bool $mustBeOwnerPaid = false): string
    {
        if ($paidBy === ExpensePaidBy::Owner->value && ! $actorMaySetOwnerPaid) {
            throw ValidationException::withMessages([
                'paid_by' => 'Only the owner may set paid_by to owner.',
            ]);
        }
        if ($mustBeOwnerPaid && $paidBy !== ExpensePaidBy::Owner->value) {
            throw ValidationException::withMessages([
                'paid_by' => 'Owner must set paid_by to owner.',
            ]);
        }

        return $paidBy;
    }

    /**
     * Whether a delete reason is required (only when deleting a confirmed expense).
     */
    public function requiresDeleteReason(Expense $expense): bool
    {
        return $expense->status === ExpenseStatus::Confirmed;
    }

    /**
     * @param  Collection<int, Expense>  $expenses
     * @return array<string, array{total_minor: int, owner_paid_minor: int}>
     */
    public function computeTotals(Collection $expenses): array
    {
        $totals = [];

        foreach ($expenses as $expense) {
            if ($expense->status !== ExpenseStatus::Confirmed) {
                continue;
            }

            $currency = $expense->currency;
            if (! isset($totals[$currency])) {
                $totals[$currency] = ['total_minor' => 0, 'owner_paid_minor' => 0];
            }

            $amount = $expense->amount_minor ?? 0;

            if ($expense->paid_by === ExpensePaidBy::Owner) {
                $totals[$currency]['owner_paid_minor'] += $amount;
            } else {
                $totals[$currency]['total_minor'] += $amount;
            }
        }

        return $totals;
    }

    /**
     * Determine source: preset if preset_id given, otherwise manual.
     */
    public function sourceFor(?string $presetId): ExpenseSource
    {
        return $presetId !== null ? ExpenseSource::Preset : ExpenseSource::Manual;
    }
}
