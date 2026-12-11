<?php

namespace App\Filament\Resources\MapEvents\Tables;

use App\Filament\Resources\MapEvents\MapEventResource;
use App\Models\MapEvent;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\IconSize;
use Filament\Support\Enums\Size;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MapEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('cover_path')->label('Imagem')->disk('public')->visibility('public')->imageHeight(48),
            TextColumn::make('title')->label('Título')->searchable()->sortable()->wrap(),
            TextColumn::make('city')->label('Cidade')->searchable()->sortable(),
            TextColumn::make('visits')->label('Visualizações')->numeric(decimalPlaces: 0, locale: 'pt_BR')->sortable(),
            TextColumn::make('starts_at')->label('Início')->state(fn (MapEvent $record): string => $record->is_permanent ? 'Permanente' : $record->starts_at?->format('d/m/Y H:i') ?? '')->sortable(),
            TextColumn::make('ends_at')->label('Fim')->state(fn (MapEvent $record): string => $record->is_permanent ? 'Sem data final' : $record->ends_at?->format('d/m/Y H:i') ?? '')->sortable(),
            TextColumn::make('schedule_label')->label('Programação')
                ->state(fn (MapEvent $record): string => $record->is_permanent ? $record->schedule_label : '—')->wrap(),
            TextColumn::make('event_status')->label('Situação')
                ->state(fn (MapEvent $record): string => ! $record->is_active ? 'Inativo' : (! $record->is_permanent && $record->ends_at?->isPast() ? 'Encerrado' : 'Ativo'))
                ->badge()->color(fn (string $state): string => match ($state) {
                    'Ativo' => 'success', 'Encerrado' => 'gray', default => 'danger',
                }),
            ToggleColumn::make('is_featured')->label('Destaque')->onColor('warning')
                ->updateStateUsing(function (MapEvent $record, bool $state): bool {
                    abort_unless(MapEventResource::canEdit($record), 403);
                    DB::transaction(function () use ($record, $state): void {
                        if (! $record->forceFill(['is_featured' => $state])->save()) {
                            throw new RuntimeException('Unable to save the featured status.');
                        }
                    });
                    Notification::make()->title($state ? 'Destaque ativado' : 'Destaque desativado')->success()->send();

                    return $state;
                }),
            ToggleColumn::make('is_active')->label('Ativo')
                ->tooltip(fn (MapEvent $record): string => $record->is_active ? 'Desativar' : 'Ativar')
                ->updateStateUsing(function (MapEvent $record, bool $state): bool {
                    abort_unless(MapEventResource::canEdit($record), 403);
                    DB::transaction(function () use ($record, $state): void {
                        if (! $record->forceFill(['is_active' => $state])->save()) {
                            throw new RuntimeException('Unable to save the activity status.');
                        }
                    });
                    Notification::make()->title($state ? 'Status ativado' : 'Status desativado')->success()->send();

                    return $state;
                }),
        ])->filters([
            TernaryFilter::make('is_active')->label('Ativo'),
        ])->recordActions([
            EditAction::make()->iconButton()->size(Size::ExtraLarge)->iconSize(IconSize::ExtraLarge)->tooltip('Editar')
                ->url(fn (MapEvent $record): string => MapEventResource::getUrl('edit', ['record' => $record])),
            DeleteAction::make()->iconButton()->size(Size::ExtraLarge)->iconSize(IconSize::ExtraLarge)->tooltip('Excluir'),
        ])->defaultSort('starts_at', 'desc')->emptyStateHeading('Nenhum evento cadastrado');
    }
}
