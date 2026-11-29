<?php

declare(strict_types=1);

namespace App\Actions\Draw;

use App\Enums\GroupStatus;
use App\Enums\InvitationStatus;
use App\Enums\NotificationStatus;
use App\Exceptions\Domain\DrawException;
use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class DrawGroup
{
    public function __construct(
        private CheckDrawReadiness $checkReadiness,
        private GenerateAssignments $generateAssignments,
        private SendAssignmentNotifications $sendNotifications,
    ) {}

    /**
     * Draws the group exactly once, atomically (RN25–RN30, RN34).
     * Never logs nor returns the pairs (RN31).
     */
    public function handle(Group $group, User $actor): void
    {
        $drawn = DB::transaction(function () use ($group, $actor): Group {
            $locked = Group::query()->lockForUpdate()->findOrFail($group->id);

            if (! $locked->isOwnedBy($actor)) {
                throw DrawException::notOwner();
            }

            if ($locked->isDrawn()) {
                throw DrawException::alreadyDrawn();
            }

            if (! $locked->isOpen()) {
                throw DrawException::groupNotOpen();
            }

            $readiness = $this->checkReadiness->handle($locked);

            if (! $readiness->isReady()) {
                throw DrawException::notReady($readiness->blockingReasons());
            }

            $locked->invitations()->pending()->update([
                'status' => InvitationStatus::Revoked->value,
                'revoked_at' => now(),
            ]);

            $participantIds = array_values($locked->participants()->orderBy('id')->get()
                ->map(fn (Participant $participant): int => $participant->id)
                ->all());

            foreach ($this->generateAssignments->handle($participantIds) as $giver => $receiver) {
                $locked->assignments()->create([
                    'giver_participant_id' => $giver,
                    'receiver_participant_id' => (string) $receiver,
                    'notification_status' => NotificationStatus::Pending,
                ]);
            }

            $locked->update([
                'status' => GroupStatus::Drawn,
                'drawn_at' => now(),
            ]);

            return $locked;
        });

        $group->refresh();

        $this->sendNotifications->handle($drawn);
    }
}
