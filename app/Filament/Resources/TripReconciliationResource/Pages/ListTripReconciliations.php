<?php

namespace App\Filament\Resources\TripReconciliationResource\Pages;

use App\Filament\Resources\TripReconciliationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTripReconciliations extends ListRecords
{
    protected static string $resource = TripReconciliationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
