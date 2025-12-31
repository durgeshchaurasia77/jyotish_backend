<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class InterviewSchedule extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:InterviewSchedule';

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
        // die();
        // $currentTime = now()->format('Y-m-d H:i');

        // $users = DB::table('users')->get();

        // foreach ($users as $user) {
        //     $interviewTime = date('Y-m-d H:i', strtotime($user->interview_time . '+15 minutes'));

        //     // // \Log::channel('attendance')->info($interviewTime);

        //     if ($currentTime ==  $interviewTime) {
        //         DB::table('users')
        //             ->where('id', $user->id)
        //             ->update([
        //                 'assign_to' => null,
        //                 'interview_time' => null,
        //             ]);
        //     }
        // }
        $currentTime = now()->format('Y-m-d H:i');

        // Add 15 minutes to the current time for comparison
        $compareTime = now()
            ->addMinutes(15)
            ->format('Y-m-d H:i');

        // Fetch only the users whose interview_time matches the compare time
        $users = DB::table('users')
            ->whereRaw("DATE_FORMAT(interview_time, '%Y-%m-%d %H:%i') = ?", [$compareTime])
            ->get();

        foreach ($users as $user) {
            // Nullify assign_to and interview_time for matched users
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'assign_to' => null,
                    'interview_time' => null,
                ]);
        }
    }
}
