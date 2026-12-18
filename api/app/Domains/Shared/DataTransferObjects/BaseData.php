<?php

declare(strict_types=1);

namespace App\Domains\Shared\DataTransferObjects;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

abstract class BaseData
{
    /** @return array<string, mixed> */
    abstract public static function rules(): array;

    public static function fromRequest(Request $request): static
    {
        return static::fromArray(
            Validator::make(
                array_merge($request->all(), $request->allFiles()),
                static::rules(),
            )->validate()
        );
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        /** @phpstan-ignore new.static */
        return new static(...$data);
    }

    /** @return array<string, mixed> */
    public static function validateSubset(Request $request): array
    {
        $sent = array_keys($request->all());
        $rules = array_filter(
            static::rules(),
            fn (string $field): bool => in_array(explode('.', $field)[0], $sent, true),
            ARRAY_FILTER_USE_KEY,
        );

        return Validator::make($request->all(), $rules)->validate();
    }
}
