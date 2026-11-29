<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class GroupData
{
    public function __construct(
        public string $title,
        public ?string $description,
        public CarbonImmutable $eventDate,
        public int $minValueCents,
        public int $maxValueCents,
        public bool $ownerParticipates,
    ) {}
}
