<?php

declare(strict_types=1);

namespace App\Domains\Identity\Http\Middleware;

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Shared\Support\CurrentAccount;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null) {
            if (! $user->active) {
                throw new AuthenticationException('User account is inactive.');
            }

            CurrentAccount::set(
                $user->account_id,
                $user->id,
                $user->hasRole(Role::Superuser->value),
            );
        }

        try {
            return $next($request);
        } finally {
            CurrentAccount::reset();
        }
    }
}
