<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NotificationStatus;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
final class AssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory()->drawn(),
            'giver_participant_id' => Participant::factory(),
            'receiver_participant_id' => '0',
            'notification_status' => NotificationStatus::Pending,
        ];
    }
}
