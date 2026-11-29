<?php

declare(strict_types=1);

namespace App\Livewire\Groups;

use App\Actions\Groups\UpdateGroup;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Livewire\Forms\GroupForm;
use App\Models\Group;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Editar amigo secreto')]
final class Edit extends Component
{
    use RedirectsWithToast;

    public Group $group;

    public GroupForm $form;

    public function mount(Group $group): void
    {
        $this->group = $group;
        $this->form->fillFrom($group, $group->hasParticipant($group->owner));
    }

    public function save(UpdateGroup $updateGroup): void
    {
        $this->authorize('update', $this->group);

        $this->form->validate();

        if ($this->attempt(fn (): Group => $updateGroup->handle($this->group, $this->form->toData()))) {
            $this->flashSuccess(__('Amigo secreto atualizado.'));
            $this->redirectRoute('groups.show', $this->group, navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.groups.edit');
    }
}
