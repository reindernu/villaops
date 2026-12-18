<?php

declare(strict_types=1);

use App\Domains\Booking\Http\Controllers\StatementImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'resolve.account'])->group(function () {
    Route::post(
        '/properties/{property}/statement-imports/preview',
        [StatementImportController::class, 'preview'],
    );

    Route::post(
        '/properties/{property}/statement-imports',
        [StatementImportController::class, 'confirm'],
    );
});
