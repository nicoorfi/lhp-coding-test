<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\Scopes\ExcludeCancelledEventsScope;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $request->status,
                'from' => $request->input('from', '2023-01-01'),
            ],
            'statuses' => ['draft', 'published', 'cancelled', 'sold_out'],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        [$events, $stats] = $this->loadListing($request);

        return response()->json([
            'data' => $events->items(),
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
            'stats' => $stats,
        ]);
    }

    public function visualOne(Request $request): Response
    {
        $now = now();
        $upcomingEvents = $this->upcomingTimelineEvents($now->timestamp);
        $pastEvents = $this->pastTimelineEvents($now->timestamp);
        $events = $upcomingEvents->concat($pastEvents)->values();

        return Inertia::render('Events/VisualOne', [
            'events' => EventResource::collection($events)->resolve($request),
            'today' => $now->toIso8601String(),
            'upcomingCount' => $upcomingEvents->count(),
            'pastCount' => $pastEvents->count(),
        ]);
    }

    public function visualTwo(Request $request): Response
    {
        $eventTypes = $this->eventTypes();
        $locationOptions = $this->visualLocationOptions();
        $filters = $this->visualFilters($request, $eventTypes, array_keys($locationOptions));
        $events = $this->visualListingEvents($filters);

        return Inertia::render('Events/VisualTwo', [
            'activeType' => $filters['type'],
            'categories' => collect($eventTypes)
                ->map(fn (string $type): array => [
                    'label' => Str::headline($type),
                    'type' => $type,
                ])
                ->values(),
            'events' => EventResource::collection($events)->resolve($request),
            'filters' => [
                'date' => $filters['date'],
                'location' => $filters['location'],
            ],
            'locationOptions' => collect($locationOptions)
                ->map(fn (array $option, string $key): array => [
                    'label' => $option['label'],
                    'value' => $key,
                ])
                ->values(),
        ]);
    }

    public function show(string $event): Response
    {
        $event = Event::withoutGlobalScope(ExcludeCancelledEventsScope::class)
            ->with(['attendees', 'user'])
            ->withCount('attendees')
            ->findOrFail($event);

        return Inertia::render('Events/Show', [
            'event' => EventResource::make($event)->resolve(),
        ]);
    }

    /**
     * @return array{0: LengthAwarePaginator, 1: array{ms: int, bytes: int}}
     */
    private function loadListing(Request $request): array
    {
        $start = microtime(true);

        $events = Event::withoutGlobalScope(ExcludeCancelledEventsScope::class)
            ->with('user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_time')
            ->paginate(50)
            ->withQueryString();

        $stats = [
            'ms' => (int) round((microtime(true) - $start) * 1000),
            'bytes' => strlen((string) json_encode($events->items())),
        ];

        return [$events, $stats];
    }

    /**
     * @return Collection<int, Event>
     */
    private function upcomingTimelineEvents(int $timestamp): Collection
    {
        return Event::with('user')
            ->whereNotNull('created_time')
            ->where('created_time', '>=', $timestamp)
            ->orderBy('created_time')
            ->limit(9)
            ->get()
            ->sortByDesc('created_time')
            ->values();
    }

    /**
     * @return Collection<int, Event>
     */
    /**
     * @param array{type: ?string, date: ?string, location: ?string} $filters
     *
     * @return Collection<int, Event>
     */
    private function visualListingEvents(array $filters): Collection
    {
        $location = $filters['location'] ? $this->visualLocationOptions()[$filters['location']] : null;

        return Event::with('user')
            ->whereNotNull('created_time')
            ->when(
                $filters['date'],
                fn ($query, string $date) => $query->whereBetween('created_time', [
                    CarbonImmutable::parse($date, 'UTC')->startOfDay()->timestamp,
                    CarbonImmutable::parse($date, 'UTC')->endOfDay()->timestamp,
                ]),
                fn ($query) => $query->where('created_time', '>=', now()->startOfDay()->timestamp),
            )
            ->when($filters['type'], fn ($query, string $type) => $query->where('type', $type))
            ->when($location, fn ($query, array $location) => $query
                ->whereBetween('latitude', [$location['latitude'] - $location['radius'], $location['latitude'] + $location['radius']])
                ->whereBetween('longitude', [$location['longitude'] - $location['radius'], $location['longitude'] + $location['radius']]))
            ->orderBy('created_time')
            ->orderBy('id')
            ->limit(8)
            ->get();
    }

    /**
     * @param array<int, string> $eventTypes
     * @param array<int, string> $locationKeys
     *
     * @return array{type: ?string, date: ?string, location: ?string}
     */
    private function visualFilters(Request $request, array $eventTypes, array $locationKeys): array
    {
        $type = $request->string('type')->toString();
        $date = $request->string('date')->toString();
        $location = $request->string('location')->toString();

        return [
            'type' => in_array($type, $eventTypes, true) ? $type : null,
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null,
            'location' => in_array($location, $locationKeys, true) ? $location : null,
        ];
    }

    /**
     * @return array<string, array{label: string, latitude: float, longitude: float, radius: float}>
     */
    private function visualLocationOptions(): array
    {
        return [
            'athens' => ['label' => 'Athens, Greece', 'latitude' => 37.9838, 'longitude' => 23.7275, 'radius' => 0.75],
            'london' => ['label' => 'London, United Kingdom', 'latitude' => 51.5074, 'longitude' => -0.1278, 'radius' => 0.75],
            'new-york' => ['label' => 'New York, United States', 'latitude' => 40.7128, 'longitude' => -74.0060, 'radius' => 0.75],
            'paris' => ['label' => 'Paris, France', 'latitude' => 48.8566, 'longitude' => 2.3522, 'radius' => 0.75],
            'tokyo' => ['label' => 'Tokyo, Japan', 'latitude' => 35.6762, 'longitude' => 139.6503, 'radius' => 0.75],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function eventTypes(): array
    {
        return ['concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition'];
    }

    /**
     * @return Collection<int, Event>
     */
    private function pastTimelineEvents(int $timestamp): Collection
    {
        return Event::with('user')
            ->whereNotNull('created_time')
            ->where('created_time', '<', $timestamp)
            ->orderByDesc('created_time')
            ->limit(9)
            ->get();
    }
}
