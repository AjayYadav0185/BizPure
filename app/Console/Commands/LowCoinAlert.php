<?php

namespace App\Console\Commands;

use App\Models\Vendor;
use Illuminate\Console\Command;

class LowCoinAlert extends Command
{
    protected $signature = 'coins:low-alert';

    protected $description = 'Alert vendors whose coin balance has dropped below 10.';

    public function handle(): int
    {
        $vendors = Vendor::where('coin_balance', '<', 10)->where('is_active', true)->get();

        foreach ($vendors as $vendor) {
            $this->line("Low coin alert: {$vendor->name} has {$vendor->coin_balance} coin(s).");
        }

        $this->info("Alerted {$vendors->count()} vendor(s) with low coin balance.");

        return self::SUCCESS;
    }
}
