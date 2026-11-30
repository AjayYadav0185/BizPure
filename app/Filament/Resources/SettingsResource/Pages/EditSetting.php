<?php

namespace App\Filament\Resources\SettingsResource\Pages;

use App\Filament\Resources\SettingsResource;
use Filament\Resources\Pages\EditRecord;

class EditSetting extends EditRecord
{
    protected static string $resource = SettingsResource::class;

    protected function getRedirectUrl(): string
    {
        return SettingsResource::getUrl('index');
    }
}
