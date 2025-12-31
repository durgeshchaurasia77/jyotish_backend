<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class EventSchedule extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:EventSchedule';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */

    public function handle()
    {
        $currentTime = now()
            ->subMinutes(5)
            ->format('Y-m-d H:i');
        $events = DB::table('schedule_events')
            ->where('time_date', '=', $currentTime)
            ->get();
        foreach ($events as $event) {
            DB::table('schedule_events')
                ->where('id', $event->id)
                ->update(['status' => 1]);
        }

        //  // \Log::info('Updated events: ' . $events);
    }
}
