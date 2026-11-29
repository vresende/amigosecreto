<?php

declare(strict_types=1);

use App\Enums\GroupStatus;
use App\Enums\InvitationStatus;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use App\Models\WishlistItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

it('RN01: normalizes user and invitation e-mails', function (): void {
    $user = User::factory()->create(['email' => '  Ana@Email.COM ']);
    $invitation = Invitation::factory()->create(['email' => ' Bia@Email.com']);

    expect($user->email)->toBe('ana@email.com')
        ->and($invitation->email)->toBe('bia@email.com')
        ->and(User::normalizeEmail(' X@Y.Z '))->toBe('x@y.z');
});

it('exposes the first name', function (): void {
    expect(User::factory()->make(['name' => '  Ana Maria Souza'])->firstName())->toBe('Ana');
});

it('uses lowercase ulids as route keys', function (): void {
    $group = Group::factory()->create();

    expect($group->getRouteKeyName())->toBe('ulid')
        ->and($group->ulid)->toHaveLength(26)
        ->and($group->ulid)->toBe(strtolower($group->ulid));
});

it('keeps a ulid that was set explicitly', function (): void {
    $group = Group::factory()->create(['ulid' => '01jabcdefghjkmnpqrstvwxyz0']);

    expect($group->ulid)->toBe('01jabcdefghjkmnpqrstvwxyz0');
});

it('relates users, groups, participants, invitations, items and assignments', function (): void {
    $group = createReadyGroup(3);
    $owner = $group->owner;
    $participant = $group->participants->first();
    $invitation = Invitation::factory()->for($group)->for($owner, 'inviter')->create();
    $assignment = Assignment::factory()->for($group)->create([
        'giver_participant_id' => $participant->id,
        'receiver_participant_id' => (string) $group->participants->last()->id,
    ]);

    expect($owner->ownedGroups)->toHaveCount(1)
        ->and($owner->participations)->toHaveCount(1)
        ->and($group->participants)->toHaveCount(3)
        ->and($group->invitations->first()->is($invitation))->toBeTrue()
        ->and($invitation->group->is($group))->toBeTrue()
        ->and($invitation->inviter->is($owner))->toBeTrue()
        ->and($participant->group->is($group))->toBeTrue()
        ->and($participant->user)->toBeInstanceOf(User::class)
        ->and($participant->wishlistItems->pluck('position')->all())->toBe([1, 2, 3])
        ->and($participant->wishlistItems->first()->participant->is($participant))->toBeTrue()
        ->and($participant->givenAssignment->is($assignment))->toBeTrue()
        ->and($group->assignments)->toHaveCount(1)
        ->and($assignment->group->is($group))->toBeTrue()
        ->and($assignment->giver->is($participant))->toBeTrue();
});

it('answers ownership and membership questions', function (): void {
    $group = createReadyGroup(3);
    $member = $group->participants->last()->user;
    $stranger = User::factory()->create();

    expect($group->isOwnedBy($group->owner))->toBeTrue()
        ->and($group->isOwnedBy($member))->toBeFalse()
        ->and($group->hasParticipant($member))->toBeTrue()
        ->and($group->hasParticipant($stranger))->toBeFalse()
        ->and($group->participantFor($member)?->user_id)->toBe($member->id)
        ->and($group->participantFor($stranger))->toBeNull();
});

it('reports status helpers', function (GroupStatus $status, bool $open, bool $drawn, bool $cancelled): void {
    $group = Group::factory()->make(['status' => $status]);

    expect($group->isOpen())->toBe($open)
        ->and($group->isDrawn())->toBe($drawn)
        ->and($group->isCancelled())->toBe($cancelled);
})->with([
    [GroupStatus::Open, true, false, false],
    [GroupStatus::Drawn, false, true, false],
    [GroupStatus::Cancelled, false, false, true],
]);

it('formats value range and counts days until the event', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00'));

    $group = Group::factory()->make([
        'min_value_cents' => 5000,
        'max_value_cents' => 10000,
        'event_date' => '2026-12-24',
    ]);

    expect($group->valueRange())->toBe('R$ 50,00 a R$ 100,00')
        ->and($group->daysUntilEvent())->toBe(23);

    $group->event_date = CarbonImmutable::parse('2026-11-20');

    expect($group->daysUntilEvent())->toBe(0);
});

