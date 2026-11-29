<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Exceptions\Domain\InvitationException;
use App\Models\Invitation;
use Carbon\CarbonImmutable;

final readonly class ResendInvitation
{
    public function __construct(private SendInvitation $sendInvitation) {}

    public function handle(Invitation $invitation): void
    {
        if (! $invitation->isPending()) {
            throw InvitationException::notPending();
        }

        if (! $invitation->group->isOpen()) {
            throw InvitationException::groupNotOpen();
        }

        if (! $invitation->canBeResent()) {
            $minutes = (int) ceil(CarbonImmutable::now()->diffInSeconds($invitation->resendAvailableAt()) / 60);

            throw InvitationException::resendTooSoon(max(1, $minutes));
        }

        $this->sendInvitation->handle($invitation);
    }
}
