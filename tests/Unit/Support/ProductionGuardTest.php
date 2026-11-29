<?php

declare(strict_types=1);

use App\Support\ProductionGuard;

it('does nothing outside production', function (): void {
    ProductionGuard::check(false, 'log', true);
})->throwsNoExceptions();

it('accepts a safe production configuration', function (): void {
    ProductionGuard::check(true, 'smtp', false);
})->throwsNoExceptions();

it('RN31: refuses to log or discard mail in production', function (string $mailer): void {
    ProductionGuard::check(true, $mailer, false);
})->with(['log', 'array'])->throws(RuntimeException::class, 'MAIL_MAILER');

it('refuses debug mode in production', function (): void {
    ProductionGuard::check(true, 'smtp', true);
})->throws(RuntimeException::class, 'APP_DEBUG');
