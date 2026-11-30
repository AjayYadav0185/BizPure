<?php

namespace App\Services;

use App\Models\DeliveryLog;
use App\Models\TripReconciliation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TripReconciliationService
{
    /**
     * Morning "Load Out": record the full jars a delivery boy takes on his vehicle.
     */
    public function loadOut(User $user, int $fullJars): TripReconciliation
    {
        return DB::transaction(function () use ($user, $fullJars) {
            $vendorId = $user->vendor_id;
            $date = Carbon::today()->toDateString();

            $existing = TripReconciliation::where('vendor_id', $vendorId)
                ->where('user_id', $user->id)
                ->where('date', $date)
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'date' => 'A trip reconciliation already exists for today.',
                ]);
            }

            return TripReconciliation::create([
                'vendor_id' => $vendorId,
                'user_id' => $user->id,
                'date' => $date,
                'load_out_full_jars' => $fullJars,
                'load_in_empty_jars' => 0,
                'load_in_unsold_full_jars' => 0,
                'cash_in_hand' => 0,
                'status' => 'open',
                'shortage_jars' => 0,
                'shortage_cash' => 0,
            ]);
        });
    }

    /**
     * Evening "Load In": record empty jars back, unsold full jars and cash in hand.
     */
    public function loadIn(User $user, int $emptyJars, int $unsoldFullJars, float $cashInHand): TripReconciliation
    {
        return DB::transaction(function () use ($user, $emptyJars, $unsoldFullJars, $cashInHand) {
            $vendorId = $user->vendor_id;
            $date = Carbon::today()->toDateString();

            $reconciliation = TripReconciliation::where('vendor_id', $vendorId)
                ->where('user_id', $user->id)
                ->where('date', $date)
                ->where('status', 'open')
                ->firstOrFail();

            $reconciliation->update([
                'load_in_empty_jars' => $emptyJars,
                'load_in_unsold_full_jars' => $unsoldFullJars,
                'cash_in_hand' => $cashInHand,
            ]);

            return $reconciliation->fresh();
        });
    }

    /**
     * Close the day: compare load-out/load-in against today's delivery logs and
     * compute any jar/cash shortage for the delivery boy.
     */
    public function closeDay(User $user): array
    {
        $vendorId = $user->vendor_id;
        $date = Carbon::today()->toDateString();

        $reconciliation = TripReconciliation::where('vendor_id', $vendorId)
            ->where('user_id', $user->id)
            ->where('date', $date)
            ->where('status', 'open')
            ->firstOrFail();

        $deliveredFull = (int) DeliveryLog::where('vendor_id', $vendorId)
            ->where('logged_by_user_id', $user->id)
            ->whereDate('delivery_date', $date)
            ->where('status', 'delivered')
            ->sum('full_jars_delivered');

        $collectedCash = (float) DeliveryLog::where('vendor_id', $vendorId)
            ->where('logged_by_user_id', $user->id)
            ->whereDate('delivery_date', $date)
            ->where('status', 'delivered')
            ->sum('amount_collected_cash');

        $loadOut = (int) $reconciliation->load_out_full_jars;
        $loadInEmpty = (int) $reconciliation->load_in_empty_jars;
        $loadInUnsold = (int) $reconciliation->load_in_unsold_full_jars;
        $cashInHand = (float) $reconciliation->cash_in_hand;

        // Jars accounted for = empties returned + unsold full jars + full jars delivered.
        $jarsAccounted = $loadInEmpty + $loadInUnsold + $deliveredFull;
        $shortageJars = max(0, $loadOut - $jarsAccounted);
        $shortageCash = max(0, $collectedCash - $cashInHand);

        $reconciliation->update([
            'shortage_jars' => $shortageJars,
            'shortage_cash' => $shortageCash,
            'status' => 'closed',
        ]);

        return [
            'reconciliation' => $reconciliation->fresh(),
            'load_out_full_jars' => $loadOut,
            'delivered_full_jars' => $deliveredFull,
            'load_in_empty_jars' => $loadInEmpty,
            'load_in_unsold_full_jars' => $loadInUnsold,
            'jars_accounted' => $jarsAccounted,
            'shortage_jars' => $shortageJars,
            'collected_cash' => $collectedCash,
            'cash_in_hand' => $cashInHand,
            'shortage_cash' => $shortageCash,
        ];
    }

    /**
     * Owner approves a day-closing reconciliation.
     */
    public function approve(TripReconciliation $reconciliation, User $approver): bool
    {
        if ($reconciliation->status !== 'closed') {
            return false;
        }

        $reconciliation->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        return true;
    }
}