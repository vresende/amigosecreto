<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Assignment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent synchronously inside the SendAssignmentEmail job, only to the giver (RN32, RN33).
 */
final class SecretFriendDrawnMail extends Mailable
{
    public function __construct(public Assignment $assignment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('🎁 Seu amigo secreto de ":title" foi sorteado!', ['title' => $this->assignment->group->title]),
        );
    }

    public function content(): Content
    {
        $receiver = $this->assignment->receiver();

        return new Content(
            markdown: 'mail.secret-friend-drawn',
            with: [
                'group' => $this->assignment->group,
                'giver' => $this->assignment->giver->user,
                'receiver' => $receiver->user,
                'items' => $receiver->wishlistItems,
                'url' => route('draw.mine', $this->assignment->group),
            ],
        );
    }
}
