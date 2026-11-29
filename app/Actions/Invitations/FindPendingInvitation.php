<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Models\Invitation;

final readonly class FindPendingInvitation
{
    public function handle(string $token): ?Invitation
    {
        $invitation = Invitation::query()
            ->with('group.owner')
            ->where('token_hash', Invitation::hashToken($token))
            ->pending()
            ->first();

        return $invitation?->group->isOpen() === true ? $invitation : null;
    }
}
