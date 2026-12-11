<?php

namespace App\Models;

use App\Services\MediaLifecycle;
use App\Support\PublicMedia;
use App\Support\SlugGenerator;
use Database\Factories\MapEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['title', 'organizer_name', 'category', 'description', 'cover_path', 'starts_at', 'ends_at', 'is_permanent', 'weekly_schedule', 'venue_name', 'address', 'city', 'state', 'latitude', 'longitude', 'is_featured', 'is_active'])]
class MapEvent extends Model
{
    /** @use HasFactory<MapEventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array{0: float, 1: float}|null
     */
    public static function parseCoordinates(mixed $value): ?array
    {
        if (! is_string($value) || ! preg_match('/^\s*([+-]?(?:\d+(?:\.\d+)?|\.\d+))\s*,\s*([+-]?(?:\d+(?:\.\d+)?|\.\d+))\s*$/', $value, $matches)) {
            return null;
        }

        $latitude = (float) $matches[1];
        $longitude = (float) $matches[2];

        return abs($latitude) <= 90 && abs($longitude) <= 180 ? [$latitude, $longitude] : null;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(fn (Builder $query): Builder => $query
            ->where('is_permanent', true)
            ->orWhere('ends_at', '>=', now('America/Sao_Paulo')));
    }

    public function getScheduleLabelAttribute(): string
    {
        if (! $this->is_permanent) {
            return $this->starts_at?->locale('pt_BR')->translatedFormat('d M Y, H:i') ?? '';
        }

        $days = [
            'monday' => 'Segunda-feira',
            'tuesday' => 'Terça-feira',
            'wednesday' => 'Quarta-feira',
            'thursday' => 'Quinta-feira',
            'friday' => 'Sexta-feira',
            'saturday' => 'Sábado',
            'sunday' => 'Domingo',
        ];
        $schedule = collect($this->weekly_schedule ?? [])->map(function (array $slot) use ($days): string {
            $day = $days[$slot['day'] ?? ''] ?? null;
            $start = $slot['start_time'] ?? null;
            $end = $slot['end_time'] ?? null;

            return $day && $start && $end ? "$day, ".substr($start, 0, 5).' às '.substr($end, 0, 5) : '';
        })->filter()->implode('; ');

        return $schedule !== '' ? 'Permanente · '.$schedule : 'Permanente · horários a confirmar';
    }

    public function getPublicUrlAttribute(): string
    {
        return route('site.map-events.show', ['slug' => $this->slug]);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->cover_path ? url('storage/'.$this->cover_path) : null;
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        $path = PublicMedia::thumbnailPath($this->cover_path);

        return $path ? url('storage/'.$path) : null;
    }

    public function distanceFrom(float $latitude, float $longitude): float
    {
        $latitudeDifference = deg2rad((float) $this->latitude - $latitude);
        $longitudeDifference = deg2rad((float) $this->longitude - $longitude);
        $halfChord = sin($latitudeDifference / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad((float) $this->latitude)) * sin($longitudeDifference / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($halfChord)));
    }

    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            $event->slug = SlugGenerator::unique(self::class, $event->title);
        });
        static::updated(fn (self $event) => app(MediaLifecycle::class)->changed($event));
        static::deleted(fn (self $event) => app(MediaLifecycle::class)->deleted($event));
        static::restored(fn (self $event) => DB::connection($event->getConnectionName())->afterCommit(fn () => app(MediaLifecycle::class)->restored($event)));
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_permanent' => 'boolean',
            'weekly_schedule' => 'array',
            'visits' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
