<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class InterviewNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:InterviewNotification';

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
        $currentTime = now()->format('Y-m-d H:i');
        $fdate = date('Y-m-d H:i:00', strtotime($currentTime . '+15 minutes'));
        $users = DB::table('users')
            ->where('interview_time', $fdate)
            ->get();

        foreach ($users as $user) {
            $token[] = $user->device_token;
            $payload = [
                'registration_ids' => $token,
                'mutable_content' => true,
                'notification' => [
                    'title' => "Jyotish Rahsaya",
                    'body' => "Hi {$user->name}, your interview is scheduled at {$user->interview_time}.",
                ],
                'body' => [
                    'title' => "Jyotish Rahsaya",
                    'body' => "Hi {$user->name}, your interview is scheduled at {$user->interview_time}.",
                ],
            ];

            $url = 'https://fcm.googleapis.com/fcm/send';
            $encodedData = json_encode($payload);

            $headers = ['Authorization:key=' . env('API_SERVER_KEY'), 'Content-Type: application/json'];
            // dd($headers);
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
            // Disabling SSL Certificate support temporarly
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedData);
            // Execute post
            $result = curl_exec($ch);
            if ($result === false) {
                // // \Log::info($payload);
                // // \Log::info($result);
                die('Curl failed: ' . curl_error($ch));
            }
            // Close connection
            curl_close($ch);

            // // \Log::info($payload);
            // // \Log::info($result);

            // dd($payload,$result);
        }
    }
    // // \Log::info('Updated events 1 ' );
}
// }
