<?php

declare(strict_types=1);

use App\Domains\Finance\Http\Controllers\ExpenseCategoryController;
use App\Domains\Finance\Http\Controllers\ExpenseController;
use App\Domains\Finance\Http\Controllers\ExpensePresetController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'resolve.account'])->group(function () {
    Route::get('/expense-categories', [ExpenseCategoryController::class, 'index']);
    Route::get('/expense-presets', [ExpensePresetController::class, 'index']);
    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::patch('/expenses/{expense}', [ExpenseController::class, 'update']);
    Route::post('/expenses/{expense}/confirm', [ExpenseController::class, 'confirm']);
    Route::post('/expenses/{expense}/reject', [ExpenseController::class, 'reject']);
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);
});
