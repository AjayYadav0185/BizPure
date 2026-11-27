<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DeliveryLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a delivery in an atomic database transaction and updates the
 * customer's current_due_amount and pending_empty_jars.
 */
class DeliveryLogService
{
    /**
     * @param array{
     *   customer_id: int,
     *   logged_by_user_id?: int|null,
     *   full_jars_delivered: int,
     *   empty_jars_returned: int,
     *   amount_collected_cash?: float|string,
     *   delivery_date?: string,
     *   notes?: string
     * } $data
     * @return DeliveryLog
     * @throws ValidationException
     */
    public function record(array $data): DeliveryLog
    {
        $customer = Customer::findOrFail($data['customer_id']);
        $vendorId = $customer->vendor_id;

        $rate = $customer->custom_jar_price ?? null;
        if ($rate === null) {
            $vendor = \App\Models\Vendor::find($vendorId);
            $rate = $vendor?->default_jar_price;
        }
        if ($rate === null) {
            throw ValidationException::withMessages([
                'jar_price' => 'No jar price defined for this customer or vendor.',
            ]);
        }

        $fullJars = (int) $data['full_jars_delivered'];
        $emptyJars = (int) $data['empty_jars_returned'];
        $amountBilled = $rate * $fullJars;
        $amountCollected = $data['amount_collected_cash'] ?? 0;
        $deliveryDate = $data['delivery_date'] ?? Carbon::today()->toDateString();

        return DB::transaction(function () use ($customer, $vendorId, $data, $fullJars, $emptyJars, $amountBilled, $amountCollected, $deliveryDate, $rate) {
            $deliveryLog = DeliveryLog::create([
                'vendor_id' => $vendorId,
                'customer_id' => $customer->id,
                'logged_by_user_id' => $data['logged_by_user_id'] ?? null,
                'full_jars_delivered' => $fullJars,
                'empty_jars_returned' => $emptyJars,
                'amount_billed' => $amountBilled,
                'amount_collected_cash' => $amountCollected,
                'delivery_date' => $deliveryDate,
                'notes' => $data['notes'] ?? null,
            ]);

            // Auto-update customer balances inside the same transaction.
            $customer->increment('current_due_amount', $amountBilled - $amountCollected);
            $customer->increment('pending_empty_jars', $emptyJars);

            return $deliveryLog->fresh();
        });
    }
}
