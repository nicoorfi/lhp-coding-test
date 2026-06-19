<p>Hello {{ $attendee->name }},</p>

<p>You are on the attendee list for {{ $attendee->event->title }}.</p>

<p>
    Event time:
    {{ $attendee->event->starts_at?->setTimezone($attendee->event->local_timezone)->format('M j, Y g:i A T') ?? 'To be announced' }}
</p>

<p>Location: {{ $attendee->event->display_location ?: 'To be announced' }}</p>
