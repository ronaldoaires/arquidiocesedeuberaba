<?php

use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\MapEvents\MapEventResource;
use App\Filament\Resources\MapEvents\Pages\CreateMapEvent;
use App\Filament\Resources\MapEvents\Pages\EditMapEvent;
use App\Filament\Resources\MapEvents\Pages\ListMapEvents;
use App\Filament\Support\PreservingRichEditor;
use App\Models\Article;
use App\Models\Event;
use App\Models\MapEvent;
use App\Models\User;
use App\Services\ContentDashboard;
use App\Services\ContentViewAnalytics;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->actingAs(User::factory()->create(['is_active' => true, 'legacy_level' => 3]));
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('public');
    Storage::fake('local');
});

it('shows Agenda and Eventos as separate admin modules with the shared rich editor', function (): void {
    expect(EventResource::getNavigationLabel())->toBe('Agenda')
        ->and(EventResource::getPluralModelLabel())->toBe('Agenda')
        ->and(MapEventResource::getNavigationLabel())->toBe('Eventos')
        ->and(EventResource::getUrl('index'))->not->toBe(MapEventResource::getUrl('index'));

    $legacyDashboardCard = collect(app(ContentDashboard::class)->report()['modules'])->firstWhere('source', 'evento');
    expect($legacyDashboardCard['label'])->toBe('Agenda')
        ->and(app(ContentViewAnalytics::class)->labels()['evento'])->toBe('Agenda');

    $editor = Livewire::test(CreateMapEvent::class)->instance()->getSchema('form')->getComponentByStatePath('description');
    expect($editor)->toBeInstanceOf(PreservingRichEditor::class)
        ->and($editor->hasResizableImages())->toBeTrue()
        ->and($editor->getFileAttachmentsDirectory())->toBe('editor/map-events');
});

it('shows sortable visit totals only in the map event listing', function (): void {
    $popular = MapEvent::factory()->create(['title' => 'Evento popular']);
    $recent = MapEvent::factory()->create(['title' => 'Evento recente']);
    $popular->newQuery()->whereKey($popular->id)->update(['visits' => 1234]);

    Livewire::test(ListMapEvents::class)
        ->assertTableColumnExists('visits')
        ->assertTableColumnStateSet('visits', 1234, $popular)
        ->assertTableColumnStateSet('visits', 0, $recent)
        ->assertSee('1.234')
        ->sortTable('visits', 'desc')
        ->assertCanSeeTableRecords([$popular, $recent], inOrder: true);

    Livewire::test(EditMapEvent::class, ['record' => $popular->id])
        ->assertFormFieldDoesNotExist('visits');
});

it('creates a separate event from a copied coordinate pair', function (): void {
    $this->get(MapEventResource::getUrl('create'))->assertOk()
        ->assertSee('Cole o par aqui para ver o ponto antes de salvar.')
        ->assertSee('data.coordinates', false)
        ->assertSee('wire:model.live.debounce.400="data.coordinates"', false)
        ->assertSee('Cole as coordenadas para visualizar o ponto do evento.')
        ->assertDontSee('Clique no mapa para marcar o local.')
        ->assertDontSee('Conferir no Google Maps');

    Livewire::test(CreateMapEvent::class)
        ->set('data.coordinates', '-15.806098, -47.900369')
        ->assertSee('title="Prévia da localização do evento no mapa"', false)
        ->assertSee('Ampliar mapa')
        ->assertSee("x-on:click=\"\$el.closest('[data-map-preview]').querySelector('dialog').showModal()\"", false)
        ->assertSee('<dialog', false)
        ->assertSee('Mapa ampliado do local do evento')
        ->assertSee('https://www.openstreetmap.org/export/embed.html?', false)
        ->assertSee('marker=-15.806098%2C-47.900369', false);

    Livewire::test(CreateMapEvent::class)->fillForm([
        'title' => 'Feira comunitária',
        'organizer_name' => 'Associação local',
        'category' => 'Cultural',
        'description' => '<p>Feira com <strong>música</strong>.</p>',
        'starts_at' => '2026-12-10 10:00:00',
        'ends_at' => '2026-12-10 18:00:00',
        'venue_name' => 'Praça Central',
        'address' => 'Praça Central, Centro',
        'city' => 'Uberaba',
        'state' => 'MG',
        'coordinates' => '-15.806098, -47.900369',
        'is_active' => true,
    ])->call('create')->assertHasNoFormErrors()->assertRedirect(MapEventResource::getUrl('index'));

    $record = MapEvent::sole();
    expect($record->slug)->toBe('feira-comunitaria')
        ->and($record->description)->toContain('<strong>música</strong>')
        ->and((float) $record->latitude)->toBe(-15.806098)
        ->and((float) $record->longitude)->toBe(-47.900369)
        ->and(Event::count())->toBe(0);
});

it('rejects invalid coordinates and a finish before the start', function (): void {
    Livewire::test(CreateMapEvent::class)->fillForm([
        'title' => 'Evento',
        'starts_at' => '2026-12-10 18:00:00',
        'ends_at' => '2026-12-10 10:00:00',
        'address' => 'Rua Exemplo, 10',
        'city' => 'Uberaba',
        'state' => 'MG',
        'coordinates' => '200, -47.9319',
    ])->call('create')->assertHasFormErrors(['coordinates', 'ends_at']);

    expect(MapEvent::count())->toBe(0);
});

