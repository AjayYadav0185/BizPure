<?php

namespace App\Filament\Resources\PaymentClaimResource\Pages;

use App\Filament\Resources\PaymentClaimResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPaymentClaim extends EditRecord
{
    protected static string $resource = PaymentClaimResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
