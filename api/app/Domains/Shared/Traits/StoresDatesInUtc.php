<?php

declare(strict_types=1);

namespace App\Domains\Shared\Traits;

use DateTimeInterface;

/**
 * Normalizes timezone-aware Carbons to UTC before storage.
 * Pure date casts are excluded: their calendar date is timezone-local by design.
 */
trait StoresDatesInUtc
{
    public function setAttribute($key, $value)
    {
        if (
            $value instanceof DateTimeInterface
            && $this->isDateAttribute($key)
            && ! $this->isPureDateCast($key)
        ) {
            $value = $this->asDateTime($value)->utc();
        }

        return parent::setAttribute($key, $value);
    }

    private function isPureDateCast(string $key): bool
    {
        $raw = $this->getCasts()[$key] ?? '';

        return $this->hasCast($key, ['date', 'immutable_date'])
            || str_starts_with((string) $raw, 'date:')
            || str_starts_with((string) $raw, 'immutable_date:');
    }
}
