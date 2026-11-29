<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Enums\InvitationStatus;
use App\Exceptions\Domain\InvitationException;
use App\Models\Invitation;

final readonly class RevokeInvitation
{
    public function handle(Invitation $invitation): void
    {
        if (! $invitation->isPending()) {
            throw InvitationException::notPending();
        }

        $invitation->update([
            'status' => InvitationStatus::Revoked,
            'revoked_at' => now(),
        ]);
    }
}
