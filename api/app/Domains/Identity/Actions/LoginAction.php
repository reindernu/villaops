<?php

declare(strict_types=1);

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\DataTransferObjects\LoginData;
use App\Domains\Identity\Models\User;
use App\Domains\Shared\Actions\BaseAction;
use Illuminate\Support\Facades\Hash;

class LoginAction extends BaseAction
{
    /** @return array{token: string, user: User}|null */
    public function handle(LoginData $data): ?array
    {
        $user = User::where('email', $data->email)->with('account')->first();

        if ($user === null || ! Hash::check($data->password, $user->password) || ! $user->active) {
            return null;
        }

        return $this->transact(function () use ($data, $user) {
            $token = $user->createToken($data->device_name, ['*'], now()->addDays(90));

            return ['token' => $token->plainTextToken, 'user' => $user];
        });
    }
}
