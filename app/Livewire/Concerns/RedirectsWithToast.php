<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Exceptions\Domain\DomainException;
use Closure;
use TallStackUi\Traits\Interactions;

trait RedirectsWithToast
{
    use Interactions;

    protected function success(string $message): void
    {
        $this->toast()->success($message)->send();
    }

    protected function failure(string $message): void
    {
        $this->toast()->error($message)->send();
    }

    protected function flashSuccess(string $message): void
    {
        $this->toast()->success($message)->flash()->send();
    }

    /**
     * Runs a domain operation, turning a DomainException into an error toast.
     *
     * @param  Closure(): mixed  $operation
     */
    protected function attempt(Closure $operation): bool
    {
        try {
            $operation();
        } catch (DomainException $exception) {
            $this->failure($exception->getMessage());

            return false;
        }

        return true;
    }
}
