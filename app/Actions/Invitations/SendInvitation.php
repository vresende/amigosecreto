<?php

declare(strict_types=1);

namespace App\Actions\Invitations;

use App\Mail\InvitationMail;
use App\Models\Invitation;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final readonly class SendInvitation
{
    /**
     * Issues a fresh token (the previous one stops working) and queues the e-mail.
     */
    public function handle(Invitation $invitation): void
    {
        $token = Str::random(64);

        $invitation->forceFill([
            'token_hash' => Invitation::hashToken($token),
            'last_sent_at' => now(),
        ])->save();

        Mail::to($invitation->email)->queue(new InvitationMail($invitation, $token));
    }
}
