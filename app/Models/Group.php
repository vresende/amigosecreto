<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GroupStatus;
use App\Models\Concerns\HasUlidRouteKey;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property int $owner_id
 * @property string $title
 * @property string|null $description
 * @property CarbonImmutable $event_date
 * @property int $min_value_cents
 * @property int $max_value_cents
 * @property GroupStatus $status
 * @property CarbonImmutable|null $drawn_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $share_token
 * @property string|null $share_token_hash
 * @property bool $share_link_enabled
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User $owner
 * @property-read Collection<int, Participant> $participants
 * @property-read Collection<int, Invitation> $invitations
 * @property-read Collection<int, Assignment> $assignments
 */
#[Fillable([
    'owner_id', 'title', 'description', 'event_date', 'min_value_cents', 'max_value_cents',
    'status', 'drawn_at', 'cancelled_at', 'share_token', 'share_token_hash', 'share_link_enabled',
])]
final class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    use HasUlidRouteKey;

    public const int MIN_PARTICIPANTS = 3;

    public const int MAX_PARTICIPANTS = 100;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'open',
        'share_link_enabled' => true,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function participantFor(User $user): ?Participant
    {
        return $this->participants()->where('user_id', $user->id)->first();
    }

    public function hasParticipant(User $user): bool
    {
        return $this->participants()->where('user_id', $user->id)->exists();
    }

    public function isOpen(): bool
    {
        return $this->status === GroupStatus::Open;
    }

    public function isDrawn(): bool
    {
        return $this->status === GroupStatus::Drawn;
    }

    public function isCancelled(): bool
    {
        return $this->status === GroupStatus::Cancelled;
    }

    public function valueRange(): string
    {
        return Money::range($this->min_value_cents, $this->max_value_cents);
    }

    public function shareUrl(): ?string
    {
        if (! $this->isOpen() || ! $this->share_link_enabled || $this->share_token === null) {
            return null;
        }

        return route('groups.join', $this->share_token);
    }

    public function daysUntilEvent(): int
    {
        return (int) max(0, CarbonImmutable::today()->diffInDays($this->event_date, false));
    }

    /**
     * @param  Builder<self>  $query
     */
    protected function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $query) use ($user): void {
            $query->where('owner_id', $user->id)
                ->orWhereHas('participants', fn (Builder $q) => $q->where('user_id', $user->id));
        });
    }

    /**
     * @param  Builder<self>  $query
     */
    protected function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('owner_id', $user->id);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'immutable_date',
            'min_value_cents' => 'integer',
            'max_value_cents' => 'integer',
            'status' => GroupStatus::class,
            'drawn_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'share_token' => 'encrypted',
            'share_link_enabled' => 'boolean',
        ];
    }
}
