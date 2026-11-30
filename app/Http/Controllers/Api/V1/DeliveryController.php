<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\DeliveryLog;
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
            'product_id' => 'nullable|exists:products,id',
            'scheduled_delivery_id' => 'nullable|exists:scheduled_deliveries,id',
            'full_jars_delivered' => 'required|integer|min:0',
            'empty_jars_returned' => 'required|integer|min:0',
            'amount_collected_cash' => 'nullable|numeric|min:0',
            'delivery_date' => 'nullable|date',
            'status' => 'nullable|in:delivered,not_available,refused,skipped',
            'notes' => 'nullable|string',
        ]);

        try {
            $log = $deliveryLogService->record(array_merge($validated, [
                'logged_by_user_id' => $request->user()->id,
            ]));

            // Mark the scheduled delivery as delivered if linked.
            if ($validated['scheduled_delivery_id'] ?? null) {
                \App\Models\ScheduledDelivery::where('id', $validated['scheduled_delivery_id'])
                    ->update(['status' => 'delivered', 'delivered_at' => now()]);
            }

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

    /**
     * Edit a delivery: the old effect is reversed before the new one is applied.
     */
    public function update(Request $request, DeliveryLog $delivery, DeliveryLogService $deliveryLogService)
    {
        if ($delivery->vendor_id !== $request->user()->vendor_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'customer_id' => 'sometimes|exists:customers,id',
            'product_id' => 'nullable|exists:products,id',
            'full_jars_delivered' => 'sometimes|integer|min:0',
            'empty_jars_returned' => 'sometimes|integer|min:0',
            'amount_collected_cash' => 'nullable|numeric|min:0',
            'delivery_date' => 'nullable|date',
            'status' => 'nullable|in:delivered,not_available,refused,skipped',
            'notes' => 'nullable|string',
        ]);

        try {
            $log = $deliveryLogService->update($delivery, $validated);
            return response()->json([
                'message' => 'Delivery updated.',
                'delivery' => [
                    'id' => $log->id,
                    'full_jars_delivered' => $log->full_jars_delivered,
                    'empty_jars_returned' => $log->empty_jars_returned,
                    'amount_billed' => $log->amount_billed,
                    'amount_collected_cash' => $log->amount_collected_cash,
                    'delivery_date' => $log->delivery_date,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Delete a delivery: its effect is reversed before the record is removed.
     */
    public function destroy(Request $request, DeliveryLog $delivery, DeliveryLogService $deliveryLogService)
    {
        if ($delivery->vendor_id !== $request->user()->vendor_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        try {
            $deliveryLogService->delete($delivery);
            return response()->json(['message' => 'Delivery deleted and its effect reversed.']);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
