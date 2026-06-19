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
        $events = Event::with('user')
            ->whereNotNull('created_time')
            ->where('created_time', '>=', now()->timestamp)
            ->orderBy('created_time')
            ->limit(18)
            ->get();

        return Inertia::render('Events/VisualOne', [
            'events' => EventResource::collection($this->fallbackToRecentEvents($events))->resolve($request),
        ]);
    }

    public function show(string $event): Response
    {
        $event = Event::withoutGlobalScope(ExcludeCancelledEventsScope::class)
            ->with('user')
            ->findOrFail($event);

        return Inertia::render('Events/Show', [
            'event' => $event,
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
     * @param Collection<int, Event> $events
     * @return Collection<int, Event>
     */
    private function fallbackToRecentEvents(Collection $events): Collection
    {
        if ($events->isNotEmpty()) {
            return $events;
        }

        return Event::with('user')
            ->whereNotNull('created_time')
            ->orderByDesc('created_time')
            ->limit(18)
            ->get();
    }
}
