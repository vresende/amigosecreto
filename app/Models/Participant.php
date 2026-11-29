<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUlidRouteKey;
use Carbon\CarbonImmutable;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $ulid
 * @property int $group_id
 * @property int $user_id
 * @property CarbonImmutable $joined_at
 * @property CarbonImmutable|null $verification_requested_at
 * @property CarbonImmutable|null $ready_at
 * @property int|null $wishlist_items_count
 * @property-read Group $group
 * @property-read User $user
 * @property-read Collection<int, WishlistItem> $wishlistItems
 * @property-read Assignment|null $givenAssignment
 */
#[Fillable(['group_id', 'user_id', 'joined_at', 'verification_requested_at', 'ready_at'])]
final class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory;

    use HasUlidRouteKey;

    public const int MIN_WISHLIST_ITEMS = 1;

    public const int MAX_WISHLIST_ITEMS = 5;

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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<WishlistItem, $this>
     */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class)->orderBy('position');
    }

    /**
     * @return HasOne<Assignment, $this>
     */
    public function givenAssignment(): HasOne
    {
        return $this->hasOne(Assignment::class, 'giver_participant_id');
    }

    public function wishlistCount(): int
    {
        return $this->wishlist_items_count ?? $this->wishlistItems()->count();
    }

    public function hasWishlist(): bool
    {
        return $this->wishlistCount() >= self::MIN_WISHLIST_ITEMS;
    }

    /**
     * RN41: the participant marked themselves as ready and has at least one wishlist item.
     */
    public function isReady(): bool
    {
        return $this->ready_at !== null && $this->hasWishlist();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'immutable_datetime',
            'verification_requested_at' => 'immutable_datetime',
            'ready_at' => 'immutable_datetime',
        ];
    }
}
