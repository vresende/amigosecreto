<?php

declare(strict_types=1);

namespace App\Actions\Draw;

use App\Data\DrawReadiness;
use App\Models\Group;
use App\Models\Participant;

final readonly class CheckDrawReadiness
{
    public function handle(Group $group): DrawReadiness
    {
        $participants = $group->participants()
            ->with('user')
            ->withCount('wishlistItems')
            ->orderBy('id')
            ->get();

        return new DrawReadiness(
            participantsCount: $participants->count(),
            minParticipants: Group::MIN_PARTICIPANTS,
            incompleteWishlists: array_values($participants
                ->reject(fn (Participant $participant): bool => $participant->hasCompleteWishlist())
                ->map(fn (Participant $participant): string => $participant->user->name)
                ->all()),
            unverifiedEmails: array_values($participants
                ->reject(fn (Participant $participant): bool => $participant->user->hasVerifiedEmail())
                ->map(fn (Participant $participant): string => $participant->user->name)
                ->all()),
            pendingInvitationsCount: $group->invitations()->pending()->count(),
        );
    }
}
