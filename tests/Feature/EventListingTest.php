<?php

declare(strict_types=1);

use App\Models\Event;
use App\Mail\EventAttendanceConfirmed;
use App\Mail\EventAttendanceReminder;
use App\Actions\SendEventAttendanceReminders;
use App\Models\EventAttendee;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('renders the events listing shell without authentication', function () {
    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Index')
            ->has('statuses', 4)
            ->where('filters.from', '2023-01-01')
        );
});

it('returns a json page of events with load stats for lazy loading', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);
    Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => 1_700_000_000,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
    ]);

    $this->getJson(route('events.data'))
        ->assertOk()
        ->assertJsonStructure([
            'data',
            'current_page',
            'last_page',
            'total',
            'stats' => ['ms', 'bytes'],
        ])
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.type', 'concert')
        ->assertJsonPath('data.0.created_time', 1_700_000_000)
        ->assertJsonPath('data.0.latitude', 40.7128)
        ->assertJsonPath('data.0.user.name', 'Ada Lovelace');
});

it('filters the data endpoint by status', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->getJson(route('events.data', ['status' => 'cancelled']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'cancelled');
});

it('excludes cancelled events from default event queries', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'cancelled']);

    expect(Event::count())->toBe(1);
});

it('keeps cancelled events visible in the current event data endpoint', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->getJson(route('events.data'))
        ->assertOk()
        ->assertJsonPath('total', 2);
});

it('shows an event detail page with its payload', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'payload' => [
            'name' => 'Global Tech Summit',
            'description' => 'A detailed event page.',
            'venue' => ['name' => 'Central Hall'],
            'location' => ['lat' => 1.5, 'lng' => 2.5],
        ],
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.title', 'Global Tech Summit')
            ->where('event.location', 'Central Hall')
        );
});

it('shows cancelled event detail pages through the current controller', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'cancelled',
        'payload' => ['name' => 'Cancelled Summit'],
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.status', 'cancelled')
            ->where('event.title', 'Cancelled Summit')
        );
});

it('renders the timeline visual with upcoming and past event resources', function () {
    $user = User::factory()->create(['name' => 'Timeline Organizer']);
    Event::factory()->for($user)->create([
        'status' => 'published',
        'created_time' => now()->addDay()->timestamp,
        'payload' => [
            'name' => 'Future Jazz Night',
            'description' => 'An evening event with a full timeline detail panel.',
            'venue' => ['name' => 'Central Hall'],
            'schedule' => ['starts_at' => now()->addDay()->timestamp],
        ],
    ]);
    Event::factory()->for($user)->create([
        'status' => 'published',
        'created_time' => now()->subDay()->timestamp,
        'payload' => [
            'name' => 'Past Jazz Night',
            'description' => 'A past event in the muted timeline section.',
            'venue' => ['name' => 'Old Hall'],
            'schedule' => ['starts_at' => now()->subDay()->timestamp],
        ],
    ]);
    Event::factory()->for($user)->create([
        'status' => 'cancelled',
        'created_time' => now()->addDay()->timestamp,
        'payload' => ['name' => 'Cancelled Timeline Event'],
    ]);

    $this->get(route('events.visual1'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/VisualOne')
            ->has('events', 2)
            ->has('today')
            ->where('upcomingCount', 1)
            ->where('pastCount', 1)
            ->where('events.0.title', 'Future Jazz Night')
            ->where('events.0.is_past', false)
            ->has('events.0.images', 2)
            ->where('events.0.user.name', 'Timeline Organizer')
            ->where('events.1.title', 'Past Jazz Night')
            ->where('events.1.is_past', true)
            ->has('events.1.images', 2)
        );
});

it('renders the two visualization pages and the dashboard without authentication', function () {
    $this->get(route('events.visual1'))->assertOk();
    $this->get(route('events.visual2'))->assertOk();
    $this->get(route('dashboard'))->assertOk();
});

it('registers attendees and sends a confirmation email', function () {
    Mail::fake();

    $event = Event::factory()->create([
        'status' => 'published',
        'payload' => ['name' => 'Attendance Meetup'],
    ]);

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Grace Hopper',
        'email' => 'GRACE@example.com',
    ])->assertRedirect();

    $this->assertDatabaseHas('event_attendees', [
        'event_id' => $event->id,
        'name' => 'Grace Hopper',
        'email' => 'grace@example.com',
    ]);

    Mail::assertSent(EventAttendanceConfirmed::class, fn (EventAttendanceConfirmed $mail): bool => $mail->attendee->email === 'grace@example.com');
});

