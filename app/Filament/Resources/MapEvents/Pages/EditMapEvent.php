<?php

namespace App\Filament\Resources\MapEvents\Pages;

use App\Filament\Resources\MapEvents\MapEventResource;
use App\Filament\Resources\MapEvents\Schemas\MapEventForm;
use App\Services\MediaLifecycle;
use Filament\Resources\Pages\EditRecord;

class EditMapEvent extends EditRecord
{
    protected static string $resource = MapEventResource::class;

    protected static ?string $title = 'Editar evento';

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['coordinates'] = $data['latitude'].', '.$data['longitude'];

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return MapEventForm::withCoordinates($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function afterSave(): void
    {
        app(MediaLifecycle::class)->finishForm($this->getId());
    }
}
