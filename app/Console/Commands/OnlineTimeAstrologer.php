<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\AstrologerOnlineTime;
use Log;
class OnlineTimeAstrologer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:OnlineTimeAstrologer';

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
    $yesterday = Carbon::yesterday()->format('Y-m-d');   // '2025-06-16';
    Log::info("Running OnlineTimeAstrologer command for date: $yesterday");

    $activeSessions = AstrologerOnlineTime::select('id', 'type', 'created_at', 'astrologer_id', 'total_time', 'updated_at')
        ->where('days', $yesterday)
        // ->where('astrologer_id', 2861)
        ->whereNotNull('created_at')
        ->get()
        ->groupBy('type');

    if ($activeSessions->isEmpty()) {
        Log::info("No active sessions found on $yesterday");
        return;
    }
    //   Log::info( "aaaaaaaaaaaaaaaaa $activeSessions ");
    $processed = [];

    foreach ($activeSessions as $type => $sessions) {
        foreach ($sessions as $session) {
            $start = \Carbon\Carbon::parse($session->created_at);
            $end = \Carbon\Carbon::yesterday()->endOfDay();

            $diffInSeconds = $start->diffInSeconds($end);
            $existingTime = $session->total_time ?? 0;

            // Update existing session
            $session->total_time = $existingTime + $diffInSeconds;
            $session->created_at = null;
            $session->updated_at = $end;
            $session->save();

            Log::info("Updated session", [
                'astrologer_id' => $session->astrologer_id,
                'session_id' => $session->id,
                'added_seconds' => $diffInSeconds,
                'new_total_time' => $session->total_time,
            ]);

            // Create a new session for today
            $newStart = now()->startOfDay();
            $newDay = $newStart->format('Y-m-d');

            $newEntry = AstrologerOnlineTime::create([
                'astrologer_id' => $session->astrologer_id,
                'days' => $newDay,
                'type' => $session->type,
                'started_at' => $newStart,
                'total_time' => 0,
                'created_at' => $newStart,
                'updated_at' => null,
            ]);

            Log::info("Created new session for next day", [
                'astrologer_id' => $session->astrologer_id,
                'new_day' => $newDay,
                'type' => $session->type,
                'session_id' => $newEntry->id,
            ]);

            $processed[] = [
                'astrologer_id' => $session->astrologer_id,
                'old_session_seconds' => $diffInSeconds,
                'new_day' => $newDay,
                'type' => $session->type,
            ];
        }
    }

    Log::info("Processed sessions", $processed);
}

// public function handle()
// {
//     $yesterday = Carbon::yesterday()->format('Y-m-d');
//     Log::info("Running OnlineTimeAstrologer command for date: $yesterday");

//     $activeSessions = AstrologerOnlineTime::where('days', $yesterday)
//         // ->where('astrologer_id', 1521)
//         ->whereNotNull('created_at')
//         ->get();

//     $processed = [];

//     if ($activeSessions->isEmpty()) {
//         Log::info("No active sessions found on $yesterday");
//     }

//     foreach ($activeSessions as $session) {
//         $start = Carbon::parse($session->created_at);
//         $end = Carbon::yesterday()->endOfDay(); 
//         $diffInSeconds = $start->diffInSeconds($end);
//         $existingTime = $session->total_time ?? 0;

//         // Update current session
//         $session->total_time = $existingTime + $diffInSeconds;
//         $session->created_at = null;
//         $session->updated_at = $end;
//         $session->save();

//         Log::info("Updated session", [
//             'astrologer_id' => $session->astrologer_id,
//             'session_id' => $session->id,
//             'added_seconds' => $diffInSeconds,
//             'new_total_time' => $session->total_time,
//         ]);

//         // Create new session for today
//         $newStart = now()->startOfDay();
//         $newDay = $newStart->format('Y-m-d');

//         $newEntry = AstrologerOnlineTime::create([
//             'astrologer_id' => $session->astrologer_id,
//             'days' => $newDay,
//             'type' => $session->type,
//             'started_at' => $newStart,
//             'total_time' => 0,
//             'created_at' => $newStart,
//             'updated_at' => null,
//         ]);

//         Log::info("Created new session for next day", [
//             'astrologer_id' => $session->astrologer_id,
//             'new_day' => $newDay,
//             'type' => $session->type,
//             'session_id' => $newEntry->id,
//         ]);

//         $processed[] = [
//             'astrologer_id' => $session->astrologer_id,
//             'old_session_seconds' => $diffInSeconds,
//             'new_day' => $newDay,
//             'type' => $session->type,
//         ];
//     }

//     Log::info("Completed processing sessions", [
//         'total_processed' => count($processed),
//     ]);

//     return response()->json([
//         'message' => 'Sessions processed successfully.',
//         'processed_count' => count($processed),
//         'processed_data' => $processed,
//     ]);
// }
  
}
