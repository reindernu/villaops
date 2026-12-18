<?php

declare(strict_types=1);

namespace App\Domains\Property\Policies;

use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user, Property $property): bool
    {
        return $property->users()
            ->where('property_user.user_id', $user->id)
            ->where('property_user.access', PropertyAccess::Manage->value)
            ->exists();
    }
}
