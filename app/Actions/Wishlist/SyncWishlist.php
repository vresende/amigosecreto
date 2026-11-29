<?php

declare(strict_types=1);

namespace App\Actions\Wishlist;

use App\Data\WishlistItemData;
use App\Exceptions\Domain\WishlistException;
use App\Models\Participant;
use App\Models\WishlistItem;
use App\Support\Url;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final readonly class SyncWishlist
{
    /**
     * @param  list<WishlistItemData>  $items
     * @return Collection<int, WishlistItem>
     */
    public function handle(Participant $participant, array $items): Collection
    {
        if ($participant->group->isCancelled()) {
            throw WishlistException::groupCancelled();
        }

        if (count($items) < Participant::MIN_WISHLIST_ITEMS || count($items) > Participant::MAX_WISHLIST_ITEMS) {
            throw WishlistException::invalidCount(Participant::MIN_WISHLIST_ITEMS, Participant::MAX_WISHLIST_ITEMS);
        }

        $seen = [];

        foreach ($items as $item) {
            $url = trim($item->url);

            if (! Url::isHttp($url)) {
                throw WishlistException::invalidUrl($url);
            }

            $normalized = rtrim($url, '/');

            if (in_array($normalized, $seen, true)) {
                throw WishlistException::duplicateUrl($url);
            }

            $seen[] = $normalized;
        }

        return DB::transaction(function () use ($participant, $items): Collection {
            $participant->wishlistItems()->delete();

            foreach ($items as $index => $item) {
                $participant->wishlistItems()->create([
                    'url' => trim($item->url),
                    'label' => filled($item->label) ? trim($item->label) : null,
                    'position' => $index + 1,
                ]);
            }

            return $participant->wishlistItems()->get();
        });
    }
}
