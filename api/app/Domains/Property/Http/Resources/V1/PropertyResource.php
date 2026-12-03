<?php

declare(strict_types=1);

namespace App\Domains\Property\Http\Resources\V1;

use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $access = $this->access;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'currency' => $this->base_currency,
            'timezone' => $this->timezone,
            'access' => $access instanceof PropertyAccess ? $access->value : (string) $access,
        ];
    }
}
