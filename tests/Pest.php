<?php

declare(strict_types=1);

use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Unit', 'Feature', 'Browser');

pest()->beforeEach(function (): void {
    $this->withoutVite();
})->in('Unit', 'Feature');

/**
 * Creates an open group whose owner participates, with $participants people in total,
 * all of them ready (RN41) with a 3-item wishlist and verified e-mail.
 */
function createReadyGroup(int $participants = 3, ?User $owner = null): Group
{
    $owner ??= User::factory()->create(['name' => 'Ana Organizadora']);

    $group = Group::factory()->for($owner, 'owner')->ownerParticipates(3)->create();

    Participant::factory()->count($participants - 1)->for($group)->withWishlist(3)->create();

    return $group->refresh();
}

function participantOf(Group $group, ?User $user = null, int $wishlistItems = 3, bool $ready = true): Participant
{
    return Participant::factory()
        ->for($group)
        ->for($user ?? User::factory()->create())
        ->withWishlist($wishlistItems, $ready)
        ->create();
}
