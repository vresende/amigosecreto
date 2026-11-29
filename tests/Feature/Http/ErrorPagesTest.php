<?php

declare(strict_types=1);

use App\Models\Group;
use App\Models\User;

it('renders branded error pages', function (int $code, string $title): void {
    $html = view("errors.{$code}")->render();

    expect($html)->toContain((string) $code)
        ->and($html)->toContain($title)
        ->and($html)->toContain('Ir para o início');
})->with([
    [403, 'Acesso negado'],
    [404, 'Página não encontrada'],
    [419, 'Sessão expirada'],
    [429, 'Muitas tentativas'],
    [500, 'Algo deu errado'],
    [503, 'Em manutenção'],
]);

it('uses them for real responses', function (): void {
    $this->get('/nao-existe')->assertNotFound()->assertSee('Página não encontrada');

    $this->actingAs(User::factory()->create())
        ->get(route('groups.show', Group::factory()->create()))
        ->assertForbidden()
        ->assertSee('Acesso negado');
});
