<?php

declare(strict_types=1);

namespace App\Domains\Finance\DataTransferObjects;

use App\Domains\Shared\DataTransferObjects\BaseData;

final class DeleteExpenseData extends BaseData
{
    public function __construct(
        public readonly ?string $reason,
    ) {}

    public static function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public static function fromArray(array $data): static
    {
        return new self(
            reason: $data['reason'] ?? null,
        );
    }
}
