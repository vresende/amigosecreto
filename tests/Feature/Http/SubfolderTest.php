<?php

declare(strict_types=1);

use App\Support\TallStackUiAssets;

it('prefixes TallStackUI assets with the base url so the app works from a subfolder', function (): void {
    $tags = (string) TallStackUiAssets::tags('http://exemplo.test/amigosecreto/');

    expect($tags)->toContain('src="http://exemplo.test/amigosecreto/tallstackui/script/')
        ->and($tags)->not->toContain('src="/tallstackui/')
        ->and($tags)->not->toContain('href="/tallstackui/');
});

it('defaults to the current base url and exposes it to the front-end', function (): void {
    expect((string) TallStackUiAssets::tags())->toContain('src="'.url('/').'/tallstackui/');

    $this->get('/entrar')->assertSee('<meta name="app-base" content="'.url('/').'/">', false);
});

it('keeps PWA files relative to the app folder', function (): void {
    $manifest = (string) file_get_contents(public_path('manifest.webmanifest'));
    $worker = (string) file_get_contents(public_path('sw.js'));
    $offline = (string) file_get_contents(public_path('offline.html'));

    expect($manifest)->not->toContain('"/')
        ->and($worker)->not->toContain("'/")
        ->and($offline)->not->toContain('src="/');
});
