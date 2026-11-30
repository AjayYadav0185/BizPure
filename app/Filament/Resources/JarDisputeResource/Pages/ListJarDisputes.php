<?php

namespace App\Filament\Resources\JarDisputeResource\Pages;

use App\Filament\Resources\JarDisputeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListJarDisputes extends ListRecords
{
    protected static string $resource = JarDisputeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
