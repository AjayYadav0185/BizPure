<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Vendor;
use Illuminate\Console\Command;

class GenerateMonthlyStatements extends Command
{
    protected $signature = 'statements:generate {month?}';

    protected $description = 'Generate monthly statements (delivery, jar and payment summary) for every customer.';

    public function handle(): int
    {
        $month = $this->argument('month') ?? now()->subMonth()->format('Y-m');
        $count = 0;

        foreach (Vendor::active()->get() as $vendor) {
            $customers = Customer::where('vendor_id', $vendor->id)->get();
            foreach ($customers as $customer) {
                $count++;
                $this->line("Statement {$month}: {$customer->name} - Due ₹".number_format($customer->current_due_amount, 2).
                    ", Jars {$customer->pending_empty_jars}.");
            }
        }

        $this->info("Generated statements for {$count} customer(s) for {$month}.");

        return self::SUCCESS;
    }
}
