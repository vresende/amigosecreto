<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class GroupException extends DomainException
{
    public static function invalidDate(): self
    {
        return new self(__('A data do evento deve ser hoje ou uma data futura.'));
    }

    public static function invalidValueRange(): self
    {
        return new self(__('O valor máximo deve ser maior ou igual ao mínimo.'));
    }

    public static function notOpen(): self
    {
        return new self(__('Este amigo secreto não está mais aberto.'));
    }

    public static function notEditable(): self
    {
        return new self(__('Este amigo secreto não pode mais ser editado.'));
    }

    public static function invalidTransition(): self
    {
        return new self(__('Não é possível alterar o status deste amigo secreto.'));
    }

    public static function cannotRemoveOwner(): self
    {
        return new self(__('O organizador não pode ser removido.'));
    }

    public static function ownerCannotLeave(): self
    {
        return new self(__('O organizador não pode sair do próprio amigo secreto.'));
    }

    public static function notOwner(): self
    {
        return new self(__('Somente o organizador pode fazer isso.'));
    }

    public static function shareLinkInvalid(): self
    {
        return new self(__('Este link de convite não está mais ativo.'));
    }

    public static function participantLimitReached(int $limit): self
    {
        return new self(__('Este amigo secreto atingiu o limite de :limit participantes.', ['limit' => $limit]));
    }

    public static function alreadyVerified(): self
    {
        return new self(__('Este participante já confirmou o e-mail.'));
    }

    public static function resendTooSoon(int $minutes): self
    {
        return new self(__('Aguarde :minutes min para reenviar.', ['minutes' => $minutes]));
    }
}
