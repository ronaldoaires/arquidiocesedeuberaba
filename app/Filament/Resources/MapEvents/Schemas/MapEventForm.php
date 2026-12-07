<?php

namespace App\Filament\Resources\MapEvents\Schemas;

use App\Filament\Support\PreservingRichEditor;
use App\Models\MapEvent;
use App\Services\MediaLifecycle;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class MapEventForm
{
    public static function withCoordinates(array $data): array
    {
        [$data['latitude'], $data['longitude']] = MapEvent::parseCoordinates($data['coordinates']) ?? [null, null];
        unset($data['coordinates']);

        return $data;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Evento')->schema([
                FileUpload::make('cover_path')->label('Imagem de capa')->image()->imageEditor()->disk('public')
                    ->directory('content/map-events')->visibility('public')->fetchFileInformation(false)
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/avif'])->maxSize(10240)->columnSpanFull(),
                TextInput::make('title')->label('Título')->required()->maxLength(255)->columnSpanFull(),
                TextInput::make('organizer_name')->label('Organizador')->maxLength(255),
                TextInput::make('category')->label('Tipo de evento')->maxLength(100)
                    ->helperText('Ex.: cultural, religioso, esportivo ou beneficente.'),
                PreservingRichEditor::make('description')->label('Descrição')
                    ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor/map-events')
                    ->fileAttachmentsVisibility('public')->fileAttachmentsMaxSize(51200)
                    ->saveUploadedFileAttachmentUsing(function (TemporaryUploadedFile $file, PreservingRichEditor $component): string {
                        $path = $file->store($component->getFileAttachmentsDirectory(), 'public');
                        app(MediaLifecycle::class)->rememberPending($component->getLivewire()->getId(), $path);

                        return $path;
                    })->resizableImages()->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),
            Section::make('Data e horário')->schema([
                DateTimePicker::make('starts_at')->label('Início')->timezone('America/Sao_Paulo')->seconds(false)->required(),
                DateTimePicker::make('ends_at')->label('Fim')->timezone('America/Sao_Paulo')->seconds(false)->required()
                    ->after('starts_at')->validationMessages(['after' => 'O fim deve ser posterior ao início.']),
            ])->columns(2)->columnSpanFull(),
            Section::make('Local no mapa')->description('Informe o endereço para o público e cole as coordenadas copiadas do Google Maps.')
                ->schema([
                    TextInput::make('venue_name')->label('Nome do local')->maxLength(255)->columnSpanFull(),
                    TextInput::make('address')->label('Endereço completo')->required()->maxLength(255)->columnSpanFull(),
                    TextInput::make('city')->label('Cidade')->required()->maxLength(255),
                    TextInput::make('state')->label('UF')->required()->length(2)->placeholder('MG'),
                    TextInput::make('coordinates')->label('Coordenadas do ponto')->required()
                        ->placeholder('-19.7477000, -47.9319000')->live(debounce: 400)
                        ->helperText('No Google Maps, clique com o botão direito no local e copie as coordenadas. Cole o par aqui para ver o ponto antes de salvar.')
                        ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (MapEvent::parseCoordinates($value) === null) {
                                $fail('Cole um par válido de coordenadas, como -19.7477000, -47.9319000.');
                            }
                        }])->columnSpanFull(),
                    Placeholder::make('map_preview')->label('Prévia do ponto')->content(function (Get $get): HtmlString {
                        $coordinates = MapEvent::parseCoordinates($get('coordinates'));

                        if ($coordinates === null) {
                            return new HtmlString('<p>Cole as coordenadas para visualizar o ponto do evento.</p>');
                        }

                        [$latitude, $longitude] = $coordinates;
                        $bounds = [
                            max(-180, $longitude - 0.005),
                            max(-90, $latitude - 0.003),
                            min(180, $longitude + 0.005),
                            min(90, $latitude + 0.003),
                        ];
                        $url = 'https://www.openstreetmap.org/export/embed.html?'.http_build_query([
                            'bbox' => implode(',', $bounds),
                            'layer' => 'mapnik',
                            'marker' => $latitude.','.$longitude,
                        ], '', '&', PHP_QUERY_RFC3986);

                        return new HtmlString(view('filament.forms.components.map-event-preview', ['url' => $url])->render());
                    })->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
            Section::make('Publicação')->schema([
                Toggle::make('is_featured')->label('Destacar evento')->default(false),
                Toggle::make('is_active')->label('Ativo')->default(true),
            ])->columns(2)->columnSpanFull(),
        ]);
    }
}
