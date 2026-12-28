<?php

declare(strict_types=1);

namespace App\Domains\Finance\DataTransferObjects;

use App\Domains\Shared\DataTransferObjects\BaseData;

final class CreateExpenseData extends BaseData
{
    public function __construct(
        public readonly string $id,
        public readonly string $property_id,
        public readonly ?string $expense_preset_id,
        public readonly ?string $category_id,
        public readonly ?int $amount_minor,
        public readonly string $incurred_on,
        public readonly ?string $merchant_name,
        public readonly ?string $description,
        public readonly ?string $paid_by,
    ) {}

    public static function rules(): array
    {
        return [
            'id' => ['required', 'uuid'],
            'property_id' => ['required', 'uuid'],
            'expense_preset_id' => ['nullable', 'uuid'],
            'category_id' => ['nullable', 'uuid'],
            'amount_minor' => ['required', 'integer', 'min:1'],
            'incurred_on' => ['required', 'date_format:Y-m-d'],
            'merchant_name' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:255'],
            'paid_by' => ['nullable', 'string', 'in:owner,manager,cash_float,staff'],
        ];
    }

    public static function fromArray(array $data): static
    {
        return new self(
            id: $data['id'],
            property_id: $data['property_id'],
            expense_preset_id: $data['expense_preset_id'] ?? null,
            category_id: $data['category_id'] ?? null,
            amount_minor: isset($data['amount_minor']) ? (int) $data['amount_minor'] : null,
            incurred_on: $data['incurred_on'],
            merchant_name: $data['merchant_name'] ?? null,
            description: $data['description'] ?? null,
            paid_by: $data['paid_by'] ?? null,
        );
    }
}
