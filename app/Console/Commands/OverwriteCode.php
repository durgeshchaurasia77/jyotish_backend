<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Support\Facades\Request as FacadesRequest;
use App\Events\MessageSent;
use App\Events\MessageNewSent;
use App\Http\Requests\SendMessageRequest;
use App\Models\Chat;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;

class OverwriteCode extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:overwrite-code';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Overwrite specific code for sending push notifications';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $user_id = $request['id'];
        if ($user_id) {
            $user = User::where('id', $user_id)
                ->with('astrologer')
                ->first();
            $token[] = $user->hiring_device_token;
        }
        // Prepare the payload for the push notification
        $messageData2 = [
            'message' => [
                'token' => $user->hiring_device_token,
                'notification' => [
                    'title' => "Jyotish Rahsaya",
                    'body' => "You have a new message",
                ],
                'data' => [
                    'title' => "Jyotish Rahsaya",
                    'body' => "You have a new message",
                    'type' => "Chat",
                ],
            ],
        ];
        // dd($messageData);
        $hiringFCMService = new HiringFCMService();
        $hiringFCMService->sendMessage($messageData2);
    }
}
