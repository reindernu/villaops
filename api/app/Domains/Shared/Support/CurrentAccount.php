<?php

declare(strict_types=1);

namespace App\Domains\Shared\Support;

class CurrentAccount
{
    private static ?string $accountId = null;

    private static ?string $userId = null;

    private static bool $seesAllVillas = false;

    public static function set(string $accountId, string $userId, bool $seesAllVillas): void
    {
        self::$accountId = $accountId;
        self::$userId = $userId;
        self::$seesAllVillas = $seesAllVillas;
    }

    public static function reset(): void
    {
        self::$accountId = null;
        self::$userId = null;
        self::$seesAllVillas = false;
    }

    public static function accountId(): ?string
    {
        return self::$accountId;
    }

    public static function userId(): ?string
    {
        return self::$userId;
    }

    public static function seesAllVillas(): bool
    {
        return self::$seesAllVillas;
    }
}
