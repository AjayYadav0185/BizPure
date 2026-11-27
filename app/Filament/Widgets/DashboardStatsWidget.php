<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\DeliveryLog;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class DashboardStatsWidget extends BaseWidget
{
    protected function getHeading(): string
    {
        return 'Today\'s Overview';
    }

    protected function getStats(): array
    {
        $today = Carbon::today();

        $todayFull = DeliveryLog::whereDate('delivery_date', $today)->sum('full_jars_delivered');
        $todayEmpty = DeliveryLog::whereDate('delivery_date', $today)->sum('empty_jars_returned');
        $pendingEmptyJars = Customer::sum('pending_empty_jars');
        $totalDue = Customer::sum('current_due_amount');
        $coinBalance = auth()->user()?->vendor?->coin_balance ?? 0;

        return [
            Stat::make("Today's Full Jars Delivered", $todayFull)
                ->description('Delivered today')
                ->descriptionIcon('heroicon-m-arrow-up-on-square')
                ->color('success'),
            Stat::make("Today's Empty Jars Collected", $todayEmpty)
                ->description('Collected today')
                ->descriptionIcon('heroicon-m-arrow-down-on-square')
                ->color('warning'),
            Stat::make('Total Pending Empty Jars', $pendingEmptyJars)
                ->description('Across your market')
                ->descriptionIcon('heroicon-m-box')
                ->color('info'),
            Stat::make('Total Market Due (₹)', number_format($totalDue, 2))
                ->description('Outstanding customer balances')
                ->descriptionIcon('heroicon-m-currency-rupee')
                ->color('danger'),
            Stat::make('Current Coin Balance', $coinBalance)
                ->description('Prepaid wallet balance')
                ->descriptionIcon('heroicon-m-coin')
                ->color($coinBalance < 2 ? 'danger' : 'success')
                ->url(fn () => \App\Filament\Resources\VendorResource::getUrl('edit', ['record' => auth()->user()?->vendor?->id]))
                ->visible(auth()->user()?->vendor_id),
        ];
    }
}
