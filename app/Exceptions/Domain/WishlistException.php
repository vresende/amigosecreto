<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class WishlistException extends DomainException
{
    public static function invalidCount(int $min, int $max): self
    {
        return new self(__('A lista de desejos deve ter de :min a :max links.', ['min' => $min, 'max' => $max]));
    }

    public static function invalidUrl(string $url): self
    {
        return new self(__('O link :url deve começar com http:// ou https://.', ['url' => $url]));
    }

    public static function duplicateUrl(string $url): self
    {
        return new self(__('O link :url está repetido na lista.', ['url' => $url]));
    }

    public static function emptyList(): self
    {
        return new self(__('Adicione pelo menos um link antes de marcar que está pronto(a).'));
    }

    public static function readinessLocked(): self
    {
        return new self(__('Só é possível mudar a prontidão enquanto o amigo secreto está aberto.'));
    }

    public static function groupCancelled(): self
    {
        return new self(__('Este amigo secreto foi cancelado.'));
    }
}
