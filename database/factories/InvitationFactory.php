<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
final class InvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'invited_by_id' => User::factory(),
            'email' => fake()->unique()->safeEmail(),
            'token_hash' => hash('sha256', Str::random(64)),
            'status' => InvitationStatus::Pending,
            'last_sent_at' => now()->subHour(),
        ];
    }

    public function withToken(string $token): static
    {
        return $this->state(fn (): array => ['token_hash' => hash('sha256', $token)]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => InvitationStatus::Pending]);
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => ['status' => InvitationStatus::Accepted, 'accepted_at' => now()]);
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => ['status' => InvitationStatus::Revoked, 'revoked_at' => now()]);
    }
}
