<?php

declare(strict_types=1);

namespace App\Data;

final readonly class DrawReadiness
{
    /**
     * @param  list<string>  $incompleteWishlists
     * @param  list<string>  $unverifiedEmails
     */
    public function __construct(
        public int $participantsCount,
        public int $minParticipants,
        public array $incompleteWishlists,
        public array $unverifiedEmails,
        public int $pendingInvitationsCount,
    ) {}

    public function hasEnoughParticipants(): bool
    {
        return $this->participantsCount >= $this->minParticipants;
    }

    public function completeWishlistsCount(): int
    {
        return $this->participantsCount - count($this->incompleteWishlists);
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

        if ($this->incompleteWishlists !== []) {
            $reasons[] = __('Listas de desejos incompletas: :names.', ['names' => implode(', ', $this->incompleteWishlists)]);
        }

        if ($this->unverifiedEmails !== []) {
            $reasons[] = __('E-mails não confirmados: :names.', ['names' => implode(', ', $this->unverifiedEmails)]);
        }

        return $reasons;
    }
}
