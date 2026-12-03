<?php

declare(strict_types=1);

namespace App\Domains\Shared\Actions;

use Illuminate\Support\Facades\DB;

abstract class BaseAction
{
    protected function transact(\Closure $fn): mixed
    {
        return DB::transaction(function () use ($fn) {
            $result = $fn();
            $this->audit();

            return $result;
        });
    }

    protected function audit(): void {}
}
