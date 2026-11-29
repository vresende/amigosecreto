<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\ResolvesUser;
use App\Queries\HomeSummary;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Início')]
final class Home extends Component
{
    use ResolvesUser;

    public function render(HomeSummary $summary): View
    {
        return view('livewire.home', [
            'user' => $this->user(),
            'summary' => $summary->handle($this->user()),
        ]);
    }
}
