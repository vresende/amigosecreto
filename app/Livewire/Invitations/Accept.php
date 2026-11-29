<?php

declare(strict_types=1);

namespace App\Livewire\Invitations;

use App\Actions\Invitations\AcceptInvitation;
use App\Actions\Invitations\FindPendingInvitation;
use App\Actions\Invitations\RegisterFromInvitation;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Convite')]
final class Accept extends Component
{
    use RedirectsWithToast;

    #[Locked]
    public string $token = '';

    public string $name = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;

        if (Auth::guest()) {
            Session::put('url.intended', route('invitations.accept', $token));
        }
    }

    #[Computed]
    public function invitation(): ?Invitation
    {
        return resolve(FindPendingInvitation::class)->handle($this->token);
    }

    #[Computed]
    public function state(): string
    {
        $invitation = $this->invitation();
        /** @var User|null $user */
        $user = Auth::user();

        return match (true) {
            ! $invitation instanceof Invitation => 'invalid',
            $user === null && User::query()->where('email', $invitation->email)->exists() => 'login',
            $user === null => 'register',
            $user->email === $invitation->email => 'accept',
            default => 'mismatch',
        };
    }

    public function accept(AcceptInvitation $accept): void
    {
        $invitation = $this->invitation();
        /** @var User|null $user */
        $user = Auth::user();

        abort_unless($invitation instanceof Invitation && $user instanceof User, 403);

        if ($this->attempt(fn (): Participant => $accept->handle($invitation, $user))) {
            $this->welcome($invitation);
        }
    }

    public function register(RegisterFromInvitation $register): void
    {
        $invitation = $this->invitation();

        abort_unless($invitation instanceof Invitation && Auth::guest(), 403);

        $this->validate();

        $user = null;

        $registered = $this->attempt(function () use ($register, $invitation, &$user): void {
            $user = $register->handle($invitation, $this->name, $this->password);
        });

        if (! $registered || ! $user instanceof User) {
            return;
        }

        Auth::login($user);
        Session::regenerate();
        Session::forget('url.intended');

        $this->welcome($invitation);
    }

    public function render(): View
    {
        return view('livewire.invitations.accept');
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    private function welcome(Invitation $invitation): void
    {
        $this->flashSuccess(__('Bem-vindo(a) ao :title!', ['title' => $invitation->group->title]));
        $this->redirectRoute('wishlist.edit', $invitation->group, navigate: true);
    }
}
