<?php

declare(strict_types=1);

use App\Actions\Groups\CancelGroup;
use App\Actions\Groups\CreateGroup;
use App\Actions\Groups\UpdateGroup;
use App\Actions\Groups\ValidateGroupData;
use App\Data\GroupData;
use App\Enums\GroupStatus;
use App\Enums\InvitationStatus;
use App\Exceptions\Domain\GroupException;
use App\Exceptions\Domain\InvitationException;
use App\Mail\InvitationMail;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

function groupData(array $overrides = []): GroupData
{
    return new GroupData(...array_merge([
        'title' => 'Natal da Família',
        'description' => null,
        'eventDate' => CarbonImmutable::today()->addMonth(),
        'minValueCents' => 5000,
        'maxValueCents' => 10000,
        'ownerParticipates' => true,
    ], $overrides));
}

describe('ValidateGroupData', function (): void {
    it('accepts today and a valid range', function (): void {
        resolve(ValidateGroupData::class)->handle(groupData(['eventDate' => CarbonImmutable::today(), 'minValueCents' => 0]));
    })->throwsNoExceptions();

    it('RN06: rejects past dates', function (): void {
        resolve(ValidateGroupData::class)->handle(groupData(['eventDate' => CarbonImmutable::yesterday()]));
    })->throws(GroupException::class, 'A data do evento deve ser hoje ou uma data futura.');

    it('RN07: rejects invalid value ranges', function (int $min, int $max): void {
        resolve(ValidateGroupData::class)->handle(groupData(['minValueCents' => $min, 'maxValueCents' => $max]));
    })->with([
        [-1, 100],
        [0, 0],
        [10000, 5000],
        [0, 10_000_001],
    ])->throws(GroupException::class, 'O valor máximo deve ser maior ou igual ao mínimo.');
});

describe('CreateGroup', function (): void {
    it('creates an open group with share link, owner participation and invitations', function (): void {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'ana@email.com']);

        $group = resolve(CreateGroup::class)->handle($owner, groupData(['title' => '  Natal  ', 'description' => 'Na casa da vó']), ['bia@email.com', 'caio@email.com']);

        expect($group->status)->toBe(GroupStatus::Open)
            ->and($group->title)->toBe('Natal')
            ->and($group->description)->toBe('Na casa da vó')
            ->and($group->owner_id)->toBe($owner->id)
            ->and($group->share_token)->toHaveLength(48)
            ->and($group->share_token_hash)->toBe(hash('sha256', (string) $group->share_token))
            ->and($group->hasParticipant($owner))->toBeTrue()
            ->and($group->invitations()->count())->toBe(2);

        Mail::assertQueued(InvitationMail::class, 2);
    });

    it('RN10: lets the owner stay out and skips invitations when none were given', function (): void {
        Mail::fake();
        $owner = User::factory()->create();

        $group = resolve(CreateGroup::class)->handle($owner, groupData(['ownerParticipates' => false]));

        expect($group->participants()->count())->toBe(0)
            ->and($group->invitations()->count())->toBe(0);
        Mail::assertNothingQueued();
    });

    it('rolls back everything when an invitation is invalid', function (): void {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'ana@email.com']);

        expect(fn () => resolve(CreateGroup::class)->handle($owner, groupData(), ['ana@email.com']))
            ->toThrow(InvitationException::class);

        expect(Group::query()->count())->toBe(0);
    });
});

describe('UpdateGroup', function (): void {
    it('updates the data of an open group', function (): void {
        $group = createReadyGroup(3);

        resolve(UpdateGroup::class)->handle($group, groupData(['title' => 'Firma', 'maxValueCents' => 20000]));

        expect($group->fresh()->title)->toBe('Firma')
            ->and($group->fresh()->max_value_cents)->toBe(20000);
    });

    it('RN10: removes and re-adds the owner as participant', function (): void {
        $group = createReadyGroup(3);

        resolve(UpdateGroup::class)->handle($group, groupData(['ownerParticipates' => false]));
        expect($group->hasParticipant($group->owner))->toBeFalse();

        resolve(UpdateGroup::class)->handle($group, groupData(['ownerParticipates' => true]));
        expect($group->hasParticipant($group->owner))->toBeTrue();
    });

    it('RN09: refuses to edit a group that is not open', function (): void {
        resolve(UpdateGroup::class)->handle(Group::factory()->drawn()->create(), groupData());
    })->throws(GroupException::class, 'não pode mais ser editado');
});

describe('CancelGroup', function (): void {
    it('RN11: cancels the group and revokes pending invitations', function (): void {
        $group = createReadyGroup(3);
        $pending = Invitation::factory()->for($group)->create();
        $accepted = Invitation::factory()->for($group)->accepted()->create();

        resolve(CancelGroup::class)->handle($group);

        expect($group->fresh()->status)->toBe(GroupStatus::Cancelled)
            ->and($group->fresh()->cancelled_at)->not->toBeNull()
            ->and($pending->fresh()->status)->toBe(InvitationStatus::Revoked)
            ->and($accepted->fresh()->status)->toBe(InvitationStatus::Accepted);
    });

    it('RN08: cannot cancel a drawn group', function (): void {
        resolve(CancelGroup::class)->handle(Group::factory()->drawn()->create());
    })->throws(GroupException::class);
});
