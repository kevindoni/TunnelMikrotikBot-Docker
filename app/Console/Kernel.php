<?php

namespace App\Console;

use App\Console\Commands\ProcessTunnelExpiry;
use App\Console\Commands\SyncTunnelProfiles;
use App\Console\Commands\SyncTunnelProtocols;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The console commands provided by the application.
     *
     * @var array<int, class-string>
     */
    protected $commands = [
        ProcessTunnelExpiry::class,
        SyncTunnelProfiles::class,
        SyncTunnelProtocols::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('tunnels:process-expiry')
            ->dailyAt('00:05')
            ->withoutOverlapping();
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
