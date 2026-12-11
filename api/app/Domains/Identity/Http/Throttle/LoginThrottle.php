<?php

declare(strict_types=1);

namespace App\Domains\Identity\Http\Throttle;

use App\Domains\Shared\Support\ProblemDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginThrottle
{
    public function check(Request $request): ?JsonResponse
    {
        $email = Str::lower(trim((string) ($request->input('email') ?? '')));
        $ip = (string) $request->ip();

        foreach ($this->keys($email, $ip) as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return ProblemDetails::response(
                    429,
                    'Too Many Requests',
                    'Too many login attempts.',
                    [],
                    ['Retry-After' => (string) RateLimiter::availableIn($key)],
                );
            }
        }

        RateLimiter::hit("login.e_i:{$email}|{$ip}", 60);
        RateLimiter::hit("login.e:{$email}", 3600);
        RateLimiter::hit("login.i:{$ip}", 60);

        return null;
    }

    /** @return array<array{string, int}> */
    private function keys(string $email, string $ip): array
    {
        return [
            ["login.e_i:{$email}|{$ip}", 5],
            ["login.e:{$email}", 20],
            ["login.i:{$ip}", 20],
        ];
    }
}
