<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;
use Random\Engine\Secure;
use Random\Randomizer;

it('forces https and refuses unsafe settings in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    config(['mail.default' => 'smtp', 'app.debug' => false]);

    (new AppServiceProvider(app()))->boot();

    expect(URL::to('/inicio'))->toStartWith('https://');

    config(['mail.default' => 'log']);
    expect(fn () => (new AppServiceProvider(app()))->boot())->toThrow(RuntimeException::class);
});

it('binds a cryptographically secure randomizer', function (): void {
    expect(resolve(Randomizer::class)->engine)->toBeInstanceOf(Secure::class);
});
