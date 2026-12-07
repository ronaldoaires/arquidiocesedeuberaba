<?php

namespace App\Filament\Resources\MapEvents\Pages;

use App\Filament\Resources\MapEvents\MapEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMapEvents extends ListRecords
{
    protected static string $resource = MapEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo evento')->url(MapEventResource::getUrl('create')),
        ];
    }
}
