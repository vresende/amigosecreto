<?php

declare(strict_types=1);

use App\Support\Money;

it('converts brazilian amounts to cents', function (string $input, int $cents): void {
    expect(Money::toCents($input))->toBe($cents);
})->with([
    ['0', 0],
    ['0,00', 0],
    ['50', 5000],
    ['50,5', 5050],
    ['1234,56', 123456],
    ['1.234,56', 123456],
    ['1.234', 123400],
    ['1234.56', 123456],
    ['R$ 1.000,00', 100000],
    [' 99,99 ', 9999],
    ['100.000,00', 10000000],
]);

it('rejects invalid amounts', function (string $input): void {
    Money::toCents($input);
})->with(['', 'abc', '1,2,3', '12,345', '-10', 'R$'])->throws(InvalidArgumentException::class);

it('formats cents as BRL', function (): void {
    expect(Money::format(0))->toBe('R$ 0,00')
        ->and(Money::format(123456))->toBe('R$ 1.234,56')
        ->and(Money::toInput(5000))->toBe('50,00')
        ->and(Money::range(5000, 10000))->toBe('R$ 50,00 a R$ 100,00');
});
