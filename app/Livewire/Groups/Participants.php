<?php

declare(strict_types=1);

namespace App\Livewire\Groups;

use App\Actions\Invitations\InviteParticipants;
use App\Actions\Invitations\ResendInvitation;
use App\Actions\Invitations\RevokeInvitation;
use App\Actions\Participants\RemoveParticipant;
use App\Actions\ShareLink\ResendVerificationToParticipant;
use App\Livewire\Concerns\RedirectsWithToast;
use App\Livewire\Concerns\ResolvesUser;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Participant;
use App\Support\EmailList;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Participantes')]
final class Participants extends Component
{
    use RedirectsWithToast;
    use ResolvesUser;

    public Group $group;

    public bool $inviting = false;

    public string $emails = '';

    public ?string $removing = null;

    public bool $confirmingRemove = false;

    public function mount(Group $group): void
    {
        $this->group = $group;
    }

    #[Computed]
    public function isOwner(): bool
    {
        return $this->group->isOwnedBy($this->user());
    }

    /**
     * @return Collection<int, Participant>
     */
    #[Computed]
    public function participants(): Collection
    {
        return $this->group->participants()
            ->with('user')
            ->withCount('wishlistItems')
            ->get()
            ->sortBy(fn (Participant $participant): string => ($participant->user_id === $this->group->owner_id ? '0' : '1').$participant->user->name)
            ->values();
    }

    /**
     * @return Collection<int, Invitation>
     */
    #[Computed]
    public function pendingInvitations(): Collection
    {
        return $this->isOwner()
            ? $this->group->invitations()->pending()->latest('last_sent_at')->get()
            : new Collection;
    }

    public function invite(InviteParticipants $invite): void
    {
        $this->authorize('invite', $this->group);

        $this->validate(['emails' => ['required', 'string']], [], ['emails' => __('e-mails')]);

        $emails = EmailList::parse([$this->emails]);

        if ($this->attempt(fn (): \Illuminate\Support\Collection => $invite->handle($this->group, $this->user(), $emails))) {
            $this->reset('emails', 'inviting');
            $this->success(trans_choice('{1} Convite enviado.|[2,*] :count convites enviados.', count($emails), ['count' => count($emails)]));
            unset($this->pendingInvitations);
        }
    }

    public function resend(string $ulid, ResendInvitation $resend): void
    {
        $invitation = $this->findInvitation($ulid);
        $this->authorize('resend', $invitation);

        if ($this->attempt(fn () => $resend->handle($invitation))) {
            $this->success(__('Convite reenviado para :email.', ['email' => $invitation->email]));
            unset($this->pendingInvitations);
        }
    }

    public function revoke(string $ulid, RevokeInvitation $revoke): void
    {
        $invitation = $this->findInvitation($ulid);
        $this->authorize('revoke', $invitation);

        if ($this->attempt(fn () => $revoke->handle($invitation))) {
            $this->success(__('Convite revogado.'));
            unset($this->pendingInvitations);
        }
    }

    public function confirmRemove(string $ulid): void
    {
        $this->removing = $ulid;
        $this->confirmingRemove = true;
    }

    public function remove(RemoveParticipant $remove): void
    {
        $participant = $this->findParticipant((string) $this->removing);
        $this->authorize('remove', $participant);

        $this->reset('removing', 'confirmingRemove');

        if ($this->attempt(fn () => $remove->handle($participant))) {
            $this->success(__(':name foi removido(a).', ['name' => $participant->user->name]));
            unset($this->participants);
        }
    }

    public function resendVerification(string $ulid, ResendVerificationToParticipant $resend): void
    {
        $participant = $this->findParticipant($ulid);
        $this->authorize('resendVerification', $participant);

        if ($this->attempt(fn () => $resend->handle($participant, $this->user()))) {
            $this->success(__('Confirmação reenviada para :name.', ['name' => $participant->user->name]));
        }
    }

    public function render(): View
    {
        $this->authorize('view', $this->group);

        return view('livewire.groups.participants');
    }

    private function findInvitation(string $ulid): Invitation
    {
        return $this->group->invitations()->where('ulid', $ulid)->firstOrFail();
    }

    private function findParticipant(string $ulid): Participant
    {
        return $this->group->participants()->where('ulid', $ulid)->with('user', 'group')->firstOrFail();
    }
}
