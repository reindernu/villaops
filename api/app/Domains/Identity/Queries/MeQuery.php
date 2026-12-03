<?php

declare(strict_types=1);

namespace App\Domains\Identity\Queries;

use App\Domains\Identity\Models\User;

class MeQuery
{
    public function get(User $user): User
    {
        return $user->load('account');
    }
}
