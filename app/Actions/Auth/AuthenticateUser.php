<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final readonly class AuthenticateUser
{
    public const int MAX_ATTEMPTS = 5;

    /**
     * Authenticates the user, applying RN03 (5 attempts per minute per e-mail + IP).
     *
     * @throws ValidationException
     */
    public function handle(string $email, string $password, bool $remember, string $throttleKey): User
    {
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('Muitas tentativas. Tente novamente em :seconds segundos.', ['seconds' => $seconds]),
            ]);
        }

        if (! Auth::attempt(['email' => User::normalizeEmail($email), 'password' => $password], $remember)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => __('E-mail ou senha incorretos.'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
