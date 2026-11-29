<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Actions\Auth\DeleteAccount;
use App\Actions\Auth\UpdatePassword;
use App\Actions\Auth\UpdateProfile;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Livewire\Concerns\ResolvesUser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Perfil')]
final class Edit extends Component
{
    use RedirectsWithToast;
    use ResolvesUser;

    public string $name = '';

    public string $email = '';

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public string $delete_password = '';

    public bool $confirmingDelete = false;

    public function mount(): void
    {
        $this->name = $this->user()->name;
        $this->email = $this->user()->email;
    }

    public function updateProfile(UpdateProfile $update): void
    {
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('users', 'email')->ignore($this->user()->id)],
        ], ['email.unique' => __('Este e-mail já está em uso.')]);

        $user = $update->handle($this->user(), $this->name, $this->email);

        $this->email = $user->email;

        $this->success($user->hasVerifiedEmail()
            ? __('Dados atualizados.')
            : __('Dados atualizados. Confirme o novo e-mail pelo link que enviamos.'));
    }

    public function updatePassword(UpdatePassword $update): void
    {
        $this->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [], ['new_password' => __('nova senha')]);

        try {
            $update->handle($this->user(), $this->current_password, $this->new_password);
        } catch (ValidationException $exception) {
            $this->addError('current_password', $exception->validator->errors()->first());

            return;
        }

        $this->reset('current_password', 'new_password', 'new_password_confirmation');
        $this->success(__('Senha alterada.'));
    }

    public function deleteAccount(DeleteAccount $delete): void
    {
        $this->validate(['delete_password' => ['required', 'string']], [], ['delete_password' => __('senha')]);

        try {
            $delete->handle($this->user(), $this->delete_password);
        } catch (ValidationException $exception) {
            $this->addError('delete_password', $exception->validator->errors()->first());

            return;
        }

        // logout() would re-save the remember token and re-insert the deleted user.
        Auth::guard('web')->forgetUser();
        Session::invalidate();
        Session::regenerateToken();

        $this->redirectRoute('login');
    }

    public function render(): View
    {
        return view('livewire.profile.edit', ['verified' => $this->user()->hasVerifiedEmail()]);
    }
}
