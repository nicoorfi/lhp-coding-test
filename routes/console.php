<?php

declare(strict_types=1);

use App\Actions\SendEventAttendanceReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('events:send-attendance-reminders', function (SendEventAttendanceReminders $reminders): void {
    $sent = $reminders->handle();

    $this->components->info("Sent {$sent['three_day']} three-day reminders and {$sent['twenty_four_hour']} 24-hour reminders.");
})->purpose('Send upcoming event attendee reminder emails');

Schedule::command('events:send-attendance-reminders')->hourly();
