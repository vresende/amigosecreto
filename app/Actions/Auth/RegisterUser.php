<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Data\RegisterUserData;
use App\Models\User;
use Illuminate\Auth\Events\Registered;

final readonly class RegisterUser
{
    public function handle(RegisterUserData $data, bool $markEmailAsVerified = false): User
    {
        $user = User::query()->create([
            'name' => trim($data->name),
            'email' => $data->email,
            'password' => $data->password,
            'email_verified_at' => $markEmailAsVerified ? now() : null,
        ]);

        if (! $markEmailAsVerified) {
            event(new Registered($user));
        }

        return $user;
    }
}
