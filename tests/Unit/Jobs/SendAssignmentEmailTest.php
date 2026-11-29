<?php

declare(strict_types=1);

use App\Enums\GroupStatus;
use App\Enums\NotificationStatus;
use App\Jobs\SendAssignmentEmail;
use App\Mail\SecretFriendDrawnMail;
use App\Models\Assignment;
use Illuminate\Support\Facades\Mail;

function drawnAssignment(): Assignment
{
    $group = createReadyGroup(3);
    $group->update(['status' => GroupStatus::Drawn, 'drawn_at' => now()]);

    return Assignment::factory()->for($group)->create([
        'giver_participant_id' => $group->participants[0]->id,
        'receiver_participant_id' => (string) $group->participants[1]->id,
    ]);
}

it('RN32/RN33: sends the e-mail only to the giver and marks it as sent', function (): void {
    Mail::fake();
    $assignment = drawnAssignment();

    (new SendAssignmentEmail($assignment))->handle();

    Mail::assertSent(SecretFriendDrawnMail::class, fn (SecretFriendDrawnMail $mail): bool => $mail->hasTo($assignment->giver->user->email) && count($mail->to) === 1 && $mail->cc === [] && $mail->bcc === []);
    expect($assignment->fresh()->notification_status)->toBe(NotificationStatus::Sent)
        ->and($assignment->fresh()->notified_at)->not->toBeNull();
});

it('marks the assignment as failed after the last attempt', function (): void {
    $assignment = drawnAssignment();

    (new SendAssignmentEmail($assignment))->failed();

    expect($assignment->fresh()->notification_status)->toBe(NotificationStatus::Failed);
});

it('retries with backoff after the transaction commits', function (): void {
    $job = new SendAssignmentEmail(drawnAssignment());

    expect($job->tries)->toBe(3)
        ->and($job->backoff)->toBe([60, 300, 900])
        ->and($job->afterCommit)->toBeTrue();
});
