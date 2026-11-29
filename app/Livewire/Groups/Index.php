<?php

declare(strict_types=1);

namespace App\Livewire\Groups;

use App\Enums\GroupStatus;
use App\Livewire\Concerns\ResolvesUser;
use App\Queries\HomeSummary;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Meus amigos secretos')]
final class Index extends Component
{
    use ResolvesUser;

    #[Url]
    public string $status = '';

    public function render(HomeSummary $summary): View
    {
        return view('livewire.groups.index', [
            'user' => $this->user(),
            'groups' => $summary->handle($this->user(), GroupStatus::tryFrom($this->status))->groups,
            'filters' => ['' => __('Todos')] + collect(GroupStatus::cases())
                ->mapWithKeys(fn (GroupStatus $status): array => [$status->value => $status->label()])
                ->all(),
        ]);
    }
}
