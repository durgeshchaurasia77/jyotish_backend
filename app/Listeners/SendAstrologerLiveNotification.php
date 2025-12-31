<?php

namespace App\Listeners;
use stdClass;
use Log;
use App\Events\AstrologerWentLive;
use App\Services\Firebase\CustomerFCMService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

class SendAstrologerLiveNotification implements ShouldQueue
{

public function handle(AstrologerWentLive $event)
{
    \Log::info("🔔 Listener triggered for AstrologerWentLive");

    $astrologer = $event->astrologer;
    $astrologerId = $astrologer->id;
    $name = $astrologer->astrologer->display_name ?? $astrologer->name;
    $image = $astrologer->avatar;

    \Log::info("🧘 Astrologer: {$name} (ID: {$astrologerId}), Avatar: {$image}");

    // Build dynamic topic like "customer_1212"
    $topic = "astrologer_{$astrologerId}";
    \Log::info("📌 Target FCM Topic: {$topic}");

    try {
        $messageData = [
            'message' => [
                'topic' => $topic,
                'notification' => [
                    'title' => "🌟 {$name} is Streaming Live!",
                    'body' => "Join {$name} live right now for a special astrology session. Watch and get answers!",
                    'image' => $image,
                ],
                // Optional custom data
                // 'data' => [
                //     'type' => 'live_notification',
                //     'astrologer_id' => $astrologerId
                // ],
            ],
        ];

        \Log::info("📨 Sending FCM topic message: " . json_encode($messageData));

        $customerFCMService = new CustomerFCMService();
        $response = $customerFCMService->sendMessage($messageData);

        \Log::info("✅ FCM response: " . json_encode($response));
    } catch (\Exception $e) {
        \Log::error("❌ Error sending FCM notification: " . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
        ]);
    }
}
}
