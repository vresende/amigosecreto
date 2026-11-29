<?php

declare(strict_types=1);

use App\Livewire\Groups\Index;
use App\Livewire\Home;
use App\Models\Group;
use App\Models\User;
use Livewire\Livewire;

it('shows the empty state for a new user', function (): void {
    $this->actingAs(User::factory()->create(['name' => 'Ana Souza']))
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Ana')
        ->assertSee('Nenhum amigo secreto ainda')
        ->assertSee('Criar meu primeiro amigo secreto');
});

it('shows pending wishlists, drawn shortcuts, stats and the verification banner', function (): void {
    $user = User::factory()->unverified()->create();
    $firma = Group::factory()->create(['title' => 'Firma', 'event_date' => now()->addDays(5)->toDateString()]);
    participantOf($firma, $user, 1, ready: false);
    $natal = Group::factory()->drawn()->create(['title' => 'Natal da Família']);
    participantOf($natal, $user);
    Group::factory()->for($user, 'owner')->withParticipants(5)->create(['title' => 'Turma']);

    Livewire::actingAs($user)->test(Home::class)
        ->assertSee('Finalize sua lista e marque-se como pronto(a) em Firma')
        ->assertSee('Seu amigo secreto de Natal da Família já foi sorteado')
        ->assertSee('Confirme seu e-mail para participar dos sorteios.')
        ->assertSee('5 dias')
        ->assertSee('Organizador')
        ->assertSee('+1')
        ->assertSee(route('draw.mine', $natal));
});

it('filters the groups list by status', function (): void {
    $user = User::factory()->create();
    Group::factory()->for($user, 'owner')->create(['title' => 'Aberto Um']);
    Group::factory()->for($user, 'owner')->drawn()->create(['title' => 'Sorteado Dois']);

    Livewire::actingAs($user)->test(Index::class)
        ->assertSee('Aberto Um')
        ->assertSee('Sorteado Dois')
        ->set('status', 'drawn')
        ->assertDontSee('Aberto Um')
        ->assertSee('Sorteado Dois');

    Livewire::actingAs($user)->withQueryParams(['status' => 'cancelled'])->test(Index::class)
        ->assertSee('Nenhum amigo secreto encontrado');
});
