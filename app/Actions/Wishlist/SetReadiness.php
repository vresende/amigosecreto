<?php

declare(strict_types=1);

namespace App\Actions\Wishlist;

use App\Exceptions\Domain\WishlistException;
use App\Models\Participant;

final readonly class SetReadiness
{
    /**
     * RN41: a participant marks (or unmarks) themselves as ready for the draw.
     */
    public function handle(Participant $participant, bool $ready): void
    {
        if (! $participant->group->isOpen()) {
            throw WishlistException::readinessLocked();
        }

        if ($ready && ! $participant->hasWishlist()) {
            throw WishlistException::emptyList();
        }

        $participant->update(['ready_at' => $ready ? ($participant->ready_at ?? now()) : null]);
    }
}
