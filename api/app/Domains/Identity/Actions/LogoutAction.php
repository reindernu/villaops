<?php

declare(strict_types=1);

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Models\User;
use App\Domains\Shared\Actions\BaseAction;

class LogoutAction extends BaseAction
{
    public function handle(User $actor): void
    {
        $this->transact(function () use ($actor) {
            $actor->currentAccessToken()->delete();
        });
    }
}
