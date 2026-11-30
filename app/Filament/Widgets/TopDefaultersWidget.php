<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Vendor;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TopDefaultersWidget extends BaseWidget
{
    protected function getHeading(): string
    {
        return 'Top Defaulters';
    }

    protected function getStats(): array
    {
        $vendor = auth()->user()?->vendor;
        if (! $vendor) {
            return [];
        }

        $totalDue = (float) Customer::where('vendor_id', $vendor->id)->sum('current_due_amount');
        $defaulters = Customer::where('vendor_id', $vendor->id)->where('current_due_amount', '>', 0)->count();

        return [
            Stat::make('Total Market Due (₹)', number_format($totalDue, 2))
                ->description('Outstanding customer balances')
                ->descriptionIcon('heroicon-m-currency-rupee')
                ->color('danger'),
            Stat::make('Defaulters', $defaulters)
                ->description('Customers with pending due')
                ->descriptionIcon('heroicon-m-user')
                ->color($defaulters > 0 ? 'warning' : 'success'),
        ];
    }
}
