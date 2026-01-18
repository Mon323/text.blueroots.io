<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Artisan;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
//        $schedule->command('check:expiry')->everySixHours();

        $schedule->call(function(){
            Artisan::call('check:expiry');
        })->everySixHours();

        $schedule->call(function(){
            Artisan::call('check:schedule');
        })->everyMinute();

        // Recover stuck Excel imports every 2 minutes
        $schedule->command('nexus:recover-imports')->everyTwoMinutes();

        // Update campaign statuses every 20 minutes
        $schedule->command('campaigns:update-status')->cron('*/20 * * * *');

        // Clean up stuck campaigns every 30 minutes
        $schedule->command('campaigns:cleanup-stuck')->everyThirtyMinutes();

        // E2E Tests - Daily at 2:00 AM UTC
        $schedule->command('test:e2e --scheduled')
            ->dailyAt('02:00')
            ->emailOutputOnFailure(config('services.e2e.alert_email', 'jefferson@heimdallstrategy.com'))
            ->appendOutputTo(storage_path('logs/e2e-scheduled.log'));

        // E2E Cleanup - Hourly
        $schedule->command('test:e2e:cleanup')
            ->hourly()
            ->appendOutputTo(storage_path('logs/e2e-cleanup.log'));

        // $schedule->command('inspire')->hourly();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
