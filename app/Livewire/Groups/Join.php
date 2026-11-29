<?php

declare(strict_types=1);

namespace App\Livewire\Groups;

use App\Actions\ShareLink\FindGroupByShareToken;
use App\Actions\ShareLink\JoinGroupViaLink;
use App\Actions\ShareLink\RegisterViaShareLink;
use App\Data\RegisterUserData;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Models\Group;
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
final class Join extends Component
{
    use RedirectsWithToast;

    #[Locked]
    public string $token = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;

        if (Auth::guest()) {
            Session::put('url.intended', route('groups.join', $token));
        }
    }

    #[Computed]
    public function group(): ?Group
    {
        return resolve(FindGroupByShareToken::class)->handle($this->token);
    }

    #[Computed]
    public function state(): string
    {
        $group = $this->group();
        /** @var User|null $user */
        $user = Auth::user();

        return match (true) {
            ! $group instanceof Group => 'invalid',
            $user === null && $group->participants()->count() >= Group::MAX_PARTICIPANTS => 'full',
            $user === null => 'guest',
            $group->hasParticipant($user) => 'member',
            $group->participants()->count() >= Group::MAX_PARTICIPANTS => 'full',
            default => 'join',
        };
    }

    public function join(JoinGroupViaLink $join): void
    {
        $group = $this->group();
        /** @var User|null $user */
        $user = Auth::user();

        abort_unless($group instanceof Group && $user instanceof User, 403);

        if ($this->attempt(fn (): Participant => $join->handle($group, $user))) {
            $this->flashSuccess(__('Bem-vindo(a) ao :title!', ['title' => $group->title]));
            $this->redirectRoute('wishlist.edit', $group, navigate: true);
        }
    }

    public function register(RegisterViaShareLink $register): void
    {
        $group = $this->group();

        abort_unless($group instanceof Group && Auth::guest(), 403);

        $this->email = User::normalizeEmail($this->email);
        $this->validate();

        $user = null;

        $registered = $this->attempt(function () use ($register, $group, &$user): void {
            $user = $register->handle($group, new RegisterUserData($this->name, $this->email, $this->password));
        });

        if (! $registered || ! $user instanceof User) {
            return;
        }

        Auth::login($user);
        Session::regenerate();
        Session::forget('url.intended');

        $this->flashSuccess(__('Bem-vindo(a) ao :title!', ['title' => $group->title]));
        $this->redirectRoute('wishlist.edit', $group, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.groups.join');
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.unique' => __('Já existe uma conta com este e-mail. Toque em "Já tenho conta".'),
        ];
    }
}
