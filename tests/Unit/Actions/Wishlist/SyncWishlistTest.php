<?php

declare(strict_types=1);

use App\Actions\Wishlist\SyncWishlist;
use App\Data\WishlistItemData;
use App\Exceptions\Domain\WishlistException;
use App\Models\Group;
use App\Models\Participant;

function items(int $count): array
{
    return array_map(fn (int $i): WishlistItemData => new WishlistItemData("https://loja.com/produto-{$i}", $i === 1 ? ' Livro ' : null), range(1, $count));
}

it('RN22: replaces the list keeping the order as position', function (int $count): void {
    $participant = Participant::factory()->withWishlist(4)->create();

    $saved = resolve(SyncWishlist::class)->handle($participant, items($count));

    expect($saved)->toHaveCount($count)
        ->and($saved->pluck('position')->all())->toBe(range(1, $count))
        ->and($saved->first()->label)->toBe('Livro')
        ->and($saved->last()->label)->toBeNull()
        ->and($participant->wishlistItems()->count())->toBe($count);
})->with([3, 4, 5]);

it('RN22: rejects lists outside 3..5 items', function (int $count): void {
    resolve(SyncWishlist::class)->handle(Participant::factory()->create(), items($count));
})->with([0, 1, 2, 6])->throws(WishlistException::class, 'de 3 a 5 links');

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
