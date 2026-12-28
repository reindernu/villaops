<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Resources\V1;

use App\Domains\Finance\Models\ExpensePreset;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExpensePreset */
class ExpensePresetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'category_id' => $this->category_id,
            'name' => $this->name,
            'sort_order' => $this->sort_order,
            'category' => $this->whenLoaded('category', fn () => new ExpenseCategoryResource($this->category)),
        ];
    }
}
