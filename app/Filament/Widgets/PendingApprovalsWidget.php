<?php

namespace App\Filament\Widgets;

use App\Models\CustomerOrder;
use App\Models\JarDispute;
use App\Models\PaymentClaim;
use App\Models\TripReconciliation;
use App\Models\Vendor;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PendingApprovalsWidget extends BaseWidget
{
    protected function getHeading(): string
    {
        return 'Pending Approvals';
    }

    protected function getStats(): array
    {
        $vendor = auth()->user()?->vendor;
        if (! $vendor) {
            return [];
        }

        $pendingOrders = CustomerOrder::where('vendor_id', $vendor->id)->where('status', 'pending')->count();
        $pendingClaims = PaymentClaim::where('vendor_id', $vendor->id)->where('status', 'pending')->count();
        $openDisputes = JarDispute::where('vendor_id', $vendor->id)->where('status', 'open')->count();
        $openTrips = TripReconciliation::where('vendor_id', $vendor->id)->where('status', 'open')->count();

        return [
            Stat::make('Pending Orders', $pendingOrders)
                ->description('Awaiting fulfillment')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('warning'),
            Stat::make('Pending Payment Claims', $pendingClaims)
                ->description('Awaiting vendor approval')
                ->descriptionIcon('heroicon-m-credit-card')
                ->color('warning'),
            Stat::make('Open Jar Disputes', $openDisputes)
                ->description('Customer jar count disputes')
                ->descriptionIcon('heroicon-m-chat')
                ->color('warning'),
            Stat::make('Open Trip Reconciliations', $openTrips)
                ->description('Day-closing awaiting approval')
                ->descriptionIcon('heroicon-m-truck')
                ->color('warning'),
        ];
    }
}
