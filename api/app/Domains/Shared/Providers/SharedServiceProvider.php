<?php

declare(strict_types=1);

namespace App\Domains\Shared\Providers;

use App\Domains\Shared\Http\Middleware\ForceJson;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class SharedServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->app->make(Router::class)
            ->pushMiddlewareToGroup('api', ForceJson::class);
    }
}
