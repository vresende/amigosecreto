<?php

declare(strict_types=1);

use App\Actions\Participants\AddParticipant;
use App\Actions\Participants\LeaveGroup;
use App\Actions\Participants\RemoveParticipant;
use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use App\Models\WishlistItem;

it('RN18: adds a participant only once', function (): void {
    $group = Group::factory()->create();
    $user = User::factory()->create();

    $first = resolve(AddParticipant::class)->handle($group, $user);
    $second = resolve(AddParticipant::class)->handle($group, $user);

    expect($first->is($second))->toBeTrue()
        ->and($group->participants()->count())->toBe(1);
});

it('cannot add participants to a closed group', function (): void {
    resolve(AddParticipant::class)->handle(Group::factory()->drawn()->create(), User::factory()->create());
})->throws(GroupException::class, 'não está mais aberto');

it('RN19: removes a participant and their wishlist', function (): void {
    $group = createReadyGroup(3);
    $participant = $group->participants->last();

    resolve(RemoveParticipant::class)->handle($participant);

    expect(Participant::query()->find($participant->id))->toBeNull()
        ->and(WishlistItem::query()->where('participant_id', $participant->id)->count())->toBe(0);
});

it('RN19: never removes the owner', function (): void {
    $group = createReadyGroup(3);

    resolve(RemoveParticipant::class)->handle($group->participantFor($group->owner));
})->throws(GroupException::class, 'O organizador não pode ser removido.');

it('RN19: only removes while open', function (): void {
    $participant = Participant::factory()->for(Group::factory()->drawn())->create();

    resolve(RemoveParticipant::class)->handle($participant);
})->throws(GroupException::class);

it('RN20: lets a participant leave', function (): void {
    $group = createReadyGroup(3);
    $participant = $group->participants->last();

    resolve(LeaveGroup::class)->handle($participant);

    expect(Participant::query()->find($participant->id))->toBeNull();
});

it('RN20: the owner cannot leave', function (): void {
    $group = createReadyGroup(3);

    resolve(LeaveGroup::class)->handle($group->participantFor($group->owner));
})->throws(GroupException::class, 'O organizador não pode sair');

it('RN20: cannot leave a drawn group', function (): void {
    resolve(LeaveGroup::class)->handle(Participant::factory()->for(Group::factory()->drawn())->create());
})->throws(GroupException::class, 'não está mais aberto');
