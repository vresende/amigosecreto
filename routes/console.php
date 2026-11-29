<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
 * Shared hosting (DirectAdmin) has no supervisor: a cron entry runs `schedule:run`
 * every minute and the queue is drained here (specs/tasks/T12).
 */
Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('auth:clear-resets')->everyFifteenMinutes();
