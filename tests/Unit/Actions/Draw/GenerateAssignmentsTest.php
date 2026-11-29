<?php

declare(strict_types=1);

use App\Actions\Draw\GenerateAssignments;
use App\Exceptions\Domain\DrawException;
use Random\Engine\Mt19937;
use Random\Engine\Secure;
use Random\Randomizer;

function generator(int $seed): GenerateAssignments
{
    return new GenerateAssignments(new Randomizer(new Mt19937($seed)));
}

/**
 * @param  array<int, int>  $pairs
 */
function cycleLength(array $pairs): int
{
    $start = array_key_first($pairs);
    $current = $pairs[$start];
    $length = 1;

    while ($current !== $start) {
        $current = $pairs[$current];
        $length++;
    }

    return $length;
}

it('RN29: never assigns someone to themselves and forms a single cycle', function (int $size): void {
    $ids = range(100, 99 + $size);

    foreach (range(1, 1000) as $seed) {
        $pairs = generator($seed * $size)->handle($ids);

        foreach ($pairs as $giver => $receiver) {
            expect($giver)->not->toBe($receiver);
        }

        $givers = array_keys($pairs);
        $receivers = array_values($pairs);
        sort($givers);
        sort($receivers);

        expect($givers)->toBe($ids)
            ->and($receivers)->toBe($ids)
            ->and(cycleLength($pairs))->toBe($size);
    }
})->with([3, 4, 5, 7, 10, 25, 50]);

it('RN30: distributes receivers uniformly among the other participants', function (): void {
    $ids = [1, 2, 3, 4, 5];
    $counts = [2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $runs = 20_000;
    $action = generator(42);

    for ($i = 0; $i < $runs; $i++) {
        $counts[$action->handle($ids)[1]]++;
    }

    foreach ($counts as $count) {
        expect($count / $runs)->toBeGreaterThan(0.23)->toBeLessThan(0.27);
    }
});

it('is deterministic for a fixed seed', function (): void {
    expect(generator(7)->handle([1, 2, 3, 4]))->toBe(generator(7)->handle([1, 2, 3, 4]));
});

it('uses a CSPRNG by default', function (): void {
    $randomizer = resolve(Randomizer::class);

    expect($randomizer->engine)->toBeInstanceOf(Secure::class)
        ->and(resolve(GenerateAssignments::class)->handle([1, 2, 3]))->toHaveCount(3);
});

it('RN26: requires at least 3 participants', function (): void {
    generator(1)->handle([1, 2]);
})->throws(DrawException::class, 'pelo menos 3 participantes');

it('rejects duplicated ids', function (): void {
    generator(1)->handle([1, 2, 2]);
})->throws(InvalidArgumentException::class);
