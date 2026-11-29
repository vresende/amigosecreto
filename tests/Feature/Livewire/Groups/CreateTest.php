<?php

declare(strict_types=1);

use App\Exceptions\Domain\GroupException;
use App\Livewire\Groups\Create;
use App\Mail\InvitationMail;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function wizard(?User $user = null): Testable
{
    return Livewire::actingAs($user ?? User::factory()->create(['email' => 'ana@email.com']))
        ->test(Create::class)
        ->set('form.title', 'Natal da Família')
        ->set('form.eventDate', now()->addMonth()->toDateString())
        ->call('next')
        ->set('form.minValue', '50,00')
        ->set('form.maxValue', '100,00')
        ->call('next');
}

it('renders the wizard', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('groups.create'))
        ->assertOk()
        ->assertSee('Novo amigo secreto')
        ->assertSee('Dados do evento');
});

it('creates the group through the steps, inviting by e-mail', function (): void {
    Mail::fake();

    $component = wizard()
        ->assertSet('step', 3)
        ->set('emails', 'bia@email.com, caio@email.com')
        ->assertSee('2 convites')
        ->call('next')
        ->assertSet('step', 4)
        ->assertSee('R$ 50,00 a R$ 100,00')
        ->call('save')
        ->assertHasNoErrors();

    $group = Group::query()->firstOrFail();
    $component->assertRedirect(route('wishlist.edit', $group));

    expect($group->title)->toBe('Natal da Família')
        ->and($group->min_value_cents)->toBe(5000)
        ->and($group->max_value_cents)->toBe(10000);
    Mail::assertQueued(InvitationMail::class, 2);
});

it('RN10: sends a non participating owner to the group page', function (): void {
    Mail::fake();

    $component = wizard()->set('form.ownerParticipates', false)->call('next')->call('save');

    $component->assertRedirect(route('groups.show', Group::query()->firstOrFail()));
});

it('RN05/RN06: validates the details step', function (string $field, string $value): void {
    Livewire::actingAs(User::factory()->create())->test(Create::class)
        ->set('form.title', 'Natal')
        ->set('form.eventDate', now()->addDay()->toDateString())
        ->set($field, $value)
        ->call('next')
        ->assertHasErrors([$field])
        ->assertSet('step', 1);
})->with([
    ['form.title', ''],
    ['form.title', 'ab'],
    ['form.title', str_repeat('a', 81)],
    ['form.eventDate', ''],
    ['form.eventDate', '24/12/2026'],
    ['form.eventDate', '2020-01-01'],
    ['form.description', str_repeat('a', 501)],
]);

it('RN06: shows the past date message', function (): void {
    Livewire::actingAs(User::factory()->create())->test(Create::class)
        ->set('form.title', 'Natal')
        ->set('form.eventDate', now()->subDay()->toDateString())
        ->call('next')
        ->assertSee('A data do evento deve ser hoje ou uma data futura.');
});

it('RN07: validates the values step', function (string $min, string $max, string $field): void {
    Livewire::actingAs(User::factory()->create())->test(Create::class)
        ->set('form.title', 'Natal')
        ->set('form.eventDate', now()->addDay()->toDateString())
        ->call('next')
        ->set('form.minValue', $min)
        ->set('form.maxValue', $max)
        ->call('next')
        ->assertHasErrors([$field])
        ->assertSet('step', 2);
})->with([
    ['', '100,00', 'form.minValue'],
    ['abc', '100,00', 'form.minValue'],
    ['50,00', '0,00', 'form.maxValue'],
    ['100,00', '50,00', 'form.maxValue'],
    ['0', '200.000,00', 'form.maxValue'],
]);

it('RN07: shows the value range message', function (): void {
    Livewire::actingAs(User::factory()->create())->test(Create::class)
        ->set('form.title', 'Natal')
        ->set('form.eventDate', now()->addDay()->toDateString())
        ->call('next')
        ->set('form.minValue', '100,00')
        ->set('form.maxValue', '50,00')
        ->call('next')
        ->assertSee('O valor máximo deve ser maior ou igual ao mínimo.');
});

it('applies a quick value range and goes back keeping the data', function (): void {
    Livewire::actingAs(User::factory()->create())->test(Create::class)
        ->call('applyRange', 30, 50)
        ->assertSet('form.minValue', '30,00')
        ->assertSet('form.maxValue', '50,00')
        ->set('step', 2)
        ->call('back')
        ->call('back')
        ->assertSet('step', 1);
});

it('RN12: blocks invalid, own and too many e-mails', function (string $emails, string $message): void {
    wizard()
        ->set('emails', $emails)
        ->call('next')
        ->assertHasErrors('emails')
        ->assertSet('step', 3)
        ->assertSee($message);
})->with([
    ['bia@email.com, nao-e-email', 'Corrija os e-mails inválidos: nao-e-email.'],
    ['ANA@email.com', 'Você não precisa se convidar.'],
    [implode(',', array_map(fn (int $i): string => "p{$i}@email.com", range(1, 101))), 'O limite é de 100 convites'],
]);

it('highlights invalid e-mails as they are typed', function (): void {
    wizard()->set('emails', 'bia@email.com nao-e-email')->assertSeeHtml('data-invalid="true"');
});

it('shows a toast when the domain refuses the group', function (): void {
    $component = wizard()->call('next');
    $component->set('form.eventDate', now()->subDay()->toDateString())->call('save')->assertHasErrors('form.eventDate');

    expect(Group::query()->count())->toBe(0);
});

it('turns a domain refusal during creation into an error toast', function (): void {
    Group::creating(function (): never {
        throw GroupException::notOpen();
    });

    wizard()->call('next')->call('save')
        ->assertDispatched('ts-ui:toast')
        ->assertNoRedirect();

    expect(Group::query()->count())->toBe(0);
});
