<?php

declare(strict_types=1);

namespace App\Actions\Groups;

use App\Actions\Participants\AddParticipant;
use App\Data\GroupData;
use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;

final readonly class UpdateGroup
{
    public function __construct(
        private ValidateGroupData $validate,
        private AddParticipant $addParticipant,
    ) {}

    public function handle(Group $group, GroupData $data): Group
    {
        if (! $group->isOpen()) {
            throw GroupException::notEditable();
        }

        $this->validate->handle($data);

        return DB::transaction(function () use ($group, $data): Group {
            $group->update([
                'title' => trim($data->title),
                'description' => $data->description,
                'event_date' => $data->eventDate->toDateString(),
                'min_value_cents' => $data->minValueCents,
                'max_value_cents' => $data->maxValueCents,
            ]);

            $ownerParticipant = $group->participantFor($group->owner);

            if ($data->ownerParticipates && ! $ownerParticipant instanceof Participant) {
                $this->addParticipant->handle($group, $group->owner);
            }

            if (! $data->ownerParticipates && $ownerParticipant instanceof Participant) {
                $ownerParticipant->delete();
            }

            return $group->refresh();
        });
    }
}
