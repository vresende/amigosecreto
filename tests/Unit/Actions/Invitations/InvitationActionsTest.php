<?php

declare(strict_types=1);

use App\Actions\Invitations\AcceptInvitation;
use App\Actions\Invitations\FindPendingInvitation;
use App\Actions\Invitations\InviteParticipants;
use App\Actions\Invitations\RegisterFromInvitation;
use App\Actions\Invitations\ResendInvitation;
use App\Actions\Invitations\RevokeInvitation;
use App\Actions\Invitations\SendInvitation;
use App\Enums\InvitationStatus;
use App\Exceptions\Domain\InvitationException;
use App\Mail\InvitationMail;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    Mail::fake();
});

describe('InviteParticipants', function (): void {
    it('RN12/RN13: normalizes, de-duplicates and sends one invitation per e-mail', function (): void {
        $group = createReadyGroup(3);

        $invitations = resolve(InviteParticipants::class)->handle($group, $group->owner, [' Bia@Email.com, caio@email.com', 'bia@email.com']);

        expect($invitations->pluck('email')->all())->toBe(['bia@email.com', 'caio@email.com'])
            ->and($invitations->every(fn (Invitation $invitation): bool => $invitation->status === InvitationStatus::Pending))->toBeTrue();

        Mail::assertQueued(InvitationMail::class, fn (InvitationMail $mail): bool => $mail->hasTo('bia@email.com') && strlen($mail->token) === 64);
        Mail::assertQueued(InvitationMail::class, 2);
    });

    it('RN13: never stores the plain token', function (): void {
        $group = createReadyGroup(3);

        resolve(InviteParticipants::class)->handle($group, $group->owner, ['bia@email.com']);

        $token = null;
        Mail::assertQueued(InvitationMail::class, function (InvitationMail $mail) use (&$token): bool {
            $token = $mail->token;

            return true;
        });

        $invitation = Invitation::query()->firstOrFail();
        expect($invitation->token_hash)->toBe(hash('sha256', (string) $token))
            ->and($invitation->token_hash)->not->toBe($token);
    });

    it('re-invites a revoked e-mail with a fresh pending invitation', function (): void {
        $group = createReadyGroup(3);
        $revoked = Invitation::factory()->for($group)->revoked()->create(['email' => 'bia@email.com']);

        resolve(InviteParticipants::class)->handle($group, $group->owner, ['bia@email.com']);

        expect($revoked->fresh()->status)->toBe(InvitationStatus::Pending)
            ->and($revoked->fresh()->revoked_at)->toBeNull()
            ->and($group->invitations()->count())->toBe(1);
    });

    it('RN12/RN17: rejects invalid invitations', function (Closure $setup, string $message): void {
        $group = createReadyGroup(3);
        $group->owner->update(['email' => 'ana@email.com']);
        $group->participants->last()->user->update(['email' => 'membro@email.com']);
        Invitation::factory()->for($group)->create(['email' => 'pendente@email.com']);

        [$target, $emails] = $setup($group);

        resolve(InviteParticipants::class)->handle($target, $group->owner->fresh(), $emails);
    })->with([
        'group not open' => [fn (Group $group): array => [Group::factory()->drawn()->create(), ['x@email.com']], 'enquanto o amigo secreto está aberto'],
        'invalid e-mail' => [fn (Group $group): array => [$group, ['nao-e-email']], 'não é um e-mail válido'],
        'self invite' => [fn (Group $group): array => [$group, ['ANA@email.com']], 'Você não precisa se convidar.'],
        'already participant' => [fn (Group $group): array => [$group, ['membro@email.com']], 'já participa'],
        'already invited' => [fn (Group $group): array => [$group, ['pendente@email.com']], 'já foi convidado'],
        'limit' => [fn (Group $group): array => [$group, array_map(fn (int $i): string => "p{$i}@email.com", range(1, 100))], 'O limite é de 100'],
    ])->throws(InvitationException::class);
});

