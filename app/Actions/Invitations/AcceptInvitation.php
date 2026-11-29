<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Actions\Participants\AddParticipant;
use App\Enums\InvitationStatus;
use App\Exceptions\Domain\InvitationException;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class AcceptInvitation
{
    public function __construct(private AddParticipant $addParticipant) {}

    public function handle(Invitation $invitation, User $user): Participant
    {
        if (! $invitation->isPending() || ! $invitation->group->isOpen()) {
            throw InvitationException::invalid();
        }

        if ($user->email !== $invitation->email) {
            throw InvitationException::emailMismatch($invitation->email);
        }

        return DB::transaction(function () use ($invitation, $user): Participant {
            $participant = $this->addParticipant->handle($invitation->group, $user);

            $invitation->update([
                'status' => InvitationStatus::Accepted,
                'accepted_by_id' => $user->id,
                'accepted_at' => now(),
            ]);

            return $participant;
        });
    }
}
