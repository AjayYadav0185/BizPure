<?php

namespace App\Filament\Resources\DeliveryLogResource\Pages;

use App\Filament\Resources\DeliveryLogResource;
use App\Models\DeliveryLog;
use App\Services\DeliveryLogService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryLog extends CreateRecord
{
    protected static string $resource = DeliveryLogResource::class;

    protected function handleRecordCreation(array $data): DeliveryLog
    {
        $data['logged_by_user_id'] = auth()->id();

        try {
            $deliveryLog = app(DeliveryLogService::class)->record($data);

            Notification::make()
                ->title('Delivery recorded')
                ->success()
                ->body('Amount billed: ₹'.number_format($deliveryLog->amount_billed, 2))
                ->send();

            return $deliveryLog;
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Failed to record delivery')
                ->danger()
                ->body($e->getMessage())
                ->send();

            throw $e;
        }
    }
}

