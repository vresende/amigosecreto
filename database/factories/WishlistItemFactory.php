<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Participant;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WishlistItem>
 */
final class WishlistItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'participant_id' => Participant::factory(),
            'url' => 'https://loja.example.com/produto/'.fake()->unique()->numberBetween(1, 9_999_999),
            'label' => fake()->randomElement([null, 'Livro', 'Caneca', 'Fone de ouvido', 'Camiseta']),
            'position' => 1,
        ];
    }
}
