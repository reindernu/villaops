<?php

declare(strict_types=1);

namespace App\Domains\Shared\Support;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::addGlobalScope('account', function (Builder $query) {
            $accountId = CurrentAccount::accountId();
            if ($accountId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where($query->getModel()->getTable().'.account_id', $accountId);
            }
        });
    }
}
