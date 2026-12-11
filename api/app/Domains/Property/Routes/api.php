<?php

declare(strict_types=1);

use App\Domains\Property\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'resolve.account'])->group(function () {
    Route::get('/properties', [PropertyController::class, 'index']);
});
