<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;

class AutoResumeSubscriptions extends Command
{
    protected $signature = 'subscriptions:auto-resume';

    protected $description = 'Auto-resume customers/subscriptions whose pause window has elapsed.';

    public function handle(): int
    {
        $count = Customer::where('is_paused', true)
            ->whereNotNull('pause_until')
            ->where('pause_until', '<=', now())
            ->update(['is_paused' => false, 'pause_until' => null]);

        $this->info("Auto-resumed {$count} customer(s).");

        return self::SUCCESS;
    }
}
