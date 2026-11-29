<?php

declare(strict_types=1);

namespace App\Livewire\Groups;

use App\Actions\Draw\CheckDrawReadiness;
use App\Actions\Draw\DrawGroup;
use App\Actions\Draw\ResendAssignmentNotification;
use App\Actions\Groups\CancelGroup;
use App\Actions\Participants\LeaveGroup;
use App\Actions\ShareLink\BuildWhatsAppShareUrl;
use App\Actions\ShareLink\GenerateShareLink;
use App\Actions\ShareLink\ToggleShareLink;
use App\Actions\Wishlist\SetReadiness;
use App\Data\DrawReadiness;
use App\Enums\NotificationStatus;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Livewire\Concerns\ResolvesUser;
use App\Models\Assignment;
use App\Models\Group;
use App\Models\Participant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

final class Show extends Component
{
    use RedirectsWithToast;
    use ResolvesUser;

    public Group $group;

    public bool $confirmingDraw = false;

    public bool $confirmingCancel = false;

    public bool $confirmingLeave = false;

    public bool $confirmingRegenerate = false;

    public bool $justDrawn = false;

    public function mount(Group $group): void
    {
        $this->group = $group;
    }

    #[Computed]
    public function isOwner(): bool
    {
        return $this->group->isOwnedBy($this->user());
    }

    #[Computed]
    public function participant(): ?Participant
    {
        return $this->group->participants()
            ->withCount('wishlistItems')
            ->where('user_id', $this->user()->id)
            ->first();
    }

    #[Computed]
    public function readiness(): ?DrawReadiness
    {
        return $this->isOwner() && $this->group->isOpen()
            ? resolve(CheckDrawReadiness::class)->handle($this->group)
            : null;
    }

    #[Computed]
    public function whatsAppUrl(): ?string
    {
        return $this->isOwner() && $this->group->shareUrl() !== null
            ? resolve(BuildWhatsAppShareUrl::class)->handle($this->group)
            : null;
    }

    /**
     * Owner view of the delivery status. Only the giver's name is exposed, never the receiver (RN31).
     *
     * @return list<array{ulid: string, name: string, status: NotificationStatus}>
     */
    #[Computed]
    public function deliveries(): array
    {
        if (! $this->isOwner() || ! $this->group->isDrawn()) {
            return [];
        }

        $deliveries = array_values($this->group->assignments()
            ->with('giver.user')
            ->get()
            ->map(fn (Assignment $assignment): array => [
                'ulid' => $assignment->ulid,
                'name' => $assignment->giver->user->name,
                'status' => $assignment->notification_status,
            ])
            ->all());

        usort($deliveries, fn (array $first, array $second): int => strcmp($first['name'], $second['name']));

        return $deliveries;
    }

    public function draw(DrawGroup $drawGroup): void
    {
        $this->authorize('draw', $this->group);

        $this->confirmingDraw = false;

        if ($this->attempt(fn () => $drawGroup->handle($this->group, $this->user()))) {
            $this->justDrawn = true;
            $this->success(__('Sorteio realizado! Os e-mails estão sendo enviados.'));
            unset($this->readiness, $this->deliveries);
        }
    }

    public function toggleReady(SetReadiness $setReadiness): void
    {
        $participant = $this->participant();

        abort_unless($participant instanceof Participant, 403);
        $this->authorize('manageWishlist', $this->group);

        $ready = $participant->ready_at === null;

        if ($this->attempt(fn () => $setReadiness->handle($participant, $ready))) {
            $this->success($ready ? __('Você está pronto(a) para o sorteio!') : __('Você não está mais marcado(a) como pronto(a).'));
            unset($this->participant, $this->readiness);
        }
    }

    public function cancel(CancelGroup $cancelGroup): void
    {
        $this->authorize('cancel', $this->group);

        $this->confirmingCancel = false;

        if ($this->attempt(fn () => $cancelGroup->handle($this->group))) {
            $this->success(__('Amigo secreto cancelado.'));
        }
    }

    public function leave(LeaveGroup $leaveGroup): void
    {
        $participant = $this->participant();

        abort_unless($participant instanceof Participant, 403);
        $this->authorize('leave', $participant);

        if ($this->attempt(fn () => $leaveGroup->handle($participant))) {
            $this->flashSuccess(__('Você saiu do amigo secreto.'));
            $this->redirectRoute('home', navigate: true);
        }
    }

    public function toggleShareLink(ToggleShareLink $toggle): void
    {
        $this->authorize('manageShareLink', $this->group);

        $enabled = ! $this->group->share_link_enabled;

        if ($this->attempt(fn () => $toggle->handle($this->group, $enabled))) {
            $this->success($enabled ? __('Link ativado.') : __('Link desativado.'));
            unset($this->whatsAppUrl);
        }
    }

    public function regenerateShareLink(GenerateShareLink $generate): void
    {
        $this->authorize('manageShareLink', $this->group);

        $this->confirmingRegenerate = false;

        if ($this->attempt(fn (): string => $generate->handle($this->group))) {
            $this->success(__('Novo link gerado. O link antigo não funciona mais.'));
            unset($this->whatsAppUrl);
        }
    }

    public function resendAssignment(string $ulid, ResendAssignmentNotification $resend): void
    {
        $this->authorize('resendAssignment', $this->group);

        $assignment = $this->group->assignments()->where('ulid', $ulid)->with('giver.user')->firstOrFail();

        if ($this->attempt(fn () => $resend->handle($assignment, $this->user()))) {
            $this->success(__('E-mail reenviado para :name.', ['name' => $assignment->giver->user->name]));
            unset($this->deliveries);
        }
    }

    public function render(): View
    {
        $this->authorize('view', $this->group);

        return view('livewire.groups.show')->title($this->group->title);
    }
}
