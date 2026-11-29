<?php

declare(strict_types=1);

namespace App\Actions\ShareLink;

use App\Exceptions\Domain\GroupException;
use App\Models\Participant;
use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class ResendVerificationToParticipant
{
    public const int INTERVAL_MINUTES = 10;

    public function handle(Participant $participant, User $actor): void
    {
        if (! $participant->group->isOwnedBy($actor)) {
            throw GroupException::notOwner();
        }

        if ($participant->user->hasVerifiedEmail()) {
            throw GroupException::alreadyVerified();
        }

        $availableAt = $participant->verification_requested_at?->addMinutes(self::INTERVAL_MINUTES);

        if ($availableAt instanceof CarbonImmutable && $availableAt->isFuture()) {
            throw GroupException::resendTooSoon(max(1, (int) ceil(CarbonImmutable::now()->diffInSeconds($availableAt) / 60)));
        }

        $participant->user->sendEmailVerificationNotification();

        $participant->update(['verification_requested_at' => now()]);
    }
}
