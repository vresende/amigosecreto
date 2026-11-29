<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\WishlistItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $participant_id
 * @property string $url
 * @property string|null $label
 * @property int $position
 * @property-read Participant $participant
 */
#[Fillable(['participant_id', 'url', 'label', 'position'])]
final class WishlistItem extends Model
{
    /** @use HasFactory<WishlistItemFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function domain(): string
    {
        $host = parse_url($this->url, PHP_URL_HOST);

        return is_string($host) ? Str::after($host, 'www.') : $this->url;
    }

    public function displayLabel(): string
    {
        return filled($this->label) ? (string) $this->label : $this->domain();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
