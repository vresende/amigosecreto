<?php

declare(strict_types=1);

namespace App\Livewire\Groups;

use App\Actions\Groups\CreateGroup;
use App\Actions\Invitations\InviteParticipants;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Livewire\Concerns\ResolvesUser;
use App\Livewire\Forms\GroupForm;
use App\Models\Group;
use App\Support\EmailList;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Novo amigo secreto')]
final class Create extends Component
{
    use RedirectsWithToast;
    use ResolvesUser;

    public const int LAST_STEP = 4;

    public int $step = 1;

    public GroupForm $form;

    public string $emails = '';

    /**
     * @return list<string>
     */
    #[Computed]
    public function parsedEmails(): array
    {
        return EmailList::parse([$this->emails]);
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function invalidEmails(): array
    {
        return array_values(array_filter(
            $this->parsedEmails(),
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) === false,
        ));
    }

    public function applyRange(int $min, int $max): void
    {
        $this->form->minValue = Money::toInput($min * 100);
        $this->form->maxValue = Money::toInput($max * 100);
    }

    public function next(): void
    {
        match ($this->step) {
            1 => $this->form->validateDetails(),
            2 => $this->form->validateValues(),
            default => $this->validateEmails(),
        };

        $this->step = min(self::LAST_STEP, $this->step + 1);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function save(CreateGroup $createGroup): void
    {
        $this->form->validate();
        $this->validateEmails();

        $group = null;

        $created = $this->attempt(function () use ($createGroup, &$group): void {
            $group = $createGroup->handle($this->user(), $this->form->toData(), $this->parsedEmails());
        });

        if (! $created || ! $group instanceof Group) {
            return;
        }

        $this->flashSuccess($this->parsedEmails() === []
            ? __('Amigo secreto criado! Agora compartilhe o link no WhatsApp.')
            : __('Amigo secreto criado! Convites enviados.'));

        $this->form->ownerParticipates
            ? $this->redirectRoute('wishlist.edit', $group, navigate: true)
            : $this->redirectRoute('groups.show', $group, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.groups.create', [
            'steps' => [__('Dados'), __('Valores'), __('Convites'), __('Revisão')],
        ]);
    }

    private function validateEmails(): void
    {
        $error = match (true) {
            $this->invalidEmails() !== [] => __('Corrija os e-mails inválidos: :emails.', ['emails' => implode(', ', $this->invalidEmails())]),
            in_array($this->user()->email, $this->parsedEmails(), true) => __('Você não precisa se convidar.'),
            count($this->parsedEmails()) > InviteParticipants::LIMIT => __('O limite é de :limit convites por amigo secreto.', ['limit' => InviteParticipants::LIMIT]),
            default => null,
        };

        if ($error !== null) {
            $this->step = 3;

            throw ValidationException::withMessages(['emails' => $error]);
        }
    }
}
