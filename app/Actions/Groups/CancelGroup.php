<?php

declare(strict_types=1);

namespace App\Actions\Groups;

use App\Enums\GroupStatus;
use App\Enums\InvitationStatus;
use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

final readonly class CancelGroup
{
    public function handle(Group $group): void
    {
        if (! $group->status->canTransitionTo(GroupStatus::Cancelled)) {
            throw GroupException::invalidTransition();
        }

        DB::transaction(function () use ($group): void {
            $group->update([
                'status' => GroupStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $group->invitations()->pending()->update([
                'status' => InvitationStatus::Revoked->value,
                'revoked_at' => now(),
            ]);
        });
    }
}
