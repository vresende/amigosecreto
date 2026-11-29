<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Actions\Auth\SendPasswordResetLink;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Esqueci a senha')]
final class ForgotPassword extends Component
{
    #[Validate('required|string|email')]
    public string $email = '';

    public bool $sent = false;

    public function send(SendPasswordResetLink $sendLink): void
    {
        $this->validate();

        $key = 'forgot-password|'.User::normalizeEmail($this->email);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('email', __('Muitas tentativas. Tente novamente em :seconds segundos.', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, 60);

        $sendLink->handle($this->email);

        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password');
    }
}
