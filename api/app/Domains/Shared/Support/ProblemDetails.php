<?php

declare(strict_types=1);

namespace App\Domains\Shared\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class ProblemDetails
{
    /**
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    public static function response(
        int $status,
        string $title,
        string $detail,
        array $extra = [],
        array $headers = [],
    ): JsonResponse {
        return response()->json(
            array_merge(
                ['type' => 'about:blank', 'title' => $title, 'status' => $status, 'detail' => $detail],
                $extra,
            ),
            $status,
            array_merge(['Content-Type' => 'application/problem+json'], $headers),
        );
    }

    public static function fromException(Throwable $e, Request $request): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return static::response(422, 'Unprocessable Content', 'The given data was invalid.', [
                'errors' => $e->errors(),
            ]);
        }

        if ($e instanceof AuthenticationException) {
            return static::response(401, 'Unauthorized', $e->getMessage() ?: 'Authentication required.');
        }

        if ($e instanceof AuthorizationException) {
            return static::response(403, 'Forbidden', 'You are not authorized to perform this action.');
        }

        if ($e instanceof ModelNotFoundException) {
            return static::response(404, 'Not Found', 'The requested resource was not found.');
        }

        if ($e instanceof HttpException) {
            $status = $e->getStatusCode();
            $title = Response::$statusTexts[$status] ?? 'Error';
            $detail = $e->getMessage() ?: $title;

            return static::response($status, $title, $detail, [], $e->getHeaders());
        }

        $detail = config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.';

        return static::response(500, 'Internal Server Error', $detail);
    }
}
