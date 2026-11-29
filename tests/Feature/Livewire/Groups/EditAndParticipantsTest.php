<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use App\Livewire\Groups\Edit;
use App\Livewire\Groups\Participants;
use App\Mail\InvitationMail;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

describe('Edit', function (): void {
    it('prefills and updates the group', function (): void {
        $group = createReadyGroup(3);

        $this->actingAs($group->owner)->get(route('groups.edit', $group))->assertOk()->assertSee($group->title);

        Livewire::actingAs($group->owner)->test(Edit::class, ['group' => $group])
            ->assertSet('form.minValue', '50,00')
            ->assertSet('form.ownerParticipates', true)
            ->set('form.title', 'Firma')
            ->set('form.maxValue', '150,00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('groups.show', $group));

        expect($group->fresh()->title)->toBe('Firma')
            ->and($group->fresh()->max_value_cents)->toBe(15000);
    });

    it('RN09: forbids editing drawn groups and non owners', function (): void {
        $drawn = Group::factory()->drawn()->create();
        $open = createReadyGroup(3);

        $this->actingAs($drawn->owner)->get(route('groups.edit', $drawn))->assertForbidden();
        $this->actingAs($open->participants->last()->user)->get(route('groups.edit', $open))->assertForbidden();
    });

    it('validates the form', function (): void {
        $group = createReadyGroup(3);

        Livewire::actingAs($group->owner)->test(Edit::class, ['group' => $group])
            ->set('form.title', '')
            ->call('save')
            ->assertHasErrors('form.title');
    });
});

describe('Participants', function (): void {
    it('lists participants; e-mails only for the owner', function (): void {
        $group = createReadyGroup(3);
        $member = $group->participants->last()->user;
        participantOf($group, User::factory()->unverified()->create(['name' => 'Edu Rocha']), 1, ready: false);

        Livewire::actingAs($group->owner)->test(Participants::class, ['group' => $group])
            ->assertSee('4 participantes')
            ->assertSee($member->email)
            ->assertSee('Organizador')
            ->assertSee('Não está pronto(a)')
            ->assertSee('1 link')
            ->assertSee('Pronto(a)')
            ->assertSee('E-mail não confirmado')
            ->assertSee('Reenviar confirmação');

        Livewire::actingAs($member)->test(Participants::class, ['group' => $group])
            ->assertSee($member->name)
            ->assertDontSee($member->email)
            ->assertDontSee('Convites pendentes');
    });

    it('forbids strangers', function (): void {
        $this->actingAs(User::factory()->create())->get(route('groups.participants', createReadyGroup(3)))->assertForbidden();
    });

    it('invites more people', function (): void {
        Mail::fake();
        $group = createReadyGroup(3);

        Livewire::actingAs($group->owner)->test(Participants::class, ['group' => $group])
            ->set('inviting', true)
            ->set('emails', 'edu@email.com, fabi@email.com')
            ->call('invite')
            ->assertSet('inviting', false)
            ->assertSee('edu@email.com');

        Mail::assertQueued(InvitationMail::class, 2);
    });

    it('validates and reports invitation errors', function (): void {
        $group = createReadyGroup(3);

        Livewire::actingAs($group->owner)->test(Participants::class, ['group' => $group])
            ->call('invite')
            ->assertHasErrors('emails')
            ->set('emails', 'nao-e-email')
            ->call('invite')
            ->assertDispatched('ts-ui:toast');
    });

    it('RN16: resends and revokes pending invitations', function (): void {
        Mail::fake();
        $group = createReadyGroup(3);
        $old = Invitation::factory()->for($group)->create(['email' => 'velho@email.com', 'last_sent_at' => now()->subHour()]);
        $recent = Invitation::factory()->for($group)->create(['email' => 'novo@email.com', 'last_sent_at' => now()->subMinutes(2)]);

        Livewire::actingAs($group->owner)->test(Participants::class, ['group' => $group])
            ->assertSee('Disponível em 8 min')
            ->call('resend', $old->ulid)
            ->call('revoke', $recent->ulid);

        Mail::assertQueued(InvitationMail::class, 1);
        expect($recent->fresh()->status)->toBe(InvitationStatus::Revoked);
    });

    it('RN19: removes a participant after confirming', function (): void {
        $group = createReadyGroup(3);
        $member = $group->participants->last();

        Livewire::actingAs($group->owner)->test(Participants::class, ['group' => $group])
            ->call('confirmRemove', $member->ulid)
            ->assertSet('confirmingRemove', true)
            ->call('remove')
            ->assertSet('confirmingRemove', false)
            ->assertSet('removing', null);

        expect(Participant::query()->find($member->id))->toBeNull();
    });

    it('RN27a: resends the verification to an unverified participant', function (): void {
        Notification::fake();
        $group = createReadyGroup(3);
        $unverified = participantOf($group, User::factory()->unverified()->create());

        Livewire::actingAs($group->owner)->test(Participants::class, ['group' => $group])
            ->call('resendVerification', $unverified->ulid);

        Notification::assertSentTo($unverified->user, VerifyEmail::class);
    });

    it('forbids members from managing people', function (string $method, Closure $argument): void {
        Mail::fake();
        $group = createReadyGroup(3);
        $invitation = Invitation::factory()->for($group)->create();
        $target = participantOf($group, User::factory()->unverified()->create());

        $component = Livewire::actingAs($group->participants->first(fn ($p): bool => $p->user_id !== $group->owner_id)->user)
            ->test(Participants::class, ['group' => $group]);

        $component->set('removing', $target->ulid)->call($method, ...$argument($invitation, $target))->assertForbidden();
    })->with([
        'resend' => ['resend', fn (Invitation $invitation): array => [$invitation->ulid]],
        'revoke' => ['revoke', fn (Invitation $invitation): array => [$invitation->ulid]],
        'remove' => ['remove', fn (): array => []],
        'resendVerification' => ['resendVerification', fn (Invitation $invitation, Participant $target): array => [$target->ulid]],
        'invite' => ['invite', fn (): array => []],
    ]);
});
