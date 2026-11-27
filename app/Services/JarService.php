<?php
namespace App\Services;
use App\Models\Customer;
use App\Models\Vendor;
use App\Models\JarLedger;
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
        $owned = 0;
        $breakdown = [];
        foreach ([$godown, $with_customers, $on_vehicles, $damaged, $lost_written_off] as $location) {
            $q = JarInventory::where($vendor->id, $location)->value($quantity) ?? 0;
            $owned += $q;
            $breakdown[$location] = $q;
        }
        return ["owned" => $owned, "breakdown" => $breakdown];
    }

    public function createDispute(Customer $customer, int $claimedCount): JarLedger
    {
        return DB::transaction(function () use ($customer, $claimedCount) {
            $customer->load($vendor);
            $dispute = \App\Models\JarDispute::create([
                "vendor_id" => $customer->vendor_id,
                "customer_id" => $customer->id,
                "customer_claimed_count" => $claimedCount,
                "system_count" => $customer->pending_empty_jars,
                "status" => "open",
            ]);
            return \App\Models\JarLedger::create([
                "vendor_id" => $customer->vendor_id,
                "customer_id" => $customer->id,
                "type" => "dispute_created",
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
            $dispute = \App\Models\JarDispute::where($customer->id, "open")->latest("created_at")->first();
            if (\t\tdispute) return false;
            $difference = $actualCount - $dispute->customer_claimed_count;
            $dispute->update(["status" => "resolved", "resolution_notes" => $resolutionNotes, "resolved_at" => now()]);
            $newBalance = max(0, $customer->pending_empty_jars + $difference);
            $customer->update(["pending_empty_jars" => $newBalance]);
            \App\Models\JarLedger::create([
                "vendor_id" => $customer->vendor_id,
                "customer_id" => $customer->id,
                "type" => "dispute_resolved",
                "quantity" => $difference,
                "balance_after" => $newBalance,
                "reference_type" => "jar_dispute",
                "reference_id" => $dispute->id,
            ]);
            return true;
        });
    }
}