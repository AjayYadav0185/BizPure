<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Vendor;
use App\Services\JarService;
use Illuminate\Console\Command;

class FlagAgeingJars extends Command
{
    protected $signature = 'jars:flag-ageing';

    protected $description = 'Flag customers holding jars longer than the configured ageing days (high risk).';

    public function handle(): int
    {
        $service = app(JarService::class);
        $flagged = 0;

        foreach (Vendor::active()->get() as $vendor) {
            $customers = $service->ageingCustomers($vendor);
            $flagged += $customers->count();
            $this->line("Vendor {$vendor->name}: {$customers->count()} high-risk customer(s).");
        }

        $this->info("Flagged {$flagged} high-risk customer(s) in total.");

        return self::SUCCESS;
    }
}
