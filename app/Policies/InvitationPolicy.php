<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

final class InvitationPolicy
{
    public function resend(User $user, Invitation $invitation): bool
    {
        return $invitation->group->isOwnedBy($user)
            && $invitation->isPending()
            && $invitation->group->isOpen();
    }

    public function revoke(User $user, Invitation $invitation): bool
    {
        return $this->resend($user, $invitation);
    }
}
