<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use App\Livewire\Groups\Join;
use App\Livewire\Invitations\Accept;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

describe('Accept invitation', function (): void {
    beforeEach(function (): void {
        $this->group = createReadyGroup(3);
        $this->group->owner->update(['name' => 'Ana Souza']);
        $this->invitation = Invitation::factory()->for($this->group)->withToken('tok')->create(['email' => 'bia@email.com']);
    });

    it('RN04: lets a new person create the login and join already verified', function (): void {
        $this->get(route('invitations.accept', 'tok'))
            ->assertOk()
            ->assertSee($this->group->title)
            ->assertSee('Organizado por Ana')
            ->assertSee('bia@email.com')
            ->assertSee('noindex', false);

        Livewire::test(Accept::class, ['token' => 'tok'])
            ->assertSet('state', 'register')
            ->set('name', 'Bia Lima')
            ->set('password', 'presente123')
            ->set('password_confirmation', 'presente123')
            ->call('register')
            ->assertRedirect(route('wishlist.edit', $this->group));

        $user = User::query()->where('email', 'bia@email.com')->firstOrFail();
        expect($user->hasVerifiedEmail())->toBeTrue()
            ->and($this->group->hasParticipant($user))->toBeTrue();
        $this->assertAuthenticatedAs($user);
    });

    it('validates the registration', function (): void {
        Livewire::test(Accept::class, ['token' => 'tok'])
            ->set('password', 'curta')
            ->call('register')
            ->assertHasErrors(['name', 'password']);
    });

    it('asks existing accounts to log in, returning to the invitation afterwards', function (): void {
        User::factory()->create(['email' => 'bia@email.com']);

        $this->get(route('invitations.accept', 'tok'))
            ->assertSee('Entrar para aceitar')
            ->assertSee(route('login', ['email' => 'bia@email.com']), false)
            ->assertSessionHas('url.intended', route('invitations.accept', 'tok'));
    });

    it('RN15: accepts for the logged user with the same e-mail', function (): void {
        $user = User::factory()->create(['email' => 'bia@email.com']);

        Livewire::actingAs($user)->test(Accept::class, ['token' => 'tok'])
            ->assertSet('state', 'accept')
            ->call('accept')
            ->assertRedirect(route('wishlist.edit', $this->group));

        expect($this->invitation->fresh()->status)->toBe(InvitationStatus::Accepted);
    });

    it('RN15: blocks a logged user with another e-mail', function (): void {
        Livewire::actingAs(User::factory()->create(['email' => 'dani@email.com']))
            ->test(Accept::class, ['token' => 'tok'])
            ->assertSet('state', 'mismatch')
            ->assertSee('Este convite foi enviado para bia@email.com')
            ->call('accept')
            ->assertDispatched('ts-ui:toast');
    });

    it('RN14: shows invalid invitations', function (): void {
        $this->invitation->update(['status' => InvitationStatus::Revoked]);

        $this->get(route('invitations.accept', 'tok'))->assertOk()->assertSee('Este convite não é mais válido.');
        Livewire::test(Accept::class, ['token' => 'tok'])->call('accept')->assertForbidden();
        Livewire::test(Accept::class, ['token' => 'tok'])->call('register')->assertForbidden();
    });

    it('reports a race where the account was created meanwhile', function (): void {
        $component = Livewire::test(Accept::class, ['token' => 'tok'])
            ->set('name', 'Bia')->set('password', 'presente123')->set('password_confirmation', 'presente123');

        User::factory()->create(['email' => 'bia@email.com']);

        $component->call('register')->assertDispatched('ts-ui:toast')->assertNoRedirect();
    });
});

describe('Join through the WhatsApp link', function (): void {
    beforeEach(function (): void {
        $this->group = createReadyGroup(3);
        $this->group->update(['share_token' => 'share', 'share_token_hash' => hash('sha256', 'share')]);
    });

    it('RN38: registers a new person unverified and sends them to the wishlist', function (): void {
        Notification::fake();

        $this->get(route('groups.join', 'share'))
            ->assertOk()
            ->assertSee($this->group->title)
            ->assertSee('Criar conta')
            ->assertSee('Já tenho conta')
            ->assertSee('noindex', false)
            ->assertDontSee($this->group->participants->last()->user->name)
            ->assertSessionHas('url.intended', route('groups.join', 'share'));

        Livewire::test(Join::class, ['token' => 'share'])
            ->set('name', 'Edu Rocha')
            ->set('email', ' Edu@Email.com ')
            ->set('password', 'presente123')
            ->set('password_confirmation', 'presente123')
            ->call('register')
            ->assertRedirect(route('wishlist.edit', $this->group));

        $user = User::query()->where('email', 'edu@email.com')->firstOrFail();
        expect($user->hasVerifiedEmail())->toBeFalse()
            ->and($this->group->hasParticipant($user))->toBeTrue();
    });

    it('validates the registration and points existing accounts to login', function (): void {
        User::factory()->create(['email' => 'caio@email.com']);

        Livewire::test(Join::class, ['token' => 'share'])
            ->set('name', 'Caio')
            ->set('email', 'caio@email.com')
            ->set('password', 'presente123')
            ->set('password_confirmation', 'presente123')
            ->call('register')
            ->assertHasErrors('email')
            ->assertSee('Já existe uma conta com este e-mail.');
    });

    it('lets a logged user join, and recognizes members', function (): void {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Join::class, ['token' => 'share'])
            ->assertSet('state', 'join')
            ->call('join')
            ->assertRedirect(route('wishlist.edit', $this->group));

        Livewire::actingAs($user)->test(Join::class, ['token' => 'share'])
            ->assertSet('state', 'member')
            ->assertSee('Você já participa deste amigo secreto.');
    });

    it('RN37: refuses inactive links', function (): void {
        $this->group->update(['share_link_enabled' => false]);

        $this->get(route('groups.join', 'share'))->assertSee('Este link de convite não está mais ativo.');
        Livewire::actingAs(User::factory()->create())->test(Join::class, ['token' => 'share'])->call('join')->assertForbidden();
        Livewire::test(Join::class, ['token' => 'share'])->call('register')->assertForbidden();
    });

    it('RN37: shows when the group is full', function (): void {
        $full = Group::factory()->withParticipants(Group::MAX_PARTICIPANTS, 0)->create(['share_token' => 'full', 'share_token_hash' => hash('sha256', 'full')]);

        Livewire::test(Join::class, ['token' => 'full'])->assertSet('state', 'full');
        Livewire::actingAs(User::factory()->create())->test(Join::class, ['token' => 'full'])
            ->assertSet('state', 'full')
            ->call('join')
            ->assertDispatched('ts-ui:toast');

        expect($full->participants()->count())->toBe(Group::MAX_PARTICIPANTS);
    });

    it('turns a race on the link into a toast', function (): void {
        $component = Livewire::test(Join::class, ['token' => 'share'])
            ->set('name', 'Edu')->set('email', 'edu@email.com')
            ->set('password', 'presente123')->set('password_confirmation', 'presente123');

        Participant::factory()->count(Group::MAX_PARTICIPANTS - 3)->for($this->group)->create();

        $component->call('register')->assertDispatched('ts-ui:toast')->assertNoRedirect();
    });
});
