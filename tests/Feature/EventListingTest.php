<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
        'payload' => ['name' => 'Global Tech Summit', 'location' => ['lat' => 1.5, 'lng' => 2.5]],
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.payload.name', 'Global Tech Summit')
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
