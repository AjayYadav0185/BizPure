<?php

namespace App\Filament\Resources\DeliveryLogResource\Pages;

use App\Filament\Resources\DeliveryLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryLog extends EditRecord
{
    protected static string $resource = DeliveryLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
