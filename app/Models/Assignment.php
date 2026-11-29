<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationStatus;
use App\Models\Concerns\HasUlidRouteKey;
use Carbon\CarbonImmutable;
use Database\Factories\AssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $ulid
 * @property int $group_id
 * @property int $giver_participant_id
 * @property string $receiver_participant_id
 * @property NotificationStatus $notification_status
 * @property CarbonImmutable|null $notified_at
 * @property CarbonImmutable|null $last_requested_at
 * @property-read Group $group
 * @property-read Participant $giver
 */
#[Fillable([
    'group_id', 'giver_participant_id', 'receiver_participant_id',
    'notification_status', 'notified_at', 'last_requested_at',
])]
final class Assignment extends Model
{
    /** @use HasFactory<AssignmentFactory> */
    use HasFactory;

    use HasUlidRouteKey;

    public const int RESEND_INTERVAL_MINUTES = 10;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'notification_status' => 'pending',
    ];

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function giver(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'giver_participant_id');
    }

    public function receiverId(): int
    {
        return (int) $this->receiver_participant_id;
    }

    public function receiver(): Participant
    {
        return Participant::query()
            ->whereKey($this->receiverId())
            ->where('group_id', $this->group_id)
            ->with(['user', 'wishlistItems'])
            ->firstOrFail();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'receiver_participant_id' => 'encrypted',
            'notification_status' => NotificationStatus::class,
            'notified_at' => 'immutable_datetime',
            'last_requested_at' => 'immutable_datetime',
        ];
    }
}
