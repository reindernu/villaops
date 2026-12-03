<?php

declare(strict_types=1);

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Http\Resources\V1\UserResource;
use App\Domains\Identity\Models\User;
use App\Domains\Identity\Queries\MeQuery;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MeController extends Controller
{
    public function __construct(
        private readonly MeQuery $meQuery,
    ) {}

    public function show(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new UserResource($this->meQuery->get($user));
    }
}
