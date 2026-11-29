<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public const int MAX_CENTS = 10_000_000;

    /**
     * Converts a Brazilian formatted amount ("1.234,56", "1234,56", "1234.56", "R$ 50") into cents.
     */
    public static function toCents(string $amount): int
    {
        $value = trim(str_replace(['R$', ' ', "\u{A0}"], '', $amount));

        if ($value === '' || preg_match('/^\d{1,3}(\.\d{3})*(,\d{1,2})?$|^\d+([.,]\d{1,2})?$/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid amount [%s].', $amount));
        }

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $value) === 1) {
            $value = str_replace('.', '', $value);
        }

        return (int) round(((float) $value) * 100);
    }

    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    public static function range(int $minCents, int $maxCents): string
    {
        return __(':min a :max', ['min' => self::format($minCents), 'max' => self::format($maxCents)]);
    }

    /**
     * Formats cents to the input representation used by forms ("1.234,56").
     */
    public static function toInput(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.');
    }
}
