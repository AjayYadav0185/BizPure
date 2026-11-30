<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\DeliveryLog;
use App\Models\Vendor;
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
            $vendor = Vendor::find($vendorId);
            $rate = $vendor?->default_jar_price;
        }
        if ($rate === null) {
            throw ValidationException::withMessages([
                'jar_price' => 'No jar price defined for this customer or vendor.',
            ]);
        }

        $productId = $data['product_id'] ?? $customer->vendor->products()->active()->first()?->id;
        if (! $productId) {
            throw ValidationException::withMessages([
                'product_id' => 'No active product found for this vendor.',
            ]);
        }

        $fullJars = (int) $data['full_jars_delivered'];
        $emptyJars = (int) $data['empty_jars_returned'];
        $amountBilled = $rate * $fullJars;
        $amountCollected = (float) ($data['amount_collected_cash'] ?? 0);
        $deliveryDate = $data['delivery_date'] ?? Carbon::today()->toDateString();
        $status = $data['status'] ?? 'delivered';

        return DB::transaction(function () use ($customer, $vendorId, $productId, $data, $fullJars, $emptyJars, $amountBilled, $amountCollected, $deliveryDate, $status) {
            $deliveryLog = DeliveryLog::create([
                'vendor_id' => $vendorId,
                'customer_id' => $customer->id,
                'product_id' => $productId,
                'scheduled_delivery_id' => $data['scheduled_delivery_id'] ?? null,
                'logged_by_user_id' => $data['logged_by_user_id'] ?? null,
                'full_jars_delivered' => $fullJars,
                'empty_jars_returned' => $emptyJars,
                'amount_billed' => $amountBilled,
                'amount_collected_cash' => $amountCollected,
                'delivery_date' => $deliveryDate,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
            ]);

            $netDue = $amountBilled - $amountCollected;
            $customer->increment('current_due_amount', $netDue);

            CustomerLedger::create([
                'vendor_id' => $vendorId,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_BILL,
                'amount' => $amountBilled,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => 'delivery_log',
                'reference_id' => $deliveryLog->id,
            ]);
            if ($amountCollected > 0) {
                CustomerLedger::create([
                    'vendor_id' => $vendorId,
                    'customer_id' => $customer->id,
                    'type' => CustomerLedger::TYPE_CASH_COLLECTION,
                    'amount' => $amountCollected,
                    'balance_after' => $customer->fresh()->current_due_amount,
                    'reference_type' => 'delivery_log',
                    'reference_id' => $deliveryLog->id,
                ]);
            }

            app(JarService::class)->deliverFullJars($customer, $fullJars, [
                'reference_type' => 'delivery_log',
                'reference_id' => $deliveryLog->id,
                'user_id' => $data['logged_by_user_id'] ?? null,
            ]);
            if ($emptyJars > 0) {
                app(JarService::class)->collectEmptyJars($customer, $emptyJars, [
                    'reference_type' => 'delivery_log',
                    'reference_id' => $deliveryLog->id,
                    'user_id' => $data['logged_by_user_id'] ?? null,
                ]);
            }

            return $deliveryLog->fresh();
        });
    }

    public function update(DeliveryLog $log, array $data): DeliveryLog
    {
        return DB::transaction(function () use ($log, $data) {
            $customer = Customer::where('id', $log->customer_id)->lockForUpdate()->first();

            $oldNet = (float) $log->amount_billed - (float) $log->amount_collected_cash;
            $customer->decrement('current_due_amount', $oldNet);

            app(JarService::class)->collectEmptyJars($customer, (int) $log->full_jars_delivered, [
                'reference_type' => 'delivery_log_reversal',
                'reference_id' => $log->id,
                'user_id' => $data['logged_by_user_id'] ?? $log->logged_by_user_id,
            ]);
            if ((int) $log->empty_jars_returned > 0) {
                app(JarService::class)->deliverFullJars($customer, (int) $log->empty_jars_returned, [
                    'reference_type' => 'delivery_log_reversal',
                    'reference_id' => $log->id,
                    'user_id' => $data['logged_by_user_id'] ?? $log->logged_by_user_id,
                ]);
            }

            $rate = $customer->custom_jar_price ?? $log->vendor->default_jar_price;
            $fullJars = (int) ($data['full_jars_delivered'] ?? $log->full_jars_delivered);
            $emptyJars = (int) ($data['empty_jars_returned'] ?? $log->empty_jars_returned);
            $amountBilled = $rate * $fullJars;
            $amountCollected = (float) ($data['amount_collected_cash'] ?? $log->amount_collected_cash);
            $deliveryDate = $data['delivery_date'] ?? $log->delivery_date;
            $status = $data['status'] ?? $log->status;

            $log->update([
                'full_jars_delivered' => $fullJars,
                'empty_jars_returned' => $emptyJars,
                'amount_billed' => $amountBilled,
                'amount_collected_cash' => $amountCollected,
                'delivery_date' => $deliveryDate,
                'status' => $status,
                'notes' => $data['notes'] ?? $log->notes,
            ]);

            $netDue = $amountBilled - $amountCollected;
            $customer->increment('current_due_amount', $netDue);

            CustomerLedger::create([
                'vendor_id' => $log->vendor_id,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_BILL,
                'amount' => $amountBilled,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => 'delivery_log_edit',
                'reference_id' => $log->id,
            ]);
            if ($amountCollected > 0) {
                CustomerLedger::create([
                    'vendor_id' => $log->vendor_id,
                    'customer_id' => $customer->id,
                    'type' => CustomerLedger::TYPE_CASH_COLLECTION,
                    'amount' => $amountCollected,
                    'balance_after' => $customer->fresh()->current_due_amount,
                    'reference_type' => 'delivery_log_edit',
                    'reference_id' => $log->id,
                ]);
            }

            app(JarService::class)->deliverFullJars($customer, $fullJars, [
                'reference_type' => 'delivery_log_edit',
                'reference_id' => $log->id,
                'user_id' => $data['logged_by_user_id'] ?? $log->logged_by_user_id,
            ]);
            if ($emptyJars > 0) {
                app(JarService::class)->collectEmptyJars($customer, $emptyJars, [
                    'reference_type' => 'delivery_log_edit',
                    'reference_id' => $log->id,
                    'user_id' => $data['logged_by_user_id'] ?? $log->logged_by_user_id,
                ]);
            }

            return $log->fresh();
        });
    }

    public function delete(DeliveryLog $log): bool
    {
        return DB::transaction(function () use ($log) {
            $customer = Customer::where('id', $log->customer_id)->lockForUpdate()->first();

            $oldNet = (float) $log->amount_billed - (float) $log->amount_collected_cash;
            $customer->decrement('current_due_amount', $oldNet);

            app(JarService::class)->collectEmptyJars($customer, (int) $log->full_jars_delivered, [
                'reference_type' => 'delivery_log_deletion',
                'reference_id' => $log->id,
                'user_id' => $log->logged_by_user_id,
            ]);
            if ((int) $log->empty_jars_returned > 0) {
                app(JarService::class)->deliverFullJars($customer, (int) $log->empty_jars_returned, [
                    'reference_type' => 'delivery_log_deletion',
                    'reference_id' => $log->id,
                    'user_id' => $log->logged_by_user_id,
                ]);
            }

            return $log->delete();
        });
    }
}
