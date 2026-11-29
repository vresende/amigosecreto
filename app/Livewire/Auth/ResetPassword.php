<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Actions\Auth\ResetUserPassword;
use App\Livewire\Concerns\RedirectsWithToast;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Redefinir senha')]
final class ResetPassword extends Component
{
    use RedirectsWithToast;

    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $email = request()->query('email');
        $this->email = is_string($email) ? $email : '';
    }

    public function resetPassword(ResetUserPassword $reset): void
    {
        $this->validate();

        try {
            $reset->handle($this->token, $this->email, $this->password);
        } catch (ValidationException $exception) {
            $this->addError('email', $exception->validator->errors()->first());

            return;
        }

        $this->flashSuccess(__('Senha redefinida! Entre com a nova senha.'));

        $this->redirectRoute('login', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.auth.reset-password');
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
