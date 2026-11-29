<?php

declare(strict_types=1);

namespace App\Data;

final readonly class DrawReadiness
{
    /**
     * @param  list<string>  $notReady
     * @param  list<string>  $unverifiedEmails
     */
    public function __construct(
        public int $participantsCount,
        public int $minParticipants,
        public array $notReady,
        public array $unverifiedEmails,
        public int $pendingInvitationsCount,
    ) {}

    public function hasEnoughParticipants(): bool
    {
        return $this->participantsCount >= $this->minParticipants;
    }

    public function readyCount(): int
    {
        return $this->participantsCount - count($this->notReady);
    }

    public function verifiedEmailsCount(): int
    {
        return $this->participantsCount - count($this->unverifiedEmails);
    }

    public function isReady(): bool
    {
        return $this->blockingReasons() === [];
    }

    /**
     * @return list<string>
     */
    public function blockingReasons(): array
    {
        $reasons = [];

        if (! $this->hasEnoughParticipants()) {
            $reasons[] = __('São necessários pelo menos :min participantes.', ['min' => $this->minParticipants]);
        }

        if ($this->notReady !== []) {
            $reasons[] = __('Ainda não estão prontos: :names.', ['names' => implode(', ', $this->notReady)]);
        }

        if ($this->unverifiedEmails !== []) {
            $reasons[] = __('E-mails não confirmados: :names.', ['names' => implode(', ', $this->unverifiedEmails)]);
        }

        return $reasons;
    }
}
