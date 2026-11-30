<?php

namespace App\Filament\Resources\ScheduledDeliveryResource\Pages;

use App\Filament\Resources\ScheduledDeliveryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListScheduledDeliveries extends ListRecords
{
    protected static string $resource = ScheduledDeliveryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
