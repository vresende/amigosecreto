<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Group>
 */
final class GroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $token = Str::random(48);

        return [
            'owner_id' => User::factory(),
            'title' => fake()->randomElement(['Natal da Família', 'Amigo Secreto da Firma', 'Turma da Faculdade']),
            'description' => null,
            'event_date' => now()->addMonth()->toDateString(),
            'min_value_cents' => 5000,
            'max_value_cents' => 10000,
            'status' => GroupStatus::Open,
            'share_token' => $token,
            'share_token_hash' => hash('sha256', $token),
            'share_link_enabled' => true,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (): array => ['status' => GroupStatus::Open]);
    }

    public function drawn(): static
    {
        return $this->state(fn (): array => ['status' => GroupStatus::Drawn, 'drawn_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => GroupStatus::Cancelled, 'cancelled_at' => now()]);
    }

    public function ownerParticipates(int $wishlistItems = 0): static
    {
        return $this->afterCreating(function (Group $group) use ($wishlistItems): void {
            Participant::factory()
                ->for($group)
                ->for($group->owner)
                ->withWishlist($wishlistItems)
                ->create();
        });
    }

    public function withParticipants(int $count, int $wishlistItems = 3): static
    {
        return $this->afterCreating(function (Group $group) use ($count, $wishlistItems): void {
            Participant::factory()
                ->count($count)
                ->for($group)
                ->withWishlist($wishlistItems)
                ->create();
        });
    }
}
