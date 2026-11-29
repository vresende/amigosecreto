<?php

declare(strict_types=1);

use App\Support\EmailList;
use App\Support\Url;

it('parses e-mail lists with any separator, trimming, lowercasing and de-duplicating', function (): void {
    expect(EmailList::parse([" Bia@Email.com, caio@email.com;dani@email.com\nBIA@email.com  edu@email.com ", '']))
        ->toBe(['bia@email.com', 'caio@email.com', 'dani@email.com', 'edu@email.com']);
});

it('accepts only http and https urls up to 2048 chars', function (string $url, bool $valid): void {
    expect(Url::isHttp($url))->toBe($valid);
})->with([
    ['https://loja.com/produto', true],
    ['http://loja.com', true],
    ['HTTPS://loja.com', true],
    ['ftp://loja.com', false],
    ['javascript:alert(1)', false],
    ['loja.com/produto', false],
    ['https://', false],
    ['https://loja.com/'.str_repeat('a', 2040), false],
]);
