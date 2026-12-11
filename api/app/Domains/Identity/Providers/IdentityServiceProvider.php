<?php

declare(strict_types=1);

namespace App\Domains\Identity\Providers;

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Http\Middleware\ResolveAccount;
use App\Domains\Identity\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Relation::morphMap([
            'user' => User::class,
        ]);

        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->hasRole(Role::Superuser->value)) {
                return true;
            }

            return null;
        });

        $this->app->make(Router::class)
            ->aliasMiddleware('resolve.account', ResolveAccount::class);

        Route::middleware('api')
            ->prefix('api/v1')
            ->group(__DIR__.'/../Routes/api.php');
    }
}
