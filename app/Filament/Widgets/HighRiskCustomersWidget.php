<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\Vendor;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HighRiskCustomersWidget extends BaseWidget
{
    protected function getHeading(): string
    {
        return 'High Risk Customers';
    }

    protected function getStats(): array
    {
        $vendor = auth()->user()?->vendor;
        if (! $vendor) {
            return [];
        }

        $highRisk = Customer::where('vendor_id', $vendor->id)
            ->where('pending_empty_jars', '>', 0)
            ->where('current_due_amount', '>', 0)
            ->count();

        return [
            Stat::make('High Risk Customers', $highRisk)
                ->description('Holding jars with outstanding due')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($highRisk > 0 ? 'danger' : 'success'),
            Stat::make('Ageing Threshold', Setting::jarAgeingDays().' days')
                ->description('Jars older than this are flagged high risk')
                ->descriptionIcon('heroicon-m-clock')
                ->color('info'),
        ];
    }
}
