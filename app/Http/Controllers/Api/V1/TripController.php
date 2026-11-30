<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\TripReconciliation;
use App\Services\TripReconciliationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TripController extends Controller
{
    /**
     * Morning "Load Out": record the full jars the delivery boy takes on his vehicle.
     */
    public function loadOut(Request $request, TripReconciliationService $service)
    {
        $validated = $request->validate([
            'full_jars' => 'required|integer|min:0',
        ]);

        try {
            $trip = $service->loadOut($request->user(), (int) $validated['full_jars']);
            return response()->json(['message' => 'Load out recorded.', 'trip' => $trip], 201);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Evening "Load In": record empty jars back, unsold full jars and cash in hand.
     */
    public function loadIn(Request $request, TripReconciliationService $service)
    {
        $validated = $request->validate([
            'empty_jars' => 'required|integer|min:0',
            'unsold_full_jars' => 'required|integer|min:0',
            'cash_in_hand' => 'required|numeric|min:0',
        ]);

        try {
            $trip = $service->loadIn(
                $request->user(),
                (int) $validated['empty_jars'],
                (int) $validated['unsold_full_jars'],
                (float) $validated['cash_in_hand']
            );
            return response()->json(['message' => 'Load in recorded.', 'trip' => $trip]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Today's trip reconciliation for the authenticated delivery boy.
     */
    public function today(Request $request)
    {
        $trip = TripReconciliation::where('vendor_id', $request->user()->vendor_id)
            ->where('user_id', $request->user()->id)
            ->whereDate('date', Carbon::today())
            ->first();

        return response()->json($trip);
    }

    /**
     * Close the day: compute jar/cash shortage against today's delivery logs.
     */
    public function closeDay(Request $request, TripReconciliationService $service)
    {
        try {
            $result = $service->closeDay($request->user());
            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
