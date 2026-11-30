<?php

use App\Console\Commands\AutoResumeSubscriptions;
use App\Console\Commands\FlagAgeingJars;
use App\Console\Commands\GenerateMonthlyStatements;
use App\Console\Commands\GenerateScheduledDeliveries;
use App\Console\Commands\LowCoinAlert;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Scheduled jobs for BizPure.
 *
 * Register these with cron:
 *     * * * * * cd /Applications/MAMP/htdocs/BizPure && php artisan schedule:run >> /dev/null 2>&1
 */
Schedule::command(GenerateScheduledDeliveries::class)->dailyAt('22:00')
    ->description('Generate tomorrow\'s scheduled deliveries for every active vendor.');
Schedule::command(AutoResumeSubscriptions::class)->daily()
    ->description('Auto-resume customers whose pause window has elapsed.');
Schedule::command(FlagAgeingJars::class)->daily()
    ->description('Flag high-risk customers holding ageing jars.');
Schedule::command(LowCoinAlert::class)->daily()
    ->description('Alert vendors with low coin balance.');
Schedule::command(GenerateMonthlyStatements::class)->monthly()
    ->description('Generate monthly customer statements.');
