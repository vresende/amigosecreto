<?php

declare(strict_types=1);

use App\Actions\Wishlist\SetReadiness;
use App\Actions\Wishlist\SyncWishlist;
use App\Data\WishlistItemData;
use App\Exceptions\Domain\WishlistException;
use App\Models\Group;
use App\Models\Participant;

function items(int $count): array
{
    if ($count === 0) {
        return [];
    }

    return array_map(fn (int $i): WishlistItemData => new WishlistItemData("https://loja.com/produto-{$i}", $i === 1 ? ' Livro ' : null), range(1, $count));
}

it('RN22: replaces the list keeping the order as position', function (int $count): void {
    $participant = Participant::factory()->withWishlist(4)->create();

    $saved = resolve(SyncWishlist::class)->handle($participant, items($count));

    expect($saved)->toHaveCount($count)
        ->and($saved->pluck('position')->all())->toBe(range(1, $count))
        ->and($saved->first()->label)->toBe('Livro')
        ->and($participant->wishlistItems()->count())->toBe($count);
})->with([1, 3, 5]);

it('RN22: rejects lists outside 1..5 items', function (int $count): void {
    resolve(SyncWishlist::class)->handle(Participant::factory()->create(), items($count));
})->with([0, 6])->throws(WishlistException::class, 'de 1 a 5 links');

it('RN22: rejects non http urls', function (string $url): void {
    $list = items(3);
    $list[1] = new WishlistItemData($url);

    resolve(SyncWishlist::class)->handle(Participant::factory()->create(), $list);
})->with(['ftp://loja.com', 'javascript:alert(1)', 'loja.com/x', 'https://loja.com/'.str_repeat('a', 2040)])
    ->throws(WishlistException::class, 'deve começar com http');

it('RN23: rejects duplicated urls, ignoring trailing slashes', function (): void {
    $list = items(3);
    $list[2] = new WishlistItemData('https://loja.com/produto-1/');

    resolve(SyncWishlist::class)->handle(Participant::factory()->create(), $list);
})->throws(WishlistException::class, 'repetido');

it('RN24: allows editing after the draw but not in cancelled groups', function (): void {
    $drawn = Participant::factory()->for(Group::factory()->drawn())->create();
    expect(resolve(SyncWishlist::class)->handle($drawn, items(3)))->toHaveCount(3);

    resolve(SyncWishlist::class)->handle(Participant::factory()->for(Group::factory()->cancelled())->create(), items(3));
})->throws(WishlistException::class, 'cancelado');

describe('SetReadiness', function (): void {
    it('RN41: marks and unmarks a participant with a wishlist', function (): void {
        $participant = Participant::factory()->withWishlist(1, ready: false)->create();

        resolve(SetReadiness::class)->handle($participant, true);
        $markedAt = $participant->fresh()->ready_at;
        expect($participant->fresh()->isReady())->toBeTrue();

        $this->travel(5)->minutes();
        resolve(SetReadiness::class)->handle($participant->fresh(), true);
        expect($participant->fresh()->ready_at?->equalTo($markedAt))->toBeTrue();

        resolve(SetReadiness::class)->handle($participant->fresh(), false);
        expect($participant->fresh()->ready_at)->toBeNull();
    });

    it('RN41: requires at least one link to be ready', function (): void {
        resolve(SetReadiness::class)->handle(Participant::factory()->create(), true);
    })->throws(WishlistException::class, 'pelo menos um link');

    it('RN41: allows unmarking an empty list', function (): void {
        $participant = Participant::factory()->create(['ready_at' => now()]);

        resolve(SetReadiness::class)->handle($participant, false);

        expect($participant->fresh()->ready_at)->toBeNull();
    });

    it('RN41: only changes readiness while the group is open', function (): void {
        resolve(SetReadiness::class)->handle(Participant::factory()->for(Group::factory()->drawn())->withWishlist(1)->create(), false);
    })->throws(WishlistException::class, 'enquanto o amigo secreto está aberto');
});
