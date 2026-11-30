<?php
namespace App\Services;
use App\Models\Customer;
use App\Models\Vendor;
use App\Models\JarLedger;
use App\Models\CustomerLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JarService
{
    public function getBalance(Customer $customer): int
    {
        return (int) $customer->fresh->pending_empty_jars;
    }

    public function reconcile(Vendor $vendor): array
    {
        $breakdown = [];
        $owned = 0;
        foreach (JarInventory::allLocations() as $location) {
            $qty = (int) JarInventory::where('vendor_id', $vendor->id)->where('location', $location)->value('quantity') ?? 0;
            $breakdown[$location] = $qty;
            $owned += $qty;
        }
        $withCustomers = (int) Customer::where('vendor_id', $vendor->id)->sum('pending_empty_jars');
        return [
            'owned' => $owned,
            'with_customers_ledger' => $withCustomers,
            'breakdown' => $breakdown,
            'reconciled' => $owned === array_sum($breakdown),
            'mismatch_warning' => $owned !== $withCustomers,
        ];
    }

    public function createDispute(Customer $customer, int $claimedCount): JarLedger
    {
        return DB::transaction(function () use ($customer, $claimedCount) {
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $dispute = JarDispute::create([
                "vendor_id" => $customer->vendor_id,
                "customer_id" => $customer->id,
                "customer_claimed_count" => $claimedCount,
                "system_count" => $customer->pending_empty_jars,
                "status" => "open",
            ]);
            return JarLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => 'dispute_created',
                "quantity" => 0,
                "balance_after" => $customer->pending_empty_jars,
                "reference_type" => "jar_dispute",
                "reference_id" => $dispute->id,
            ]);
        });
    }

    public function resolveDispute(Customer $customer, int $actualCount, string $resolutionNotes): bool
    {
        return DB::transaction(function () use ($customer, $actualCount, $resolutionNotes) {
            $dispute = JarDispute::where('customer_id', $customer->id)->where('status', 'open')->latest('created_at')->first();
            if (! $dispute) {
                return false;
            }
            $difference = $actualCount - $dispute->customer_claimed_count;
            $dispute->update(["status" => "resolved", "resolution_notes" => $resolutionNotes, "resolved_at" => now()]);
            $newBalance = max(0, $customer->pending_empty_jars + $difference);
            $customer->update(["pending_empty_jars" => $newBalance]);
            return JarLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => 'dispute_resolved',
                "quantity" => $difference,
                "balance_after" => $newBalance,
                "reference_type" => "jar_dispute",
                "reference_id" => $dispute->id,
            ]);
            return true;
        });
    }

    public function adjustCustomerJarBalance(
        Customer $customer,
        int $quantity,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null
    ): JarLedger {
        return DB::transaction(function () use ($customer, $quantity, $type, $referenceType, $referenceId, $userId) {
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $newBalance = max(0, (int) $customer->pending_empty_jars + $quantity);
            $customer->update(['pending_empty_jars' => $newBalance]);
            return JarLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'user_id' => $userId,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $newBalance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);
        });
    }

    public function deliverFullJars(Customer $customer, int $quantity, array $context = []): JarLedger
    {
        return $this->adjustCustomerJarBalance(
            $customer, +$quantity, self::TYPE_DELIVERED_FULL,
            $context['reference_type'] ?? null, $context['reference_id'] ?? null, $context['user_id'] ?? null
        );
    }

    public function collectEmptyJars(Customer $customer, int $quantity, array $context = []): JarLedger
    {
        return $this->adjustCustomerJarBalance(
            $customer, -$quantity, self::TYPE_RETURNED_EMPTY,
            $context['reference_type'] ?? null, $context['reference_id'] ?? null, $context['user_id'] ?? null
        );
    }

    public function moveJarInventory(Vendor $vendor, string $location, int $quantity, ?int $userId = null): void
    {
        DB::transaction(function () use ($vendor, $location, $quantity, $userId) {
            $row = JarInventory::where('vendor_id', $vendor->id)->where('location', $location)->lockForUpdate()->first();
            if (! $row) {
                JarInventory::create(['vendor_id' => $vendor->id, 'location' => $location, 'quantity' => max(0, $quantity)]);
            } else {
                $row->update(['quantity' => max(0, (int) $row->quantity + $quantity)]);
            }
        });
    }

    public function markJarsLost(Customer $customer, int $quantity, bool $chargeToDeposit): bool
    {
        return DB::transaction(function () use ($customer, $quantity, $chargeToDeposit) {
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $jarCost = (float) ($customer->vendor->deposit_per_jar ?? 0);
            $customer->increment('current_due_amount', $jarCost * $quantity);
            $this->adjustCustomerJarBalance($customer, -$quantity, self::TYPE_LOST_WRITTEN_OFF, 'jar_loss_settlement', null, null);
            CustomerLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_LOST_JAR_CHARGE,
                'amount' => $jarCost * $quantity,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => 'jar_loss_settlement',
                'reference_id' => null,
            ]);
            return true;
        });
    }

    public function recordAudit(Customer $customer, int $actualCount, string $reason, ?int $userId = null): array
    {
        return DB::transaction(function () use ($customer, $actualCount, $reason, $userId) {
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
            $systemCount = (int) $customer->pending_empty_jars;
            $difference = $actualCount - $systemCount;
            $newBalance = max(0, $actualCount);
            $customer->update(['pending_empty_jars' => $newBalance]);
            $ledger = JarLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'user_id' => $userId,
                'type' => self::TYPE_AUDIT_ADJUSTMENT,
                'quantity' => $difference,
                'balance_after' => $newBalance,
                'reference_type' => 'jar_audit',
                'reference_id' => null,
            ]);
            CustomerLedger::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'type' => CustomerLedger::TYPE_ADJUSTMENT,
                'amount' => 0,
                'balance_after' => $customer->fresh()->current_due_amount,
                'reference_type' => 'jar_audit',
                'reference_id' => $ledger->id,
            ]);
            return ['system_count' => $systemCount, 'actual_count' => $actualCount, 'difference' => $difference, 'new_balance' => $newBalance, 'ledger' => $ledger, 'reason' => $reason];
        });
    }

    public function ageingCustomers(Vendor $vendor): array
    {
        return Customer::where('vendor_id', $vendor->id)->where('pending_empty_jars', '>', 0)
            ->orderByDesc('pending_empty_jars')->orderByDesc('current_due_amount')->get();
    }
}