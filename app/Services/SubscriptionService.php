<?php

namespace App\Services;

use App\Models\ScheduledDelivery;
use App\Models\Subscription;
use App\Models\SubscriptionSkip;
use App\Models\Vendor;
use App\Models\VendorHoliday;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    /**
     * Generate scheduled deliveries for a single vendor for a given date,
     * honouring skips, pauses, holidays and vendor off-days.
     * Returns the created ScheduledDelivery instances.
     */
    public function generateForDate(Vendor $vendor, Carbon $date): array
    {
        $created = [];

        DB::transaction(function () use ($vendor, $date, &$created) {
            $dateStr = $date->toDateString();

            // No deliveries on vendor holidays/off-days.
            if (VendorHoliday::where('vendor_id', $vendor->id)->where('date', $dateStr)->exists()) {
                return;
            }

            $subscriptions = Subscription::where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->where('start_date', '<=', $dateStr)
                ->where(function ($q) use ($dateStr) {
                    $q->whereNull('end_date')->orWhere('end_date', '>=', $dateStr);
                })
                ->with('customer')
                ->get();

            foreach ($subscriptions as $subscription) {
                // Pause window / vacation mode.
                if ($subscription->pause_from && $subscription->pause_until
                    && $date->between($subscription->pause_from, $subscription->pause_until)) {
                    continue;
                }
                // Customer paused.
                if ($subscription->customer->is_paused) {
                    continue;
                }
                // Skip date.
                if (SubscriptionSkip::where('subscription_id', $subscription->id)
                    ->where('skip_date', $dateStr)->exists()) {
                    continue;
                }
                // Frequency check.
                if (! $this->shouldDeliverOn($subscription, $date)) {
                    continue;
                }
                // Already generated for this date.
                if (ScheduledDelivery::where('vendor_id', $vendor->id)
                    ->where('subscription_id', $subscription->id)
                    ->where('scheduled_date', $dateStr)->exists()) {
                    continue;
                }

                $created[] = ScheduledDelivery::create([
                    'vendor_id' => $vendor->id,
                    'subscription_id' => $subscription->id,
                    'customer_id' => $subscription->customer_id,
                    'product_id' => $subscription->product_id,
                    'quantity' => $subscription->quantity_per_delivery,
                    'scheduled_date' => $dateStr,
                    'preferred_slot' => $subscription->preferred_slot,
                    'status' => 'pending',
                ]);
            }
        });

        return $created;
    }

    /**
     * Generate scheduled deliveries for tomorrow for every active vendor.
     * Intended to run nightly via the scheduler.
     */
    public function generateForTomorrow(): int
    {
        $count = 0;
        foreach (Vendor::active()->get() as $vendor) {
            $count += count($this->generateForDate($vendor, Carbon::tomorrow()));
        }
        return $count;
    }

    /**
     * Decide whether a subscription should deliver on the given date.
     */
    protected function shouldDeliverOn(Subscription $subscription, Carbon $date): bool
    {
        $freq = $subscription->frequency_type;

        if ($freq === 'daily') {
            return true;
        }

        if ($freq === 'alternate_days') {
            $interval = (int) ($subscription->interval_days ?? 2);
            return $this->daysSinceStart($subscription, $date) % $interval === 0;
        }

        if ($freq === 'every_n_days') {
            $interval = (int) ($subscription->interval_days ?? 1);
            return $interval > 0 && $this->daysSinceStart($subscription, $date) % $interval === 0;
        }

        if ($freq === 'specific_weekdays' || $freq === 'weekly') {
            $weekdays = (array) $subscription->weekdays;
            return $weekdays && in_array((int) $date->format('N'), $weekdays, true);
        }

        if ($freq === 'monthly_dates') {
            $dates = (array) $subscription->monthly_dates;
            return $dates && in_array((int) $date->format('j'), $dates, true);
        }

        return false;
    }

    protected function daysSinceStart(Subscription $subscription, Carbon $date): int
    {
        return (int) $subscription->start_date->diffInDays($date);
    }

    public function pause(Subscription $subscription, ?Carbon $from = null, ?Carbon $until = null): void
    {
        $subscription->update([
            'status' => 'paused',
            'pause_from' => $from?->toDateString(),
            'pause_until' => $until?->toDateString(),
        ]);
    }

    public function resume(Subscription $subscription): void
    {
        $subscription->update([
            'status' => 'active',
            'pause_from' => null,
            'pause_until' => null,
        ]);
    }

    public function cancel(Subscription $subscription): void
    {
        $subscription->update(['status' => 'cancelled']);
    }
}