<?php

declare(strict_types=1);

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\LoginAction;
use App\Domains\Identity\Actions\LogoutAction;
use App\Domains\Identity\DataTransferObjects\LoginData;
use App\Domains\Identity\Http\Resources\V1\LoginResource;
use App\Domains\Identity\Models\User;
use App\Domains\Shared\Support\ProblemDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(
        private readonly LoginAction $loginAction,
        private readonly LogoutAction $logoutAction,
    ) {}

    public function login(Request $request): JsonResponse|LoginResource
    {
        $email = Str::lower(trim((string) ($request->input('email') ?? '')));
        $ip = (string) $request->ip();

        foreach ($this->rateLimitKeys($email, $ip) as [$key, $max]) {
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

        $this->hitRateLimits($email, $ip);

        $data = LoginData::fromRequest($request);

        $result = $this->loginAction->handle($data);

        if ($result === null) {
            return ProblemDetails::response(422, 'Unprocessable Content', 'The given data was invalid.', [
                'errors' => ['email' => ['These credentials do not match our records.']],
            ]);
        }

        return new LoginResource($result);
    }

    public function logout(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $this->logoutAction->handle($user);

        return response()->noContent();
    }

    /** @return array<array{string, int}> */
    private function rateLimitKeys(string $email, string $ip): array
    {
        return [
            ["login.e_i:{$email}|{$ip}", 5],
            ["login.e:{$email}", 20],
            ["login.i:{$ip}", 20],
        ];
    }

    private function hitRateLimits(string $email, string $ip): void
    {
        RateLimiter::hit("login.e_i:{$email}|{$ip}", 60);
        RateLimiter::hit("login.e:{$email}", 3600);
        RateLimiter::hit("login.i:{$ip}", 60);
    }
}
