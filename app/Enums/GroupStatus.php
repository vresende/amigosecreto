<?php

declare(strict_types=1);

namespace App\Enums;

enum GroupStatus: string
{
    case Open = 'open';
    case Drawn = 'drawn';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Aberto'),
            self::Drawn => __('Sorteado'),
            self::Cancelled => __('Cancelado'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'primary',
            self::Drawn => 'success',
            self::Cancelled => 'secondary',
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return $this === self::Open && $to !== self::Open;
    }
}
