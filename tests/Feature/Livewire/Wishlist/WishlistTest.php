<?php

declare(strict_types=1);

use App\Livewire\Wishlist\Edit;
use App\Models\Group;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function wishlistComponent(Group $group, User $user): Testable
{
    return Livewire::actingAs($user)->test(Edit::class, ['group' => $group]);
}

it('RN22: starts with one row and saves a single link without marking ready', function (): void {
    $group = Group::factory()->create();
    $participant = participantOf($group, wishlistItems: 0, ready: false);

    $this->actingAs($participant->user)->get(route('wishlist.edit', $group))
        ->assertOk()
        ->assertSee('Escolha presentes entre R$ 50,00 a R$ 100,00')
        ->assertSee('Adicione de 1 a 5 links (0/5)')
        ->assertSee('Estou pronto(a) para o sorteio');

    wishlistComponent($group, $participant->user)
        ->assertCount('form.items', 1)
        ->assertSet('form.ready', false)
        ->set('form.items.0.url', 'https://loja.com/1')
        ->set('form.items.0.label', 'Livro')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('groups.show', $group));

    expect($participant->wishlistItems()->pluck('url')->all())->toBe(['https://loja.com/1'])
        ->and($participant->fresh()->isReady())->toBeFalse();
});

it('RN41: saves and marks the participant as ready', function (): void {
    $group = Group::factory()->create();
    $participant = participantOf($group, wishlistItems: 0, ready: false);

    wishlistComponent($group, $participant->user)
        ->set('form.items.0.url', 'https://loja.com/1')
        ->set('form.ready', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($participant->fresh()->isReady())->toBeTrue();

    wishlistComponent($group, $participant->user)
        ->assertSet('form.ready', true)
        ->set('form.ready', false)
        ->call('save');

    expect($participant->fresh()->ready_at)->toBeNull();
});

it('RN22: adds up to five, removes and reorders', function (): void {
    $group = Group::factory()->create();
    $participant = participantOf($group, wishlistItems: 3);
    $urls = $participant->wishlistItems->pluck('url')->all();

    $component = wishlistComponent($group, $participant->user)
        ->call('add')->call('add')->call('add')
        ->assertCount('form.items', 5)
        ->assertDontSee('Adicionar link')
        ->call('remove', 4)->call('remove', 3)
        ->assertCount('form.items', 3)
        ->call('moveDown', 0)
        ->call('moveUp', 1)
        ->call('moveUp', 0)
        ->call('moveDown', 2);

    expect(collect($component->get('form.items'))->pluck('url')->all())->toBe($urls);

    $component->call('moveDown', 0);
    expect($component->get('form.items.1.url'))->toBe($urls[0]);
});

it('RN22/RN23: validates each item with its position', function (array $urls, string $message): void {
    $group = Group::factory()->create();
    $participant = participantOf($group, wishlistItems: 0);

    $component = wishlistComponent($group, $participant->user);
    foreach (array_keys($urls) as $index) {
        if ($index > 0) {
            $component->call('add');
        }
    }
    foreach ($urls as $index => $url) {
        $component->set("form.items.{$index}.url", $url);
    }

    $component->call('save')->assertHasErrors()->assertSee($message);
})->with([
    'missing' => [[''], 'Informe o link do item 1.'],
    'javascript' => [['https://loja.com/1', 'javascript:alert(1)', 'https://loja.com/3'], 'O link do item 2 deve começar com http:// ou https://.'],
    'duplicate' => [['https://loja.com/1', 'https://loja.com/2', 'https://loja.com/1/'], 'O item 3 repete um link da lista.'],
]);

it('RN24: warns about the e-mail snapshot after the draw', function (): void {
    $group = Group::factory()->drawn()->create();
    $participant = participantOf($group);

    wishlistComponent($group, $participant->user)
        ->assertSee('Seu amigo secreto já recebeu o e-mail com a lista do momento do sorteio')
        ->call('save')
        ->assertHasNoErrors();
});

it('forbids cancelled groups and non participants', function (): void {
    $cancelled = Group::factory()->cancelled()->create();
    $participant = participantOf($cancelled);

    $this->actingAs($participant->user)->get(route('wishlist.edit', $cancelled))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('wishlist.edit', Group::factory()->create()))->assertForbidden();
    $this->actingAs($cancelled->owner)->get(route('wishlist.edit', $cancelled))->assertForbidden();
});

it('forbids a non participant reaching the component directly', function (): void {
    $group = Group::factory()->create();

    wishlistComponent($group, $group->owner)->assertForbidden();
});

it('RN22: never removes the last row', function (): void {
    $group = Group::factory()->create();
    $participant = participantOf($group, wishlistItems: 1);

    wishlistComponent($group, $participant->user)->call('remove', 0)->assertCount('form.items', 1);
});

it('hides the readiness toggle after the draw', function (): void {
    $group = Group::factory()->drawn()->create();
    $participant = participantOf($group);

    wishlistComponent($group, $participant->user)->assertDontSee('Estou pronto(a) para o sorteio');
});
