<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Mail\SecretFriendDrawnMail;
use App\Models\Assignment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

final class SendAssignmentEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public function __construct(public Assignment $assignment)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $this->assignment->loadMissing('giver.user', 'group');

        Mail::to($this->assignment->giver->user->email)
            ->send(new SecretFriendDrawnMail($this->assignment));

        $this->assignment->update([
            'notification_status' => NotificationStatus::Sent,
            'notified_at' => now(),
        ]);
    }

    public function failed(): void
    {
        $this->assignment->update([
            'notification_status' => NotificationStatus::Failed,
        ]);
    }
}
