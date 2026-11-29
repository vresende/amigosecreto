<?php

declare(strict_types=1);

use App\Actions\Draw\CheckDrawReadiness;
use App\Actions\Draw\DrawGroup;
use App\Actions\Draw\ResendAssignmentNotification;
use App\Actions\Draw\SendAssignmentNotifications;
use App\Enums\GroupStatus;
use App\Enums\InvitationStatus;
use App\Enums\NotificationStatus;
use App\Exceptions\Domain\DrawException;
use App\Jobs\SendAssignmentEmail;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

describe('CheckDrawReadiness', function (): void {
    it('reports a ready group', function (): void {
        $readiness = resolve(CheckDrawReadiness::class)->handle(createReadyGroup(4));

        expect($readiness->isReady())->toBeTrue()
            ->and($readiness->participantsCount)->toBe(4)
            ->and($readiness->pendingInvitationsCount)->toBe(0);
    });

    it('RN26/RN27/RN27a: reports every blocker with names', function (): void {
        $group = Group::factory()->create();
        participantOf($group, User::factory()->create(['name' => 'Caio']), 1, ready: false);
        participantOf($group, User::factory()->unverified()->create(['name' => 'Edu']), 3);
        Invitation::factory()->for($group)->count(2)->create();

        $readiness = resolve(CheckDrawReadiness::class)->handle($group);

        expect($readiness->hasEnoughParticipants())->toBeFalse()
            ->and($readiness->notReady)->toBe(['Caio'])
            ->and($readiness->unverifiedEmails)->toBe(['Edu'])
            ->and($readiness->pendingInvitationsCount)->toBe(2);
    });
});

describe('DrawGroup', function (): void {
    beforeEach(function (): void {
        Queue::fake();
    });

    it('RN29/RN34: draws atomically, revokes pending invitations and queues one e-mail per participant', function (): void {
        $group = createReadyGroup(5);
        $pending = Invitation::factory()->for($group)->create();

        resolve(DrawGroup::class)->handle($group, $group->owner);

        $assignments = Assignment::query()->where('group_id', $group->id)->get();
        $participantIds = $group->participants()->pluck('id')->sort()->values()->all();

        expect($group->status)->toBe(GroupStatus::Drawn)
            ->and($group->drawn_at)->not->toBeNull()
            ->and($pending->fresh()->status)->toBe(InvitationStatus::Revoked)
            ->and($assignments)->toHaveCount(5)
            ->and($assignments->pluck('giver_participant_id')->sort()->values()->all())->toBe($participantIds)
            ->and($assignments->map(fn (Assignment $a): int => $a->receiverId())->sort()->values()->all())->toBe($participantIds)
            ->and($assignments->every(fn (Assignment $a): bool => $a->receiverId() !== $a->giver_participant_id))->toBeTrue()
            ->and($assignments->every(fn (Assignment $a): bool => $a->notification_status === NotificationStatus::Pending))->toBeTrue();

        Queue::assertPushed(SendAssignmentEmail::class, 5);
    });

    it('RN25/RN26/RN27: refuses invalid draws without touching anything', function (Closure $setup, string $message): void {
        [$group, $actor] = $setup();

        expect(fn () => resolve(DrawGroup::class)->handle($group, $actor))->toThrow(DrawException::class, $message);

        expect(Assignment::query()->count())->toBe(0);
        Queue::assertNothingPushed();
    })->with([
        'not owner' => [function (): array {
            $group = createReadyGroup(3);

            return [$group, $group->participants->last()->user];
        }, 'Somente o organizador'],
        'already drawn' => [function (): array {
            $group = Group::factory()->drawn()->create();

            return [$group, $group->owner];
        }, 'já foi sorteado'],
        'cancelled' => [function (): array {
            $group = Group::factory()->cancelled()->create();

            return [$group, $group->owner];
        }, 'não está aberto'],
        'not enough participants' => [function (): array {
            $group = createReadyGroup(2);

            return [$group, $group->owner];
        }, 'pelo menos 3 participantes'],
        'participant not ready' => [function (): array {
            $group = createReadyGroup(3);
            participantOf($group, User::factory()->create(['name' => 'Caio']), 2, ready: false);

            return [$group, $group->owner];
        }, 'Caio'],
    ]);

    it('RN30: a second draw fails and keeps the pairs', function (): void {
        $group = createReadyGroup(3);
        resolve(DrawGroup::class)->handle($group, $group->owner);
        $before = Assignment::query()->get()->map(fn (Assignment $a): array => [$a->giver_participant_id, $a->receiverId()])->all();

        expect(fn () => resolve(DrawGroup::class)->handle($group->fresh(), $group->owner))->toThrow(DrawException::class, 'já foi sorteado');

        expect(Assignment::query()->get()->map(fn (Assignment $a): array => [$a->giver_participant_id, $a->receiverId()])->all())->toBe($before);
    });

    it('RN34: nothing is persisted when the transaction fails', function (): void {
        $group = createReadyGroup(3);
        Assignment::creating(function (): never {
            throw new RuntimeException('boom');
        });

        expect(fn () => resolve(DrawGroup::class)->handle($group, $group->owner))->toThrow(RuntimeException::class, 'boom');

        expect($group->fresh()->status)->toBe(GroupStatus::Open)
            ->and(Assignment::query()->count())->toBe(0);
        Queue::assertNothingPushed();
    });

    it('RN31: never logs the pairs', function (): void {
        Log::spy();
        $group = createReadyGroup(3);

        resolve(DrawGroup::class)->handle($group, $group->owner);

        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('debug');
    });
});

describe('Notifications', function (): void {
    beforeEach(function (): void {
        Queue::fake();
    });

    it('queues e-mails only for pending and failed assignments', function (): void {
        $group = Group::factory()->drawn()->create();
        foreach ([NotificationStatus::Pending, NotificationStatus::Failed, NotificationStatus::Sent] as $status) {
            Assignment::factory()->for($group)->create(['notification_status' => $status]);
        }

        resolve(SendAssignmentNotifications::class)->handle($group);

        Queue::assertPushed(SendAssignmentEmail::class, 2);
    });

    it('RN33: lets the owner resend respecting the interval', function (): void {
        $group = Group::factory()->drawn()->create();
        $assignment = Assignment::factory()->for($group)->create(['notification_status' => NotificationStatus::Failed]);

        resolve(ResendAssignmentNotification::class)->handle($assignment, $group->owner);

        expect($assignment->fresh()->notification_status)->toBe(NotificationStatus::Pending)
            ->and($assignment->fresh()->last_requested_at)->not->toBeNull();
        Queue::assertPushed(SendAssignmentEmail::class, fn (SendAssignmentEmail $job): bool => $job->assignment->is($assignment));

        expect(fn () => resolve(ResendAssignmentNotification::class)->handle($assignment->fresh(), $group->owner))
            ->toThrow(DrawException::class, 'Aguarde 10 min');
    });

    it('RN33: only the owner of a drawn group can resend', function (Closure $setup, string $message): void {
        [$assignment, $actor] = $setup();

        expect(fn () => resolve(ResendAssignmentNotification::class)->handle($assignment, $actor))->toThrow(DrawException::class, $message);
    })->with([
        'not owner' => [fn (): array => [Assignment::factory()->create(), User::factory()->create()], 'Somente o organizador'],
        'not drawn' => [function (): array {
            $group = Group::factory()->create();

            return [Assignment::factory()->for($group)->create(), $group->owner];
        }, 'ainda não foi sorteado'],
    ]);
});
