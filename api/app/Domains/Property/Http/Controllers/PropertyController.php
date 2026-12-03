<?php

declare(strict_types=1);

namespace App\Domains\Property\Http\Controllers;

use App\Domains\Identity\Models\User;
use App\Domains\Property\Http\Resources\V1\PropertyResource;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Queries\PropertiesQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class PropertyController extends Controller
{
    public function __construct(
        private readonly PropertiesQuery $propertiesQuery,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Property::class);

        /** @var User $user */
        $user = $request->user();

        return PropertyResource::collection($this->propertiesQuery->get($user));
    }
}
