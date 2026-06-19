<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\Scopes\ExcludeCancelledEventsScope;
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
        $activeType = $request->string('type')->toString();
        $activeType = in_array($activeType, $eventTypes, true) ? $activeType : null;
        $events = $this->visualListingEvents(now()->startOfDay()->timestamp, $activeType);

        return Inertia::render('Events/VisualTwo', [
            'activeType' => $activeType,
            'categories' => collect($eventTypes)
                ->map(fn (string $type): array => [
                    'label' => Str::headline($type),
                    'type' => $type,
                ])
                ->values(),
            'events' => EventResource::collection($events)->resolve($request),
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
    private function visualListingEvents(int $timestamp, ?string $type = null): Collection
    {
        return Event::with('user')
            ->whereNotNull('created_time')
            ->where('created_time', '>=', $timestamp)
            ->when($type, fn ($query, string $type) => $query->where('type', $type))
            ->orderBy('created_time')
            ->orderBy('id')
            ->limit(8)
            ->get();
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
