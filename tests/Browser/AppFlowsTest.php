<?php

declare(strict_types=1);

use App\Actions\Draw\DrawGroup;
use App\Enums\GroupStatus;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

it('Login e app shell no celular', function (): void {
    User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@email.com', 'password' => 'segredo123']);

    visit('/entrar')
        ->on()->iPhone14Pro()
        ->assertSee('Bem-vindo(a) de volta!')
        ->type('#email', 'ana@email.com')
        ->type('#password', 'segredo123')
        ->press('Entrar')
        ->assertPathIs('/inicio')
        ->assertSee('Ana')
        ->assertSee('Nenhum amigo secreto ainda')
        ->assertAttribute('nav[aria-label="Navegação principal"] a[aria-current="page"]', 'href', route('home'))
        ->assertNoJavaScriptErrors();
});

it('Cadastro com sucesso', function (): void {
    visit('/cadastro')
        ->on()->iPhone14Pro()
        ->type('#name', 'Ana Souza')
        ->type('#email', ' Ana@Email.com ')
        ->type('#password', 'segredo123')
        ->type('#password_confirmation', 'segredo123')
        ->press('Criar conta')
        ->assertPathIs('/verificar-email')
        ->assertSee('ana@email.com')
        ->assertNoJavaScriptErrors();

    expect(User::query()->where('email', 'ana@email.com')->exists())->toBeTrue();
});

it('Criar amigo secreto, cadastrar a lista e marcar como pronto', function (): void {
    $user = User::factory()->create(['email' => 'ana@email.com']);
    $this->actingAs($user);

    visit('/grupos/novo')
        ->on()->iPhone14Pro()
        ->type('[id="form.title"]', 'Natal da Família')
        ->fill('[id="form.eventDate"]', now()->addMonth()->toDateString())
        ->press('Continuar')
        ->assertSee('Valor do presente')
        ->press('R$ 50–100')
        ->press('Continuar')
        ->assertSee('Convites')
        ->press('Continuar')
        ->assertSee('Revisão')
        ->assertSee('Natal da Família')
        ->assertSee('R$ 50,00 a R$ 100,00')
        ->press('Criar e enviar convites')
        ->assertSee('Minha lista de desejos')
        ->type('[id="form.items.0.url"]', 'https://loja.com/1')
        ->press('Adicionar link')
        ->type('[id="form.items.1.url"]', 'https://loja.com/2')
        ->click('#ready-toggle')
        ->press('Salvar lista')
        ->assertSee('Lista salva! Você está pronto(a) para o sorteio.')
        ->assertSee('Você está pronto(a) para o sorteio')
        ->assertSee('Compartilhar no WhatsApp')
        ->assertNoJavaScriptErrors();

    $participant = Group::query()->firstOrFail()->participantFor($user);
    expect($participant?->wishlistItems()->count())->toBe(2)
        ->and($participant?->isReady())->toBeTrue();
});

it('Novo usuário entra pelo link do WhatsApp', function (): void {
    $group = createReadyGroup(3);
    $group->update(['title' => 'Natal da Família', 'share_token' => 'link-whats', 'share_token_hash' => hash('sha256', 'link-whats')]);

    visit('/g/link-whats')
        ->on()->iPhone14Pro()
        ->assertSee('Natal da Família')
        ->type('#name', 'Edu Rocha')
        ->type('#email', 'edu@email.com')
        ->type('#password', 'presente123')
        ->type('#password_confirmation', 'presente123')
        ->press('Criar conta e participar')
        ->assertSee('Minha lista de desejos')
        ->assertNoJavaScriptErrors();

    expect($group->hasParticipant(User::query()->where('email', 'edu@email.com')->firstOrFail()))->toBeTrue();
});

it('Sorteio realizado com sucesso e organizador não vê o resultado', function (): void {
    Queue::fake();
    $group = createReadyGroup(4);
    $this->actingAs($group->owner);

    visit("/grupos/{$group->ulid}")
        ->on()->iPhone14Pro()
        ->assertSee('Prontidão do sorteio')
        ->press('Realizar sorteio')
        ->assertSee('O sorteio não pode ser desfeito.')
        ->press('Sortear agora')
        ->assertSee('Sorteio realizado! Os e-mails estão sendo enviados.')
        ->assertSee('Ninguém, nem o organizador, pode ver os pares.')
        ->assertDontSee('Você tirou')
        ->assertNoJavaScriptErrors();

    expect($group->fresh()->status)->toBe(GroupStatus::Drawn)
        ->and(Assignment::query()->count())->toBe(4);
});

it('Ver meu amigo secreto', function (): void {
    Queue::fake();
    $group = createReadyGroup(3);
    resolve(DrawGroup::class)->handle($group, $group->owner);
    $assignment = Assignment::query()->firstOrFail();
    $receiver = $assignment->receiver();
    $this->actingAs($assignment->giver->user);

    visit("/grupos/{$group->ulid}/meu-amigo-secreto")
        ->on()->iPhone14Pro()
        ->assertSee('Toque para revelar')
        ->press('Toque para revelar')
        ->assertSee($receiver->user->name)
        ->assertSee($receiver->user->email)
        ->assertNoJavaScriptErrors();
});

it('Tema escuro sem erros', function (): void {
    $this->actingAs(createReadyGroup(3)->owner);

    visit('/inicio')
        ->on()->iPhone14Pro()
        ->inDarkMode()
        ->assertSee('Meus amigos secretos')
        ->assertNoJavaScriptErrors();
});
