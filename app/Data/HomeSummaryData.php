<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;

final readonly class HomeSummaryData
{
    /**
     * @param  Collection<int, Group>  $groups
     * @param  Collection<int, Group>  $drawnGroupsToSee
     * @param  Collection<int, Group>  $incompleteWishlists
     */
    public function __construct(
        public int $ownedGroupsCount,
        public int $participatingGroupsCount,
        public ?Group $nextEvent,
        public Collection $drawnGroupsToSee,
        public Collection $incompleteWishlists,
        public Collection $groups,
    ) {}
}
