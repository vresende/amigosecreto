<?php

declare(strict_types=1);

use App\Actions\Draw\DrawGroup;
use App\Enums\GroupStatus;
use App\Enums\NotificationStatus;
use App\Jobs\SendAssignmentEmail;
use App\Livewire\Groups\Show;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

it('shows the group header and shortcuts to members', function (): void {
    $group = createReadyGroup(3);
    $member = $group->participants->last()->user;

    $this->actingAs($member)->get(route('groups.show', $group))
        ->assertOk()
        ->assertSee($group->title)
        ->assertSee('R$ 50,00 a R$ 100,00')
        ->assertSee('Minha lista de desejos')
        ->assertSee('3/5 links')
        ->assertSee('Sair do grupo')
        ->assertDontSee('Realizar sorteio')
        ->assertDontSee('Compartilhar no WhatsApp');
});

it('forbids strangers', function (): void {
    $this->actingAs(User::factory()->create())->get(route('groups.show', createReadyGroup(3)))->assertForbidden();
});

it('RN26/RN27/RN27a: shows the readiness checklist to the owner', function (): void {
    $group = Group::factory()->ownerParticipates(3)->create();
    participantOf($group, User::factory()->create(['name' => 'Caio']), 1, ready: false);
    Invitation::factory()->for($group)->create();

    Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])
        ->assertSee('Pelo menos 3 participantes (atual: 2)')
        ->assertSee('Todos prontos para o sorteio (1 de 2)')
        ->assertSee('Faltam: Caio')
        ->assertSee('Convites pendentes: 1')
        ->assertSeeHtml('disabled');
});

it('RN39: offers the WhatsApp share to the owner', function (): void {
    $group = createReadyGroup(3);

    Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])
        ->assertSee('Compartilhar no WhatsApp')
        ->assertSee('Copiar link')
        ->assertSeeHtml('https://wa.me/?text=')
        ->assertSee((string) $group->shareUrl());
});

it('RN36: toggles and regenerates the share link', function (): void {
    $group = createReadyGroup(3);
    $old = $group->share_token;

    $component = Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])
        ->call('toggleShareLink')
        ->assertSee('Link desativado')
        ->assertSee('Ativar link');

    expect($group->fresh()->share_link_enabled)->toBeFalse();

    $component->call('toggleShareLink');
    expect($group->fresh()->share_link_enabled)->toBeTrue();

    $component->set('confirmingRegenerate', true)->call('regenerateShareLink')->assertSet('confirmingRegenerate', false);
    expect($group->fresh()->share_token)->not->toBe($old);
});

it('RN25/RN29: lets the owner draw and then shows only delivery status', function (): void {
    Queue::fake();
    $group = createReadyGroup(3);
    $names = $group->participants->map(fn ($participant): string => $participant->user->name);

    $component = Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])
        ->set('confirmingDraw', true)
        ->call('draw')
        ->assertSet('confirmingDraw', false)
        ->assertSet('justDrawn', true)
        ->assertSee('Ninguém, nem o organizador, pode ver os pares.')
        ->assertSee('Envio dos e-mails')
        ->assertSee('Ver meu amigo secreto');

    expect($group->fresh()->status)->toBe(GroupStatus::Drawn);
    Queue::assertPushed(SendAssignmentEmail::class, 3);

    foreach ($names as $name) {
        $component->assertSee($name);
    }
});

it('RN31: the owner page never reveals the pairs', function (): void {
    Queue::fake();
    $group = createReadyGroup(4);
    resolve(DrawGroup::class)->handle($group, $group->owner);

    $html = $this->actingAs($group->owner)->get(route('groups.show', $group))->assertOk()->getContent();

    $ciphertexts = DB::table('assignments')->pluck('receiver_participant_id');

    foreach ($ciphertexts as $ciphertext) {
        expect($html)->not->toContain((string) $ciphertext);
    }

    expect($html)->not->toContain('receiver')
        ->and($html)->not->toContain('Você tirou')
        ->and(Assignment::query()->count())->toBe(4);
});

it('RN33: resends a result e-mail from the delivery list', function (): void {
    Queue::fake();
    $group = Group::factory()->drawn()->create();
    $assignment = Assignment::factory()->for($group)->create([
        'giver_participant_id' => participantOf($group)->id,
        'notification_status' => NotificationStatus::Failed,
    ]);

    Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])
        ->assertSee('Falhou')
        ->call('resendAssignment', $assignment->ulid)
        ->assertSee('Pendente');

    Queue::assertPushed(SendAssignmentEmail::class, 1);
});

it('shows domain errors as toasts instead of failing', function (): void {
    $group = Group::factory()->ownerParticipates(3)->create();

    Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])
        ->call('draw')
        ->assertDispatched('ts-ui:toast');

    expect($group->fresh()->status)->toBe(GroupStatus::Open);
});

it('RN25: forbids members from drawing or managing the group', function (string $method): void {
    $group = createReadyGroup(3);

    Livewire::actingAs($group->participants->last()->user)->test(Show::class, ['group' => $group])
        ->call($method)
        ->assertForbidden();
})->with(['draw', 'cancel', 'toggleShareLink', 'regenerateShareLink']);

it('RN11: cancels the group', function (): void {
    $group = createReadyGroup(3);

    Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])
        ->set('confirmingCancel', true)
        ->call('cancel')
        ->assertSee('Este amigo secreto foi cancelado.');

    expect($group->fresh()->status)->toBe(GroupStatus::Cancelled);
});

it('RN20: lets a member leave', function (): void {
    $group = createReadyGroup(3);
    $member = $group->participants->last()->user;

    Livewire::actingAs($member)->test(Show::class, ['group' => $group])
        ->call('leave')
        ->assertRedirect(route('home'));

    expect($group->hasParticipant($member))->toBeFalse();
});

it('forbids leaving for someone who does not participate', function (): void {
    $group = Group::factory()->create();

    Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])->call('leave')->assertForbidden();
});

it('RN31: exposes no delivery list outside the owner drawn view', function (): void {
    $group = createReadyGroup(3);

    $owner = Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group]);
    $member = Livewire::actingAs($group->participants->last()->user)->test(Show::class, ['group' => $group]);

    expect($owner->instance()->deliveries())->toBeEmpty()
        ->and($member->instance()->deliveries())->toBeEmpty();
});

it('RN41: lets a participant mark and unmark themselves as ready', function (): void {
    $group = Group::factory()->create();
    $participant = participantOf($group, wishlistItems: 2, ready: false);

    $component = Livewire::actingAs($participant->user)->test(Show::class, ['group' => $group])
        ->assertSee('Você ainda não marcou que está pronto(a)')
        ->call('toggleReady')
        ->assertSee('Você está pronto(a) para o sorteio');

    expect($participant->fresh()->isReady())->toBeTrue();

    $component->call('toggleReady');
    expect($participant->fresh()->ready_at)->toBeNull();
});

it('RN41: asks for a link before allowing readiness', function (): void {
    $group = Group::factory()->create();
    $participant = participantOf($group, wishlistItems: 0, ready: false);

    Livewire::actingAs($participant->user)->test(Show::class, ['group' => $group])
        ->assertSee('Adicione pelo menos um link à sua lista')
        ->assertSee('Adicionar links')
        ->call('toggleReady')
        ->assertDispatched('ts-ui:toast');

    expect($participant->fresh()->ready_at)->toBeNull();
});

it('forbids marking readiness for someone who does not participate', function (): void {
    $group = Group::factory()->create();

    Livewire::actingAs($group->owner)->test(Show::class, ['group' => $group])->call('toggleReady')->assertForbidden();
});
