<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('inspire')->hourly();
        $schedule->command('telescope:prune --hours=48')->daily();
        $schedule->command('check:OnlineTimeAstrologer')->dailyAt('00:00');
        // $schedule->command('check:OnlineTimeAstrologer')->dailyAt('23:59');
        $schedule->command('check:AstrologerPaymentByAdmin')->monthlyOn(1, '00:00');
        $schedule->command('check:InterviewNotification')->everyTenMinutes();
        $schedule->command('check:InterviewSchedule')->everyFifteenMinutes();
        // $schedule->command('check:EventSchedule')->everyMinute();
        $schedule->command('check:PaymentSuccess')->hourly();
        $schedule->command('check:EndCallChat')->everyMinute();
        $schedule->command('check:LiveEndCallChat')->everyMinute();
        $schedule->command('check:FindAstrologerRating')->everyFifteenMinutes();
        // $schedule->command('check:OnlineNextTimeAstrologer')->everyMinute();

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
