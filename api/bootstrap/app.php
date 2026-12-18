<?php

declare(strict_types=1);

use App\Domains\Identity\Http\Middleware\ResolveAccount;
use App\Domains\Shared\Support\ProblemDetails;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api/v1.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ResolveAccount must run before SubstituteBindings so global scopes on Property
        // (which read CurrentAccount) are populated when implicit route model binding fires.
        $middleware->prependToPriorityList(
            SubstituteBindings::class,
            ResolveAccount::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request): ?JsonResponse {
            if (! str_starts_with($request->getPathInfo(), '/api/') && ! $request->expectsJson()) {
                return null;
            }

            return ProblemDetails::fromException($e, $request);
        });
    })->create();
