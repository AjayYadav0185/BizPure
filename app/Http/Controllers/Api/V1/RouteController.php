<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Area;
use App\Models\ScheduledDelivery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RouteController extends Controller
{
    /**
     * Customers grouped/filtered by area for the Flutter delivery screen.
     * Strictly scoped to the authenticated user's vendor.
     */
    public function index(Request $request)
    {
        $vendorId = $request->user()->vendor_id;

        $areas = Area::where('vendor_id', $vendorId)
            ->where('is_active', true)
            ->with(['customers' => function ($q) {
                $q->where('is_paused', false)
                    ->where(function ($q) {
                        $q->whereNull('pause_until')
                            ->orWhere('pause_until', '<=', now());
                    });
            }])
            ->get()
            ->map(function ($area) {
                return [
                    'id' => $area->id,
                    'name' => $area->name,
                    'customers' => $area->customers->map(function ($c) {
                        return [
                            'id' => $c->id,
                            'name' => $c->name,
                            'phone' => $c->phone,
                            'address_room' => $c->address_room,
                            'due_amount' => $c->current_due_amount,
                            'pending_empty_jars' => $c->pending_empty_jars,
                        ];
                    }),
                ];
            });

        return response()->json($areas);
    }

    /**
     * Run sheet for a given date (default tomorrow), grouped by area and slot,
     * with total jars to load per vehicle/delivery boy.
     */
    public function runSheet(Request $request)
    {
        $vendorId = $request->user()->vendor_id;
        $date = Carbon::parse($request->query('date', Carbon::tomorrow()))->startOfDay();

        $scheduled = ScheduledDelivery::where('vendor_id', $vendorId)
            ->whereDate('scheduled_date', $date)
            ->where('status', 'pending')
            ->with(['customer', 'product'])
            ->get()
            ->groupBy(fn ($s) => $s->customer->area_id)
            ->map(function ($areaDeliveries) use ($vendorId, $date) {
                $area = $areaDeliveries->first()->customer->area;
                $bySlot = $areaDeliveries->groupBy('preferred_slot');

                return [
                    'area_id' => $area->id,
                    'area' => $area->name,
                    'slots' => $bySlot->map(function ($slotDeliveries, $slot) {
                        $totalJars = $slotDeliveries->sum('quantity');
                        return [
                            'slot' => $slot,
                            'total_jars' => $totalJars,
                            'customers' => $slotDeliveries->map(function ($s) {
                                return [
                                    'id' => $s->id,
                                    'customer_id' => $s->customer_id,
                                    'customer_name' => $s->customer->name,
                                    'product' => $s->product->name,
                                    'quantity' => $s->quantity,
                                    'scheduled_date' => $s->scheduled_date,
                                ];
                            }),
                        ];
                    })->values(),
                ];
            })->values();

        return response()->json([
            'date' => $date->toDateString(),
            'run_sheet' => $scheduled,
        ]);
    }
}
