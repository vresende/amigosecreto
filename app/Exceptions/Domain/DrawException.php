<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class DrawException extends DomainException
{
    public static function notEnoughParticipants(int $min): self
    {
        return new self(__('São necessários pelo menos :min participantes.', ['min' => $min]));
    }

    public static function notOwner(): self
    {
        return new self(__('Somente o organizador pode realizar o sorteio.'));
    }

    public static function alreadyDrawn(): self
    {
        return new self(__('Este amigo secreto já foi sorteado.'));
    }

    public static function groupNotOpen(): self
    {
        return new self(__('Este amigo secreto não está aberto para sorteio.'));
    }

    /**
     * @param  list<string>  $reasons
     */
    public static function notReady(array $reasons): self
    {
        return new self(implode(' ', $reasons));
    }

    public static function notDrawn(): self
    {
        return new self(__('Este amigo secreto ainda não foi sorteado.'));
    }

    public static function resendTooSoon(int $minutes): self
    {
        return new self(__('Aguarde :minutes min para reenviar este e-mail.', ['minutes' => $minutes]));
    }
}
