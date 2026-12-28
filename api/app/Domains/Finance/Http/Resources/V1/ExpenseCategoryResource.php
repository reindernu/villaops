<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Resources\V1;

use App\Domains\Finance\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExpenseCategory */
class ExpenseCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'kind' => $this->kind,
            'default_bearer' => $this->default_bearer->value,
            'sort_order' => $this->sort_order,
        ];
    }
}
