<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Enums\InvitationStatus;
use App\Exceptions\Domain\InvitationException;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use App\Support\EmailList;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class InviteParticipants
{
    public const int LIMIT = 100;

    public function __construct(private SendInvitation $sendInvitation) {}

    /**
     * @param  list<string>  $emails
     * @return Collection<int, Invitation>
     */
    public function handle(Group $group, User $inviter, array $emails): Collection
    {
        if (! $group->isOpen()) {
            throw InvitationException::groupNotOpen();
        }

        $emails = EmailList::parse($emails);

        $participantEmails = $group->participants()->with('user')->get()
            ->map(fn (Participant $participant): string => $participant->user->email);

        $existing = $group->invitations()->get()->keyBy('email');

        foreach ($emails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw InvitationException::invalidEmail($email);
            }

            if ($email === $group->owner->email) {
                throw InvitationException::selfInvite();
            }

            if ($participantEmails->contains($email)) {
                throw InvitationException::alreadyParticipant($email);
            }

            if ($existing->get($email)?->isPending() === true) {
                throw InvitationException::alreadyInvited($email);
            }
        }

        $active = $existing->filter(fn (Invitation $invitation): bool => $invitation->status !== InvitationStatus::Revoked)->count();

        if ($active + count($emails) > self::LIMIT) {
            throw InvitationException::limitExceeded(self::LIMIT);
        }

        return DB::transaction(fn (): Collection => collect($emails)->map(function (string $email) use ($group, $inviter): Invitation {
            $invitation = Invitation::query()->updateOrCreate(
                ['group_id' => $group->id, 'email' => $email],
                [
                    'invited_by_id' => $inviter->id,
                    'status' => InvitationStatus::Pending,
                    'token_hash' => Invitation::hashToken(Str::random(64)),
                    'last_sent_at' => now(),
                    'accepted_by_id' => null,
                    'accepted_at' => null,
                    'revoked_at' => null,
                ],
            );

            $this->sendInvitation->handle($invitation);

            return $invitation;
        }));
    }
}