it('RN35: exposes the share url only while open and enabled', function (): void {
    $group = Group::factory()->create(['share_token' => 'token-123']);

    expect($group->shareUrl())->toBe(route('groups.join', 'token-123'));

    $group->share_link_enabled = false;
    expect($group->shareUrl())->toBeNull();

    $group->share_link_enabled = true;
    $group->status = GroupStatus::Drawn;
    expect($group->shareUrl())->toBeNull();

    $group->status = GroupStatus::Open;
    $group->share_token = null;
    expect($group->shareUrl())->toBeNull();
});

it('RN35: stores the share token encrypted', function (): void {
    $group = Group::factory()->create(['share_token' => 'plain-share-token']);

    $raw = DB::table('groups')->where('id', $group->id)->value('share_token');

    expect($raw)->not->toContain('plain-share-token')
        ->and($group->fresh()->share_token)->toBe('plain-share-token');
});

it('scopes groups visible to and owned by a user', function (): void {
    $owned = createReadyGroup(3);
    $member = $owned->participants->last()->user;
    $other = Group::factory()->create();

    expect(Group::query()->visibleTo($member)->pluck('id')->all())->toBe([$owned->id])
        ->and(Group::query()->visibleTo($owned->owner)->pluck('id')->all())->toBe([$owned->id])
        ->and(Group::query()->ownedBy($other->owner)->pluck('id')->all())->toBe([$other->id]);
});

it('counts wishlist items with or without the aggregate loaded', function (): void {
    $participant = Participant::factory()->withWishlist(0)->create();

    expect($participant->wishlistCount())->toBe(0)
        ->and($participant->hasWishlist())->toBeFalse();

    $loaded = Participant::query()->withCount('wishlistItems')->find($participant->id);
    WishlistItem::factory()->for($participant)->create(['position' => 1]);

    expect($loaded->wishlistCount())->toBe(0)
        ->and($participant->fresh()->hasWishlist())->toBeTrue();
});

it('RN41: is ready only when marked and with at least one item', function (): void {
    $unmarked = Participant::factory()->withWishlist(2, ready: false)->create();
    $ready = Participant::factory()->withWishlist(1)->create();
    $emptyButMarked = Participant::factory()->create(['ready_at' => now()]);

    expect($unmarked->fresh()->isReady())->toBeFalse()
        ->and($ready->fresh()->isReady())->toBeTrue()
        ->and($emptyButMarked->isReady())->toBeFalse();
});

it('describes wishlist items by label or domain', function (): void {
    $labelled = WishlistItem::factory()->make(['url' => 'https://www.loja.com/x', 'label' => 'Caneca']);
    $plain = WishlistItem::factory()->make(['url' => 'https://www.loja.com/x', 'label' => null]);
    $odd = WishlistItem::factory()->make(['url' => 'not-a-url', 'label' => null]);

    expect($labelled->displayLabel())->toBe('Caneca')
        ->and($plain->displayLabel())->toBe('loja.com')
        ->and($odd->domain())->toBe('not-a-url');
});

it('handles invitation tokens, scopes and resend window', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00'));

    $pending = Invitation::factory()->create(['last_sent_at' => now()->subMinutes(5)]);
    Invitation::factory()->revoked()->create();

    expect(Invitation::hashToken('abc'))->toBe(hash('sha256', 'abc'))
        ->and(Invitation::query()->pending()->pluck('id')->all())->toBe([$pending->id])
        ->and($pending->isPending())->toBeTrue()
        ->and($pending->canBeResent())->toBeFalse()
        ->and($pending->resendAvailableAt()->toDateTimeString())->toBe('2026-12-01 10:05:00');

    $this->travel(5)->minutes();

    expect($pending->canBeResent())->toBeTrue()
        ->and(Invitation::factory()->accepted()->make()->status)->toBe(InvitationStatus::Accepted);
});

it('RN31: stores the receiver encrypted and resolves it inside the group', function (): void {
    $group = createReadyGroup(3);
    [$giver, $receiver] = [$group->participants[0], $group->participants[1]];

    $assignment = Assignment::factory()->for($group)->create([
        'giver_participant_id' => $giver->id,
        'receiver_participant_id' => (string) $receiver->id,
    ]);

    $raw = DB::table('assignments')->where('id', $assignment->id)->value('receiver_participant_id');

    expect($raw)->not->toBe((string) $receiver->id)
        ->and(strlen((string) $raw))->toBeGreaterThan(50)
        ->and($assignment->receiverId())->toBe($receiver->id)
        ->and($assignment->receiver()->is($receiver))->toBeTrue();
});
