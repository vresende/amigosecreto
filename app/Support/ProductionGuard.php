<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Refuses to boot a production app with settings that would leak the draw results
 * (mail written to logs) or internals (debug pages). See RN31 and specs/tasks/T12.
 */
final class ProductionGuard
{
    public static function check(bool $isProduction, mixed $mailer, mixed $debug): void
    {
        if (! $isProduction) {
            return;
        }

        if (in_array($mailer, ['log', 'array'], true)) {
            throw new RuntimeException('MAIL_MAILER cannot be "log" or "array" in production: the draw results would be written outside the recipient inbox.');
        }

        if ($debug === true) {
            throw new RuntimeException('APP_DEBUG must be false in production.');
        }
    }
}
