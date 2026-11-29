<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Password;

final readonly class SendPasswordResetLink
{
    /**
     * Always behaves the same, whether the e-mail exists or not, so accounts are not revealed.
     */
    public function handle(string $email): void
    {
        Password::sendResetLink(['email' => User::normalizeEmail($email)]);
    }
}
