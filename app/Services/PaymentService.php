<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\PaymentClaim;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Bill a customer: increase due and write a customer_ledger row.
     */
    public function bill(Customer $customer, float $amount, string $referenceType, ?int $referenceId = null): CustomerLedger
    {
        return DB::transaction(function () use ($customer, $amount, $referenceType, $referenceId) {
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $customer->increment('current_due_amount', $amount);

            return CustomerLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_BILL,
                'amount' => $amount,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);
        });
    }

    /**
     * Record cash collection: reduce due and write a customer_ledger row.
     */
    public function collectCash(Customer $customer, float $amount, string $referenceType, ?int $referenceId = null): CustomerLedger
    {
        return DB::transaction(function () use ($customer, $amount, $referenceType, $referenceId) {
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $customer->decrement('current_due_amount', $amount);

            return CustomerLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_CASH_COLLECTION,
                'amount' => $amount,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);
        });
    }

    /**
     * Approve a UPI payment claim: reduce the customer's due by the claim amount,
     * write a ledger row, mark the claim approved. Deducts coins via CoinWalletService.
     */
    public function approveClaim(PaymentClaim $claim, int $coinsToDeduct = 2): void
    {
        DB::transaction(function () use ($claim, $coinsToDeduct) {
            $claim->load(['customer', 'vendor']);

            $vendor = $claim->vendor;
            $customer = $claim->customer;
            $amount = (float) $claim->amount;

            // Deduct coins for approving the claim.
            app(CoinWalletService::class)->deduct($vendor, 'payment_deduction');

            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $customer->decrement('current_due_amount', $amount);

            CustomerLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_UPI_APPROVAL,
                'amount' => $amount,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => 'payment_claim',
                'reference_id' => $claim->id,
            ]);

            $claim->update([
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);
        });
    }

    /**
     * Reject a payment claim: no financial effect, no coin deduction.
     */
    public function rejectClaim(PaymentClaim $claim, ?string $reason = null): void
    {
        $claim->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Manual ledger adjustment to a customer's due.
     */
    public function adjust(Customer $customer, float $amount, string $reason, ?int $referenceId = null): CustomerLedger
    {
        return DB::transaction(function () use ($customer, $amount, $reason, $referenceId) {
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $customer->increment('current_due_amount', $amount);

            return CustomerLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_ADJUSTMENT,
                'amount' => $amount,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => 'adjustment',
                'reference_id' => $referenceId,
            ]);
        });
    }

    public function summary(Customer $customer): array
    {
        return [
            'current_due' => (float) $customer->current_due_amount,
            'pending_empty_jars' => (int) $customer->pending_empty_jars,
            'deposit_held' => 0,
        ];
    }
}