it('requires dates for a dated event and saves a permanent weekly schedule without dates', function (): void {
    $fields = [
        'title' => 'Atendimento comunitário',
        'address' => 'Praça Rui Barbosa, Centro',
        'city' => 'Uberaba',
        'state' => 'MG',
        'coordinates' => '-19.7477, -47.9319',
    ];

    Livewire::test(CreateMapEvent::class)->fillForm($fields)->call('create')
        ->assertHasFormErrors(['starts_at', 'ends_at']);

    Livewire::test(CreateMapEvent::class)->fillForm($fields + [
        'is_permanent' => true,
        'weekly_schedule' => [['day' => 'monday', 'start_time' => '09:00', 'end_time' => '12:00']],
    ])->call('create')->assertHasNoFormErrors();

    $record = MapEvent::sole();
    expect($record->is_permanent)->toBeTrue()
        ->and($record->starts_at)->toBeNull()
        ->and($record->ends_at)->toBeNull()
        ->and($record->schedule_label)->toBe('Permanente · Segunda-feira, 09:00 às 12:00');

    Livewire::test(EditMapEvent::class, ['record' => $record->id])->fillForm([
        'is_permanent' => false,
        'starts_at' => '2026-12-11 09:00:00',
        'ends_at' => '2026-12-11 12:00:00',
    ])->call('save')->assertHasNoFormErrors();

    expect($record->fresh()->weekly_schedule)->toBeNull()
        ->and($record->fresh()->is_permanent)->toBeFalse();

    Livewire::test(EditMapEvent::class, ['record' => $record->id])->fillForm([
        'is_permanent' => true,
        'weekly_schedule' => [],
    ])->call('save')->assertHasNoFormErrors();

    expect($record->fresh()->starts_at)->toBeNull()
        ->and($record->fresh()->ends_at)->toBeNull()
        ->and($record->fresh()->schedule_label)->toBe('Permanente · horários a confirmar');
});

it('rejects an incomplete or reversed weekly time slot', function (): void {
    $fields = [
        'title' => 'Atendimento comunitário',
        'address' => 'Praça Rui Barbosa, Centro',
        'city' => 'Uberaba',
        'state' => 'MG',
        'coordinates' => '-19.7477, -47.9319',
        'is_permanent' => true,
    ];

    Livewire::test(CreateMapEvent::class)->fillForm($fields + [
        'weekly_schedule' => [['day' => 'monday', 'start_time' => '18:00', 'end_time' => '10:00']],
    ])->call('create')->assertHasFormErrors(['weekly_schedule.0.end_time']);

    Livewire::test(CreateMapEvent::class)->fillForm($fields + [
        'weekly_schedule' => [['day' => 'monday', 'start_time' => '09:00']],
    ])->call('create')->assertHasFormErrors(['weekly_schedule.0.end_time']);
});

it('reloads and edits the same map point without changing its slug', function (): void {
    $record = MapEvent::factory()->create(['title' => 'Primeiro título']);
    Livewire::test(EditMapEvent::class, ['record' => $record->id])
        ->assertFormSet(['coordinates' => '-19.7477, -47.9319'])
        ->fillForm(['title' => 'Título atualizado', 'coordinates' => '-19.7600000, -47.9500000'])
        ->call('save')->assertHasNoFormErrors()->assertRedirect(MapEventResource::getUrl('index'));

    expect($record->fresh()->slug)->toBe('primeiro-titulo')
        ->and((float) $record->fresh()->latitude)->toBe(-19.76)
        ->and((float) $record->fresh()->longitude)->toBe(-47.95);
});

it('removes an editor image from disk after saving its removal', function (): void {
    $record = MapEvent::factory()->create();
    $component = Livewire::test(EditMapEvent::class, ['record' => $record->id]);
    $editor = $component->instance()->getSchema('form')->getComponentByStatePath('description');
    Storage::disk('local')->put('livewire-tmp/inline.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true));
    $path = $editor->saveUploadedFileAttachment(new TemporaryUploadedFile('inline.png', 'local'));

    $component->fillForm(['description' => '<p>Com imagem</p><img src="/storage/'.$path.'" data-id="'.$path.'">'])
        ->call('save')->assertHasNoFormErrors();
    Storage::disk('public')->assertExists($path);
    expect($record->fresh()->description)->toContain($path);

    Livewire::test(EditMapEvent::class, ['record' => $record->id])
        ->fillForm(['description' => '<p>Sem imagem</p>'])
        ->call('save')->assertHasNoFormErrors();

    Storage::disk('public')->assertMissing($path);
    expect($record->fresh()->description)->toContain('Sem imagem')
        ->and(Storage::disk('local')->allFiles('media-trash/files'))->toHaveCount(1);
});

it('removes an image uploaded then discarded in the editor before saving', function (): void {
    $record = MapEvent::factory()->create();
    $component = Livewire::test(EditMapEvent::class, ['record' => $record->id]);
    $editor = $component->instance()->getSchema('form')->getComponentByStatePath('description');
    Storage::disk('local')->put('livewire-tmp/inline.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true));
    $path = $editor->saveUploadedFileAttachment(new TemporaryUploadedFile('inline.png', 'local'));
    Storage::disk('public')->assertExists($path);

    $component->fillForm(['description' => '<p>Imagem removida</p>'])->call('save')->assertHasNoFormErrors();

    Storage::disk('public')->assertMissing($path);
});

it('keeps a shared editor image until the last content reference is removed', function (): void {
    $path = 'editor/map-events/shared.png';
    Storage::disk('public')->put($path, 'shared image');
    $event = MapEvent::factory()->create(['description' => '<img src="/storage/'.$path.'">']);
    $article = Article::factory()->create(['body_html' => '<img src="/storage/'.$path.'">']);

    $article->delete();
    Storage::disk('public')->assertExists($path);

    $event->update(['description' => '<p>Imagem removida</p>']);
    Storage::disk('public')->assertMissing($path);
});
