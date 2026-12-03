<?php

declare(strict_types=1);

namespace App\Domains\Property\Policies;

use App\Domains\Identity\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }
}
