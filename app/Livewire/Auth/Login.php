<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Actions\Auth\AuthenticateUser;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Entrar')]
final class Login extends Component
{
    #[Url]
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function login(AuthenticateUser $authenticate): void
    {
        $this->validate();

        try {
            $authenticate->handle($this->email, $this->password, $this->remember, $this->throttleKey());
        } catch (ValidationException $exception) {
            $this->addError('email', $exception->validator->errors()->first());

            return;
        }

        Session::regenerate();

        $this->redirectIntended(route('home', absolute: false), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }

    private function throttleKey(): string
    {
        return Str::transliterate(User::normalizeEmail($this->email).'|'.request()->ip());
    }
}
