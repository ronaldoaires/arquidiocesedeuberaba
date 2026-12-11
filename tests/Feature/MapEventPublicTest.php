<?php

use App\Models\Event;
use App\Models\MapEvent;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00:00', 'America/Sao_Paulo'));
    Storage::fake('public');
});

it('shows only active unfinished map events on the home map and list', function (): void {
    $visible = MapEvent::factory()->create(['title' => 'Feira comunitária', 'is_featured' => true]);
    MapEvent::factory()->create(['title' => 'Evento inativo', 'is_active' => false]);
    MapEvent::factory()->create(['title' => 'Evento encerrado', 'ends_at' => now()->subMinute()]);
    $deleted = MapEvent::factory()->create(['title' => 'Evento excluído']);
    $deleted->delete();
    Event::factory()->create(['title' => 'Evento da agenda pastoral']);

    $this->get(route('site.home'))->assertOk()
        ->assertSee('>Eventos</h2>', false)
        ->assertSee('data-event-map', false)
        ->assertSee('data-use-location', false)
        ->assertSee($visible->public_url)
        ->assertSee('Feira comunitária')
        ->assertDontSee('Evento inativo')->assertDontSee('Evento encerrado')->assertDontSee('Evento excluído');

    $this->get(route('site.map-events.index'))->assertOk()->assertSee('Feira comunitária')
        ->assertDontSee('Evento da agenda pastoral')->assertDontSee('Evento inativo')->assertDontSee('Evento encerrado');
});

it('opens a map event detail and hides it after the finish or deactivation', function (): void {
    $event = MapEvent::factory()->create([
        'title' => 'Encontro cultural',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
        'description' => '<p>Aberto ao <strong>público</strong>.</p><script>alert(1)</script>',
    ]);

    $this->get($event->public_url)->assertOk()->assertSee('Encontro cultural')
        ->assertSee('Aberto ao', false)->assertSee('<strong>público</strong>', false)
        ->assertDontSee('<script>', false)->assertSee('Mapa do local do evento')
        ->assertSee('Como chegar ao evento')->assertSee('maps/dir/?api=1&amp;destination=', false);

    $event->update(['is_active' => false]);
    $this->get($event->public_url)->assertNotFound();
    $event->update(['is_active' => true, 'ends_at' => now()->subMinute()]);
    $this->get($event->public_url)->assertNotFound();
});

it('counts public detail GET requests without counting lists or HEAD requests', function (): void {
    config(['migration.record_visits' => true]);
    $event = MapEvent::factory()->create(['title' => 'Evento visitado']);
    expect($event->fresh()->visits)->toBe(0);

    $this->get(route('site.home'))->assertOk();
    $this->get(route('site.map-events.index'))->assertOk();
    $this->getJson(route('site.map-events.nearby', ['latitude' => -19.75, 'longitude' => -47.93]))->assertOk();
    $this->get(route('site.sitemap'))->assertOk();
    $this->head($event->public_url)->assertOk();
    expect($event->fresh()->visits)->toBe(0);

    $this->get($event->public_url)->assertOk()->assertDontSee('Visualizações');
    $this->get($event->public_url)->assertOk();
    expect($event->fresh()->visits)->toBe(2);

    config(['migration.record_visits' => false]);
    $this->get($event->public_url)->assertOk();
    expect($event->fresh()->visits)->toBe(2);

    $event->update(['is_active' => false]);
    $this->get($event->public_url)->assertNotFound();
    expect($event->fresh()->visits)->toBe(2);
});

it('shows permanent events without dates and hides them when deactivated', function (): void {
    $record = MapEvent::factory()->create([
        'title' => 'Atendimento permanente',
        'is_permanent' => true,
        'starts_at' => null,
        'ends_at' => null,
        'weekly_schedule' => [['day' => 'tuesday', 'start_time' => '09:00', 'end_time' => '12:00']],
    ]);
    $unscheduled = MapEvent::factory()->create([
        'title' => 'Espaço permanente',
        'is_permanent' => true,
        'starts_at' => null,
        'ends_at' => null,
    ]);

    $this->get(route('site.home'))->assertOk()->assertSee('Atendimento permanente')
        ->assertSee('Permanente · Terça-feira, 09:00 às 12:00');
    $this->get(route('site.map-events.index'))->assertOk()->assertSee('Atendimento permanente')
        ->assertSee('Permanente · horários a confirmar');
    $this->get($record->public_url)->assertOk()->assertSee('Permanente · Terça-feira, 09:00 às 12:00');
    $this->get($unscheduled->public_url)->assertOk()->assertSee('Permanente · horários a confirmar');

    $record->update(['is_active' => false]);
    $this->get($record->public_url)->assertNotFound();
});

it('filters the complete list and orders nearby results by distance', function (): void {
    MapEvent::factory()->create(['title' => 'Feira de Uberaba', 'city' => 'Uberaba', 'category' => 'Cultural', 'is_featured' => true, 'latitude' => -19.75, 'longitude' => -47.93]);
    MapEvent::factory()->create(['title' => 'Corrida de Araxá', 'city' => 'Araxá', 'category' => 'Esportivo', 'latitude' => -19.59, 'longitude' => -46.94]);
    MapEvent::factory()->create(['title' => 'Evento distante', 'city' => 'Brasília', 'category' => 'Cultural', 'latitude' => -15.8, 'longitude' => -47.9]);

    $this->get(route('site.map-events.index', ['city' => 'Uberaba', 'category' => 'Cultural', 'featured' => 1]))
        ->assertOk()->assertSee('Feira de Uberaba')->assertDontSee('Corrida de Araxá')->assertDontSee('Evento distante');

    $this->get(route('site.map-events.index', ['latitude' => -19.75, 'longitude' => -47.93]))
        ->assertOk()->assertSeeInOrder(['Feira de Uberaba', 'Corrida de Araxá', 'Evento distante'])
        ->assertSee('km de você');

    $response = $this->getJson(route('site.map-events.nearby', ['latitude' => -19.75, 'longitude' => -47.93]))->assertOk()->assertJsonPath('count', 3);
    expect($response->json('html'))->toContain('data-map-event')->toContain('Feira de Uberaba');
    expect(strpos($response->json('html'), 'Feira de Uberaba'))->toBeLessThan(strpos($response->json('html'), 'Corrida de Araxá'));
    $this->getJson(route('site.map-events.nearby', ['latitude' => 200, 'longitude' => 0]))->assertUnprocessable();
});

it('includes published map events in the sitemap', function (): void {
    $visible = MapEvent::factory()->create(['title' => 'Evento no mapa']);
    $hidden = MapEvent::factory()->create(['title' => 'Evento oculto', 'is_active' => false]);

    $this->get(route('site.sitemap'))->assertOk()->assertSee(route('site.map-events.index'))
        ->assertSee($visible->public_url)->assertDontSee($hidden->public_url);
});
