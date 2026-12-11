<?php

declare(strict_types=1);

namespace App\Domains\Identity\DataTransferObjects;

use App\Domains\Shared\DataTransferObjects\BaseData;

class LoginData extends BaseData
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly string $device_name,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:120'],
        ];
    }
}
