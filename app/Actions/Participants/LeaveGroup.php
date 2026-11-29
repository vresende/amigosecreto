<?php

declare(strict_types=1);

namespace App\Actions\Participants;

use App\Exceptions\Domain\GroupException;
use App\Models\Participant;

final readonly class LeaveGroup
{
    public function handle(Participant $participant): void
    {
        if ($participant->group->owner_id === $participant->user_id) {
            throw GroupException::ownerCannotLeave();
        }

        if (! $participant->group->isOpen()) {
            throw GroupException::notOpen();
        }

        $participant->delete();
    }
}
