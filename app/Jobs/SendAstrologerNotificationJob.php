<?php

namespace App\Jobs;

use App\Services\Firebase\AstrologerFCMService;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendAstrologerNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $title;
    protected $description;
    protected $image;
    protected $astrologerIds;

    /**
     * Create a new job instance.
     */

    public function __construct($data)
    {

        $this->title = $data['title'];
        $this->description = $data['description'];
        $this->image = $data['image'];
        $this->astrologerIds = $data['astrologerIds'];
    }


    /**
     * Execute the job.
     */
    public function handle()
    {
        if ($this->astrologerIds == 'all') {
            $title       = $this->title ?? 'Notification';
            $description = $this->description ?? '';
            $image       = $this->image ? asset('uploads/notification/' . $this->image) : 'https://jyotish.techsaga.live/assets/img/yellow.png';

            // Use a generic topic for all astrologers
            $topic = "all_astrologer_messages";
            \Log::info("📌 Target FCM Topic: {$topic}");

            try {
                $messageData = [
                    'message' => [
                        'topic' => $topic,
                        'notification' => [
                            'title' => $title,
                            'body'  => $description,
                            'image' => $image,
                        ],

                    ],
                ];

                \Log::info("📨 Sending FCM topic message: " . json_encode($messageData));

                $astrologerFCMService = new AstrologerFCMService();
                $response = $astrologerFCMService->sendMessage($messageData);

                \Log::info("✅ FCM response: " . json_encode($response));
            } catch (\Exception $e) {
                \Log::error("❌ Error sending FCM notification: " . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        } else {
                    \Log::info('LOG CHECK 01');

            foreach ($this->astrologerIds as $astrologer_id) {
                $user = User::where('is_complete', 1)->where('user_type', 1)
                    ->whereNotNull('device_token')->find($astrologer_id);

                if ($user && !empty($user->device_token)) {
                    $astrologers_data = [
                        'id' => $user->id,
                        'name' => $user->name,
                        'image' => $user->avatar,
                        'device_token' => $user->device_token,
                    ];
                    if (!empty($user->device_token)) {
                        $astrologerFCMService = new AstrologerFCMService();
                        $messageData = [
                            'message' => [
                                'token' => $user->device_token,
                                'notification' => [
                                    'title' => $this->title,
                                    'body' => $this->description,
                                    'image' => 'https://jyotish.techsaga.live/assets/img/Pink_logo-j.png',
                                ],
                                'data' => [
                                    'type' => "Notification",
                                    'image2' => $this->image ? asset('uploads/notification/' . $this->image) : null,
                                    'message' => $this->description,
                                    'astrologers' => json_encode($astrologers_data),
                                ],
                                'android' => ['priority' => 'high'],
                                'apns' => [
                                    'payload' => [
                                        'aps' => [
                                            'alert' => [
                                                'type' => "Notification",
                                                'image2' => $this->image ? asset('uploads/notification/' . $this->image) : null,
                                                'message' => $this->description,
                                                'astrologers' => json_encode($astrologers_data),
                                            ],
                                            'content-available' => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];

                        try {
                            $response = $astrologerFCMService->sendMessage($messageData);
                            Log::info('Notification sent successfully', [
                                'response' => $response,
                                'user_id' => $user->id ?? null, // Fetch user_id from stored array
                                'token' => $user->device_token,
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Error while sending notification', [
                                'error' => $e->getMessage(),
                                'user_id' => $user->id ?? null,
                                'token' => $user->device_token,
                            ]);

                            if (str_contains($e->getMessage(), 'The registration token is not a valid FCM registration token')) {
                                User::where('device_token', $user->device_token)->update(['device_token' => null]);
                                Log::info('Device token nullified due to invalid registration token', [
                                    'user_id' => $user->id ?? null,
                                    'token' => $user->device_token,
                                ]);
                            }
                        }
                    }
                }
            }
        }
    }
}
