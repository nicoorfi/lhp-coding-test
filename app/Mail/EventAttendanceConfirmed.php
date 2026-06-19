<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EventAttendee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventAttendanceConfirmed extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public EventAttendee $attendee)
    {
        $this->attendee->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You're on the list for {$this->attendee->event->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.event-attendance-confirmed',
        );
    }
}
