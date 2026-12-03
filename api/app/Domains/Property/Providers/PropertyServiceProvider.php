<?php

declare(strict_types=1);

namespace App\Domains\Property\Providers;

use App\Domains\Property\Models\Property;
use App\Domains\Property\Policies\PropertyPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PropertyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Gate::policy(Property::class, PropertyPolicy::class);
    }
}
