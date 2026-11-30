<?php

namespace App\Filament\Resources\ScheduledDeliveryResource\Pages;

use App\Filament\Resources\ScheduledDeliveryResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditScheduledDelivery extends EditRecord
{
    protected static string $resource = ScheduledDeliveryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
