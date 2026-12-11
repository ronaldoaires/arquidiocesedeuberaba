<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\MapEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapEventController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'featured' => ['nullable', 'boolean'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $query = MapEvent::published();
        if (filled($filters['q'] ?? null)) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn (Builder $query): Builder => $query->where('title', 'like', $term)
                ->orWhere('venue_name', 'like', $term)->orWhere('city', 'like', $term));
        }
        if (filled($filters['city'] ?? null)) {
            $query->where('city', $filters['city']);
        }
        if (filled($filters['category'] ?? null)) {
            $query->where('category', $filters['category']);
        }
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        $hasLocation = isset($filters['latitude'], $filters['longitude']);
        if ($hasLocation) {
            $this->orderByDistance($query, (float) $filters['latitude'], (float) $filters['longitude']);
        } else {
            $query->orderByDesc('is_featured')->orderBy('is_permanent')->orderBy('starts_at')->orderBy('id');
        }

        $records = $query->paginate(12)->withQueryString();
        $distances = $hasLocation ? $records->getCollection()->mapWithKeys(fn (MapEvent $event): array => [
            $event->id => round($event->distanceFrom((float) $filters['latitude'], (float) $filters['longitude'])),
        ])->all() : [];

        return view('site.map-events.index', [
            'title' => 'Eventos',
            'records' => $records,
            'distances' => $distances,
            'hasLocation' => $hasLocation,
            'cities' => MapEvent::published()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'categories' => MapEvent::published()->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function nearby(Request $request): JsonResponse
    {
        $location = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $latitude = (float) $location['latitude'];
        $longitude = (float) $location['longitude'];
        $events = $this->orderByDistance(MapEvent::published(), $latitude, $longitude)->limit(30)->get();
        $distances = $events->mapWithKeys(fn (MapEvent $event): array => [
            $event->id => round($event->distanceFrom($latitude, $longitude)),
        ])->all();

        return response()->json([
            'count' => $events->count(),
            'html' => view('site.map-events.partials.compact-list', compact('events', 'distances'))->render(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $record = MapEvent::published()->where('slug', $slug)->firstOrFail();
        if ($request->isMethod('GET') && config('migration.record_visits', true)) {
            DB::table('map_events')->where('id', $record->id)->increment('visits');
        }

        $latitude = (float) $record->latitude;
        $longitude = (float) $record->longitude;
        $mapEmbedUrl = 'https://www.openstreetmap.org/export/embed.html?'.http_build_query([
            'bbox' => implode(',', [$longitude - 0.005, $latitude - 0.003, $longitude + 0.005, $latitude + 0.003]),
            'layer' => 'mapnik',
            'marker' => $latitude.','.$longitude,
        ], '', '&', PHP_QUERY_RFC3986);

        return view('site.map-events.show', ['title' => $record->title, 'record' => $record, 'mapEmbedUrl' => $mapEmbedUrl]);
    }

    private function orderByDistance(Builder $query, float $latitude, float $longitude): Builder
    {
        $longitudeScale = max(0.01, cos(deg2rad($latitude)));

        return $query->orderByRaw(
            '((latitude - ?) * (latitude - ?) + ((longitude - ?) * ?) * ((longitude - ?) * ?))',
            [$latitude, $latitude, $longitude, $longitudeScale, $longitude, $longitudeScale],
        )->orderBy('is_permanent')->orderBy('starts_at')->orderBy('id');
    }
}
