<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Resources\V1;

use App\Domains\Finance\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Expense */
class ExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'category_id' => $this->category_id,
            'expense_preset_id' => $this->expense_preset_id,
            'merchant_name' => $this->merchant_name,
            'description' => $this->description,
            'incurred_on' => $this->incurred_on->format('Y-m-d'),
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency,
            'paid_by' => $this->paid_by->value,
            'bearer' => $this->bearer->value,
            'status' => $this->status->value,
            'source' => $this->source->value,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'confirmed_by' => $this->confirmed_by,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
