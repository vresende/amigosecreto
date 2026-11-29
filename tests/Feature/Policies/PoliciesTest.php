<?php

declare(strict_types=1);

use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;

/**
 * Role × status × ability matrix (specs/01-arquitetura.md §6).
 */
function actorFor(Group $group, string $role): User
{
    return match ($role) {
        'owner' => $group->owner,
        'participant' => $group->participants()->where('user_id', '!=', $group->owner_id)->firstOrFail()->user,
        default => User::factory()->create(),
    };
}

$expectations = [
    //                       owner: open drawn cancelled | participant: open drawn cancelled | stranger
    'view' => [[true, true, true], [true, true, true], false],
    'update' => [[true, false, false], [false, false, false], false],
    'cancel' => [[true, false, false], [false, false, false], false],
    'invite' => [[true, false, false], [false, false, false], false],
    'manageShareLink' => [[true, false, false], [false, false, false], false],
    'draw' => [[true, false, false], [false, false, false], false],
    'manageWishlist' => [[true, true, false], [true, true, false], false],
    'viewOwnAssignment' => [[false, true, false], [false, true, false], false],
    'resendAssignment' => [[false, true, false], [false, false, false], false],
];

$statuses = [GroupStatus::Open, GroupStatus::Drawn, GroupStatus::Cancelled];
$dataset = [];

foreach ($expectations as $ability => [$owner, $participant, $stranger]) {
    foreach ($statuses as $index => $status) {
        $dataset["{$ability} owner {$status->value}"] = [$ability, 'owner', $status, $owner[$index]];
        $dataset["{$ability} participant {$status->value}"] = [$ability, 'participant', $status, $participant[$index]];
        $dataset["{$ability} stranger {$status->value}"] = [$ability, 'stranger', $status, $stranger];
    }
}

it('authorizes group abilities', function (string $ability, string $role, GroupStatus $status, bool $allowed): void {
    $group = createReadyGroup(3);
    $group->update(['status' => $status]);

    expect(actorFor($group, $role)->can($ability, $group))->toBe($allowed);
})->with($dataset);

it('lets a non participating owner view but not see an assignment', function (): void {
    $group = Group::factory()->drawn()->create();

    expect($group->owner->can('view', $group))->toBeTrue()
        ->and($group->owner->can('viewOwnAssignment', $group))->toBeFalse();
});

it('authorizes participant abilities', function (): void {
    $group = createReadyGroup(3);
    $ownerParticipant = $group->participantFor($group->owner);
    $member = $group->participants()->where('user_id', '!=', $group->owner_id)->firstOrFail();
    $unverified = Participant::factory()->for($group)->for(User::factory()->unverified())->create();

    expect($group->owner->can('remove', $member))->toBeTrue()
        ->and($group->owner->can('remove', $ownerParticipant))->toBeFalse()
        ->and($member->user->can('remove', $member))->toBeFalse()
        ->and($member->user->can('leave', $member))->toBeTrue()
        ->and($group->owner->can('leave', $ownerParticipant))->toBeFalse()
        ->and($group->owner->can('resendVerification', $unverified))->toBeTrue()
        ->and($group->owner->can('resendVerification', $member))->toBeFalse()
        ->and($member->user->can('resendVerification', $unverified))->toBeFalse();

    $group->update(['status' => GroupStatus::Drawn]);

    expect($group->owner->can('remove', $member->fresh()))->toBeFalse()
        ->and($member->user->can('leave', $member->fresh()))->toBeFalse()
        ->and($group->owner->can('resendVerification', $unverified->fresh()))->toBeFalse();
});

it('authorizes invitation abilities', function (): void {
    $group = createReadyGroup(3);
    $pending = Invitation::factory()->for($group)->create();
    $accepted = Invitation::factory()->for($group)->accepted()->create();
    $member = $group->participants()->where('user_id', '!=', $group->owner_id)->firstOrFail()->user;

    expect($group->owner->can('resend', $pending))->toBeTrue()
        ->and($group->owner->can('revoke', $pending))->toBeTrue()
        ->and($group->owner->can('resend', $accepted))->toBeFalse()
        ->and($member->can('revoke', $pending))->toBeFalse();

    $group->update(['status' => GroupStatus::Cancelled]);
    expect($group->owner->can('resend', $pending->fresh()))->toBeFalse();
});
