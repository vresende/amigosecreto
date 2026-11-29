<?php

declare(strict_types=1);

namespace App\Support;

final class Url
{
    public const int MAX_LENGTH = 2048;

    public static function isHttp(string $url): bool
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);

        return strlen($url) <= self::MAX_LENGTH
            && in_array(is_string($scheme) ? strtolower($scheme) : null, ['http', 'https'], true)
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
