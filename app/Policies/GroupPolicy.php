<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

final class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $group->isOwnedBy($user) || $group->hasParticipant($user);
    }

    public function update(User $user, Group $group): bool
    {
        return $group->isOwnedBy($user) && $group->isOpen();
    }

    public function cancel(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }

    public function invite(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }

    public function manageShareLink(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }

    public function draw(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }

    public function manageWishlist(User $user, Group $group): bool
    {
        return ! $group->isCancelled() && $group->hasParticipant($user);
    }

    public function viewOwnAssignment(User $user, Group $group): bool
    {
        return $group->isDrawn() && $group->hasParticipant($user);
    }

    public function resendAssignment(User $user, Group $group): bool
    {
        return $group->isOwnedBy($user) && $group->isDrawn();
    }
}
