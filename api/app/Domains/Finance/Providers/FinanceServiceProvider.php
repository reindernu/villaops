<?php

declare(strict_types=1);

namespace App\Domains\Finance\Providers;

use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Policies\ExpensePolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Gate::policy(Expense::class, ExpensePolicy::class);

        Relation::morphMap(['expense' => Expense::class], merge: true);

        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/../Routes/api.php');
    }
}
