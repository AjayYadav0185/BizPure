<?php

namespace App\Console\Commands;

use App\Models\Vendor;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class GenerateScheduledDeliveries extends Command
{
    protected $signature = 'generate:scheduled-deliveries {date?}';

    protected $description = "Generate tomorrow's scheduled deliveries for every active vendor.";

    public function handle(): int
    {
        $service = app(SubscriptionService::class);
        $date = $this->argument('date') ? \Carbon\Carbon::parse($this->argument('date')) : null;

        $count = 0;
        foreach (Vendor::active()->get() as $vendor) {
            $target = $date ?? \Carbon\Carbon::tomorrow();
            $count += count($service->generateForDate($vendor, $target));
        }

        $this->info("Generated {$count} scheduled delivery(ies).");

        return self::SUCCESS;
    }
}

