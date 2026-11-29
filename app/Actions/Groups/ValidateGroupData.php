<?php

declare(strict_types=1);

namespace App\Actions\Groups;

use App\Data\GroupData;
use App\Exceptions\Domain\GroupException;
use App\Support\Money;
use Carbon\CarbonImmutable;

final readonly class ValidateGroupData
{
    /**
     * Re-checks RN06 and RN07 at the domain level.
     *
     * @throws GroupException
     */
    public function handle(GroupData $data): void
    {
        if ($data->eventDate->startOfDay()->lessThan(CarbonImmutable::today())) {
            throw GroupException::invalidDate();
        }

        if ($data->minValueCents < 0
            || $data->maxValueCents <= 0
            || $data->maxValueCents < $data->minValueCents
            || $data->maxValueCents > Money::MAX_CENTS) {
            throw GroupException::invalidValueRange();
        }
    }
}
