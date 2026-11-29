<?php

declare(strict_types=1);

use App\Livewire\Profile\Edit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('renders the profile page', function (): void {
    $this->actingAs(User::factory()->create(['name' => 'Ana Souza']))
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Ana Souza')
        ->assertSee('Aparência');
});

it('updates the profile', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Edit::class)
        ->set('name', 'Ana Maria')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->fresh()->name)->toBe('Ana Maria');

    Livewire::actingAs($user)->test(Edit::class)
        ->set('email', 'nova@email.com')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects an e-mail in use', function (): void {
    User::factory()->create(['email' => 'outra@email.com']);

    Livewire::actingAs(User::factory()->create())->test(Edit::class)
        ->set('email', 'outra@email.com')
        ->call('updateProfile')
        ->assertHasErrors('email');
});

it('changes the password', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Edit::class)
        ->set('current_password', 'password1')
        ->set('new_password', 'novaSenha9')
        ->set('new_password_confirmation', 'novaSenha9')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('current_password', '');

    expect(Hash::check('novaSenha9', $user->fresh()->password))->toBeTrue();
});

it('reports a wrong current password', function (): void {
    Livewire::actingAs(User::factory()->create())->test(Edit::class)
        ->set('current_password', 'errada')
        ->set('new_password', 'novaSenha9')
        ->set('new_password_confirmation', 'novaSenha9')
        ->call('updatePassword')
        ->assertHasErrors('current_password');
});

it('deletes the account', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Edit::class)
        ->set('delete_password', 'password1')
        ->call('deleteAccount')
        ->assertRedirect(route('login'));

    expect(User::query()->find($user->id))->toBeNull();
});

it('refuses to delete with the wrong password or validation errors', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Edit::class)->call('deleteAccount')->assertHasErrors('delete_password');
    Livewire::actingAs($user)->test(Edit::class)->set('delete_password', 'errada')->call('deleteAccount')->assertHasErrors('delete_password');

    expect(User::query()->find($user->id))->not->toBeNull();
});
