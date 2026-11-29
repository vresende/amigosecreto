<?php

declare(strict_types=1);

namespace App\Actions\Draw;

use App\Enums\NotificationStatus;
use App\Exceptions\Domain\DrawException;
use App\Jobs\SendAssignmentEmail;
use App\Models\Assignment;
use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class ResendAssignmentNotification
{
    /**
     * Re-sends the result e-mail, always to the giver itself (RN33).
     */
    public function handle(Assignment $assignment, User $actor): void
    {
        if (! $assignment->group->isOwnedBy($actor)) {
            throw DrawException::notOwner();
        }

        if (! $assignment->group->isDrawn()) {
            throw DrawException::notDrawn();
        }

        $availableAt = $assignment->last_requested_at?->addMinutes(Assignment::RESEND_INTERVAL_MINUTES);

        if ($availableAt instanceof CarbonImmutable && $availableAt->isFuture()) {
            throw DrawException::resendTooSoon(max(1, (int) ceil(CarbonImmutable::now()->diffInSeconds($availableAt) / 60)));
        }

        $assignment->update([
            'notification_status' => NotificationStatus::Pending,
            'last_requested_at' => now(),
        ]);

        dispatch(new SendAssignmentEmail($assignment));
    }
}
