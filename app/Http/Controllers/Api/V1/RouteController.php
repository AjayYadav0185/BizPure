<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Area;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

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
}
