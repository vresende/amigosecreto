<?php

declare(strict_types=1);

namespace App\Actions\ShareLink;

use App\Actions\Participants\AddParticipant;
use App\Enums\InvitationStatus;
use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class JoinGroupViaLink
{
    public function __construct(private AddParticipant $addParticipant) {}

    public function handle(Group $group, User $user): Participant
    {
        if (! $group->isOpen() || ! $group->share_link_enabled) {
            throw GroupException::shareLinkInvalid();
        }

        $existing = $group->participantFor($user);

        if ($existing instanceof Participant) {
            return $existing;
        }

        if ($group->participants()->count() >= Group::MAX_PARTICIPANTS) {
            throw GroupException::participantLimitReached(Group::MAX_PARTICIPANTS);
        }

        return DB::transaction(function () use ($group, $user): Participant {
            $participant = $this->addParticipant->handle($group, $user);

            $group->invitations()->pending()->where('email', $user->email)->update([
                'status' => InvitationStatus::Accepted->value,
                'accepted_by_id' => $user->id,
                'accepted_at' => now(),
            ]);

            return $participant;
        });
    }
}
