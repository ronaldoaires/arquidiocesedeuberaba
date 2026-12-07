<?php

namespace App\Filament\Resources\MapEvents;

use App\Filament\Resources\MapEvents\Pages\CreateMapEvent;
use App\Filament\Resources\MapEvents\Pages\EditMapEvent;
use App\Filament\Resources\MapEvents\Pages\ListMapEvents;
use App\Filament\Resources\MapEvents\Schemas\MapEventForm;
use App\Filament\Resources\MapEvents\Tables\MapEventsTable;
use App\Models\MapEvent;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MapEventResource extends Resource
{
    protected static ?string $model = MapEvent::class;

    protected static ?string $modelLabel = 'evento';

    protected static ?string $pluralModelLabel = 'Eventos';

    protected static ?string $slug = 'eventos-no-mapa';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): ?string
    {
        return 'Conteúdo';
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->legacy_level === 3;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return MapEventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MapEventsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMapEvents::route('/'),
            'create' => CreateMapEvent::route('/criar'),
            'edit' => EditMapEvent::route('/{record}/editar'),
        ];
    }
}
