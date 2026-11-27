<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\DeliveryLogService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    /**
     * Single-tap delivery logging from the Flutter delivery app.
     */
    public function store(Request $request, DeliveryLogService $deliveryLogService)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'full_jars_delivered' => 'required|integer|min:0',
            'empty_jars_returned' => 'required|integer|min:0',
            'amount_collected_cash' => 'nullable|numeric|min:0',
            'delivery_date' => 'nullable|date',
        ]);

        try {
            $log = $deliveryLogService->record(array_merge($validated, [
                'logged_by_user_id' => $request->user()->id,
            ]));

            return response()->json([
                'message' => 'Delivery recorded.',
                'delivery' => [
                    'id' => $log->id,
                    'customer_id' => $log->customer_id,
                    'full_jars_delivered' => $log->full_jars_delivered,
                    'empty_jars_returned' => $log->empty_jars_returned,
                    'amount_billed' => $log->amount_billed,
                    'amount_collected_cash' => $log->amount_collected_cash,
                    'delivery_date' => $log->delivery_date,
                ],
            ], 201);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
