<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @mixin Model
 */
trait HasUlidRouteKey
{
    public static function bootHasUlidRouteKey(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->getAttribute('ulid'))) {
                $model->setAttribute('ulid', Str::lower((string) Str::ulid()));
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}
