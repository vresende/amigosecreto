<?php

declare(strict_types=1);

namespace App\Livewire\Wishlist;

use App\Actions\Wishlist\SyncWishlist;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Livewire\Concerns\ResolvesUser;
use App\Livewire\Forms\WishlistForm;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Minha lista de desejos')]
final class Edit extends Component
{
    use RedirectsWithToast;
    use ResolvesUser;

    public Group $group;

    public WishlistForm $form;

    public function mount(Group $group): void
    {
        $this->group = $group;
        $this->form->fillFrom($this->participant());
    }

    public function add(): void
    {
        $this->form->add();
    }

    public function remove(int $index): void
    {
        $this->form->remove($index);
    }

    public function moveUp(int $index): void
    {
        $this->form->move($index, -1);
    }

    public function moveDown(int $index): void
    {
        $this->form->move($index, 1);
    }

    public function save(SyncWishlist $sync): void
    {
        $this->authorize('manageWishlist', $this->group);

        $this->form->validate();

        if ($this->attempt(fn (): Collection => $sync->handle($this->participant(), $this->form->toData()))) {
            $this->flashSuccess(__('Lista de desejos salva!'));
            $this->redirectRoute('groups.show', $this->group, navigate: true);
        }
    }

    public function render(): View
    {
        $filled = collect($this->form->items)->filter(fn (array $item): bool => trim($item['url']) !== '')->count();

        return view('livewire.wishlist.edit', [
            'filled' => $filled,
            'min' => Participant::MIN_WISHLIST_ITEMS,
            'max' => Participant::MAX_WISHLIST_ITEMS,
        ]);
    }

    private function participant(): Participant
    {
        $participant = $this->group->participants()
            ->where('user_id', $this->user()->id)
            ->with('wishlistItems', 'group')
            ->first();

        abort_unless($participant instanceof Participant, 403);

        return $participant;
    }
}
