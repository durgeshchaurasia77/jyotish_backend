<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
class RemoveliveAstrologer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:RemoveliveAstrologer';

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
        $currentTime = Carbon::now();

        $events = DB::table('astrologer_next_online_times')->get();

        foreach ($events as $event) {
            $updateData = [];

            if ($event->chat_n_o_time && Carbon::createFromFormat('H:i A', $event->chat_n_o_time)->lessThan($currentTime)) {
                $updateData['chat_n_o_date'] = null;
                $updateData['chat_n_o_time'] = null;
            }

            if ($event->video_n_o_time && Carbon::createFromFormat('H:i A', $event->video_n_o_time)->lessThan($currentTime)) {
                $updateData['video_n_o_date'] = null;
                $updateData['video_n_o_time'] = null;
            }

            if ($event->call_n_o_time && Carbon::createFromFormat('H:i A', $event->call_n_o_time)->lessThan($currentTime)) {
                $updateData['call_n_o_date'] = null;
                $updateData['call_n_o_time'] = null;
            }

            if (!empty($updateData)) {
                DB::table('astrologer_next_online_times')
                    ->where('id', $event->id)
                    ->update($updateData);
            }
        }
        //  // \Log::info('Updated events: ' . $events);
    }
}