describe('SendInvitation and ResendInvitation', function (): void {
    it('rotates the token on every send', function (): void {
        $invitation = Invitation::factory()->create();
        $before = $invitation->token_hash;

        resolve(SendInvitation::class)->handle($invitation);

        expect($invitation->fresh()->token_hash)->not->toBe($before);
        Mail::assertQueued(InvitationMail::class);
    });

    it('RN16: resends a pending invitation after the interval', function (): void {
        $invitation = Invitation::factory()->create(['last_sent_at' => now()->subMinutes(11)]);

        resolve(ResendInvitation::class)->handle($invitation);

        Mail::assertQueued(InvitationMail::class);
    });

    it('RN16: refuses to resend too soon', function (): void {
        resolve(ResendInvitation::class)->handle(Invitation::factory()->create(['last_sent_at' => now()->subMinutes(3)]));
    })->throws(InvitationException::class, 'Aguarde 7 min');

    it('refuses to resend accepted invitations or invitations of closed groups', function (Closure $factory, string $message): void {
        expect(fn () => resolve(ResendInvitation::class)->handle($factory()))->toThrow(InvitationException::class, $message);
    })->with([
        'accepted' => [fn (): Invitation => Invitation::factory()->accepted()->create(), 'não está mais pendente'],
        'drawn group' => [fn (): Invitation => Invitation::factory()->for(Group::factory()->drawn())->create(), 'enquanto o amigo secreto está aberto'],
    ]);

    it('revokes only pending invitations', function (): void {
        $invitation = Invitation::factory()->create();

        resolve(RevokeInvitation::class)->handle($invitation);

        expect($invitation->fresh()->status)->toBe(InvitationStatus::Revoked);
        expect(fn () => resolve(RevokeInvitation::class)->handle($invitation->fresh()))->toThrow(InvitationException::class);
    });
});

describe('Finding and accepting', function (): void {
    it('finds a pending invitation of an open group by token', function (): void {
        $invitation = Invitation::factory()->withToken('the-token')->create();
        Invitation::factory()->withToken('revoked')->revoked()->create();
        Invitation::factory()->withToken('drawn')->for(Group::factory()->drawn())->create();

        $finder = resolve(FindPendingInvitation::class);

        expect($finder->handle('the-token')?->is($invitation))->toBeTrue()
            ->and($finder->handle('revoked'))->toBeNull()
            ->and($finder->handle('drawn'))->toBeNull()
            ->and($finder->handle('unknown'))->toBeNull();
    });

    it('RN14/RN15: accepts an invitation for the same e-mail', function (): void {
        $group = createReadyGroup(3);
        $invitation = Invitation::factory()->for($group)->create(['email' => 'bia@email.com']);
        $user = User::factory()->create(['email' => 'bia@email.com']);

        $participant = resolve(AcceptInvitation::class)->handle($invitation, $user);

        expect($participant->user_id)->toBe($user->id)
            ->and($invitation->fresh()->status)->toBe(InvitationStatus::Accepted)
            ->and($invitation->fresh()->accepted_by_id)->toBe($user->id);
    });

    it('RN15: refuses a different e-mail', function (): void {
        $invitation = Invitation::factory()->create(['email' => 'bia@email.com']);

        resolve(AcceptInvitation::class)->handle($invitation, User::factory()->create(['email' => 'dani@email.com']));
    })->throws(InvitationException::class, 'Este convite foi enviado para bia@email.com.');

    it('RN14: refuses invitations that are no longer pending', function (): void {
        $invitation = Invitation::factory()->revoked()->create(['email' => 'bia@email.com']);

        resolve(AcceptInvitation::class)->handle($invitation, User::factory()->create(['email' => 'bia@email.com']));
    })->throws(InvitationException::class, 'não é mais válido');

    it('RN04: registers from the invitation already verified', function (): void {
        $invitation = Invitation::factory()->for(createReadyGroup(3))->create(['email' => 'bia@email.com']);

        $user = resolve(RegisterFromInvitation::class)->handle($invitation, 'Bia Lima', 'presente123');

        expect($user->email)->toBe('bia@email.com')
            ->and($user->hasVerifiedEmail())->toBeTrue()
            ->and($invitation->group->hasParticipant($user))->toBeTrue();
    });

    it('refuses to register when the account exists or the invitation is invalid', function (Closure $factory, string $message): void {
        expect(fn () => resolve(RegisterFromInvitation::class)->handle($factory(), 'Bia', 'presente123'))
            ->toThrow(InvitationException::class, $message);
    })->with([
        'account exists' => [function (): Invitation {
            User::factory()->create(['email' => 'bia@email.com']);

            return Invitation::factory()->create(['email' => 'bia@email.com']);
        }, 'Já existe uma conta'],
        'revoked' => [fn (): Invitation => Invitation::factory()->revoked()->create(), 'não é mais válido'],
    ]);
});
