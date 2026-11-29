<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\URL;

it('sends security headers', function (): void {
    $this->get('/entrar')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('redirects the root according to authentication', function (): void {
    $this->get('/')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('home'));
});

it('protects authenticated pages and redirects logged users away from guest pages', function (): void {
    $this->get(route('home'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('home'));
});

it('RN04: requires a verified e-mail to create groups', function (): void {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('groups.create'))
        ->assertRedirect(route('verification.notice'));
});

it('verifies the e-mail through the signed link', function (): void {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->actingAs($user)->get($url)->assertRedirect(route('home'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('logs out', function (): void {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('serves the PWA manifest and offline page', function (): void {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);

    expect($manifest['display'])->toBe('standalone')
        ->and($manifest['theme_color'])->toBe('#7367f0')
        ->and(file_exists(public_path('offline.html')))->toBeTrue()
        ->and(file_exists(public_path('sw.js')))->toBeTrue();

    $this->get('/entrar')->assertSee('manifest.webmanifest', false);
});

it('registers the scheduled queue worker for shared hosting', function (): void {
    $events = collect(resolve(Schedule::class)->events());

    $worker = $events->first(fn ($event): bool => str_contains((string) $event->command, 'queue:work'));

    expect($worker)->not->toBeNull()
        ->and($worker->expression)->toBe('* * * * *')
        ->and($worker->withoutOverlapping)->toBeTrue()
        ->and($events->contains(fn ($event): bool => str_contains((string) $event->command, 'queue:prune-failed')))->toBeTrue()
        ->and($events->contains(fn ($event): bool => str_contains((string) $event->command, 'auth:clear-resets')))->toBeTrue();
});
