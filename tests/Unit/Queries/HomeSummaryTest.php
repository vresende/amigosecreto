<?php

declare(strict_types=1);

use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\User;
use App\Queries\HomeSummary;
use Illuminate\Support\Facades\DB;

it('summarizes the groups of a user', function (): void {
    $user = User::factory()->create();

    $owned = Group::factory()->for($user, 'owner')->ownerParticipates(1)->create(['event_date' => now()->addDays(10)->toDateString()]);
    $drawn = Group::factory()->drawn()->create(['event_date' => now()->addDays(3)->toDateString()]);
    participantOf($drawn, $user);
    $cancelled = Group::factory()->cancelled()->create(['event_date' => now()->addDay()->toDateString()]);
    participantOf($cancelled, $user);
    $past = Group::factory()->for($user, 'owner')->create(['event_date' => now()->subDay()->toDateString()]);
    Group::factory()->create();

    $summary = resolve(HomeSummary::class)->handle($user);

    expect($summary->groups->pluck('id')->all())->toBe([$past->id, $owned->id, $drawn->id, $cancelled->id])
        ->and($summary->ownedGroupsCount)->toBe(2)
        ->and($summary->participatingGroupsCount)->toBe(3)
        ->and($summary->nextEvent?->is($drawn))->toBeTrue()
        ->and($summary->drawnGroupsToSee->pluck('id')->all())->toBe([$drawn->id])
        ->and($summary->incompleteWishlists->pluck('id')->all())->toBe([$owned->id]);
});

it('filters by status and handles users without groups', function (): void {
    $user = User::factory()->create();
    Group::factory()->for($user, 'owner')->create();
    $drawn = Group::factory()->for($user, 'owner')->drawn()->create();

    expect(resolve(HomeSummary::class)->handle($user, GroupStatus::Drawn)->groups->pluck('id')->all())->toBe([$drawn->id]);

    $empty = resolve(HomeSummary::class)->handle(User::factory()->create());
    expect($empty->groups)->toBeEmpty()
        ->and($empty->nextEvent)->toBeNull();
});

it('runs a constant number of queries regardless of the number of groups', function (int $groups): void {
    $user = User::factory()->create();
    foreach (range(1, $groups) as $i) {
        Group::factory()->for($user, 'owner')->ownerParticipates(2)->withParticipants(3)->create();
    }

    DB::enableQueryLog();
    resolve(HomeSummary::class)->handle($user);

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(4);
})->with([1, 5]);
