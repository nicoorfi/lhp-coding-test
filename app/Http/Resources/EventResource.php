<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'status' => $this->status,
            'title' => $this->title,
            'description' => $this->description,
            'images' => $this->images,
            'location' => $this->display_location,
            'timezone' => $this->local_timezone,
            'starts_at' => $this->starts_at?->setTimezone($this->local_timezone)->toIso8601String(),
            'ends_at' => $this->ends_at?->setTimezone($this->local_timezone)->toIso8601String(),
            'is_past' => $this->starts_at?->isPast() ?? false,
            'attendees_count' => $this->whenCounted('attendees'),
            'attendees' => $this->whenLoaded('attendees', fn (): array => $this->attendees
                ->map(fn ($attendee): array => [
                    'id' => $attendee->id,
                    'name' => $attendee->name,
                    'email' => $attendee->email,
                ])
                ->all()),
            'user' => $this->whenLoaded('user', fn (): ?array => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null),
        ];
    }
}
