<?php

declare(strict_types=1);

use App\Data\DrawReadiness;

it('is ready when every requirement is met', function (): void {
    $readiness = new DrawReadiness(4, 3, [], [], 2);

    expect($readiness->isReady())->toBeTrue()
        ->and($readiness->blockingReasons())->toBe([])
        ->and($readiness->completeWishlistsCount())->toBe(4)
        ->and($readiness->verifiedEmailsCount())->toBe(4);
});

it('lists every blocking reason', function (): void {
    $readiness = new DrawReadiness(2, 3, ['Caio'], ['Edu'], 0);

    expect($readiness->isReady())->toBeFalse()
        ->and($readiness->hasEnoughParticipants())->toBeFalse()
        ->and($readiness->completeWishlistsCount())->toBe(1)
        ->and($readiness->verifiedEmailsCount())->toBe(1)
        ->and($readiness->blockingReasons())->toBe([
            'São necessários pelo menos 3 participantes.',
            'Listas de desejos incompletas: Caio.',
            'E-mails não confirmados: Edu.',
        ]);
});
