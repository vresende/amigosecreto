<?php

declare(strict_types=1);

namespace App\Queries;

use App\Data\HomeSummaryData;
use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

final readonly class HomeSummary
{
    public function handle(User $user, ?GroupStatus $status = null): HomeSummaryData
    {
        $groups = $this->groups($user, $status);

        $myParticipation = static fn (Group $group): ?Participant => $group->participants
            ->first(fn (Participant $participant): bool => $participant->user_id === $user->id);

        return new HomeSummaryData(
            ownedGroupsCount: $groups->filter(fn (Group $group): bool => $group->isOwnedBy($user))->count(),
            participatingGroupsCount: $groups->filter(fn (Group $group): bool => $myParticipation($group) instanceof Participant)->count(),
            nextEvent: $groups
                ->reject(fn (Group $group): bool => $group->isCancelled())
                ->filter(fn (Group $group): bool => $group->event_date->greaterThanOrEqualTo(CarbonImmutable::today()))
                ->sortBy(fn (Group $group): string => $group->event_date->toDateString())
                ->first(),
            drawnGroupsToSee: $groups
                ->filter(fn (Group $group): bool => $group->isDrawn() && $myParticipation($group) instanceof Participant)
                ->values(),
            incompleteWishlists: $groups
                ->filter(fn (Group $group): bool => $group->isOpen() && $myParticipation($group)?->hasCompleteWishlist() === false)
                ->values(),
            groups: $groups,
        );
    }

    /**
     * @return Collection<int, Group>
     */
    private function groups(User $user, ?GroupStatus $status): Collection
    {
        return Group::query()
            ->visibleTo($user)
            ->when($status, fn (Builder $query, GroupStatus $status) => $query->where('status', $status->value))
            ->with(['participants' => fn (HasMany $query): HasMany => $query->withCount('wishlistItems')->with('user')])
            ->orderByRaw("case status when 'open' then 0 when 'drawn' then 1 else 2 end")
            ->orderBy('event_date')
            ->get();
    }
}
