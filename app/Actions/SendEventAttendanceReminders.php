<?php

declare(strict_types=1);

namespace App\Actions;

use App\Mail\EventAttendanceReminder;
use App\Models\EventAttendee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

class SendEventAttendanceReminders
{
    /**
     * @return array{three_day: int, twenty_four_hour: int}
     */
    public function handle(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        return [
            'three_day' => $this->sendDue(
                startsAfter: $now->addDay(),
                startsBefore: $now->addDays(3),
                sentColumn: 'three_day_reminder_sent_at',
                windowLabel: '3 days',
            ),
            'twenty_four_hour' => $this->sendDue(
                startsAfter: $now,
                startsBefore: $now->addDay(),
                sentColumn: 'twenty_four_hour_reminder_sent_at',
                windowLabel: '24 hours',
            ),
        ];
    }

    private function sendDue(
        CarbonImmutable $startsAfter,
        CarbonImmutable $startsBefore,
        string $sentColumn,
        string $windowLabel,
    ): int {
        $sent = 0;

        EventAttendee::query()
            ->whereNull($sentColumn)
            ->whereHas('event', fn ($query) => $query->whereBetween('created_time', [
                $startsAfter->timestamp,
                $startsBefore->timestamp,
            ]))
            ->with('event')
            ->lazyById()
            ->each(function (EventAttendee $attendee) use (&$sent, $sentColumn, $windowLabel): void {
                $delivered = rescue(function () use ($attendee, $windowLabel): bool {
                    Mail::to($attendee->email)->send(new EventAttendanceReminder($attendee, $windowLabel));

                    return true;
                }, false);

                if (! $delivered) {
                    return;
                }

                $attendee->forceFill([
                    $sentColumn => now(),
                ])->save();

                $sent++;
            });

        return $sent;
    }
}
