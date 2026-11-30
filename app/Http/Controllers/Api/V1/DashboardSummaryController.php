<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\DeliveryLog;
use App\Models\ScheduledDelivery;
use App\Models\Vendor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardSummaryController extends Controller
{
    /**
     * Vendor dashboard summary for the Flutter/delivery-boy app.
     */
    public function summary(Request $request)
    {
        $vendorId = $request->user()->vendor_id;
        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();

        $todayFull = (int) DeliveryLog::where('vendor_id', $vendorId)
            ->whereDate('delivery_date', $today)->sum('full_jars_delivered');
        $todayEmpty = (int) DeliveryLog::where('vendor_id', $vendorId)
            ->whereDate('delivery_date', $today)->sum('empty_jars_returned');
        $todayCash = (float) DeliveryLog::where('vendor_id', $vendorId)
            ->whereDate('delivery_date', $today)->sum('amount_collected_cash');
        $tomorrowJars = (int) ScheduledDelivery::where('vendor_id', $vendorId)
            ->whereDate('scheduled_date', $tomorrow)
            ->where('status', 'pending')->sum('quantity');
        $totalDue = (float) Customer::where('vendor_id', $vendorId)->sum('current_due_amount');
        $pendingJars = (int) Customer::where('vendor_id', $vendorId)->sum('pending_empty_jars');
        $pendingOrders = (int) CustomerOrder::where('vendor_id', $vendorId)->where('status', 'pending')->count();
        $vendor = Vendor::find($vendorId);

        return response()->json([
            'today' => [
                'full_jars_delivered' => $todayFull,
                'empty_jars_collected' => $todayEmpty,
                'cash_collected' => $todayCash,
            ],
            'tomorrow_scheduled_jars' => $tomorrowJars,
            'total_due' => number_format($totalDue, 2),
            'pending_empty_jars' => $pendingJars,
            'pending_orders' => $pendingOrders,
            'coin_balance' => (int) optional($vendor)->coin_balance,
        ]);
    }
}
