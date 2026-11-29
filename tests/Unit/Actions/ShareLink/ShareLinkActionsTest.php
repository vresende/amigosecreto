<?php

declare(strict_types=1);

use App\Actions\ShareLink\BuildWhatsAppShareUrl;
use App\Actions\ShareLink\FindGroupByShareToken;
use App\Actions\ShareLink\GenerateShareLink;
use App\Actions\ShareLink\JoinGroupViaLink;
use App\Actions\ShareLink\RegisterViaShareLink;
use App\Actions\ShareLink\ResendVerificationToParticipant;
use App\Actions\ShareLink\ToggleShareLink;
use App\Data\RegisterUserData;
use App\Enums\GroupStatus;
use App\Enums\InvitationStatus;
use App\Exceptions\Domain\GroupException;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('RN35/RN36: generates and rotates the share link', function (): void {
    $group = Group::factory()->create();
    $old = $group->share_token;

    $url = resolve(GenerateShareLink::class)->handle($group);

    $raw = DB::table('groups')->where('id', $group->id)->first();

    expect($group->share_token)->toHaveLength(48)
        ->and($group->share_token)->not->toBe($old)
        ->and($url)->toBe(route('groups.join', $group->share_token))
        ->and($raw->share_token)->not->toContain((string) $group->share_token)
        ->and($raw->share_token_hash)->toBe(hash('sha256', (string) $group->share_token))
        ->and(resolve(FindGroupByShareToken::class)->handle((string) $old))->toBeNull();
});

it('RN36: only manages the link of open groups', function (string $action): void {
    $group = Group::factory()->drawn()->create();

    match ($action) {
        'generate' => resolve(GenerateShareLink::class)->handle($group),
        default => resolve(ToggleShareLink::class)->handle($group, false),
    };
})->with(['generate', 'toggle'])->throws(GroupException::class);

it('RN37: finds groups only while open and enabled', function (): void {
    $group = Group::factory()->create(['share_token' => 't1', 'share_token_hash' => hash('sha256', 't1')]);
    $finder = resolve(FindGroupByShareToken::class);

    expect($finder->handle('t1')?->is($group))->toBeTrue();

    resolve(ToggleShareLink::class)->handle($group, false);
    expect($finder->handle('t1'))->toBeNull();

    resolve(ToggleShareLink::class)->handle($group, true);
    $group->update(['status' => GroupStatus::Drawn]);
    expect($finder->handle('t1'))->toBeNull();
});

it('RN18/RN40: joins idempotently and accepts a pending invitation for the same e-mail', function (): void {
    $group = createReadyGroup(3);
    $user = User::factory()->create(['email' => 'bia@email.com']);
    $invitation = Invitation::factory()->for($group)->create(['email' => 'bia@email.com']);

    $first = resolve(JoinGroupViaLink::class)->handle($group, $user);
    $second = resolve(JoinGroupViaLink::class)->handle($group, $user);

    expect($first->is($second))->toBeTrue()
        ->and($invitation->fresh()->status)->toBe(InvitationStatus::Accepted)
        ->and($invitation->fresh()->accepted_by_id)->toBe($user->id);
});

it('RN37: refuses to join through a disabled link or a closed group', function (array $attributes): void {
    resolve(JoinGroupViaLink::class)->handle(Group::factory()->create($attributes), User::factory()->create());
})->with([
    'disabled' => [['share_link_enabled' => false]],
    'drawn' => [['status' => GroupStatus::Drawn]],
])->throws(GroupException::class, 'não está mais ativo');

it('RN37: enforces the participant limit', function (): void {
    $group = Group::factory()->withParticipants(Group::MAX_PARTICIPANTS, 0)->create();

    resolve(JoinGroupViaLink::class)->handle($group, User::factory()->create());
})->throws(GroupException::class, 'limite de 100');

it('RN38: registers through the link unverified and sends the verification', function (): void {
    Notification::fake();
    $group = createReadyGroup(3);

    $user = resolve(RegisterViaShareLink::class)->handle($group, new RegisterUserData('Edu', 'edu@email.com', 'presente123'));

    expect($user->hasVerifiedEmail())->toBeFalse()
        ->and($group->hasParticipant($user))->toBeTrue();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('RN38: refuses registration through an inactive link', function (): void {
    resolve(RegisterViaShareLink::class)->handle(Group::factory()->create(['share_link_enabled' => false]), new RegisterUserData('Edu', 'edu@email.com', 'presente123'));
})->throws(GroupException::class);

it('RN39: builds the WhatsApp url with an encoded message', function (): void {
    $group = Group::factory()->create([
        'title' => 'Natal & Cia #1 🎄',
        'event_date' => '2026-12-24',
        'min_value_cents' => 5000,
        'max_value_cents' => 10000,
        'share_token' => 'abc',
    ]);

    $url = resolve(BuildWhatsAppShareUrl::class)->handle($group);
    $message = rawurldecode(str_replace('https://wa.me/?text=', '', $url));

    expect($url)->toStartWith('https://wa.me/?text=')
        ->and($url)->not->toContain(' ')
        ->and($message)->toContain('*Natal & Cia #1 🎄*')
        ->and($message)->toContain('24/12/2026')
        ->and($message)->toContain('R$ 50,00 a R$ 100,00')
        ->and($message)->toContain(route('groups.join', 'abc'));
});

it('RN39: has no WhatsApp url while the link is inactive', function (): void {
    resolve(BuildWhatsAppShareUrl::class)->handle(Group::factory()->create(['share_link_enabled' => false]));
})->throws(GroupException::class);

describe('ResendVerificationToParticipant', function (): void {
    it('RN27a: resends the verification for an unverified participant', function (): void {
        Notification::fake();
        $group = createReadyGroup(3);
        $participant = Participant::factory()->for($group)->for(User::factory()->unverified())->create();

        resolve(ResendVerificationToParticipant::class)->handle($participant, $group->owner);

        expect($participant->fresh()->verification_requested_at)->not->toBeNull();
        Notification::assertSentTo($participant->user, VerifyEmail::class);

        $this->travel(11)->minutes();
        resolve(ResendVerificationToParticipant::class)->handle($participant->fresh(), $group->owner);
        Notification::assertSentToTimes($participant->user, VerifyEmail::class, 2);
    });

    it('rejects invalid requests', function (Closure $setup, string $message): void {
        $group = createReadyGroup(3);
        [$participant, $actor] = $setup($group);

        expect(fn () => resolve(ResendVerificationToParticipant::class)->handle($participant, $actor))
            ->toThrow(GroupException::class, $message);
    })->with([
        'not owner' => [fn (Group $group): array => [$group->participants->last(), $group->participants->last()->user], 'Somente o organizador'],
        'already verified' => [fn (Group $group): array => [$group->participants->last(), $group->owner], 'já confirmou'],
        'too soon' => [fn (Group $group): array => [
            Participant::factory()->for($group)->for(User::factory()->unverified())->create(['verification_requested_at' => now()->subMinutes(2)]),
            $group->owner,
        ], 'Aguarde 8 min'],
    ]);
});
