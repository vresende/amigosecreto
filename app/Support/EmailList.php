<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class EmailList
{
    /**
     * Splits (comma, semicolon, whitespace), trims, lowercases and de-duplicates e-mails.
     *
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function parse(array $values): array
    {
        return array_values(collect($values)
            ->flatMap(fn (string $value): array => preg_split('/[\s,;]+/', $value) ?: [])
            ->map(fn (string $email): string => User::normalizeEmail($email))
            ->filter(fn (string $email): bool => $email !== '')
            ->unique()
            ->all());
    }
}
