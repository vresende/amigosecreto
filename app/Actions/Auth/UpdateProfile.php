<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;

final readonly class UpdateProfile
{
    public function handle(User $user, string $name, string $email): User
    {
        $emailChanged = User::normalizeEmail($email) !== $user->email;

        $user->fill(['name' => trim($name), 'email' => $email]);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return $user;
    }
}
