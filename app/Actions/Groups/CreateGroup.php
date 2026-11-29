<?php

declare(strict_types=1);

namespace App\Actions\Groups;

use App\Actions\Invitations\InviteParticipants;
use App\Actions\Participants\AddParticipant;
use App\Actions\ShareLink\GenerateShareLink;
use App\Data\GroupData;
use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateGroup
{
    public function __construct(
        private ValidateGroupData $validate,
        private GenerateShareLink $generateShareLink,
        private AddParticipant $addParticipant,
        private InviteParticipants $inviteParticipants,
    ) {}

    /**
     * @param  list<string>  $inviteEmails
     */
    public function handle(User $owner, GroupData $data, array $inviteEmails = []): Group
    {
        $this->validate->handle($data);

        return DB::transaction(function () use ($owner, $data, $inviteEmails): Group {
            $group = Group::query()->create([
                'owner_id' => $owner->id,
                'title' => trim($data->title),
                'description' => $data->description,
                'event_date' => $data->eventDate->toDateString(),
                'min_value_cents' => $data->minValueCents,
                'max_value_cents' => $data->maxValueCents,
                'status' => GroupStatus::Open,
            ]);

            $this->generateShareLink->handle($group);

            if ($data->ownerParticipates) {
                $this->addParticipant->handle($group, $owner);
            }

            if ($inviteEmails !== []) {
                $this->inviteParticipants->handle($group, $owner, $inviteEmails);
            }

            return $group->refresh();
        });
    }
}
