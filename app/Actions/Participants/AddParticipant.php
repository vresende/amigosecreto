<?php

declare(strict_types=1);

namespace App\Actions\Participants;

use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use App\Models\Participant;
use App\Models\User;

final readonly class AddParticipant
{
    public function handle(Group $group, User $user): Participant
    {
        if (! $group->isOpen()) {
            throw GroupException::notOpen();
        }

        return $group->participants()->firstOrCreate(
            ['user_id' => $user->id],
            ['joined_at' => now()],
        );
    }
}
