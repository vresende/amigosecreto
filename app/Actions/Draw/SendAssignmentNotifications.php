<?php

declare(strict_types=1);

namespace App\Actions\Draw;

use App\Enums\NotificationStatus;
use App\Jobs\SendAssignmentEmail;
use App\Models\Assignment;
use App\Models\Group;
use Illuminate\Foundation\Bus\PendingDispatch;

final readonly class SendAssignmentNotifications
{
    public function handle(Group $group): void
    {
        $group->assignments()
            ->whereIn('notification_status', [NotificationStatus::Pending->value, NotificationStatus::Failed->value])
            ->get()
            ->each(fn (Assignment $assignment): PendingDispatch => dispatch(new SendAssignmentEmail($assignment)));
    }
}
