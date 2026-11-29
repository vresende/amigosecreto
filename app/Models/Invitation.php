<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Models\Concerns\HasUlidRouteKey;
use Carbon\CarbonImmutable;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $ulid
 * @property int $group_id
 * @property int $invited_by_id
 * @property string $email
 * @property string $token_hash
 * @property InvitationStatus $status
 * @property int|null $accepted_by_id
 * @property CarbonImmutable $last_sent_at
 * @property CarbonImmutable|null $accepted_at
 * @property CarbonImmutable|null $revoked_at
 * @property-read Group $group
 * @property-read User $inviter
 */
#[Fillable([
    'group_id', 'invited_by_id', 'email', 'token_hash', 'status', 'accepted_by_id',
    'last_sent_at', 'accepted_at', 'revoked_at',
])]
final class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    use HasUlidRouteKey;

    public const int RESEND_INTERVAL_MINUTES = 10;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }

    public function isPending(): bool
    {
        return $this->status === InvitationStatus::Pending;
    }

    public function resendAvailableAt(): CarbonImmutable
    {
        return $this->last_sent_at->addMinutes(self::RESEND_INTERVAL_MINUTES);
    }

    public function canBeResent(): bool
    {
        return $this->resendAvailableAt()->lessThanOrEqualTo(CarbonImmutable::now());
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @param  Builder<self>  $query
     */
    protected function scopePending(Builder $query): void
    {
        $query->where('status', InvitationStatus::Pending->value);
    }

    /**
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: static fn (string $value): string => User::normalizeEmail($value),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'last_sent_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }
}
