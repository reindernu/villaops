<?php

declare(strict_types=1);

namespace App\Domains\Property\Http\Controllers;

use App\Domains\Identity\Models\User;
use App\Domains\Property\Http\Resources\V1\PropertyResource;
use App\Domains\Property\Queries\PropertiesQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

class PropertyController extends Controller
{
    public function __construct(
        private readonly PropertiesQuery $propertiesQuery,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return PropertyResource::collection($this->propertiesQuery->get($user));
    }
}
