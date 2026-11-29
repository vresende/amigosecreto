<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Participant;
use App\Models\User;

final class ParticipantPolicy
{
    public function remove(User $user, Participant $participant): bool
    {
        return $participant->group->isOwnedBy($user)
            && $participant->user_id !== $user->id
            && $participant->group->isOpen();
    }

    public function leave(User $user, Participant $participant): bool
    {
        return $participant->user_id === $user->id
            && ! $participant->group->isOwnedBy($user)
            && $participant->group->isOpen();
    }

    public function resendVerification(User $user, Participant $participant): bool
    {
        return $participant->group->isOwnedBy($user)
            && $participant->group->isOpen()
            && ! $participant->user->hasVerifiedEmail();
    }
}
