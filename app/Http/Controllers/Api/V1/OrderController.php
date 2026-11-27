<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\CustomerOrder;
use App\Services\CoinWalletService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * List the authenticated vendor's customer orders (Flutter delivery screen).
     */
    public function index(Request $request)
    {
        $orders = CustomerOrder::where('vendor_id', $request->user()->vendor_id)
            ->with('customer')
            ->latest('ordered_at')
            ->paginate(50);

        return response()->json($orders);
    }

    /**
     * Fulfill an order: deduct 2 coins and mark fulfilled.
     */
    public function fulfill(Request $request, CustomerOrder $order)
    {
        if ($order->vendor_id !== $request->user()->vendor_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Order is not pending.'], 422);
        }

        $wallet = app(CoinWalletService::class);

        try {
            $wallet->deduct($order->vendor, 'order_deduction');

            $order->update([
                'status' => 'fulfilled',
                'fulfilled_at' => now(),
            ]);

            return response()->json([
                'message' => 'Order fulfilled.',
                'order' => [
                    'id' => $order->id,
                    'status' => $order->status,
                    'fulfilled_at' => $order->fulfilled_at,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
