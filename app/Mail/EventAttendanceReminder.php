<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EventAttendee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventAttendanceReminder extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public EventAttendee $attendee,
        public string $windowLabel,
    ) {
        $this->attendee->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->attendee->event->title} starts in {$this->windowLabel}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.event-attendance-reminder',
        );
    }
}
