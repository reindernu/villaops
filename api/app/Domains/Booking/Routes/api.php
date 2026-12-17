<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Booking domain routes — added in part 2.
Route::middleware(['auth:sanctum', 'resolve.account'])->group(function () {});
