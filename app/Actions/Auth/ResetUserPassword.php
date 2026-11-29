<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class ResetUserPassword
{
    /**
     * @throws ValidationException
     */
    public function handle(string $token, string $email, string $password): void
    {
        $status = Password::reset(
            ['email' => User::normalizeEmail($email), 'password' => $password, 'token' => $token],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __('Este link de redefinição é inválido ou expirou.'),
            ]);
        }
    }
}
