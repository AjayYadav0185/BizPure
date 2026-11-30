<?php

namespace App\Filament\Widgets;

use App\Models\JarInventory;
use App\Models\Vendor;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JarHealthWidget extends BaseWidget
{
    protected function getHeading(): string
    {
        return 'Jar Health';
    }

    protected function getStats(): array
    {
        $vendor = auth()->user()?->vendor;
        if (! $vendor) {
            return [];
        }

        $godown = (int) JarInventory::where('vendor_id', $vendor->id)->where('location', JarInventory::LOCATION_GODOWN)->value('quantity') ?? 0;
        $withCustomers = (int) JarInventory::where('vendor_id', $vendor->id)->where('location', JarInventory::LOCATION_WITH_CUSTOMERS)->value('quantity') ?? 0;
        $onVehicles = (int) JarInventory::where('vendor_id', $vendor->id)->where('location', JarInventory::LOCATION_ON_VEHICLES)->value('quantity') ?? 0;
        $damaged = (int) JarInventory::where('vendor_id', $vendor->id)->where('location', JarInventory::LOCATION_DAMAGED)->value('quantity') ?? 0;
        $lost = (int) JarInventory::where('vendor_id', $vendor->id)->where('location', JarInventory::LOCATION_LOST_WRITTEN_OFF)->value('quantity') ?? 0;
        $owned = $godown + $withCustomers + $onVehicles + $damaged + $lost;

        return [
            Stat::make('Total Jars Owned', $owned)
                ->description('Across all locations')
                ->descriptionIcon('heroicon-m-box')
                ->color('info'),
            Stat::make('With Customers', $withCustomers)
                ->description('Pending empty jars at customers')
                ->descriptionIcon('heroicon-m-user')
                ->color('warning'),
            Stat::make('In Godown', $godown)
                ->descriptionIcon('heroicon-m-building')
                ->color('success'),
            Stat::make('Damaged / Lost', $damaged + $lost)
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
