<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Scopes\ExcludeCancelledEventsScope;
use App\Support\EventLocationResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory, HasUuids;

    protected $casts = [
        'payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new ExcludeCancelledEventsScope());
    }

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(EventAttendee::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->payload['name'] ?? Str::headline($this->type));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function description(): Attribute
    {
        return Attribute::get(fn (): string => $this->payload['description'] ?? 'A curated event from the upcoming schedule.');
    }

    /**
     * @return Attribute<?CarbonImmutable, never>
     */
    protected function startsAt(): Attribute
    {
        return Attribute::get(fn (): ?CarbonImmutable => $this->timestampToDate($this->payload['schedule']['starts_at'] ?? $this->created_time));
    }

    /**
     * @return Attribute<?CarbonImmutable, never>
     */
    protected function endsAt(): Attribute
    {
        return Attribute::get(fn (): ?CarbonImmutable => $this->timestampToDate($this->payload['schedule']['ends_at'] ?? null));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function displayLocation(): Attribute
    {
        return Attribute::get(fn (): string => EventLocationResolver::displayAddress(
            $this->payload['venue']['name'] ?? null,
            $this->latitude,
            $this->longitude,
        ));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function localTimezone(): Attribute
    {
        return Attribute::get(fn (): string => EventLocationResolver::timezoneFor(
            $this->latitude,
            $this->longitude,
        ));
    }

    /**
     * @return Attribute<array<int, string>, never>
     */
    protected function images(): Attribute
    {
        return Attribute::get(fn (): array => collect($this->imageFiles())
            ->map(fn (string $file): string => "/event-images/{$file}")
            ->all());
    }

    /**
     * @return array<int, string>
     */
    private function imageFiles(): array
    {
        return match ($this->type) {
            'conference' => ['conference-1.jpg', 'conference-2.jpg'],
            'exhibition' => ['exhibition-1.jpg', 'exhibition-2.jpg'],
            'festival' => ['festival-1.jpg', 'festival-2.jpg'],
            'meetup' => ['meetup-1.jpg', 'meetup-2.jpg'],
            'networking' => ['networking-1.jpg', 'networking-2.jpg'],
            'sports' => ['sports-1.jpg', 'sports-2.jpg'],
            'workshop' => ['workshop-1.jpg', 'workshop-2.jpg'],
            default => ['concert-1.jpg', 'concert-2.jpg'],
        };
    }

    private function timestampToDate(mixed $timestamp): ?CarbonImmutable
    {
        if (! is_numeric($timestamp)) {
            return null;
        }

        return CarbonImmutable::createFromTimestampUTC((int) $timestamp);
    }
}
