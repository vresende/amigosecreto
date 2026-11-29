<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class InvitationException extends DomainException
{
    public static function groupNotOpen(): self
    {
        return new self(__('Só é possível convidar pessoas enquanto o amigo secreto está aberto.'));
    }

    public static function selfInvite(): self
    {
        return new self(__('Você não precisa se convidar.'));
    }

    public static function alreadyParticipant(string $email): self
    {
        return new self(__(':email já participa deste amigo secreto.', ['email' => $email]));
    }

    public static function alreadyInvited(string $email): self
    {
        return new self(__(':email já foi convidado(a).', ['email' => $email]));
    }

    public static function invalidEmail(string $email): self
    {
        return new self(__(':email não é um e-mail válido.', ['email' => $email]));
    }

    public static function limitExceeded(int $limit): self
    {
        return new self(__('O limite é de :limit convites por amigo secreto.', ['limit' => $limit]));
    }

    public static function notPending(): self
    {
        return new self(__('Este convite não está mais pendente.'));
    }

    public static function resendTooSoon(int $minutes): self
    {
        return new self(__('Aguarde :minutes min para reenviar este convite.', ['minutes' => $minutes]));
    }

    public static function invalid(): self
    {
        return new self(__('Este convite não é mais válido.'));
    }

    public static function emailMismatch(string $email): self
    {
        return new self(__('Este convite foi enviado para :email.', ['email' => $email]));
    }

    public static function accountExists(): self
    {
        return new self(__('Já existe uma conta com este e-mail. Entre para aceitar o convite.'));
    }
}
