<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Livewire\Concerns\RedirectsWithToast;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Confirme seu e-mail')]
final class VerifyEmail extends Component
{
    use RedirectsWithToast;

    public function mount(): void
    {
        if ($this->user()->hasVerifiedEmail()) {
            $this->redirectRoute('home', navigate: true);
        }
    }

    public function resend(): void
    {
        $key = 'verify-email|'.$this->user()->id;

        if (RateLimiter::tooManyAttempts($key, 1)) {
            $this->failure(__('Aguarde :seconds segundos para reenviar.', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, 60);

        $this->user()->sendEmailVerificationNotification();

        $this->success(__('Enviamos um novo link de confirmação.'));
    }

    public function render(): View
    {
        return view('livewire.auth.verify-email', ['email' => $this->user()->email]);
    }

    private function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