it('renders attendee lists on event detail pages', function () {
    $event = Event::factory()->create([
        'payload' => ['name' => 'Attended Conference'],
    ]);

    EventAttendee::create([
        'event_id' => $event->id,
        'name' => 'Katherine Johnson',
        'email' => 'katherine@example.com',
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.attendees_count', 1)
            ->where('event.attendees.0.name', 'Katherine Johnson')
            ->where('event.attendees.0.email', 'katherine@example.com')
        );
});

it('filters the second visual by type date and location on the server', function () {
    $date = CarbonImmutable::parse('2026-06-20 14:00:00', 'UTC');
    $user = User::factory()->create(['name' => 'Filter Organizer']);

    $matching = Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => $date->timestamp,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => [
            'name' => 'Filtered New York Concert',
            'venue' => ['name' => 'Downtown Hall'],
            'schedule' => ['starts_at' => $date->timestamp],
        ],
    ]);

    Event::factory()->for($user)->create([
        'type' => 'conference',
        'status' => 'published',
        'created_time' => $date->timestamp,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => ['name' => 'Wrong Type'],
    ]);

    Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => $date->timestamp,
        'latitude' => 48.8566,
        'longitude' => 2.3522,
        'payload' => ['name' => 'Wrong Location'],
    ]);

    $this->get(route('events.visual2', [
        'type' => 'concert',
        'date' => '2026-06-20',
        'location' => 'new-york',
    ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/VisualTwo')
            ->where('activeType', 'concert')
            ->where('filters.date', '2026-06-20')
            ->where('filters.location', 'new-york')
            ->has('events', 1)
            ->where('events.0.id', $matching->id)
            ->where('events.0.title', 'Filtered New York Concert')
        );
});

it('resolves readable locations and local timezones for event resources', function () {
    $startsAt = CarbonImmutable::parse('2026-06-20 14:00:00', 'UTC');
    $event = Event::factory()->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => $startsAt->timestamp,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => [
            'name' => 'Timezone Concert',
            'venue' => ['name' => 'Downtown Hall'],
            'schedule' => ['starts_at' => $startsAt->timestamp],
        ],
    ]);

    $this->get(route('events.visual2', [
        'type' => 'concert',
        'date' => '2026-06-20',
        'location' => 'new-york',
    ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('events.0.id', $event->id)
            ->where('events.0.location', 'Downtown Hall, New York, United States')
            ->where('events.0.timezone', 'America/New_York')
            ->where('events.0.starts_at', '2026-06-20T10:00:00-04:00')
        );
});

it('sends three day and twenty four hour attendance reminders once', function () {
    Mail::fake();

    $now = CarbonImmutable::parse('2026-06-19 12:00:00', 'UTC');

    $threeDayEvent = Event::factory()->create([
        'status' => 'published',
        'created_time' => $now->addDays(2)->timestamp,
        'payload' => ['name' => 'Three Day Event'],
    ]);
    $twentyFourHourEvent = Event::factory()->create([
        'status' => 'published',
        'created_time' => $now->addHours(12)->timestamp,
        'payload' => ['name' => 'Twenty Four Hour Event'],
    ]);
    $outsideWindowEvent = Event::factory()->create([
        'status' => 'published',
        'created_time' => $now->addDays(5)->timestamp,
        'payload' => ['name' => 'Later Event'],
    ]);

    $threeDayAttendee = EventAttendee::create([
        'event_id' => $threeDayEvent->id,
        'name' => 'Three Day Attendee',
        'email' => 'three@example.com',
    ]);
    $twentyFourHourAttendee = EventAttendee::create([
        'event_id' => $twentyFourHourEvent->id,
        'name' => 'Twenty Four Hour Attendee',
        'email' => 'twentyfour@example.com',
    ]);
    $outsideWindowAttendee = EventAttendee::create([
        'event_id' => $outsideWindowEvent->id,
        'name' => 'Later Attendee',
        'email' => 'later@example.com',
    ]);

    $sent = app(SendEventAttendanceReminders::class)->handle($now);

    expect($sent)->toBe([
        'three_day' => 1,
        'twenty_four_hour' => 1,
    ]);

    Mail::assertSent(EventAttendanceReminder::class, 2);
    Mail::assertSent(EventAttendanceReminder::class, fn (EventAttendanceReminder $mail): bool => $mail->attendee->is($threeDayAttendee) && $mail->windowLabel === '3 days');
    Mail::assertSent(EventAttendanceReminder::class, fn (EventAttendanceReminder $mail): bool => $mail->attendee->is($twentyFourHourAttendee) && $mail->windowLabel === '24 hours');

    expect($threeDayAttendee->refresh()->three_day_reminder_sent_at)->not->toBeNull();
    expect($twentyFourHourAttendee->refresh()->twenty_four_hour_reminder_sent_at)->not->toBeNull();
    expect($outsideWindowAttendee->refresh()->three_day_reminder_sent_at)->toBeNull();
    expect($outsideWindowAttendee->twenty_four_hour_reminder_sent_at)->toBeNull();

    $sentAgain = app(SendEventAttendanceReminders::class)->handle($now);

    expect($sentAgain)->toBe([
        'three_day' => 0,
        'twenty_four_hour' => 0,
    ]);
});
