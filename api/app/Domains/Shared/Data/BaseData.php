<?php

declare(strict_types=1);

namespace App\Domains\Shared\Data;

use Illuminate\Http\Request;

abstract class BaseData
{
    /** @return array<string, mixed> */
    abstract public static function rules(): array;

    public static function fromRequest(Request $request): static
    {
        $validated = $request->validate(static::rules());

        return static::fromArray($validated);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        /** @phpstan-ignore new.static */
        return new static(...$data);
    }
}
