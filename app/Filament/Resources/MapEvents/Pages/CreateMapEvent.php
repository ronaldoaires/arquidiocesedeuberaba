<?php

namespace App\Filament\Resources\MapEvents\Pages;

use App\Filament\Resources\MapEvents\MapEventResource;
use App\Filament\Resources\MapEvents\Schemas\MapEventForm;
use App\Services\MediaLifecycle;
use Filament\Resources\Pages\CreateRecord;

class CreateMapEvent extends CreateRecord
{
    protected static string $resource = MapEventResource::class;

    protected static bool $canCreateAnother = false;

    protected static ?string $title = 'Novo evento';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return MapEventForm::withCoordinates($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        app(MediaLifecycle::class)->finishForm($this->getId());
    }
}
