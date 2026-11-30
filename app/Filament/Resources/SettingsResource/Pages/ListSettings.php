<?php

namespace App\Filament\Resources\SettingsResource\Pages;

use App\Filament\Resources\SettingsResource;
use Filament\Resources\Pages\ListRecords;

class ListSettings extends ListRecords
{
    protected static string $resource = SettingsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Illuminate\Support\Facades\Blade::render('<x:button wire:click="createSetting">Create Setting</x:button>'),
        ];
    }
}
