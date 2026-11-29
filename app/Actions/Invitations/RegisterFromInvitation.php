<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Actions\Auth\RegisterUser;
use App\Data\RegisterUserData;
use App\Exceptions\Domain\InvitationException;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class RegisterFromInvitation
{
    public function __construct(
        private RegisterUser $registerUser,
        private AcceptInvitation $acceptInvitation,
    ) {}

    /**
     * The invitation token proves the e-mail ownership, so the account is created already verified (RN04).
     */
    public function handle(Invitation $invitation, string $name, string $password): User
    {
        if (! $invitation->isPending() || ! $invitation->group->isOpen()) {
            throw InvitationException::invalid();
        }

        if (User::query()->where('email', $invitation->email)->exists()) {
            throw InvitationException::accountExists();
        }

        return DB::transaction(function () use ($invitation, $name, $password): User {
            $user = $this->registerUser->handle(
                new RegisterUserData($name, $invitation->email, $password),
                markEmailAsVerified: true,
            );

            $this->acceptInvitation->handle($invitation, $user);

            return $user;
        });
    }
}
