<?php

namespace App\Filament\Resources\JarDisputeResource\Pages;

use App\Filament\Resources\JarDisputeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditJarDispute extends EditRecord
{
    protected static string $resource = JarDisputeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
