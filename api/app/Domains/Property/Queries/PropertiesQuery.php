<?php

declare(strict_types=1);

namespace App\Domains\Property\Queries;

use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use App\Domains\Shared\Support\CurrentAccount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PropertiesQuery
{
    /** @return Collection<int, Property> */
    public function get(User $actor): Collection
    {
        Gate::forUser($actor)->authorize('viewAny', Property::class);

        $isSuperuser = CurrentAccount::seesAllVillas();

        if ($isSuperuser) {
            return Property::query()
                ->orderBy('name')
                ->get()
                ->each(fn (Property $p) => $p->access = PropertyAccess::Manage);
        }

        return Property::query()
            ->select('properties.*')
            ->selectSub(
                DB::table('property_user')
                    ->select('access')
                    ->whereColumn('property_id', 'properties.id')
                    ->where('user_id', $actor->id),
                'raw_access',
            )
            ->orderBy('properties.name')
            ->get()
            ->each(fn (Property $p) => $p->access = PropertyAccess::from((string) $p->raw_access));
    }
}
