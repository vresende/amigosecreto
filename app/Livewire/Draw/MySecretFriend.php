<?php

declare(strict_types=1);

namespace App\Livewire\Draw;

use App\Livewire\Concerns\ResolvesUser;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Meu amigo secreto')]
final class MySecretFriend extends Component
{
    use ResolvesUser;

    public Group $group;

    public function mount(Group $group): void
    {
        $this->group = $group;
    }

    /**
     * Always resolved from the logged-in participant; no id ever comes from the request (RN31).
     */
    #[Computed]
    public function receiver(): Participant
    {
        $assignment = Assignment::query()
            ->where('group_id', $this->group->id)
            ->whereHas('giver', fn (Builder $query): Builder => $query->where('user_id', $this->user()->id))
            ->firstOrFail();

        return $assignment->receiver();
    }

    public function render(): View
    {
        $this->authorize('viewOwnAssignment', $this->group);

        return view('livewire.draw.my-secret-friend');
    }
}
