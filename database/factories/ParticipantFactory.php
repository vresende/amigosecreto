<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
final class ParticipantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'user_id' => User::factory(),
            'joined_at' => now(),
        ];
    }

    /**
     * Creates $items wishlist entries; the participant is marked ready (RN41) when $ready and the list is not empty.
     */
    public function withWishlist(int $items = 3, bool $ready = true): static
    {
        return $this->afterCreating(function (Participant $participant) use ($items, $ready): void {
            for ($position = 1; $position <= $items; $position++) {
                WishlistItem::factory()->for($participant)->create(['position' => $position]);
            }

            if ($ready && $items > 0) {
                $participant->update(['ready_at' => now()]);
            }
        });
    }
}
