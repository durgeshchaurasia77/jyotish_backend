<?php

namespace App\Http\Controllers;
// use App\Events\StartChat;
use App\Events\TypingSent;
use App\Events\EndCalls;
use App\Events\MessageSent;
use App\Events\SeenSent;
use App\Events\MessageNewSent;
use App\Http\Requests\SendMessageRequest;
use App\Models\Chat;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\Skill;
use App\Models\State;
use App\Models\City;
use App\Models\Language;
use App\Models\Category;
use App\Models\Qualification;
use App\Models\Follower;
use App\Models\MissCall;
use App\Models\Review;
use App\Models\Customer;
use Illuminate\Http\Request;
use App\Models\Gift;
use App\Models\Recharge;
use App\Models\Product;
use GuzzleHttp\Exception\ClientException;
use App\Models\Coupon;
use App\Models\Notice;
use App\Models\ChatMessage;
use App\Models\Wallet;
use App\Models\UserInfo;
use App\Models\Unavailability;
use App\Models\Availability;
use App\Models\BookSession;
use App\Models\ScheduleEvent;
use App\Models\AutomatedMessage;
use Illuminate\Support\Facades\Config;
use App\Models\AsrtologerRemedy;
use Carbon\Carbon;
use App\Models\TrainigCategory;
use App\Models\TrainingReel;
use App\Models\Communication;
use App\Models\LiveCommunication;
use App\Models\AstroProduct;
use App\Models\AstrologerFreeChat;
use App\Models\PaymentSuccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Helper;
use DateTime;
use Log;
use Illuminate\Support\Collection;
use App\Models\ProductPooja;
use App\Models\ReelWatchAstrologer;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Response;
use App\Models\AstrologerGallery;
use App\Models\AstrologerBankDetail;
use App\Models\AstrologerNextOnlineTime;
use App\Http\Controllers\Firebase\FCMController;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Support\Facades\Request as FacadesRequest;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;

class ChatController extends Controller
{

    //wensocket se send message
    public function sendAdminMessage(Request $request)
    {
        $error = (object) ["status" => 0, "message" => null];

        $attachment = null;
        $attachment_title = null;

        // Define target directory for attachments
        $attachmentDirectory = storage_path("app/public/attachments");

        // Create attachment directory if it doesn't exist
        if (!\File::exists($attachmentDirectory)) {
            \File::makeDirectory($attachmentDirectory, 0755, true);
        }
        // var_dump($base64 = $request->attachment);
        // Handle base64 image upload ONLY
        if (
            $request->filled("attachment") &&
            !$request->hasFile("attachment")
        ) {
            try {
                $base64 = $request->attachment;

                if (
                    preg_match("/^data:image\/(\w+);base64,/", $base64, $type)
                ) {
                    $base64 = substr($base64, strpos($base64, ",") + 1);
                    $type = strtolower($type[1]);

                    if (!in_array($type, ["jpg", "jpeg", "png", "gif"])) {
                        throw new \Exception("Invalid image type.");
                    }

                    $base64 = str_replace(" ", "+", $base64);
                    $imageName = Str::random(10) . "." . $type;
                    $path = $attachmentDirectory . "/" . $imageName;

                    \File::put($path, base64_decode($base64));

                    if (!file_exists($path)) {
                        throw new \Exception("Failed to save image.");
                    }

                    $attachment = $imageName;
                    $attachment_title = "base64_image." . $type;

                    \Log::info("Base64 image saved: $imageName");
                } else {
                    throw new \Exception("Invalid base64 format.");
                }
            } catch (\Exception $e) {
                \Log::error("Base64 attachment error: " . $e->getMessage());
                $error->status = 1;
                $error->message =
                    "Base64 image processing failed: " . $e->getMessage();
            }
        }

        //   \Log::info('Message array ' . print_r($attachment, true));
        // Validate attachment file using PHP functions
        if ($attachment) {
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $filePath = $attachmentDirectory . "/" . $attachment;

            if (file_exists($filePath)) {
                $fileSize = filesize($filePath); // bytes
                $maxSize = Chatify::getMaxUploadSize();

                $extension = strtolower(
                    pathinfo($filePath, PATHINFO_EXTENSION)
                );

                if ($fileSize > $maxSize) {
                    $error->status = 1;
                    $error->message =
                        "File size you are trying to upload is too large!";
                } elseif (!in_array($extension, $allowed)) {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "Attachment file not found!";
            }
        }

        if (!$error->status) {
            $message = Chatify::newMessage([
                "from_id" => $request->input("sender_id"),
                "to_id" => $request->input("receiver_id"),
                "body" => $request->input("body"),
                "attachment" => $attachment
                    ? json_encode([
                        "new_name" => $attachment,
                        "old_name" => htmlentities(
                            trim($attachment_title),
                            ENT_QUOTES,
                            "UTF-8"
                        ),
                        "type" => "image",
                    ])
                    : null,
            ]);

            if (
                $request->input("sender_id") != $request->input("receiver_id")
            ) {
                $messageContent = $request->input("body");

                //  \Log::info('Message array ' . print_r($message, true));
                $attachment = new \stdClass();
                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name)
                        ? $attachmentData->new_name
                        : null;
                    $attachment->title = isset($attachmentData->old_name)
                        ? $attachmentData->old_name
                        : null;
                    $attachment->type = isset($attachmentData->type)
                        ? $attachmentData->type
                        : null;
                }
                $a = [
                    "id" => $message->id,
                    "from_id" => $request->input("sender_id"),
                    "to_id" => $request->input("receiver_id"),
                    "message" => $messageContent,
                    "chat_id" => $request->input("chat_id"),
                    "attachment" => $attachment,
                    "reference_id" => $request->input("reference_id"),
                    "chat_info_id" => $request->input("chat_info_id"),
                    "timeAgo" => "1 second ago",
                    "created_at" => date("Y-m-d H:i:s"),
                    "isSender" => true,
                    // 'message_type' => "chat",
                    "seen" => null,
                ];
                if (!empty($a["attachment"]->file)) {
                    $chat_image = url(
                        "storage/attachments/" . $a["attachment"]->file
                    );
                } else {
                    $chat_image = "";
                }

                Chatify::push(
                    "private-chatify." . $request->input("receiver_id"),
                    "messaging",
                    [
                        "from_id" => $request->input("sender_id"),
                        "to_id" => $request->input("receiver_id"),
                        "message" => Chatify::messageCard($a, true),
                    ]
                );

                $ms1 = DB::table("ch_messages")
                    ->where("from_id", $request->input("sender_id"))
                    ->where("to_id", $request->input("receiver_id"))
                    ->orderBy("created_at", "DESC")
                    ->first();

                if ($ms1) {
                    DB::table("ch_messages")
                        ->where("id", $ms1->id)
                        ->update([
                            "reference_id" => $request->input("reference_id"),
                            "chat_info_id" =>
                            $request->input("chat_info_id") ?? "",
                            "chat_id" => $request->input("chat_id") ?? "",
                            "message_type" => "chat",
                        ]);
                }
            }

            return response()->json([
                "status" => "200",
                "chat_image" => $chat_image ?? "",
                "error" => $error,
                "chatId" => $a["id"],
                "message" => Chatify::messageCard($a),
                "tempID" => $request->input("temporaryMsgId"),
            ]);
        }

        return response()->json([
            "status" => false,
            "error" => $error,
            "message" => "Message could not be sent.",
        ]);
    }
    public function sendMessage(Request $request)
    {
        $check = Communication::where(
            "info_id",
            $request->input("chat_info_id")
        )
            ->where("order_count", 2)
            ->first();

        if (!$check) {
            return response()->json([
                "status" => false,
                "message" => "chat ended",
            ]);
        }

        $error = (object) ["status" => 0, "message" => null];

        $attachment = null;
        $attachment_title = null;

        // Define target directory for attachments
        $attachmentDirectory = storage_path("app/public/attachments");

        // Create attachment directory if it doesn't exist
        if (!\File::exists($attachmentDirectory)) {
            \File::makeDirectory($attachmentDirectory, 0755, true);
        }
        // var_dump($base64 = $request->attachment);
        // Handle base64 image upload ONLY
        if (
            $request->filled("attachment") &&
            !$request->hasFile("attachment")
        ) {
            try {
                $base64 = $request->attachment;

                if (
                    preg_match("/^data:image\/(\w+);base64,/", $base64, $type)
                ) {
                    $base64 = substr($base64, strpos($base64, ",") + 1);
                    $type = strtolower($type[1]);

                    if (!in_array($type, ["jpg", "jpeg", "png", "gif"])) {
                        throw new \Exception("Invalid image type.");
                    }

                    $base64 = str_replace(" ", "+", $base64);
                    $imageName = Str::random(10) . "." . $type;
                    $path = $attachmentDirectory . "/" . $imageName;

                    \File::put($path, base64_decode($base64));

                    if (!file_exists($path)) {
                        throw new \Exception("Failed to save image.");
                    }

                    $attachment = $imageName;
                    $attachment_title = "base64_image." . $type;

                    \Log::info("Base64 image saved: $imageName");
                } else {
                    throw new \Exception("Invalid base64 format.");
                }
            } catch (\Exception $e) {
                \Log::error("Base64 attachment error: " . $e->getMessage());
                $error->status = 1;
                $error->message =
                    "Base64 image processing failed: " . $e->getMessage();
            }
        }

        //   \Log::info('Message array ' . print_r($attachment, true));
        // Validate attachment file using PHP functions
        if ($attachment) {
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $filePath = $attachmentDirectory . "/" . $attachment;

            if (file_exists($filePath)) {
                $fileSize = filesize($filePath); // bytes
                $maxSize = Chatify::getMaxUploadSize();

                $extension = strtolower(
                    pathinfo($filePath, PATHINFO_EXTENSION)
                );

                if ($fileSize > $maxSize) {
                    $error->status = 1;
                    $error->message =
                        "File size you are trying to upload is too large!";
                } elseif (!in_array($extension, $allowed)) {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "Attachment file not found!";
            }
        }

        if (!$error->status) {
            $message = Chatify::newMessage([
                "from_id" => $request->input("sender_id"),
                "to_id" => $request->input("receiver_id"),
                "body" => $request->input("body"),
                "attachment" => $attachment
                    ? json_encode([
                        "new_name" => $attachment,
                        "old_name" => htmlentities(
                            trim($attachment_title),
                            ENT_QUOTES,
                            "UTF-8"
                        ),
                        "type" => "image",
                    ])
                    : null,
            ]);

            if (
                $request->input("sender_id") != $request->input("receiver_id")
            ) {
                $messageContent = $request->input("body");

                //  \Log::info('Message array ' . print_r($message, true));
                $attachment = new \stdClass();
                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name)
                        ? $attachmentData->new_name
                        : null;
                    $attachment->title = isset($attachmentData->old_name)
                        ? $attachmentData->old_name
                        : null;
                    $attachment->type = isset($attachmentData->type)
                        ? $attachmentData->type
                        : null;
                }
                $a = [
                    "id" => $message->id,
                    "from_id" => $request->input("sender_id"),
                    "to_id" => $request->input("receiver_id"),
                    "message" => $messageContent,
                    "chat_id" => $request->input("chat_id"),
                    "attachment" => $attachment,
                    "reference_id" => $request->input("reference_id"),
                    "chat_info_id" => $request->input("chat_info_id"),
                    "timeAgo" => "1 second ago",
                    "created_at" => date("Y-m-d H:i:s"),
                    "isSender" => true,
                    "message_type" => "chat",
                    "seen" => null,
                ];
                //  \Log::info('Message array $a: ' . print_r($a, true));
                // Generate public URL for the attachment
                if (!empty($a["attachment"]->file)) {
                    $chat_image = url(
                        "storage/attachments/" . $a["attachment"]->file
                    );
                } else {
                    $chat_image = "";
                }

                Chatify::push(
                    "private-chatify." . $request->input("receiver_id"),
                    "messaging",
                    [
                        "from_id" => $request->input("sender_id"),
                        "to_id" => $request->input("receiver_id"),
                        "message" => Chatify::messageCard($a, true),
                    ]
                );

                $ms1 = DB::table("ch_messages")
                    ->where("from_id", $request->input("sender_id"))
                    ->where("to_id", $request->input("receiver_id"))
                    ->orderBy("created_at", "DESC")
                    ->first();

                if ($ms1) {
                    DB::table("ch_messages")
                        ->where("id", $ms1->id)
                        ->update([
                            "reference_id" => $request->input("reference_id"),
                            "chat_info_id" => $request->input("chat_info_id"),
                            "chat_id" => $request->input("chat_id"),
                            "message_type" => "chat",
                        ]);
                }
            }

            return response()->json([
                "status" => true,
                "chat_image" => $chat_image ?? "",
                "error" => $error,
                "chatId" => $a["id"],
                "message" => Chatify::messageCard($a),
                "tempID" => $request->input("temporaryMsgId"),
            ]);
        }

        return response()->json([
            "status" => false,
            "error" => $error,
            "message" => "Message could not be sent.",
        ]);
    }
    public function sendSeenMessage(Request $request)
    {
        $from_id = $request->input("from_id");
        $to_id = $request->input("to_id");
        $chat_info_id = $request->input("chat_info_id");

        // Validate input
        if (!$from_id || !$to_id || !$chat_info_id || $from_id == $to_id) {
            return response()->json([
                "status" => false,
                "message" => "Invalid input data",
            ]);
        }

        // Fetch messages between users in the chat session
        // $messages = DB::table("ch_messages")
        //     ->where("from_id", $from_id)
        //     ->where("to_id", $to_id)
        //     ->where("chat_info_id", $chat_info_id)
        //     ->orderBy("created_at", "DESC")
        //     ->get();

        // // Check if messages exist and update seen status
        // if ($messages->isNotEmpty()) {
        //     $messageIds = $messages->pluck("id");
        //     DB::table("ch_messages")
        //         ->whereIn("id", $messageIds)
        //         ->update(["seen" => 1]);
        // }

        $messages = DB::table("ch_messages")
            ->where("from_id", $from_id)
            ->where("to_id", $to_id)
            ->where("chat_info_id", $chat_info_id)
            ->orderBy("created_at", "DESC")
            ->update(["seen" => 1]);

        $ms = DB::table("users")
            ->where("id", $from_id)
            ->first();
        $ts = DB::table("users")
            ->where("id", $to_id)
            ->first();

        // Validate users
        if (!$ms || !$ts) {
            return response()->json([
                "status" => false,
                "message" => "User not found",
            ]);
        }

        // Return success response
        return response()->json([
            "status" => true,
            // 'message' => 'Seen status updated and notification sent'
        ]);
    }
    public function sendMessageNotification(Request $request)
    {
        // var_dump($request->all());
        $ms = DB::table("users")
            ->where("id", $request->input("sender_id"))
            ->first();

        $ts = DB::table("users")
            ->where("id", $request->input("receiver_id"))
            ->first();

        $ms4 = DB::table("user_infos")
            ->where("id", $request->input("chat_info_id"))
            ->first();

        if (!$ms || !$ts) {
            return response()->json([
                "status" => false,
                "message" => "Sender or Receiver not found.",
            ]);
        }

        if ($ms->user_type == 1) {
            $messageData = [
                "message" => [
                    "token" => $ts->device_token,
                    "notification" => [
                        "title" => $ms->display_name ?? $ms->name,
                        "body" => $request->input("body") ?? "Attachment",
                    ],
                    "data" => [
                        "id" => (string) $ms->id,
                        "type" => "astrologer",
                        "chat-referenceId" => $request->input("reference_id"),
                    ],
                ],
            ];

            $customerFCMService = new CustomerFCMService();
            $customerFCMService->sendMessage($messageData);
        } else {
            if (!$ms4) {
                return response()->json(
                    ["status" => false, "message" => "User info not found."],
                    404
                );
            }

            $messageData = [
                "message" => [
                    "token" => $ts->device_token,
                    "notification" => [
                        "title" => $ms4->first_name . " " . $ms4->last_name,
                        "body" => $request->input("body") ?? "Attachment",
                    ],
                    "data" => [
                        "id" => (string) $ms->id,
                        "type" => "customer",
                        "chat-referenceId" => $request->input("reference_id"),
                    ],
                ],
            ];

            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
        }

        return response()->json([
            "status" => true,
            "message" => "Notification sent successfully.",
        ]);
    }
    public function sendResumeNotification(Request $request)
    {
        $id = $request->input("communication_id");
        $common1 = Communication::find($id);
        $token = [];
        if ($common1) {
            $user = User::where("id", $common1->astrologer_id)->first();
            if ($user) {
                $token[] = $user->device_token;
            }
        }
        $userListInfo = UserInfo::where("id", $common1->info_id)->first();
        $messageData = [
            "message" => [
                "token" => $user->device_token,
                "notification" => [
                    "title" => "Jyotish",
                    "body" => "You have a new message",
                ],

                "data" => [
                    "type" => "Resume",
                    "communicationId" => $id,
                    "info_id" => (string) $communication->info_id,
                    "astrologerId" => (string) $common1->astrologer_id,
                    "customerId" => (string) $common1->user_id,
                    "duration" => $common1->duration_time,
                    "is_resume" => (string) $is_resume ?? false,
                    "customerName" =>
                    $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name,
                    "customerImage" => $customer->avatar,
                    "chat_duration_ext" => (string) $request->chat_duration,
                ],
            ],
        ];

        $astrologerFCMService = new AstrologerFCMService();
        $astrologerFCMService->sendMessage($messageData);

        return response()->json([
            "status" => true,
            "message" => "Notification sent successfully.",
        ]);
    }
    public function communicationResumeRequest(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $id = $request->input("communication_id");
                $chat_duration = $request->input("chat_duration");
                $is_resume = filter_var(
                    $request->input("is_resume"),
                    FILTER_VALIDATE_BOOLEAN
                );
                $communication2 = Communication::where("id", $id)->first();
                // \Log::info($communication2->astrologer_id);
                $astrologer = Astrologer::where(
                    "user_id",
                    $communication2->astrologer_id
                )->first();
                $type = $communication2->type; // Ensure type is correctly set
                $customer = User::where(
                    "id",
                    $communication2->user_id
                )->first();
                // Convert end_time to DateTime instance
                // $end_time = new DateTime($communication2->end_time);
                if ($is_resume == "true") {
                    if ($communication2->total_price == 0) {
                        // If communication is free, set duration time to 3 + 5 minutes
                        $updatedDurationTime =
                            $communication2->duration_time + $chat_duration;
                        // dd(  $updatedDurationTime );
                        if ($astrologer && $type == "chat") {
                            $pricePerMinute =
                                $astrologer->chat_discount_price != 0
                                ? $astrologer->chat_discount_price * 5
                                : $astrologer->chat_price * 5;
                        }
                        $communication = Communication::where(
                            "id",
                            $id
                        )->first();

                        $communicationsWithOrderCountZero = Communication::where(
                            "astrologer_id",
                            $communication->astrologer_id
                        )
                            ->where("order_count", 0)
                            ->get();
                        $newWaitTime = "";
                        foreach (
                            $communicationsWithOrderCountZero
                            as $key => $comm
                        ) {
                            $co = Communication::where(
                                "astrologer_id",
                                $communication->astrologer_id
                            )
                                ->where("order_count", 1)
                                ->where("id", $comm->id)
                                ->orderBy("id", "DESC") // ensure it's not the same communication

                                ->first();

                            if ($co) {
                                $newWaitTime = max(
                                    0,
                                    $comm->wait_time - $co->duration_time
                                );
                                Communication::where(
                                    "astrologer_id",
                                    $communication->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $newWaitTime]);
                            }
                            if ($key == 0) {
                                Communication::where(
                                    "astrologer_id",
                                    $communication->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => 0]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 0) {
                                $co1 = Communication::where("id", $newWaitTime)
                                    ->orderBy("id", "DESC")
                                    ->first();
                                if (isset($co1)) {
                                    $wait_t =
                                        $co1->wait_time + $co1->duration_time;
                                }

                                Communication::where(
                                    "astrologer_id",
                                    $communication->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $wait_t]);

                                $newWaitTime = $comm->id;
                            }
                        }
                        // Add 5 minutes to end_time
                        //   $end_time->modify("+$chat_duration");
                        Communication::where("id", $id)->update([
                            // 'start_time' => $communication2->created_at,
                            // 'end_time' => $end_time->format('Y-m-d H:i:s'),
                            "duration_time" => $updatedDurationTime,
                            // 'total_price' => $communication2->total_price + $pricePerMinute,
                        ]);
                    } else {
                        // If communication is not free, set duration time to 5 + 5 minutes
                        $updatedDurationTime =
                            $communication2->duration_time + $chat_duration;
                        // dd(  $updatedDurationTime );
                        if ($astrologer && $type == "chat") {
                            $pricePerMinute =
                                $astrologer->chat_discount_price != 0
                                ? $astrologer->chat_discount_price * 5
                                : $astrologer->chat_price * 5;
                        }
                        $communication = Communication::where(
                            "id",
                            $id
                        )->first();

                        $communicationsWithOrderCountZero = Communication::where(
                            "astrologer_id",
                            $communication->astrologer_id
                        )
                            ->where("order_count", 0)
                            ->get();
                        $newWaitTime = "";
                        foreach (
                            $communicationsWithOrderCountZero
                            as $key => $comm
                        ) {
                            $co = Communication::where(
                                "astrologer_id",
                                $communication->astrologer_id
                            )
                                ->where("order_count", 1)
                                ->where("id", $comm->id)
                                ->orderBy("id", "DESC") // ensure it's not the same communication

                                ->first();

                            if ($co) {
                                $newWaitTime = max(
                                    0,
                                    $comm->wait_time - $co->duration_time
                                );
                                Communication::where(
                                    "astrologer_id",
                                    $communication->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $newWaitTime]);
                            }
                            if ($key == 0) {
                                Communication::where(
                                    "astrologer_id",
                                    $communication->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => 0]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 0) {
                                $co1 = Communication::where("id", $newWaitTime)
                                    ->orderBy("id", "DESC")
                                    ->first();
                                if (isset($co1)) {
                                    $wait_t =
                                        $co1->wait_time + $co1->duration_time;
                                }

                                Communication::where(
                                    "astrologer_id",
                                    $communication->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $wait_t]);

                                $newWaitTime = $comm->id;
                            }
                        }
                        // Add 5 minutes to end_time
                        //   $end_time->modify("+$chat_duration");
                        Communication::where("id", $id)->update([
                            "update_start_time" => now(),
                            // 'start_time' => $communication2->created_at,
                            // 'end_time' => $end_time->format('Y-m-d H:i:s'),
                            "duration_time" => $updatedDurationTime,
                            // 'total_price' => $communication2->total_price + $pricePerMinute ,s
                        ]);
                    }
                    // Update wait_time for all communications with order_count == 0 for the same astrologer, excluding the current one
                    Communication::where(
                        "astrologer_id",
                        $communication2->astrologer_id
                    )
                        ->where("order_count", 0)
                        ->where("id", "!=", $id)
                        ->update([
                            "wait_time" => DB::raw(
                                "wait_time + $chat_duration"
                            ),
                        ]);
                } else {
                    $communication = Communication::where("id", $id)->first();
                    $communicationsWithOrderCountZero = Communication::where(
                        "astrologer_id",
                        $communication->astrologer_id
                    )
                        ->where("order_count", 0)
                        ->get();
                    $newWaitTime = "";
                    foreach (
                        $communicationsWithOrderCountZero
                        as $key => $comm
                    ) {
                        $co = Communication::where(
                            "astrologer_id",
                            $communication->astrologer_id
                        )
                            ->where("order_count", 1)
                            ->where("id", $comm->id)
                            ->orderBy("id", "DESC") // ensure it's not the same communication

                            ->first();

                        if ($co) {
                            $newWaitTime = max(
                                0,
                                $comm->wait_time - $co->duration_time
                            );
                            Communication::where(
                                "astrologer_id",
                                $communication->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => $newWaitTime]);
                        }
                        if ($key == 0) {
                            Communication::where(
                                "astrologer_id",
                                $communication->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => 0]);
                            $newWaitTime = $comm->id;
                        }

                        if ($key > 0) {
                            $co1 = Communication::where("id", $newWaitTime)
                                ->orderBy("id", "DESC")
                                ->first();
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            Communication::where(
                                "astrologer_id",
                                $communication->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => $wait_t]);

                            $newWaitTime = $comm->id;
                        }
                    }
                    // Add 5 minutes to end_time
                    //  $end_time->modify('+5 minutes');
                    Communication::where("id", $id)->update([
                        "order_count" => 1,
                    ]);
                }
                $communicationnew = Communication::where("id", $id)->first();

                // $common1 = Communication::find($id);
                // $token = [];
                // if ($common1) {
                //     $user = User::where('id', $common1->astrologer_id)->first();
                //     if ($user) {
                //         $token[] = $user->device_token;
                //     }
                // }
                // $userListInfo = UserInfo::where('id', $common1->info_id)->first();
                // $messageData = [
                //     'message' => [
                //         'token' => $user->device_token,
                //         'notification' => [
                //             'title' => 'Jyotish',
                //             'body' => 'You have a new message',
                //         ],
                //         'data' => [
                //             'type' => "Resume",
                //             'communicationId' => $id,
                //             'info_id' => (string) $communication->info_id,
                //             'astrologerId' => (string) $common1->astrologer_id,
                //             'customerId' => (string) $common1->user_id,
                //             'duration' => $common1->duration_time,
                //             'is_resume' => (string) $is_resume ?? false,
                //             'customerName' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                //             'customerImage' => $customer->avatar,
                //             'chat_duration_ext' => (string) $request->chat_duration,
                //         ],
                //     ],
                // ];
                // $astrologerFCMService = new AstrologerFCMService();
                // $astrologerFCMService->sendMessage($messageData);
                return response()->json([
                    "status" => true,
                    "communication" => $communicationnew,
                ]);
            } catch (\Exception $e) {
                \Log::error("Exception: " . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getLine(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }
    //chat end
    public function endByChat(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = ["communication_id" => "required"];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");
                $communication1 = Communication::where("id", $id)->first();
                // dd($id,$communication1);
                if ($communication1->is_freechat == 1) {
                    $communicationfree = Communication::where("id", $id)
                        ->where("is_freechat", 1)
                        ->first();
                    if ($communicationfree->end_time != null) {
                        return response()->json([
                            "status" => false,
                            "message" => "Already chat complete",
                        ]);
                    }
                    if ($communicationfree) {
                        $communicationsWithOrderCountZero = Communication::where(
                            "astrologer_id",
                            $communicationfree->astrologer_id
                        )
                            ->where("order_count", 0)
                            ->get();
                        $newWaitTime = "";
                        foreach (
                            $communicationsWithOrderCountZero
                            as $key => $comm
                        ) {
                            $commWallet = Wallet::where(
                                "user_id",
                                $comm->user_id
                            )
                                ->where("is_success", 1)
                                ->orderBy("id", "DESC")
                                ->first();

                            $co = Communication::where(
                                "astrologer_id",
                                $communicationfree->astrologer_id
                            )
                                ->where("order_count", 1)
                                ->where("id", $comm->id)
                                ->orderBy("id", "DESC") // ensure it's not the same communication

                                ->first();

                            if ($co) {
                                $newWaitTime = max(
                                    0,
                                    $comm->wait_time - $co->duration_time
                                );
                                Communication::where(
                                    "astrologer_id",
                                    $communicationfree->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $newWaitTime]);
                            }
                            if ($key == 1) {
                                Communication::where(
                                    "astrologer_id",
                                    $communicationfree->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => 0]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 1) {
                                $co1 = Communication::where("id", $newWaitTime)
                                    ->orderBy("id", "DESC")
                                    ->first();
                                $wait_t = $co1->wait_time + $co1->duration_time;

                                Communication::where(
                                    "astrologer_id",
                                    $communicationfree->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $wait_t]);

                                $newWaitTime = $comm->id;
                            }
                        }

                        // dd($chat_duration);
                        $endTime = now();
                        // dd(   $endTime);
                        $startTime = $communicationfree->start_time;
                        $durationInSeconds = $endTime->diffInSeconds(
                            $startTime
                        );

                        // Calculate the duration in minutes and round up to the nearest minute
                        $durationtotal = ceil($durationInSeconds / 60);
                        $duration_time = $communicationfree->duration_time;
                        // Calculate the duration in minutes
                        if ($durationtotal >= $duration_time) {
                            $durationtotal = $duration_time;
                        }

                        if ($durationtotal < 3 && $durationtotal >= 0) {
                            $durationtotal = 3; // Set duration to 1 minute
                        }
                        $totalPrice = $communicationfree->total_price;
                        Communication::where("id", $id)->update([
                            "end_time" => $endTime,
                            "duration_time" => $durationtotal,
                            "total_price" => $totalPrice,
                            "call_count" => 0,
                            "order_count" => 1,
                        ]);
                        Astrologer::where(
                            "user_id",
                            $communicationfree->astrologer_id
                        )->increment("order_count");
                        $communication = Communication::where(
                            "id",
                            $id
                        )->first();

                        $astrologer = User::join(
                            "astrologers",
                            "users.id",
                            "=",
                            "astrologers.user_id"
                        )
                            ->where("users.id", $communication->astrologer_id)
                            ->select(
                                "users.*",
                                "astrologers.commision_percentage"
                            )
                            ->first();
                        $customer = User::where(
                            "id",
                            $communication->user_id
                        )->first();
                        $wallet = Wallet::where(
                            "user_id",
                            $communication->user_id
                        )
                            ->orderBy("id", "DESC")
                            ->first();
                        $price = $communication->total_price;
                        $userInfoId = $communication->info_id;
                        $communicationId = $id;
                        $newTotalValue = ($wallet->total_value ?? 0) - $price;
                        $randomNumber = Str::random(10);
                        // Create payment record
                        $check = Wallet::where(
                            "communication_id",
                            $communicationId
                        )->exists();
                        \Log::info(
                            "Latest Communication ID: " .
                                ($check->communication_id ?? "NULL") .
                                " | Current: " .
                                $communicationId
                        );
                        if (!$check) {
                            $payment = Wallet::create([
                                "communication_id" => $communicationId,
                                "user_id" => $customer->id,
                                "astrologer_id" => $astrologer->id,
                                "payment_type" => "debit",
                                "value" => $price,
                                "user_info_id" => $userInfoId,
                                "is_success" => 1,
                                "wallet_deducted" => $price,
                                "total_value" => $newTotalValue,
                                "payment_id" =>
                                "chat-NEW" .
                                    $randomNumber .
                                    "-" .
                                    ($wallet->id ?? $customer->id) .
                                    "",
                                "remark" =>
                                "chat with " . $astrologer->display_name ??
                                    $astrologer->name .
                                    " for " .
                                    $communication->duration_time .
                                    " minutes",
                            ]);

                            $wallet2 = Wallet::where(
                                "astrologer_id",
                                $communication->astrologer_id
                            )
                                ->whereNotNull("customer_d_id")
                                ->orderBy("id", "DESC")
                                ->first();

                            $price22 = $communication->total_price;
                            $price2 =
                                ($price22 * $astrologer->commision_percentage ??
                                    50) /
                                100;
                            $newTotalValue2 =
                                ($wallet2->total_value ?? 0) + $price2;
                            $payment2 = Wallet::create([
                                "communication_id" => $communicationId,
                                "customer_d_id" => $customer->id,
                                "astrologer_id" =>
                                $communicationfree->astrologer_id,
                                "payment_type" => "credit",
                                "value" => $price2,
                                "user_info_id" => $userInfoId,
                                "wallet_deducted" => $price2,
                                "is_success" => 1,
                                "total_value" => $newTotalValue2,
                                "payment_id" => $payment->payment_id,
                                "remark" =>
                                "chat with " .
                                    $customer->name .
                                    " for " .
                                    $communication->duration_time .
                                    " minutes",
                            ]);

                            User::where("id", $customer->id)->update([
                                "is_flag_free" => 1,
                            ]);
                        }
                    }
                } else {
                    $communication2 = Communication::where("id", $id)
                        ->where("total_price", "!=", 0)
                        ->first();
                    if ($communication2->end_time) {
                        return response()->json([
                            "status" => false,
                            "message" => "Already chat complete",
                        ]);
                    }
                    if ($communication2) {
                        $communicationsWithOrderCountZero = Communication::where(
                            "astrologer_id",
                            $communication2->astrologer_id
                        )
                            ->where("order_count", 0)
                            ->get();
                        $newWaitTime = "";
                        foreach (
                            $communicationsWithOrderCountZero
                            as $key => $comm
                        ) {
                            $commWallet = Wallet::where(
                                "user_id",
                                $comm->user_id
                            )
                                ->where("is_success", 1)
                                ->orderBy("id", "DESC")
                                ->first();

                            $co = Communication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 1)
                                ->where("id", $comm->id)
                                ->orderBy("id", "DESC") // ensure it's not the same communication

                                ->first();

                            if ($co) {
                                $newWaitTime = max(
                                    0,
                                    $comm->wait_time - $co->duration_time
                                );
                                Communication::where(
                                    "astrologer_id",
                                    $communication2->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $newWaitTime]);
                            }
                            if ($key == 1) {
                                Communication::where(
                                    "astrologer_id",
                                    $communication2->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => 0]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 1) {
                                $co1 = Communication::where("id", $newWaitTime)
                                    ->orderBy("id", "DESC")
                                    ->first();
                                $wait_t = $co1->wait_time + $co1->duration_time;

                                Communication::where(
                                    "astrologer_id",
                                    $communication2->astrologer_id
                                )
                                    ->where("order_count", 0)
                                    ->where("id", $comm->id)
                                    ->update(["wait_time" => $wait_t]);

                                $newWaitTime = $comm->id;
                            }
                        }

                        $endTime = now();
                        $startTime = $communication2->start_time;
                        $durationInSeconds = $endTime->diffInSeconds(
                            $startTime
                        );

                        // Calculate the duration in minutes and round up to the nearest minute
                        $durationtotal = ceil($durationInSeconds / 60);
                        if ($durationtotal == 0) {
                            $durationtotal = 1;
                        }
                        $duration_time = $communication2->duration_time;
                        // Calculate the duration in minutes
                        if ($durationtotal >= $duration_time) {
                            $durationtotal = $duration_time;
                        }
                        $commDurationTime =
                            $durationtotal * $communication2->total_price;
                        Communication::where("id", $id)->update([
                            "end_time" => $endTime,
                            "duration_time" => $durationtotal,
                            "total_price" => $commDurationTime,
                            "call_count" => 0,
                            "order_count" => 1,
                        ]);

                        Astrologer::where(
                            "user_id",
                            $communication2->astrologer_id
                        )->increment("order_count");
                        $communication = Communication::where(
                            "id",
                            $id
                        )->first();

                        $astrologer = User::join(
                            "astrologers",
                            "users.id",
                            "=",
                            "astrologers.user_id"
                        )
                            ->where("users.id", $communication->astrologer_id)
                            ->select(
                                "users.*",
                                "astrologers.commision_percentage"
                            )
                            ->first();
                        $customer = User::where(
                            "id",
                            $communication->user_id
                        )->first();
                        $wallet = Wallet::where(
                            "user_id",
                            $communication->user_id
                        )
                            ->orderBy("id", "DESC")
                            ->first();
                        $price = $communication->total_price;
                        $userInfoId = $communication->info_id;
                        $communicationId = $id;
                        $newTotalValue = ($wallet->total_value ?? 0) - $price;
                        $randomNumber = Str::random(10);
                        // Create payment record
                        $check = Wallet::where(
                            "communication_id",
                            $communicationId
                        )->exists();
                        \Log::info(
                            "Latest Communication ID: " .
                                ($check->communication_id ?? "NULL") .
                                " | Current: " .
                                $communicationId
                        );
                        if (!$check) {
                            $payment = Wallet::create([
                                "communication_id" => $communicationId,
                                "user_id" => $customer->id,
                                "astrologer_id" => $astrologer->id,
                                "payment_type" => "debit",
                                "value" => $price,
                                "user_info_id" => $userInfoId,
                                "wallet_deducted" => $price,
                                "is_success" => 1,
                                "total_value" => $newTotalValue,
                                "payment_id" =>
                                "chat-NEW" .
                                    $randomNumber .
                                    "-" .
                                    ($wallet->id ?? $customer->id) .
                                    "",
                                "remark" =>
                                "chat with " . $astrologer->display_name ??
                                    $astrologer->name .
                                    " for " .
                                    $communication->duration_time .
                                    " minutes",
                            ]);

                            $wallet2 = Wallet::where(
                                "astrologer_id",
                                $communication->astrologer_id
                            )
                                ->whereNotNull("customer_d_id")
                                ->orderBy("id", "DESC")
                                ->first();
                            $price22 = $communication->total_price;
                            $price2 =
                                ($price22 * $astrologer->commision_percentage ??
                                    50) /
                                100;
                            $newTotalValue2 =
                                ($wallet2->total_value ?? 0) + $price2;
                            $payment2 = Wallet::create([
                                "communication_id" => $communicationId,
                                "customer_d_id" => $customer->id,
                                "astrologer_id" =>
                                $communication2->astrologer_id,
                                "payment_type" => "credit",
                                "value" => $price2,
                                "user_info_id" => $userInfoId,
                                "wallet_deducted" => $price2,
                                "is_success" => 1,
                                "total_value" => $newTotalValue2,
                                "payment_id" => $payment->payment_id,
                                "remark" =>
                                "chat with " .
                                    $customer->name .
                                    " for " .
                                    $communication->duration_time .
                                    " minutes",
                            ]);
                        }
                    }
                }
                return response()->json([
                    "status" => true,
                    "communication" => $communication,
                ]);
            } catch (\Exception $e) {
                \Log::error("Exception: " . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }
    public function sendEndByChatNotification(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = ["communication_id" => "required"];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");
                $communication = Communication::where("id", $id)->first();
                $astrologer = User::join(
                    "astrologers",
                    "users.id",
                    "=",
                    "astrologers.user_id"
                )
                    ->where("users.id", $communication->astrologer_id)
                    ->select("users.*", "astrologers.commision_percentage")
                    ->first();
                $customer = User::where("id", $communication->user_id)->first();

                $userListInfo = UserInfo::where(
                    "id",
                    $communication->info_id
                )->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        "message" => [
                            "token" => $customer->device_token,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" => "chat-end",
                                "user_type" => "customer",
                                "communicationId" => $id,
                                "info_id" => (string) $communication->info_id,
                                "astrologerId" =>
                                (string) $communication->astrologer_id,
                                "customerId" =>
                                (string) $communication->user_id,
                                "image" => $customer->avatar,
                                "orderId" => $communication->order_id,
                                "name" =>
                                $astrologer->display_name ??
                                    $astrologer->name,
                                "duration" => $communication->duration_time,
                                "name" =>
                                $userListInfo->first_name .
                                    " " .
                                    $userListInfo->last_name,
                                "dob" => $userListInfo->dob,
                                "dob_place" => $userListInfo->dob_place,
                                "gender" => $userListInfo->gender,
                                "dob_time" => $userListInfo->dob_time,
                                "lon" => $userListInfo->lon,
                                "lat" => $userListInfo->lat,
                                "rashi" => $userListInfo->rashi ?? "",
                            ],
                            "android" => ["priority" => "high"],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" => "chat-end",
                                            "user_type" => "customer",
                                            "communicationId" => $id,
                                            "info_id" =>
                                            (string) $communication->info_id,
                                            "astrologerId" =>
                                            (string) $communication->astrologer_id,
                                            "customerId" =>
                                            (string) $communication->user_id,
                                            "image" => $customer->avatar,
                                            "orderId" =>
                                            $communication->order_id,
                                            "name" =>
                                            $astrologer->display_name ??
                                                $astrologer->name,
                                            "duration" =>
                                            $communication->duration_time,
                                            "name" =>
                                            $userListInfo->first_name .
                                                " " .
                                                $userListInfo->last_name,
                                            "dob" => $userListInfo->dob,
                                            "dob_place" =>
                                            $userListInfo->dob_place,
                                            "gender" => $userListInfo->gender,
                                            "dob_time" =>
                                            $userListInfo->dob_time,
                                            "lon" => $userListInfo->lon,
                                            "lat" => $userListInfo->lat,
                                            "rashi" =>
                                            $userListInfo->rashi ?? "",
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];

                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);

                    $communicationWait = Communication::where(
                        "astrologer_id",
                        $communication->astrologer_id
                    )
                        ->orderBy("id", "asc")
                        ->whereNull("end_time")
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where(
                            "id",
                            $communicationWait->astrologer_id
                        )->first();
                        $customer = User::where(
                            "id",
                            $communicationWait->user_id
                        )->first();
                        $UserInfo = UserInfo::where(
                            "id",
                            $communicationWait->info_id
                        )->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $astrologer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }

                        if ($customer && !empty($customer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $customer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        "message" => [
                            "token" => $astrologer->device_token,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" => "chat-end",
                                "communicationId" => $id,
                                "user_type" => "astrologer",
                                "info_id" => (string) $communication->info_id,
                                "astrologerId" =>
                                (string) $communication->astrologer_id,
                                "customerId" =>
                                (string) $communication->user_id,
                                "image" => $astrologer->avatar,
                                "orderId" => $communication->order_id,
                                "name" =>
                                $astrologer->display_name ??
                                    $astrologer->name,
                                "duration" => $communication->duration_time,
                                "name" =>
                                $userListInfo->first_name .
                                    " " .
                                    $userListInfo->last_name,
                                "dob" => $userListInfo->dob,
                                "dob_place" => $userListInfo->dob_place,
                                "gender" => $userListInfo->gender,
                                "dob_time" => $userListInfo->dob_time,
                                "lon" => $userListInfo->lon,
                                "lat" => $userListInfo->lat,
                                "rashi" => $userListInfo->rashi ?? "",
                            ],
                            "android" => ["priority" => "high"],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" => "chat-end",
                                            "communicationId" => $id,
                                            "user_type" => "astrologer",
                                            "info_id" =>
                                            (string) $communication->info_id,
                                            "astrologerId" =>
                                            (string) $communication->astrologer_id,
                                            "customerId" =>
                                            (string) $communication->user_id,
                                            "image" => $astrologer->avatar,
                                            "orderId" =>
                                            $communication->order_id,
                                            "name" =>
                                            $astrologer->display_name ??
                                                $astrologer->name,
                                            "duration" =>
                                            $communication->duration_time,
                                            "name" =>
                                            $userListInfo->first_name .
                                                " " .
                                                $userListInfo->last_name,
                                            "dob" => $userListInfo->dob,
                                            "dob_place" =>
                                            $userListInfo->dob_place,
                                            "gender" => $userListInfo->gender,
                                            "dob_time" =>
                                            $userListInfo->dob_time,
                                            "lon" => $userListInfo->lon,
                                            "lat" => $userListInfo->lat,
                                            "rashi" =>
                                            $userListInfo->rashi ?? "",
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];

                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);

                    $communicationWait = Communication::where(
                        "astrologer_id",
                        $communication->astrologer_id
                    )
                        ->orderBy("id", "asc")
                        ->whereNull("end_time")
                        ->first();
                    // dd(   $communicationWait);
                    if ($communicationWait) {
                        $astrologer = User::where(
                            "id",
                            $communicationWait->astrologer_id
                        )->first();
                        $customer = User::where(
                            "id",
                            $communicationWait->user_id
                        )->first();
                        $UserInfo = UserInfo::where(
                            "id",
                            $communicationWait->info_id
                        )->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $astrologer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }
                        if ($customer && !empty($customer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $customer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                }

                return response()->json([
                    "status" => true,
                    "communication" => $communication,
                ]);
            } catch (\Exception $e) {
                \Log::error("Exception: " . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }
    private function sendFirstMessageEnd($id, $request, $astrologer)
    {
        if ($request->user_type == "astrologer") {
            $common1 = Communication::find($id);
            $userListInfo = UserInfo::where("id", $common1->info_id)->first();
            $attachment = null;
            $attachment_title = null;
            $astrologerMessage = Chatify::newMessage([
                "from_id" => $common1->astrologer_id,
                "to_id" => $common1->user_id,
                "body" =>
                $astrologer->display_name . "Ended the Chat" ??
                    $astrologer->name . "Ended the Chat",
                "attachment" => $attachment
                    ? json_encode([
                        "new_name" => $attachment,
                        "old_name" => htmlentities(
                            trim($attachment_title),
                            ENT_QUOTES,
                            "UTF-8"
                        ),
                        "type" => "image",
                    ])
                    : null,
            ]);

            if ($common1->astrologer_id != $common1->user_id) {
                $astrologerMessageData = [
                    "id" => $astrologerMessage->id,
                    "from_id" => $common1->astrologer_id,
                    "to_id" => $common1->user_id,
                    "attachment" => $attachment,
                    "message" =>
                    $astrologer->display_name ??
                        $astrologer->name . "Ended the Chat",
                    "reference_id" => $request->input("reference_id"),
                    "chat_info_id" => $common1->info_id,
                    "timeAgo" => "1 second ago",
                    "created_at" => date("Y-m-d H:i:s"),
                    "isSender" => true,
                    "message_type" => "bot",
                    "seen" => null,
                ];

                Chatify::push(
                    "private-chatify." . $common1->user_id,
                    "messaging",
                    [
                        "from_id" => $common1->astrologer_id,
                        "to_id" => $common1->user_id,
                        "message" => Chatify::messageCard(
                            $astrologerMessageData,
                            true
                        ),
                    ]
                );

                DB::table("ch_messages")
                    ->where("id", $astrologerMessage->id)
                    ->update([
                        "reference_id" => $request->input("reference_id"),
                        "chat_info_id" => $common1->info_id,
                        "body" =>
                        $astrologer->display_name . "Ended the Chat" ??
                            $astrologer->name . "Ended the Chat",
                        "message_type" => "bot",
                    ]);
            }
        } else {
            $common1 = Communication::find($id);
            $userListInfo = UserInfo::where("id", $common1->info_id)->first();
            $attachment = null;
            $attachment_title = null;
            $astrologerMessage = Chatify::newMessage([
                "from_id" => $common1->astrologer_id,
                "to_id" => $common1->user_id,
                "body" =>
                $userListInfo->first_name .
                    " " .
                    $userListInfo->last_name .
                    "Ended the Chat",
                "attachment" => $attachment
                    ? json_encode([
                        "new_name" => $attachment,
                        "old_name" => htmlentities(
                            trim($attachment_title),
                            ENT_QUOTES,
                            "UTF-8"
                        ),
                        "type" => "image",
                    ])
                    : null,
            ]);

            if ($common1->astrologer_id != $common1->user_id) {
                $astrologerMessageData = [
                    "id" => $astrologerMessage->id,
                    "from_id" => $common1->astrologer_id,
                    "to_id" => $common1->user_id,
                    "attachment" => $attachment,
                    "message" =>
                    $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name .
                        "Ended the Chat",
                    "reference_id" => $request->input("reference_id"),
                    "chat_info_id" => $common1->info_id,
                    "timeAgo" => "1 second ago",
                    "created_at" => date("Y-m-d H:i:s"),
                    "isSender" => true,
                    "message_type" => "bot",
                    "seen" => null,
                ];

                Chatify::push(
                    "private-chatify." . $common1->user_id,
                    "messaging",
                    [
                        "from_id" => $common1->astrologer_id,
                        "to_id" => $common1->user_id,
                        "message" => Chatify::messageCard(
                            $astrologerMessageData,
                            true
                        ),
                    ]
                );

                DB::table("ch_messages")
                    ->where("id", $astrologerMessage->id)
                    ->update([
                        "reference_id" => $request->input("reference_id"),
                        "chat_info_id" => $common1->info_id,
                        "body" =>
                        $userListInfo->first_name .
                            " " .
                            $userListInfo->last_name .
                            " Ended the Chat",
                        "message_type" => "bot",
                    ]);
            }
        }
    }
    public function waitListUserFirst(Request $request)
    {
        // dd('sdafa');
        if ($request->isMethod("post")) {
            try {
                $userId = $request->input("astrologer_id");

                $communicationIds = Communication::where(
                    "astrologer_id",
                    $userId
                )
                    ->whereIn("order_count", [0, 2])
                    ->orderBy("id", "desc")
                    ->pluck("user_id")
                    ->unique()
                    ->toArray();

                // dd($communicationIds);
                if (empty($communicationIds)) {
                    return response()->json([
                        "status" => false,
                        "user" => null,
                    ]);
                }

                $row = DB::table("users")
                    ->join(
                        "communications",
                        "users.id",
                        "=",
                        "communications.user_id"
                    )
                    ->join(
                        "user_infos",
                        "user_infos.id",
                        "=",
                        "communications.info_id"
                    )
                    ->leftJoin("connect_lists", function ($join) {
                        $join->on(
                            "connect_lists.communication_id",
                            "=",
                            "communications.id"
                        );
                    })
                    ->whereIn("users.id", $communicationIds)
                    ->where("users.status", 1)
                    ->where("users.user_type", 2)
                    ->whereIn("communications.order_count", [0, 2])
                    ->select(
                        "users.id as user_id",
                        "users.avatar",
                        "users.display_name",
                        "communications.id as communication_id",
                        "communications.order_id",
                        "communications.order_count",
                        "communications.duration_time",
                        "communications.start_time",
                        "communications.update_start_time",
                        "communications.wait_time",
                        "communications.is_freechat",
                        "communications.type",
                        "communications.created_at",
                        "user_infos.id as u_id",
                        "user_infos.user_id as info_user_id",
                        "user_infos.first_name",
                        "user_infos.last_name",
                        "user_infos.gender",
                        "user_infos.dob",
                        "user_infos.dob_place",
                        "user_infos.dob_time",
                        "user_infos.lat",
                        "user_infos.lon",
                        "user_infos.rashi",
                        "user_infos.not_exact_dob_time",
                        "connect_lists.connect_token",
                        "connect_lists.channel_name"
                    )
                    ->orderByRaw(
                        "FIELD(users.id, " .
                            implode(",", $communicationIds) .
                            ")"
                    )
                    ->first();

                if (!$row) {
                    return response()->json([
                        "status" => false,
                        "user" => null,
                    ]);
                }

                $user = (object) [
                    "id" => $row->user_id,
                    "name" => trim($row->first_name . " " . $row->last_name),
                    "avatar" => filter_var($row->avatar, FILTER_VALIDATE_URL)
                        ? $row->avatar
                        : url("uploads/customer/" . $row->avatar),
                    "display_name" => $row->display_name,
                    "user_type" => 2,
                    "customer" => (object) [
                        "user_id" => $row->info_user_id ?? "",
                        "astrologer_id" => $userId ?? "",
                        "id" => (int) $row->u_id ?? 0,
                        "customer_name" => trim(
                            $row->first_name . " " . $row->last_name
                        ),
                        "gender" => $row->gender,
                        "dob" => $row->dob ?? "",
                        "dob_place" => $row->dob_place,
                        "dob_time" => $row->dob_time,
                        "lat" => (string) $row->lat,
                        "lon" => (string) $row->lon,
                        "rashi" => $row->rashi ?? "",
                        "not_exact_dob_time" =>
                        (string) $row->not_exact_dob_time,
                        "token_no" => (string) $row->communication_id,
                        "info_id" => $row->u_id,
                        "status" => (string) $row->order_count,
                        "OrderId" => $row->order_id,
                        "duration_time" => $row->duration_time,
                        "start_time" => $row->start_time ?? "",
                        "update_start_time" => $row->update_start_time ?? "",
                        "wait_time" => $row->wait_time,
                        "is_freechat" => (string) $row->is_freechat,
                        "type" => $row->type,
                        "created_at" => $row->created_at,
                        "token" =>
                        $row->order_count == "2" &&
                            in_array($row->type, ["call", "video"])
                            ? $row->connect_token
                            : "",
                        "channel" =>
                        $row->order_count == "2" &&
                            in_array($row->type, ["call", "video"])
                            ? $row->channel_name
                            : "",
                    ],
                ];

                return response()->json(["status" => true, "user" => $user]);
            } catch (\Exception $e) {
                return response()->json([
                    "status" => false,
                    "message" => "Operation failed. Please try again later.",
                    "cause" => $e->getMessage(),
                ]);
            }
        }
    }
    //chat end
    public function acceptByAstrologer(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = [
                    "accept_by_astrologer" => "required",
                    "communication_id" => "required",
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");
                $accept_by_astrologer = $request->input("accept_by_astrologer");

                $communication = Communication::where("id", $id)->first();

                if (!$communication) {
                    return response()->json([
                        "status" => false,
                        "message" => "Communication not found",
                    ]);
                }
                if (
                    $communication->end_time != null ||
                    $communication->order_count == 1
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "You have completed your chat",
                    ]);
                }
                $common = Communication::Where("id", $id)->Update([
                    "accept_by_astrologer" => $accept_by_astrologer ?? 1,
                    "call_count" => 1,
                ]);

                // $communication = Communication::where('id', $id)->first();
                $astrologer = Astrologer::where(
                    "user_id",
                    $communication->astrologer_id
                )->first();
                if ($astrologer) {
                    $pricePerMinute =
                        $astrologer->chat_discount_price != 0
                        ? $astrologer->chat_discount_price
                        : $astrologer->chat_price;
                }
                // dd( $pricePerMinute);
                $token = [];
                $common1 = Communication::find($id);
                if ($common1) {
                    $user = User::where("id", $common1->user_id)->first();
                    $user2 = User::join(
                        "astrologers",
                        "users.id",
                        "=",
                        "astrologers.user_id"
                    )
                        ->where("users.id", $common1->astrologer_id)
                        ->select("users.*", "astrologers.display_name")
                        ->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                $userListInfo = UserInfo::where(
                    "id",
                    $common1->info_id
                )->first();

                $message = [
                    "name" =>
                    $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name,
                    "dob" => $userListInfo->dob,
                    "dob_place" => $userListInfo->dob_place,
                    "gender" => $userListInfo->gender,
                    "dob_time" => $userListInfo->dob_time,
                    "lon" => $userListInfo->lon,
                    "lat" => $userListInfo->lat,
                    "rashi" => $userListInfo->rashi,
                ];

                $newData = [
                    "type" => "Accept",
                    "is_waitlist_empty" => (string) true,
                    "user_id" => (string) $communication->user_id,
                    "communicationId" => $id,
                    "info_id" => (string) $communication->info_id,
                    "image" => $user2->avatar,
                    "astrologerName" => $user2->display_name ?? $user2->name,
                    "chat_price" => (string) $pricePerMinute,
                    "astrologer_id" => (string) $user2->id,
                    "orderId" => $communication->order_id,
                    "is_freechat" => (string) $communication->is_freechat,
                    "duration_time" => $communication->duration_time,
                    "info" => json_encode($message),
                ];

                return response()->json([
                    "status" => true,
                    "accept_by_astrologer" => $common,
                    "data" => $newData,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error("Exception: " . $e->getMessage());

                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }
    public function acceptByAstrologerNotification(Request $request)
    {
        // var_dump($request->all());
        if ($request->isMethod("post")) {
            try {
                $rules = [
                    "accept_by_astrologer" => "required",
                    "communication_id" => "required",
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");
                $accept_by_astrologer = $request->input("accept_by_astrologer");

                $communication = Communication::where("id", $id)->first();

                if (!$communication) {
                    return response()->json([
                        "status" => false,
                        "message" => "Communication not found",
                    ]);
                }
                if (
                    $communication->end_time != null ||
                    $communication->order_count == 1
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "You have completed your chat",
                    ]);
                }

                $astrologer = Astrologer::where(
                    "user_id",
                    $communication->astrologer_id
                )->first();
                if ($astrologer) {
                    $pricePerMinute =
                        $astrologer->chat_discount_price != 0
                        ? $astrologer->chat_discount_price
                        : $astrologer->chat_price;
                }

                $token = [];
                $common1 = Communication::find($id);
                if ($common1) {
                    $user = User::where("id", $common1->user_id)->first();
                    $user2 = User::join(
                        "astrologers",
                        "users.id",
                        "=",
                        "astrologers.user_id"
                    )
                        ->where("users.id", $common1->astrologer_id)
                        ->select("users.*", "astrologers.display_name")
                        ->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                $userListInfo = UserInfo::where(
                    "id",
                    $common1->info_id
                )->first();

                $message = [
                    "name" =>
                    $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name,
                    "dob" => $userListInfo->dob,
                    "dob_place" => $userListInfo->dob_place,
                    "gender" => $userListInfo->gender,
                    "dob_time" => $userListInfo->dob_time,
                    "lon" => $userListInfo->lon,
                    "lat" => $userListInfo->lat,
                    "rashi" => $userListInfo->rashi,
                ];

                $messageData = [
                    "message" => [
                        "token" => $user->device_token,
                        "notification" => [
                            "title" => "Jyotish",
                            "body" => "You have a new message",
                        ],
                        "data" => [
                            "type" => "accept",
                            "is_waitlist_empty" => (string) true,
                            "user_id" => (string) $communication->user_id,
                            "communicationId" => $id,
                            "info_id" => (string) $communication->info_id,
                            "image" => $user2->avatar,
                            "astrologerName" =>
                            $user2->display_name ?? $user2->name,
                            "chat_price" => (string) $pricePerMinute,
                            "astrologer_id" => (string) $user2->id,
                            "orderId" => $communication->order_id,
                            "is_freechat" =>
                            (string) $communication->is_freechat,
                            "duration_time" => $communication->duration_time,
                            "info" => json_encode($message),
                        ],
                    ],
                ];

                $customerFCMService = new CustomerFCMService();
                $customerFCMService->sendMessage($messageData);
                return response()->json(["status" => true, "data" => $common1]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error("Exception: " . $e->getMessage());

                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }

    public function acceptByCustomer(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = [
                    "accept_by_customer" => "required",
                    "communication_id" => "required",
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");
                $accept_by_customer = $request->input("accept_by_customer");

                $communication1 = Communication::where("id", $id)->first();

                if (!$communication1) {
                    return response()->json([
                        "status" => false,
                        "message" => "Communication not found",
                    ]);
                }
                if (
                    $communication1->end_time != null ||
                    $communication1->order_count == 1
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "You have completed your chat",
                    ]);
                }
                $astrologer = User::join(
                    "astrologers",
                    "users.id",
                    "=",
                    "astrologers.user_id"
                )
                    ->where("users.id", $communication1->astrologer_id)
                    ->select("users.*", "astrologers.display_name")
                    ->first();
                $customer = User::find($communication1->user_id);
                if (!$astrologer || !$customer) {
                    return response()->json([
                        "status" => false,
                        "message" => "Astrologer or Customer not found",
                    ]);
                }
                Communication::where("id", $id)->update([
                    "order_count" => 2,
                    "accept_by_customer" => $accept_by_customer,
                    "start_time" => now(),
                ]);
                $common1 = Communication::find($id);
                if (!$common1) {
                    \Log::error("Communication not found for ID: " . $id);
                    return;
                }

                $userListInfo = User::join(
                    "user_infos",
                    "users.id",
                    "=",
                    "user_infos.user_id"
                )
                    ->where("user_infos.id", $common1->info_id)
                    ->select("user_infos.*", "users.avatar")
                    ->first();
                // $userListInfo = UserInfo::find();
                if ($common1->accept_by_customer != 1) {
                    $this->sendFirstMessageStart($id, $request, $astrologer);
                }

                $b = [
                    "communication_id" => $request->input(
                        "communication_id",

                    ),
                ];
                // $channelName = $request->input("channelName");
                // $eventName = $request->input("eventName");

                // event(new StartChat($b, $channelName, $eventName));

                return response()->json([
                    "status" => true,
                    "message" => "Chat accepted successfully",
                    "communication" => $communication1,
                    "info" => $userListInfo,
                ]);
            } catch (\Exception $e) {
                \Log::error("Exception: " . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception at line " . $e->getLine(),
                    "message2" => $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }
    public function acceptByCustomerNotification(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = [
                    "accept_by_customer" => "required",
                    "communication_id" => "required",
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");
                $accept_by_customer = $request->input("accept_by_customer");

                $communication1 = Communication::where("id", $id)->first();

                if (!$communication1) {
                    return response()->json([
                        "status" => false,
                        "message" => "Communication not found",
                    ]);
                }
                if (
                    $communication1->end_time != null ||
                    $communication1->order_count == 1
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "You have completed your chat",
                    ]);
                }
                $astrologer = User::join(
                    "astrologers",
                    "users.id",
                    "=",
                    "astrologers.user_id"
                )
                    ->where("users.id", $communication1->astrologer_id)
                    ->select("users.*", "astrologers.display_name")
                    ->first();
                $customer = User::find($communication1->user_id);
                if (!$astrologer || !$customer) {
                    return response()->json([
                        "status" => false,
                        "message" => "Astrologer or Customer not found",
                    ]);
                }
                Communication::where("id", $id)->update([
                    "order_count" => 2,
                    "accept_by_customer" => $accept_by_customer ?? 1,
                    "start_time" => now(),
                ]);

                $common1 = Communication::find($id);
                if ($common1->accept_by_customer != 1) {
                    $this->sendFirstMessageStart($id, $request, $astrologer);
                    $this->sendNotificationStart($id, $communication1, $customer);
                }

                $b = [
                    "communication_id" => $request->input(
                        "communication_id",
                        ""
                    ),
                ];
                // $channelName = $request->input("channelName");
                // $eventName = $request->input("eventName");

                // event(new StartChat($b, $channelName, $eventName));

                return response()->json([
                    "status" => true,
                    "message" => "Chat accepted successfully",
                    "communication" => $communication1,
                ]);
            } catch (\Exception $e) {
                \Log::error("Exception: " . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception at line " . $e->getLine(),
                    "message2" => $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }
    private function sendFirstMessageStart($id, $request, $astrologer)
    {
        $common1 = Communication::find($id);
        $userListInfo = UserInfo::where("id", $common1->info_id)->first();
        $attachment = null;
        $attachment_title = null;
        $message = Chatify::newMessage([
            "from_id" => $common1->user_id,
            "to_id" => $common1->astrologer_id,
            "body" => $request->input("body"),
            "attachment" => $attachment
                ? json_encode([
                    "new_name" => $attachment,
                    "old_name" => htmlentities(
                        trim($attachment_title),
                        ENT_QUOTES,
                        "UTF-8"
                    ),
                    "type" => "image", // Assuming the attachment type is always 'image'
                ])
                : null,
        ]);

        if ($common1->user_id != $common1->astrologer_id) {
            $messageData = [
                "id" => $message->id,
                "from_id" => $common1->user_id,
                "to_id" => $common1->astrologer_id,
                "attachment" => $attachment,
                "message" => $request->input("body"),
                "reference_id" => $request->input("reference_id"),
                "chat_info_id" => $common1->info_id,
                "timeAgo" => "1 second ago",
                "created_at" => date("Y-m-d H:i:s"),
                "isSender" => true,
                "seen" => null,
            ];

            // Push the message to the appropriate channel
            Chatify::push(
                "private-chatify." . $common1->astrologer_id,
                "messaging",
                [
                    "from_id" => $common1->user_id,
                    "to_id" => $common1->astrologer_id,
                    "message" => Chatify::messageCard($messageData, true),
                ]
            );

            // Update the first message with user details
            DB::table("ch_messages")
                ->where("id", $message->id)
                ->update([
                    "reference_id" => $request->input("reference_id"),
                    "chat_info_id" => $common1->info_id,
                    "message_type" => "bot",
                    "body" =>
                    "Hi, " .
                        ($astrologer->display_name ?? $astrologer->name) .
                        "\n" .
                        "Below are my details:" .
                        "\n" .
                        "Name: " .
                        $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name .
                        "\n" .
                        "Gender: " .
                        $userListInfo->gender .
                        "\n" .
                        "DOB: " .
                        $userListInfo->dob .
                        "\n" .
                        "TOB: " .
                        $userListInfo->dob_time .
                        "\n" .
                        "Address: " .
                        $userListInfo->dob_place,
                ]);
        }
        $astrologerMessage = Chatify::newMessage([
            "from_id" => $common1->astrologer_id,
            "to_id" => $common1->user_id,
            "body" =>
            "Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile",
            "attachment" => $attachment
                ? json_encode([
                    "new_name" => $attachment,
                    "old_name" => htmlentities(
                        trim($attachment_title),
                        ENT_QUOTES,
                        "UTF-8"
                    ),
                    "type" => "image", // Assuming the attachment type is always 'image'
                ])
                : null,
        ]);

        if ($common1->astrologer_id != $common1->user_id) {
            $astrologerMessageData = [
                "id" => $astrologerMessage->id,
                "from_id" => $common1->astrologer_id,
                "to_id" => $common1->user_id,
                "attachment" => $attachment,
                "message" =>
                "Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile",
                "reference_id" => $request->input("reference_id"),
                "chat_info_id" => $common1->info_id,
                "timeAgo" => "1 second ago",
                "created_at" => date("Y-m-d H:i:s"),
                "isSender" => true,
                "message_type" => "bot",
                "seen" => null,
            ];

            // Push the astrologer's message to the appropriate channel
            Chatify::push("private-chatify." . $common1->user_id, "messaging", [
                "from_id" => $common1->astrologer_id,
                "to_id" => $common1->user_id,
                "message" => Chatify::messageCard($astrologerMessageData, true),
            ]);

            // Update the first message with the astrologer's welcome message
            DB::table("ch_messages")
                ->where("id", $astrologerMessage->id)
                ->update([
                    "reference_id" => $request->input("reference_id"),
                    "chat_info_id" => $common1->info_id,
                    "message_type" => "bot",
                    "body" =>
                    "Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile",
                ]);
        }
        // }
    }
    private function sendNotificationStart($id, $communication1, $customer)
    {
        $common1 = Communication::find($id);
        if (!$common1) {
            \Log::error("Communication not found for ID: " . $id);
            return;
        }

        $astrologer = User::join(
            "astrologers",
            "users.id",
            "=",
            "astrologers.user_id"
        )
            ->where("users.id", $common1->astrologer_id)
            ->select("users.*", "astrologers.display_name")
            ->first();

        if ($astrologer) {
            $token[] = $astrologer->device_token;
        } else {
            \Log::error("Astrologer not found for communication ID: " . $id);
            return;
        }

        $userListInfo = UserInfo::find($common1->info_id);
        $messageData = [
            "message" => [
                "token" => $astrologer->device_token,
                "notification" => [
                    "title" => "Jyotish",
                    "body" => "You have a new message",
                ],
                "data" => [
                    "type" => "Chat",
                    "communicationId" => $id,
                    "info_id" => (string) $common1->info_id,
                    "astrologerId" => (string) $common1->astrologer_id,
                    "duration" => (string) $common1->duration_time,
                    "customerName" =>
                    (string) $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name,
                    "customerId" => (string) $common1->user_id,
                    "DOB" => (string) $userListInfo->dob,
                    "is_freechat" => (string) $common1->is_freechat,
                    "TOB" => (string) $userListInfo->dob_time,
                    "OrderId" => (string) $common1->order_id,
                    "POB" => (string) $userListInfo->dob_place,
                    "gender" => (string) $userListInfo->gender,
                    "created_at" => (string) $common1->created_at,
                    "lon" => $userListInfo->lon ?? "",
                    "lat" => $userListInfo->lat ?? "",
                    "rashi" => $userListInfo->rashi ?? "",
                    "customerImage" => $customer->avatar,
                ],
            ],
        ];

        $astrologerFCMService = new AstrologerFCMService();
        $astrologerFCMService->sendMessage($messageData);
    }

    public function acceptByAstrologerCall(Request $request)
    {
        try {
            $rules = [
                "accept_by_astrologer" => "required",
                "communication_id" => "required",
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    "status" => false,
                    "errors" => $validation->errors(),
                ]);
            }

            // Extracting inputs from the request
            $id = $request->input("communication_id");
            $accept_by_astrologer = $request->input("accept_by_astrologer");

            $communication = Communication::where("id", $id)->first();

            if (!$communication) {
                return response()->json([
                    "status" => false,
                    "message" => "Communication not found",
                ]);
            }
            if (
                $communication->end_time != null ||
                $communication->order_count == 1
            ) {
                return response()->json([
                    "status" => false,
                    "message" => "You have completed your chat",
                ]);
            }

            $updatedCommunication = Communication::where("id", $id)->update([
                "accept_by_astrologer" => $accept_by_astrologer,
                // 'call_count' => DB::raw('call_count + 1'),
                "call_count" => 1,
            ]);

            $astrologer = Astrologer::where(
                "user_id",
                $communication->astrologer_id
            )->first();

            if ($astrologer) {
                $pricePerMinute =
                    $astrologer->call_discount_price != 0
                    ? $astrologer->call_discount_price
                    : $astrologer->call_price;
            }
            // Check if the update was successful
            if ($updatedCommunication) {
                // Fetch the communication details
                $communication = Communication::find($id);
                $customer = User::find($communication->user_id);
                // dd( $customer);// Fetching customer details
                $astrologer = User::find($communication->astrologer_id);
                // Initialize cURL session
                $ch = curl_init();
                // Set cURL options
                curl_setopt(
                    $ch,
                    CURLOPT_URL,
                    "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                );
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                // Execute cURL session
                $output = curl_exec($ch);
                // Close cURL session
                curl_close($ch);
                // Decode the JSON response
                $data = json_decode($output);

                $insert_id = DB::table("connect_lists")->insertGetId([
                    "astrologer_id" => $astrologer->id,
                    "communication_id" => $id,
                    "user_id" => $customer->id, // Corrected to use customer's ID
                    "connect_token" => $data->token,
                    "channel_name" => $data->channelName,
                    "type" => "call",
                    "created_at" => now(), // Use Laravel's helper function for current timestamp
                ]);
                // Fetch the inserted record
                $live = DB::table("connect_lists")
                    ->where("id", $insert_id)
                    ->first();

                // $common2 = Communication::find($id);
                $common1 = DB::table("connect_lists")
                    ->where("communication_id", $id)
                    ->first();
                $token = [];
                if ($common1) {
                    $user = User::where("id", $common1->user_id)->first();
                    $user2 = User::join(
                        "astrologers",
                        "users.id",
                        "=",
                        "astrologers.user_id"
                    )
                        ->where("users.id", $common1->astrologer_id)
                        ->select("users.*", "astrologers.display_name")
                        ->first();
                    // $user2 = User::where('id', $common1->astrologer_id)->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                // dd($user->device_token);
                $userListInfo = UserInfo::where(
                    "id",
                    $communication->info_id
                )->first();

                $message = [
                    "name" =>
                    $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name,
                    "dob" => $userListInfo->dob,
                    "dob_place" => $userListInfo->dob_place,
                    "gender" => $userListInfo->gender,
                    "dob_time" => $userListInfo->dob_time,
                    "lon" => $userListInfo->lon,
                    "lat" => $userListInfo->lat,
                    "rashi" => $userListInfo->rashi,
                ];

                $data = [
                    "type" => "Call",
                    "communicationId" => $id,
                    "info_id" => (string) $communication->info_id,
                    "astrologerId" => (string) $communication->astrologer_id,
                    "customerId" => (string) $communication->user_id,
                    "image" => $astrologer->avatar,
                    "orderId" => $communication->order_id,
                    "name" => $user2->display_name ?? $user2->name,
                    "duration" => $communication->duration_time,
                    "token" => $live->connect_token,
                    "channel" => $live->channel_name,
                    "call_price" => (string) $pricePerMinute,
                    "info" => json_encode($message),
                ];
                $combined = array_merge(
                    is_array($updatedCommunication)
                        ? $updatedCommunication
                        : [],
                    is_array($data) ? $data : [],
                    is_array($live) ? $live : []
                );

                return response()->json([
                    "status" => true,
                    "data" => $combined,
                ]);
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error("Exception: " . $e->getMessage());

            return response()->json([
                "status" => false,
                "message" => "Exception: " . $e->getMessage(),
            ]);
        }
    }

    public function acceptByAstrologerCallNotification(Request $request)
    {
        try {
            $rules = [
                "accept_by_astrologer" => "required",
                "communication_id" => "required",
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    "status" => false,
                    "errors" => $validation->errors(),
                ]);
            }

            // Extracting inputs from the request
            $id = $request->input("communication_id");
            $accept_by_astrologer = $request->input("accept_by_astrologer");

            $communication = Communication::where("id", $id)->first();

            if (!$communication) {
                return response()->json([
                    "status" => false,
                    "message" => "Communication not found",
                ]);
            }
            if (
                $communication->end_time != null ||
                $communication->order_count == 1
            ) {
                return response()->json([
                    "status" => false,
                    "message" => "You have completed your chat",
                ]);
            }
            $astrologer = Astrologer::where(
                "user_id",
                $communication->astrologer_id
            )->first();

            if ($astrologer) {
                $pricePerMinute =
                    $astrologer->call_discount_price != 0
                    ? $astrologer->call_discount_price
                    : $astrologer->call_price;
            }

            // Fetch the communication details
            $communication = Communication::find($id);
            $common1 = DB::table("connect_lists")
                ->where("communication_id", $id)
                ->first();
            $token = [];
            if ($common1) {
                $user = User::where("id", $common1->user_id)->first();
                $user2 = User::where("id", $common1->astrologer_id)->first();
                if ($user) {
                    $token[] = $user->device_token;
                }
            }
            // dd($user->device_token);
            $userListInfo = UserInfo::where(
                "id",
                $communication->info_id
            )->first();

            $message = [
                "name" =>
                $userListInfo->first_name . " " . $userListInfo->last_name,
                "dob" => $userListInfo->dob,
                "dob_place" => $userListInfo->dob_place,
                "gender" => $userListInfo->gender,
                "dob_time" => $userListInfo->dob_time,
                "lon" => $userListInfo->lon,
                "lat" => $userListInfo->lat,
                "rashi" => $userListInfo->rashi,
            ];
            // dd( $user->device_token);
            $messageData = [
                "message" => [
                    "token" => $user->device_token,
                    "notification" => [
                        "title" => "Jyotish",
                        "body" => "You have a new message",
                    ],
                    "data" => [
                        "type" => "Call",
                        "communicationId" => $id,
                        "info_id" => (string) $communication->info_id,
                        "astrologerId" =>
                        (string) $communication->astrologer_id,
                        "customerId" => (string) $communication->user_id,
                        "image" => $user2->avatar,
                        "orderId" => $communication->order_id,
                        "name" => $user2->display_name ?? $user2->name,
                        "duration" => $communication->duration_time,
                        "token" => $common1->connect_token,
                        "channel" => $common1->channel_name,
                        "call_price" => (string) $pricePerMinute,
                        "info" => json_encode($message),
                    ],
                ],
            ];

            $customerFCMService2 = new CustomerFCMService();
            $customerFCMService2->sendMessage($messageData);
            return response()->json([
                "status" => true,
                "accept_by_astrologer" => $common1,
                // 'data' => $live, // Changed to reflect the updated communication record
            ]);
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error("Exception: " . $e->getMessage());

            return response()->json([
                "status" => false,
                "message" => "Exception: " . $e->getMessage(),
            ]);
        }
    }

    public function acceptByCustomerCall(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $id = $request->input("communication_id");
                $accept_by_customer = $request->input("accept_by_customer");
                $communication1 = Communication::where("id", $id)->first();

                if (!$communication1) {
                    return response()->json([
                        "status" => false,
                        "message" => "Communication not found",
                    ]);
                }
                if (
                    $communication1->end_time != null ||
                    $communication1->order_count == 1
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "You have completed your chat",
                    ]);
                }
                $user = User::where("id", $request->astrologer_id)->first();
                // if ($user) {
                //     $token[] = $user->device_token;
                // }
                // $messageData = [
                //     'message' => [
                //         'token' => $user->device_token,
                //         'notification' => [
                //             'title' => 'Jyotish',
                //             'body' => 'You have a new message',
                //         ],
                //         'data' => [
                //             'type' => 'Accept',
                //         ],
                //     ],
                // ];
                // dd($messageData);
                Communication::where("id", $id)->update([
                    "order_count" => 2,
                    "accept_by_customer" => $accept_by_customer ?? 1,
                    "start_time" => now(),
                ]);

                // $astrologerFCMService = new AstrologerFCMService();
                // $astrologerFCMService->sendMessage($messageData);
                return response()->json(["status" => true]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error("Exception: " . $e->getMessage());

                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }

    public function acceptByCustomerCallNotification(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $id = $request->input("communication_id");
                $accept_by_customer = $request->input("accept_by_customer");
                $communication1 = Communication::where("id", $id)->first();

                if (!$communication1) {
                    return response()->json([
                        "status" => false,
                        "message" => "Communication not found",
                    ]);
                }
                if (
                    $communication1->end_time != null ||
                    $communication1->order_count == 1
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "You have completed your chat",
                    ]);
                }
                $user = User::where("id", $request->astrologer_id)->first();
                if ($user) {
                    $token[] = $user->device_token;
                }

                $messageData = [
                    "message" => [
                        "token" => $user->device_token,
                        "notification" => [
                            "title" => "Jyotish",
                            "body" => "You have a new message",
                        ],
                        "data" => ["type" => "Accept"],
                    ],
                ];
                $astrologerFCMService = new AstrologerFCMService();
                $astrologerFCMService->sendMessage($messageData);
                return response()->json(["status" => true]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error("Exception: " . $e->getMessage());

                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }

    public function endByCall(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = ["communication_id" => "required"];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");
                // $call_duration = $request->input('call_duration');
                $communication2 = Communication::where("id", $id)
                    ->where("total_price", "!=", 0)
                    ->first();
                if ($communication2->end_time) {
                    return response()->json([
                        "status" => false,
                        "message" => "Already call complete",
                    ]);
                }
                if ($communication2) {
                    $communicationsWithOrderCountZero = Communication::where(
                        "astrologer_id",
                        $communication2->astrologer_id
                    )
                        ->where("order_count", 0)
                        ->get();
                    $newWaitTime = "";
                    foreach (
                        $communicationsWithOrderCountZero
                        as $key => $comm
                    ) {
                        $commWallet = Wallet::where("user_id", $comm->user_id)
                            ->where("is_success", 1)
                            ->orderBy("id", "DESC")
                            ->first();

                        $co = Communication::where(
                            "astrologer_id",
                            $communication2->astrologer_id
                        )
                            ->where("order_count", 1)
                            ->where("id", $comm->id)
                            ->orderBy("id", "DESC") // ensure it's not the same communication

                            ->first();

                        if ($co) {
                            $newWaitTime = max(
                                0,
                                $comm->wait_time - $co->duration_time
                            );
                            Communication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => $newWaitTime]);
                        }
                        if ($key == 1) {
                            Communication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => 0]);
                            $newWaitTime = $comm->id;
                        }

                        if ($key > 1) {
                            $co1 = Communication::where("id", $newWaitTime)
                                ->orderBy("id", "DESC")
                                ->first();
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            Communication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => $wait_t]);

                            $newWaitTime = $comm->id;
                        }
                    }

                    $endTime = now();
                    $startTime = $communication2->start_time;
                    $durationInSeconds = $endTime->diffInSeconds($startTime);

                    // Calculate the duration in minutes and round up to the nearest minute
                    $durationtotal = ceil($durationInSeconds / 60);
                    if ($durationtotal == 0) {
                        $durationtotal = 1;
                    }
                    // $durationtotal = round($durationInSeconds / 60, 2); // Output: 2.08
                    $duration_time = $communication2->duration_time;
                    // Calculate the duration in minutes
                    if ($durationtotal >= $duration_time) {
                        $durationtotal = $duration_time;
                    }
                    // // Calculate the duration in minutes
                    // $durationtotal = $endTime->diffInMinutes($startTime);
                    // if ($durationtotal < 5 && $durationtotal >= 0) {
                    //     $durationtotal = 5; // Set duration to 1 minute
                    //     }
                    $commDurationTime =
                        $durationtotal * $communication2->total_price;
                    Communication::where("id", $id)->update([
                        "end_time" => $endTime,
                        "duration_time" => $durationtotal,
                        "total_price" => $commDurationTime,
                        "call_count" => 0,
                        "order_count" => 1,
                    ]);
                    Astrologer::where(
                        "user_id",
                        $communication2->astrologer_id
                    )->increment("order_count");
                    $communication = Communication::where("id", $id)->first();

                    $astrologer = User::join(
                        "astrologers",
                        "users.id",
                        "=",
                        "astrologers.user_id"
                    )
                        ->where("users.id", $communication->astrologer_id)
                        ->select(
                            "users.*",
                            "astrologers.display_name",
                            "astrologers.commision_percentage"
                        )
                        ->first();
                    $customer = User::where(
                        "id",
                        $communication->user_id
                    )->first();
                    $wallet = Wallet::where("user_id", $communication->user_id)
                        ->orderBy("id", "DESC")
                        ->first();

                    $price = $communication->total_price;
                    $userInfoId = $communication->info_id;
                    $communicationId = $id;

                    // $newTotalValue = ($wallet->total_value ?? 0) - $price;
                    $randomNumber = Str::random(10);

                    $check = Wallet::where(
                        "communication_id",
                        $communicationId
                    )->exists();
                    \Log::info(
                        "Latest Communication ID: " .
                            ($check->communication_id ?? "NULL") .
                            " | Current: " .
                            $communicationId
                    );
                    if (!$check) {
                        $payment = Wallet::create([
                            "user_id" => $customer->id,
                            "communication_id" => $communicationId,
                            "astrologer_id" => $astrologer->id,
                            "payment_type" => "debit",
                            "value" => $price,
                            "user_info_id" => $userInfoId,
                            "wallet_deducted" => $price,
                            "is_success" => 1,
                            // 'total_value' => $newTotalValue,
                            "payment_id" =>
                            "Call-NEW" .
                                $randomNumber .
                                "-" .
                                ($wallet->id ?? $customer->id) .
                                "",
                            "remark" =>
                            "Call with " . $astrologer->display_name ??
                                $astrologer->name .
                                " for " .
                                $communication->duration_time .
                                " minutes",
                        ]);

                        $wallet2 = Wallet::where(
                            "astrologer_id",
                            $communication->astrologer_id
                        )
                            ->whereNotNull("customer_d_id")
                            ->orderBy("id", "DESC")
                            ->first();
                        $price22 = $communication->total_price;
                        $price2 =
                            ($price22 * $astrologer->commision_percentage ??
                                50) /
                            100;
                        // $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                        // dd($astrologer->commision_percentage,$price22,$price2,);
                        $payment2 = Wallet::create([
                            "customer_d_id" => $customer->id,
                            "communication_id" => $communicationId,
                            "astrologer_id" => $communication2->astrologer_id,
                            "payment_type" => "credit",
                            "value" => $price2,
                            "user_info_id" => $userInfoId,
                            "wallet_deducted" => $price2,
                            "is_success" => 1,
                            // 'total_value' => $newTotalValue2,
                            "payment_id" => $payment->payment_id,
                            "remark" =>
                            "Call with " .
                                $customer->name .
                                " for " .
                                $communication->duration_time .
                                " minutes",
                        ]);
                    }
                }
                $userListInfo = UserInfo::where(
                    "id",
                    $communication->info_id
                )->first();

                $data = [
                    "type" => "call-end",
                    "user_type" => "customer",
                    "communicationId" => $id,
                    "info_id" => (string) $communication->info_id,
                    "astrologerId" => (string) $communication->astrologer_id,
                    "customerId" => (string) $communication->user_id,
                    "image" => $customer->avatar,
                    "orderId" => $communication->order_id,
                    "name" => $astrologer->display_name ?? $astrologer->name,
                    "duration" => $communication->duration_time,
                    "name" =>
                    $userListInfo->first_name .
                        " " .
                        $userListInfo->last_name,
                    "dob" => $userListInfo->dob,
                    "dob_place" => $userListInfo->dob_place,
                    "gender" => $userListInfo->gender,
                    "dob_time" => $userListInfo->dob_time,
                    "lon" => $userListInfo->lon,
                    "lat" => $userListInfo->lat,
                    "rashi" => $userListInfo->rashi ?? "",
                ];
                // if ($request->user_type == "astrologer") {
                //     $messageData = [
                //         'message' => [
                //             'token' => $customer->device_token,
                //             'notification' => [
                //                 'title' => 'Jyotish',
                //                 'body' => 'You have a new message',
                //             ],
                //             'data' => [
                //                 'type' => "call-end",
                //                 'user_type' => "customer",
                //                 'communicationId' => $id,
                //                 'info_id' => (string) $communication->info_id,
                //                 'astrologerId' => (string) $communication->astrologer_id,
                //                 'customerId' => (string) $communication->user_id,
                //                 'image' => $customer->avatar,
                //                 'orderId' => $communication->order_id,
                //                 'name' => $astrologer->display_name ?? $astrologer->name,
                //                 'duration' => $communication->duration_time,
                //                 'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                //                 'dob' => $userListInfo->dob,
                //                 'dob_place' => $userListInfo->dob_place,
                //                 'gender' => $userListInfo->gender,
                //                 'dob_time' => $userListInfo->dob_time,
                //                 'lon' => $userListInfo->lon,
                //                 'lat' => $userListInfo->lat,
                //                 'rashi' => $userListInfo->rashi ?? "",
                //             ],
                //             'android' => [
                //                 'priority' => 'high',
                //             ],
                //             'apns' => [
                //                 'payload' => [
                //                     'aps' => [
                //                         'alert' => [
                //                             'type' => "call-end",
                //                             'user_type' => "customer",
                //                             'communicationId' => $id,
                //                             'info_id' => (string) $communication->info_id,
                //                             'astrologerId' => (string) $communication->astrologer_id,
                //                             'customerId' => (string) $communication->user_id,
                //                             'image' => $customer->avatar,
                //                             'orderId' => $communication->order_id,
                //                             'name' => $astrologer->display_name ?? $astrologer->name,
                //                             'duration' => $communication->duration_time,
                //                             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                //                             'dob' => $userListInfo->dob,
                //                             'dob_place' => $userListInfo->dob_place,
                //                             'gender' => $userListInfo->gender,
                //                             'dob_time' => $userListInfo->dob_time,
                //                             'lon' => $userListInfo->lon,
                //                             'lat' => $userListInfo->lat,
                //                             'rashi' => $userListInfo->rashi ?? "",
                //                         ],
                //                         'content-available' => 1,
                //                     ],
                //                 ],
                //             ],
                //         ],
                //     ];
                //     $customerFCMService2 = new CustomerFCMService();
                //     $customerFCMService2->sendMessage($messageData);
                //     // sleep(10);
                //     $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                //         ->orderBy('id', 'asc')
                //         ->whereNull('end_time')
                //         ->first();
                //     if ($communicationWait) {
                //         $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                //         $customer = User::where('id', $communicationWait->user_id)->first();
                //         $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                //         if ($astrologer && !empty($astrologer->device_token)) {
                //             $ch = curl_init();
                //             // Set cURL options
                //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                //             // Execute cURL session
                //             $output = curl_exec($ch);
                //             // Close cURL session
                //             curl_close($ch);
                //             // Decode the JSON response
                //             $data = json_decode($output);
                //             $messageData = [
                //                 'message' => [
                //                     'token' => $astrologer->device_token,
                //                     'notification' => [
                //                         'title' => 'Jyotish',
                //                         'body' => 'You have a new message',
                //                     ],
                //                     'data' => [
                //                         'type' => 'accept' . '-' . $communicationWait->type,
                //                         'communicationId' => (string) $communicationWait->id,
                //                         'info_id' => (string) $communicationWait->info_id,
                //                         'astrologerId' => (string) $communicationWait->astrologer_id,
                //                         'customerId' => (string) $communicationWait->user_id,
                //                         'duration' => $communicationWait->duration_time,
                //                         'lon' => $UserInfo->lon ?? "",
                //                         'lat' => $UserInfo->lat ?? "",
                //                         'rashi' => $UserInfo->rashi ?? "",
                //                         'OrderId' => (string) $communicationWait->order_id,
                //                         'DOB' => $UserInfo->dob,
                //                         'POB' => $UserInfo->dob_place,
                //                         'TOB' => $UserInfo->dob_time,
                //                         'gender' => $UserInfo->gender,
                //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                         'is_freechat' => (string) $communicationWait->is_freechat,
                //                         'customerImage' => $customer->avatar,
                //                     ],
                //                     'android' => [
                //                         'priority' => 'high',
                //                     ],
                //                     'apns' => [
                //                         'payload' => [
                //                             'aps' => [
                //                                 'alert' => [
                //                                     'type' => 'accept' . '-' . $communicationWait->type,
                //                                     'communicationId' => (string) $communicationWait->id,
                //                                     'info_id' => (string) $communicationWait->info_id,
                //                                     'astrologerId' => (string) $communicationWait->astrologer_id,
                //                                     'customerId' => (string) $communicationWait->user_id,
                //                                     'duration' => $communicationWait->duration_time,
                //                                     'lon' => $UserInfo->lon ?? "",
                //                                     'lat' => $UserInfo->lat ?? "",
                //                                     'rashi' => $UserInfo->rashi ?? "",
                //                                     'OrderId' => (string) $communicationWait->order_id,
                //                                     'DOB' => $UserInfo->dob,
                //                                     'POB' => $UserInfo->dob_place,
                //                                     'TOB' => $UserInfo->dob_time,
                //                                     'gender' => $UserInfo->gender,
                //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                                     'is_freechat' => (string) $communicationWait->is_freechat,
                //                                     'customerImage' => $customer->avatar,
                //                                 ],
                //                                 'content-available' => 1,
                //                             ],
                //                         ],
                //                     ],
                //                 ],
                //             ];
                //             $astrologerFCMService = new AstrologerFCMService();
                //             $astrologerFCMService->sendMessage($messageData);
                //         }
                //         // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                //         // $customer = User::where('id', $communicationWait->user_id)->first();
                //         // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                //         if ($customer && !empty($customer->device_token)) {
                //             $ch = curl_init();
                //             // Set cURL options
                //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                //             // Execute cURL session
                //             $output = curl_exec($ch);
                //             // Close cURL session
                //             curl_close($ch);
                //             // Decode the JSON response
                //             $data = json_decode($output);
                //             $messageData = [
                //                 'message' => [
                //                     'token' => $customer->device_token,
                //                     'notification' => [
                //                         'title' => 'Jyotish',
                //                         'body' => 'You have a new message',
                //                     ],
                //                     'data' => [
                //                         'type' => 'accept' . '-' . $communicationWait->type,
                //                         'communicationId' => (string) $communicationWait->id,
                //                         'info_id' => (string) $communicationWait->info_id,
                //                         'astrologerId' => (string) $communicationWait->astrologer_id,
                //                         'customerId' => (string) $communicationWait->user_id,
                //                         'duration' => $communicationWait->duration_time,
                //                         'lon' => $UserInfo->lon ?? "",
                //                         'lat' => $UserInfo->lat ?? "",
                //                         'rashi' => $UserInfo->rashi ?? "",
                //                         'OrderId' => (string) $communicationWait->order_id,
                //                         'DOB' => $UserInfo->dob,
                //                         'POB' => $UserInfo->dob_place,
                //                         'TOB' => $UserInfo->dob_time,
                //                         'gender' => $UserInfo->gender,
                //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                         'is_freechat' => (string) $communicationWait->is_freechat,
                //                         'customerImage' => $customer->avatar,
                //                     ],
                //                     'android' => [
                //                         'priority' => 'high',
                //                     ],
                //                     'apns' => [
                //                         'payload' => [
                //                             'aps' => [
                //                                 'alert' => [
                //                                     'type' => 'accept' . '-' . $communicationWait->type,
                //                                     'communicationId' => (string) $communicationWait->id,
                //                                     'info_id' => (string) $communicationWait->info_id,
                //                                     'astrologerId' => (string) $communicationWait->astrologer_id,
                //                                     'customerId' => (string) $communicationWait->user_id,
                //                                     'duration' => $communicationWait->duration_time,
                //                                     'lon' => $UserInfo->lon ?? "",
                //                                     'lat' => $UserInfo->lat ?? "",
                //                                     'rashi' => $UserInfo->rashi ?? "",
                //                                     'OrderId' => (string) $communicationWait->order_id,
                //                                     'DOB' => $UserInfo->dob,
                //                                     'POB' => $UserInfo->dob_place,
                //                                     'TOB' => $UserInfo->dob_time,
                //                                     'gender' => $UserInfo->gender,
                //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                                     'is_freechat' => (string) $communicationWait->is_freechat,
                //                                     'customerImage' => $customer->avatar,
                //                                 ],
                //                                 'content-available' => 1,
                //                             ],
                //                         ],
                //                     ],
                //                 ],
                //             ];
                //             $customerFCMService2 = new CustomerFCMService();
                //             $customerFCMService2->sendMessage($messageData);
                //         }
                //     }
                // } elseif ($request->user_type == "customer") {
                //     $messageData = [
                //         'message' => [
                //             'token' => $astrologer->device_token,
                //             'notification' => [
                //                 'title' => 'Jyotish',
                //                 'body' => 'You have a new message',
                //             ],
                //             'data' => [
                //                 'type' => "call-end",
                //                 'communicationId' => $id,
                //                 'user_type' => "astrologer",
                //                 'info_id' => (string) $communication->info_id,
                //                 'astrologerId' => (string) $communication->astrologer_id,
                //                 'customerId' => (string) $communication->user_id,
                //                 'image' => $astrologer->avatar,
                //                 'orderId' => $communication->order_id,
                //                 'name' => $astrologer->display_name ?? $astrologer->name,
                //                 'duration' => $communication->duration_time,
                //                 'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                //                 'dob' => $userListInfo->dob,
                //                 'dob_place' => $userListInfo->dob_place,
                //                 'gender' => $userListInfo->gender,
                //                 'dob_time' => $userListInfo->dob_time,
                //                 'lon' => $userListInfo->lon,
                //                 'lat' => $userListInfo->lat,
                //                 'rashi' => $userListInfo->rashi ?? "",
                //             ],
                //             'android' => [
                //                 'priority' => 'high',
                //             ],
                //             'apns' => [
                //                 'payload' => [
                //                     'aps' => [
                //                         'alert' => [
                //                             'type' => "call-end",
                //                             'communicationId' => $id,
                //                             'user_type' => "astrologer",
                //                             'info_id' => (string) $communication->info_id,
                //                             'astrologerId' => (string) $communication->astrologer_id,
                //                             'customerId' => (string) $communication->user_id,
                //                             'image' => $astrologer->avatar,
                //                             'orderId' => $communication->order_id,
                //                             'name' => $astrologer->display_name ?? $astrologer->name,
                //                             'duration' => $communication->duration_time,
                //                             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                //                             'dob' => $userListInfo->dob,
                //                             'dob_place' => $userListInfo->dob_place,
                //                             'gender' => $userListInfo->gender,
                //                             'dob_time' => $userListInfo->dob_time,
                //                             'lon' => $userListInfo->lon,
                //                             'lat' => $userListInfo->lat,
                //                             'rashi' => $userListInfo->rashi ?? "",
                //                         ],
                //                         'content-available' => 1,
                //                     ],
                //                 ],
                //             ],
                //         ],
                //     ];
                //     $astrologerFCMService = new AstrologerFCMService();
                //     $astrologerFCMService->sendMessage($messageData);
                //     // sleep(10);
                //     $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                //         ->orderBy('id', 'asc')
                //         ->whereNull('end_time')
                //         ->first();
                //     // dd(   $communicationWait);
                //     if ($communicationWait) {
                //         $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                //         $customer = User::where('id', $communicationWait->user_id)->first();
                //         $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                //         if ($astrologer && !empty($astrologer->device_token)) {
                //             $ch = curl_init();
                //             // Set cURL options
                //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                //             // Execute cURL session
                //             $output = curl_exec($ch);
                //             // Close cURL session
                //             curl_close($ch);
                //             // Decode the JSON response
                //             $data = json_decode($output);
                //             $messageData = [
                //                 'message' => [
                //                     'token' => $astrologer->device_token,
                //                     'notification' => [
                //                         'title' => 'Jyotish',
                //                         'body' => 'You have a new message',
                //                     ],
                //                     'data' => [
                //                         'type' => 'accept' . '-' . $communicationWait->type,
                //                         'communicationId' => (string) $communicationWait->id,
                //                         'info_id' => (string) $communicationWait->info_id,
                //                         'astrologerId' => (string) $communicationWait->astrologer_id,
                //                         'customerId' => (string) $communicationWait->user_id,
                //                         'duration' => $communicationWait->duration_time,
                //                         'lon' => $UserInfo->lon ?? "",
                //                         'lat' => $UserInfo->lat ?? "",
                //                         'rashi' => $UserInfo->rashi ?? "",
                //                         'OrderId' => (string) $communicationWait->order_id,
                //                         'DOB' => $UserInfo->dob,
                //                         'POB' => $UserInfo->dob_place,
                //                         'TOB' => $UserInfo->dob_time,
                //                         'gender' => $UserInfo->gender,
                //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                         'is_freechat' => (string) $communicationWait->is_freechat,
                //                         'customerImage' => $customer->avatar,
                //                     ],
                //                     'android' => [
                //                         'priority' => 'high',
                //                     ],
                //                     'apns' => [
                //                         'payload' => [
                //                             'aps' => [
                //                                 'alert' => [
                //                                     'type' => 'accept' . '-' . $communicationWait->type,
                //                                     'communicationId' => (string) $communicationWait->id,
                //                                     'info_id' => (string) $communicationWait->info_id,
                //                                     'astrologerId' => (string) $communicationWait->astrologer_id,
                //                                     'customerId' => (string) $communicationWait->user_id,
                //                                     'duration' => $communicationWait->duration_time,
                //                                     'lon' => $UserInfo->lon ?? "",
                //                                     'lat' => $UserInfo->lat ?? "",
                //                                     'rashi' => $UserInfo->rashi ?? "",
                //                                     'OrderId' => (string) $communicationWait->order_id,
                //                                     'DOB' => $UserInfo->dob,
                //                                     'POB' => $UserInfo->dob_place,
                //                                     'TOB' => $UserInfo->dob_time,
                //                                     'gender' => $UserInfo->gender,
                //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                                     'is_freechat' => (string) $communicationWait->is_freechat,
                //                                     'customerImage' => $customer->avatar,
                //                                 ],
                //                                 'content-available' => 1,
                //                             ],
                //                         ],
                //                     ],
                //                 ],
                //             ];
                //             $astrologerFCMService = new AstrologerFCMService();
                //             $astrologerFCMService->sendMessage($messageData);
                //         }
                //         // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                //         // $customer = User::where('id', $communicationWait->user_id)->first();
                //         // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                //         if ($customer && !empty($customer->device_token)) {
                //             $ch = curl_init();
                //             // Set cURL options
                //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                //             // Execute cURL session
                //             $output = curl_exec($ch);
                //             // Close cURL session
                //             curl_close($ch);
                //             // Decode the JSON response
                //             $data = json_decode($output);
                //             $messageData = [
                //                 'message' => [
                //                     'token' => $customer->device_token,
                //                     'notification' => [
                //                         'title' => 'Jyotish',
                //                         'body' => 'You have a new message',
                //                     ],
                //                     'data' => [
                //                         'type' => 'accept' . '-' . $communicationWait->type,
                //                         'communicationId' => (string) $communicationWait->id,
                //                         'info_id' => (string) $communicationWait->info_id,
                //                         'astrologerId' => (string) $communicationWait->astrologer_id,
                //                         'customerId' => (string) $communicationWait->user_id,
                //                         'duration' => $communicationWait->duration_time,
                //                         'lon' => $UserInfo->lon ?? "",
                //                         'lat' => $UserInfo->lat ?? "",
                //                         'rashi' => $UserInfo->rashi ?? "",
                //                         'OrderId' => (string) $communicationWait->order_id,
                //                         'DOB' => $UserInfo->dob,
                //                         'POB' => $UserInfo->dob_place,
                //                         'TOB' => $UserInfo->dob_time,
                //                         'gender' => $UserInfo->gender,
                //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                         'is_freechat' => (string) $communicationWait->is_freechat,
                //                         'customerImage' => $customer->avatar,
                //                     ],
                //                     'android' => [
                //                         'priority' => 'high',
                //                     ],
                //                     'apns' => [
                //                         'payload' => [
                //                             'aps' => [
                //                                 'alert' => [
                //                                     'type' => 'accept' . '-' . $communicationWait->type,
                //                                     'communicationId' => (string) $communicationWait->id,
                //                                     'info_id' => (string) $communicationWait->info_id,
                //                                     'astrologerId' => (string) $communicationWait->astrologer_id,
                //                                     'customerId' => (string) $communicationWait->user_id,
                //                                     'duration' => $communicationWait->duration_time,
                //                                     'lon' => $UserInfo->lon ?? "",
                //                                     'lat' => $UserInfo->lat ?? "",
                //                                     'rashi' => $UserInfo->rashi ?? "",
                //                                     'OrderId' => (string) $communicationWait->order_id,
                //                                     'DOB' => $UserInfo->dob,
                //                                     'POB' => $UserInfo->dob_place,
                //                                     'TOB' => $UserInfo->dob_time,
                //                                     'gender' => $UserInfo->gender,
                //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                                     'is_freechat' => (string) $communicationWait->is_freechat,
                //                                     'customerImage' => $customer->avatar,
                //                                 ],
                //                                 'content-available' => 1,
                //                             ],
                //                         ],
                //                     ],
                //                 ],
                //             ];
                //             $customerFCMService2 = new CustomerFCMService();
                //             $customerFCMService2->sendMessage($messageData);
                //         }
                //     }
                // }
                return response()->json([
                    "status" => true,
                    "communication" => $data,
                ]);
            } catch (\Exception $e) {
                \Log::error("Exception: " . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }

    public function endByCallNotification(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = ["communication_id" => "required"];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }
                $id = $request->input("communication_id");

                $communication = Communication::where("id", $id)->first();
                $astrologer = User::join(
                    "astrologers",
                    "users.id",
                    "=",
                    "astrologers.user_id"
                )
                    ->where("users.id", $communication->astrologer_id)
                    ->select(
                        "users.*",
                        "astrologers.display_name",
                        "astrologers.commision_percentage"
                    )
                    ->first();
                $customer = User::where("id", $communication->user_id)->first();

                $userListInfo = UserInfo::where(
                    "id",
                    $communication->info_id
                )->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        "message" => [
                            "token" => $customer->device_token,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" => "call-end",
                                "user_type" => "customer",
                                "communicationId" => $id,
                                "info_id" => (string) $communication->info_id,
                                "astrologerId" =>
                                (string) $communication->astrologer_id,
                                "customerId" =>
                                (string) $communication->user_id,
                                "image" => $customer->avatar,
                                "orderId" => $communication->order_id,
                                "name" =>
                                $astrologer->display_name ??
                                    $astrologer->name,
                                "duration" => $communication->duration_time,
                                "name" =>
                                $userListInfo->first_name .
                                    " " .
                                    $userListInfo->last_name,
                                "dob" => $userListInfo->dob,
                                "dob_place" => $userListInfo->dob_place,
                                "gender" => $userListInfo->gender,
                                "dob_time" => $userListInfo->dob_time,
                                "lon" => $userListInfo->lon,
                                "lat" => $userListInfo->lat,
                                "rashi" => $userListInfo->rashi ?? "",
                            ],
                            "android" => ["priority" => "high"],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" => "call-end",
                                            "user_type" => "customer",
                                            "communicationId" => $id,
                                            "info_id" =>
                                            (string) $communication->info_id,
                                            "astrologerId" =>
                                            (string) $communication->astrologer_id,
                                            "customerId" =>
                                            (string) $communication->user_id,
                                            "image" => $customer->avatar,
                                            "orderId" =>
                                            $communication->order_id,
                                            "name" =>
                                            $astrologer->display_name ??
                                                $astrologer->name,
                                            "duration" =>
                                            $communication->duration_time,
                                            "name" =>
                                            $userListInfo->first_name .
                                                " " .
                                                $userListInfo->last_name,
                                            "dob" => $userListInfo->dob,
                                            "dob_place" =>
                                            $userListInfo->dob_place,
                                            "gender" => $userListInfo->gender,
                                            "dob_time" =>
                                            $userListInfo->dob_time,
                                            "lon" => $userListInfo->lon,
                                            "lat" => $userListInfo->lat,
                                            "rashi" =>
                                            $userListInfo->rashi ?? "",
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];

                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                    // sleep(10);
                    $communicationWait = Communication::where(
                        "astrologer_id",
                        $communication->astrologer_id
                    )
                        ->orderBy("id", "asc")
                        ->whereNull("end_time")
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where(
                            "id",
                            $communicationWait->astrologer_id
                        )->first();
                        $customer = User::where(
                            "id",
                            $communicationWait->user_id
                        )->first();
                        $UserInfo = UserInfo::where(
                            "id",
                            $communicationWait->info_id
                        )->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $astrologer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }
                        if ($customer && !empty($customer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $customer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        "message" => [
                            "token" => $astrologer->device_token,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" => "call-end",
                                "communicationId" => $id,
                                "user_type" => "astrologer",
                                "info_id" => (string) $communication->info_id,
                                "astrologerId" =>
                                (string) $communication->astrologer_id,
                                "customerId" =>
                                (string) $communication->user_id,
                                "image" => $astrologer->avatar,
                                "orderId" => $communication->order_id,
                                "name" =>
                                $astrologer->display_name ??
                                    $astrologer->name,
                                "duration" => $communication->duration_time,
                                "name" =>
                                $userListInfo->first_name .
                                    " " .
                                    $userListInfo->last_name,
                                "dob" => $userListInfo->dob,
                                "dob_place" => $userListInfo->dob_place,
                                "gender" => $userListInfo->gender,
                                "dob_time" => $userListInfo->dob_time,
                                "lon" => $userListInfo->lon,
                                "lat" => $userListInfo->lat,
                                "rashi" => $userListInfo->rashi ?? "",
                            ],
                            "android" => ["priority" => "high"],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" => "call-end",
                                            "communicationId" => $id,
                                            "user_type" => "astrologer",
                                            "info_id" =>
                                            (string) $communication->info_id,
                                            "astrologerId" =>
                                            (string) $communication->astrologer_id,
                                            "customerId" =>
                                            (string) $communication->user_id,
                                            "image" => $astrologer->avatar,
                                            "orderId" =>
                                            $communication->order_id,
                                            "name" =>
                                            $astrologer->display_name ??
                                                $astrologer->name,
                                            "duration" =>
                                            $communication->duration_time,
                                            "name" =>
                                            $userListInfo->first_name .
                                                " " .
                                                $userListInfo->last_name,
                                            "dob" => $userListInfo->dob,
                                            "dob_place" =>
                                            $userListInfo->dob_place,
                                            "gender" => $userListInfo->gender,
                                            "dob_time" =>
                                            $userListInfo->dob_time,
                                            "lon" => $userListInfo->lon,
                                            "lat" => $userListInfo->lat,
                                            "rashi" =>
                                            $userListInfo->rashi ?? "",
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];

                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);

                    // sleep(10);
                    $communicationWait = Communication::where(
                        "astrologer_id",
                        $communication->astrologer_id
                    )
                        ->orderBy("id", "asc")
                        ->whereNull("end_time")
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where(
                            "id",
                            $communicationWait->astrologer_id
                        )->first();
                        $customer = User::where(
                            "id",
                            $communicationWait->user_id
                        )->first();
                        $UserInfo = UserInfo::where(
                            "id",
                            $communicationWait->info_id
                        )->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $astrologer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }
                        if ($customer && !empty($customer->device_token)) {
                            $ch = curl_init();
                            // Set cURL options
                            curl_setopt(
                                $ch,
                                CURLOPT_URL,
                                "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                            );
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                "message" => [
                                    "token" => $customer->device_token,
                                    "notification" => [
                                        "title" => "Jyotish",
                                        "body" => "You have a new message",
                                    ],
                                    "data" => [
                                        "type" =>
                                        "accept" .
                                            "-" .
                                            $communicationWait->type,
                                        "communicationId" =>
                                        (string) $communicationWait->id,
                                        "info_id" =>
                                        (string) $communicationWait->info_id,
                                        "astrologerId" =>
                                        (string) $communicationWait->astrologer_id,
                                        "customerId" =>
                                        (string) $communicationWait->user_id,
                                        "duration" =>
                                        $communicationWait->duration_time,
                                        "lon" => $UserInfo->lon ?? "",
                                        "lat" => $UserInfo->lat ?? "",
                                        "rashi" => $UserInfo->rashi ?? "",
                                        "OrderId" =>
                                        (string) $communicationWait->order_id,
                                        "DOB" => $UserInfo->dob,
                                        "POB" => $UserInfo->dob_place,
                                        "TOB" => $UserInfo->dob_time,
                                        "gender" => $UserInfo->gender,
                                        "customerName" =>
                                        $UserInfo->first_name .
                                            " " .
                                            $UserInfo->last_name,
                                        "is_freechat" =>
                                        (string) $communicationWait->is_freechat,
                                        "customerImage" => $customer->avatar,
                                    ],
                                    "android" => ["priority" => "high"],
                                    "apns" => [
                                        "payload" => [
                                            "aps" => [
                                                "alert" => [
                                                    "type" =>
                                                    "accept" .
                                                        "-" .
                                                        $communicationWait->type,
                                                    "communicationId" =>
                                                    (string) $communicationWait->id,
                                                    "info_id" =>
                                                    (string) $communicationWait->info_id,
                                                    "astrologerId" =>
                                                    (string) $communicationWait->astrologer_id,
                                                    "customerId" =>
                                                    (string) $communicationWait->user_id,
                                                    "duration" =>
                                                    $communicationWait->duration_time,
                                                    "lon" =>
                                                    $UserInfo->lon ?? "",
                                                    "lat" =>
                                                    $UserInfo->lat ?? "",
                                                    "rashi" =>
                                                    $UserInfo->rashi ?? "",
                                                    "OrderId" =>
                                                    (string) $communicationWait->order_id,
                                                    "DOB" => $UserInfo->dob,
                                                    "POB" =>
                                                    $UserInfo->dob_place,
                                                    "TOB" =>
                                                    $UserInfo->dob_time,
                                                    "gender" =>
                                                    $UserInfo->gender,
                                                    "customerName" =>
                                                    $UserInfo->first_name .
                                                        " " .
                                                        $UserInfo->last_name,
                                                    "is_freechat" =>
                                                    (string) $communicationWait->is_freechat,
                                                    "customerImage" =>
                                                    $customer->avatar,
                                                ],
                                                "content-available" => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                }

                return response()->json([
                    "status" => true,
                    "communication" => $communication,
                ]);
            } catch (\Exception $e) {
                \Log::error("Exception: " . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }




    public function sendPoojaRemedyProductChat(Request $request)
    {
        $checkPooja = DB::table("order_poojas")
            ->where("id", $request->input("order_pooja_id"))
            ->where("status", 3)
            ->first();
        if ($checkPooja) {
            return Response::json([
                "status" => false,
                "message" => "Order Closed",
            ]);
        }

        $checkRemedy = DB::table("astro_products")
            ->where("id", $request->input("remedy_order_id"))
            ->where("status", 3)
            ->first();
        if ($checkRemedy) {
            return Response::json([
                "status" => false,
                "message" => "Order Closed",
            ]);
        }
        $error = (object) [
            "status" => 0,
            "message" => null,
        ];
        $attachment = null;
        $attachment_title = null;

        // Define target directory for attachments
        $attachmentDirectory = storage_path("app/public/attachments");

        // Create attachment directory if it doesn't exist
        if (!\File::exists($attachmentDirectory)) {
            \File::makeDirectory($attachmentDirectory, 0755, true);
        }
        // var_dump($base64 = $request->attachment);
        // Handle base64 image upload ONLY
        if (
            $request->filled("attachment") &&
            !$request->hasFile("attachment")
        ) {
            try {
                $base64 = $request->attachment;

                if (
                    preg_match("/^data:image\/(\w+);base64,/", $base64, $type)
                ) {
                    $base64 = substr($base64, strpos($base64, ",") + 1);
                    $type = strtolower($type[1]);

                    if (!in_array($type, ["jpg", "jpeg", "png", "gif"])) {
                        throw new \Exception("Invalid image type.");
                    }

                    $base64 = str_replace(" ", "+", $base64);
                    $imageName = Str::random(10) . "." . $type;
                    $path = $attachmentDirectory . "/" . $imageName;

                    \File::put($path, base64_decode($base64));

                    if (!file_exists($path)) {
                        throw new \Exception("Failed to save image.");
                    }

                    $attachment = $imageName;
                    $attachment_title = "base64_image." . $type;

                    \Log::info("Base64 image saved: $imageName");
                } else {
                    throw new \Exception("Invalid base64 format.");
                }
            } catch (\Exception $e) {
                \Log::error("Base64 attachment error: " . $e->getMessage());
                $error->status = 1;
                $error->message =
                    "Base64 image processing failed: " . $e->getMessage();
            }
        }

        //   \Log::info('Message array ' . print_r($attachment, true));
        // Validate attachment file using PHP functions
        if ($attachment) {
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $filePath = $attachmentDirectory . "/" . $attachment;

            if (file_exists($filePath)) {
                $fileSize = filesize($filePath); // bytes
                $maxSize = Chatify::getMaxUploadSize();

                $extension = strtolower(
                    pathinfo($filePath, PATHINFO_EXTENSION)
                );

                if ($fileSize > $maxSize) {
                    $error->status = 1;
                    $error->message =
                        "File size you are trying to upload is too large!";
                } elseif (!in_array($extension, $allowed)) {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "Attachment file not found!";
            }
        }

        if (!$error->status) {
            $message = Chatify::newMessage([
                "from_id" => $request->input("sender_id"),
                "to_id" => $request->input("receiver_id"),
                "body" => $request->input("body"),
                "attachment" => $attachment
                    ? json_encode([
                        "new_name" => $attachment,
                        "old_name" => htmlentities(
                            trim($attachment_title),
                            ENT_QUOTES,
                            "UTF-8"
                        ),
                        "type" => "image",
                    ])
                    : null,
            ]);

            if (
                $request->input("sender_id") != $request->input("receiver_id")
            ) {
                $messageContent = $request->input("body");

                //  \Log::info('Message array ' . print_r($message, true));
                $attachment = new \stdClass();
                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name)
                        ? $attachmentData->new_name
                        : null;
                    $attachment->title = isset($attachmentData->old_name)
                        ? $attachmentData->old_name
                        : null;
                    $attachment->type = isset($attachmentData->type)
                        ? $attachmentData->type
                        : null;
                }
                // $reference_id = $request->input('reference_id');
                $a = [
                    "id" => $message->id,
                    "from_id" => $request->input("from_id"),
                    "to_id" => $request->input("to_id"),
                    "message" => $messageContent,
                    "attachment" => $attachment,
                    "reference_id" => $request->input("reference_id"),
                    "order_pooja_id" => $request->input("order_pooja_id"),
                    "remedy_order_id" => $request->input("remedy_order_id"),
                    "chat_info_id" => $request->input("chat_info_id"),
                    "chat_id" => $request->input("chat_id"),
                    "timeAgo" => "1 second ago",
                    "created_at" => date("Y-m-d H:i:s"),
                    "isSender" => true,
                    "message_type" => $request->input("message_type"),
                    "seen" => null,
                ];
                // dd($a );
                if (!empty($a["attachment"]->file)) {
                    $chat_image = url(
                        "storage/attachments/" . $a["attachment"]->file
                    );
                } else {
                    $chat_image = "";
                }
                // dd($chat_image);
                // Push the message to the appropriate channel
                Chatify::push(
                    "private-chatify." . $request->input("receiver_id"),
                    "messaging",
                    [
                        "from_id" => $request->input("sender_id"),
                        "to_id" => $request->input("receiver_id"),
                        "message" => Chatify::messageCard($a, true),
                    ]
                );
                $ms1 = DB::table("ch_messages")
                    ->where("from_id", $request->input("sender_id"))
                    ->where("to_id", $request->input("receiver_id"))
                    ->orderBy("created_at", "DESC")
                    ->first();


                DB::table("ch_messages")
                    ->where("id", $ms1->id)
                    ->update([
                        "reference_id" => $request->input("reference_id"),
                        "message_type" => $request->input("message_type"),
                        "remedy_order_id" => $request->input("remedy_order_id"),
                        "chat_id" => $request->input("chat_id"),
                        "order_pooja_id" => $request->input("order_pooja_id"),
                    ]);
            }
        } else {
            return Response::json([
                "status" => false,
                "error" => $error->message,
            ]);
        }
        // $ms = DB::table('users')
        //     ->where('id', $request->input('from_id'))
        //     ->first();
        // $ts = DB::table('users')
        //     ->where('id', $request->input('to_id'))
        //     ->first();

        // $ms4 = DB::table('user_infos')
        //         ->where('id', $a['order_pooja_id'])
        //         ->first();

        // $token = [];
        // if ($ms->user_type == 1) {
        //     $messageData = [
        //         'message' => [
        //             'token' => $ts->device_token,
        //             'notification' => [
        //                 'title' => $ms->display_name ?? $ms->name,
        //                 'body' => $a['message'] ?? 'Attachment',
        //             ],
        //             'data' => [
        //                 'id' => (string) $ms->id,
        //                 'type' => "astrologer",
        //                 'chat-id' => $a['id'],
        //                 'chat-image' => $chat_image,
        //                 'chat-referenceId' => $a['reference_id'],
        //             ],
        //         ],
        //     ];

        //     $customerFCMService = new CustomerFCMService();
        //     $customerFCMService->sendMessage($messageData);
        // } else {
        //     $messageData = [
        //         'message' => [
        //             'token' => $ts->device_token,
        //             'notification' => [
        //                 'title' => $ts->display_name ?? $ts->name,
        //                 // 'title' =>  $ms->name,
        //                 'body' => $a['message'] ?? 'Attachment',
        //             ],
        //             'data' => [
        //                 'id' => (string) $ms->id,
        //                 'type' => "customer",
        //                 'chat-id' => $a['id'],
        //                 // 'is_resume' => $is_resume ?? false,
        //                 'chat-image' => $chat_image,
        //                 'chat-referenceId' => $a['reference_id'],
        //             ],
        //         ],
        //     ];

        //     $astrologerFCMService = new AstrologerFCMService();
        //     $astrologerFCMService->sendMessage($messageData);
        // }

        return response()->json([
            "status" => true,
            "chat_image" => $chat_image ?? "",
            "error" => $error,
            "chatId" => $a["id"],
            "message" => Chatify::messageCard($a),
            "tempID" => $request->input("temporaryMsgId"),
        ]);
    }

    public function sendPoojaRemedyProductNotification(Request $request)
    {
        $checkPooja = DB::table("order_poojas")
            ->where("id", $request->input("order_pooja_id"))
            ->where("status", 3)
            ->first();
        if ($checkPooja) {
            return Response::json([
                "status" => false,
                "message" => "Order Closed",
            ]);
        }

        $checkRemedy = DB::table("astro_products")
            ->where("id", $request->input("remedy_order_id"))
            ->where("status", 3)
            ->first();
        if ($checkRemedy) {
            return Response::json([
                "status" => false,
                "message" => "Order Closed",
            ]);
        }
        $error = (object) [
            "status" => 0,
            "message" => null,
        ];
        $attachment = null;
        $attachment_title = null;

        // if there is attachment [file]
        if ($request->hasFile("attachment")) {
            // allowed extensions
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $file = $request->file("attachment");
            // check file size
            if ($file->getSize() < Chatify::getMaxUploadSize()) {
                if (in_array(strtolower($file->extension()), $allowed)) {
                    // get attachment name
                    $attachment_title = $file->getClientOriginalName();
                    // upload attachment and store the new name
                    $attachment = Str::uuid() . "." . $file->extension();
                    $file->storeAs(
                        config("chatify.attachments.folder"),
                        $attachment,
                        config("chatify.storage_disk_name")
                    );
                } else {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message =
                    "File size you are trying to upload is too large!";
            }
        }
        // dd($error);
        if (!$error->status) {
            $message = Chatify::newMessage([
                "from_id" => $request->input("from_id"),
                "to_id" => $request->input("to_id"),
                "body" => $request->input("body"),
                "attachment" => $attachment
                    ? json_encode([
                        "new_name" => $attachment,
                        "old_name" => htmlentities(
                            trim($attachment_title),
                            ENT_QUOTES,
                            "UTF-8"
                        ),
                        "type" => "image", // Assuming the attachment type is always 'image'
                    ])
                    : null,
            ]);

            if ($request->input("from_id") != $request->input("to_id")) {
                // Check if the message is empty and assign a default value if necessary
                $messageContent = $request->input("body");

                // Initialize attachment object
                $attachment = new \stdClass();

                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name)
                        ? $attachmentData->new_name
                        : null;
                    $attachment->title = isset($attachmentData->old_name)
                        ? $attachmentData->old_name
                        : null;
                    $attachment->type = isset($attachmentData->type)
                        ? $attachmentData->type
                        : null;
                }
                // $reference_id = $request->input('reference_id');
                $a = [
                    "id" => $message->id,
                    "from_id" => $request->input("from_id"),
                    "to_id" => $request->input("to_id"),
                    "message" => $messageContent,
                    "attachment" => $attachment,
                    "reference_id" => $request->input("reference_id"),
                    "order_pooja_id" => $request->input("order_pooja_id"),
                    "remedy_order_id" => $request->input("remedy_order_id"),
                    "chat_info_id" => $request->input("chat_info_id"),
                    "timeAgo" => "1 second ago",
                    "created_at" => date("Y-m-d H:i:s"),
                    "isSender" => true,
                    "message_type" => $request->input("message_type"),
                    // 'message_type'=> "pooja",
                    "seen" => null,
                ];
                // dd($a );
                if (isset($a["attachment"]->file)) {
                    $chat_image = url(
                        "chatify/download/" . $a["attachment"]->file
                    );
                } else {
                    $chat_image = "";
                }
                // dd($chat_image);
                // Push the message to the appropriate channel
                // Chatify::push("private-chatify." . $request->input('to_id'), 'messaging', [
                //     'from_id' => $request->input('from_id'),
                //     'to_id' => $request->input('to_id'),
                //     'message' => Chatify::messageCard($a, true),
                // ]);
                // $ms1 = DB::table('ch_messages')
                //     ->where('from_id', $request->input('from_id'))
                //     ->where('to_id', $request->input('to_id'))
                //     ->orderBy('created_at', 'DESC')
                //     ->first();

                // DB::table('ch_messages')
                //     ->where('id', $ms1->id)
                //     ->update([
                //         'reference_id' => $request->input('reference_id'),
                //         'message_type' => $request->input('message_type'),
                //         'remedy_order_id' => $request->input('remedy_order_id'),
                //         'order_pooja_id' => $request->input('order_pooja_id'),
                //     ]);
            }
        } else {
            return Response::json([
                "status" => false,
                "error" => $error->message,
            ]);
        }
        $ms = DB::table("users")
            ->where("id", $request->input("from_id"))
            ->first();
        $ts = DB::table("users")
            ->where("id", $request->input("to_id"))
            ->first();

        $ms4 = DB::table("user_infos")
            ->where("id", $a["order_pooja_id"])
            ->first();

        $token = [];
        if ($ms->user_type == 1) {
            $messageData = [
                "message" => [
                    "token" => $ts->device_token,
                    "notification" => [
                        "title" => $ms->display_name ?? $ms->name,
                        "body" => $a["message"] ?? "Attachment",
                    ],
                    "data" => [
                        "id" => (string) $ms->id,
                        "type" => "astrologer",
                        "chat-id" => $a["id"],
                        "chat-image" => $chat_image,
                        "chat-referenceId" => $a["reference_id"],
                    ],
                ],
            ];

            $customerFCMService = new CustomerFCMService();
            $customerFCMService->sendMessage($messageData);
        } else {
            $messageData = [
                "message" => [
                    "token" => $ts->device_token,
                    "notification" => [
                        "title" => $ts->display_name ?? $ts->name,
                        // 'title' =>  $ms->name,
                        "body" => $a["message"] ?? "Attachment",
                    ],
                    "data" => [
                        "id" => (string) $ms->id,
                        "type" => "customer",
                        "chat-id" => $a["id"],
                        // 'is_resume' => $is_resume ?? false,
                        "chat-image" => $chat_image,
                        "chat-referenceId" => $a["reference_id"],
                    ],
                ],
            ];

            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
        }

        return Response::json([
            "status" => "200",
            "error" => $error,
            "chatId" => $a["id"],
            "message" => Chatify::messageCard(@$a),
            "tempID" => $request["temporaryMsgId"],
        ]);
    }
    //call/chat-form

    public function NotificationToAstrologer(Request $request)
    {
        $type = $request->type;
        if ($request->is_direct == 1 || $request->is_direct == "1") {
            $common2 = Communication::where(
                "id",
                $request->communication_id
            )->first();
            $token = [];
            if ($common2) {
                $user = User::where("id", $common2->astrologer_id)->first();
                $customer = User::where("id", $common2->user_id)->first();
                $UserInfo = UserInfo::where("id", $common2->info_id)->first();
                if ($user && !empty($user->device_token)) {
                    $ch = curl_init();
                    // Set cURL options
                    curl_setopt(
                        $ch,
                        CURLOPT_URL,
                        "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                    );
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    // Execute cURL session
                    $output = curl_exec($ch);
                    // Close cURL session
                    curl_close($ch);
                    // Decode the JSON response
                    $data = json_decode($output);

                    if ($type == "call" || $type == "video") {
                        $messageData = [
                            "message" => [
                                "token" => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                "notification" => [
                                    "title" => "Jyotish",
                                    "body" => "You have a new message",
                                ],
                                "data" => [
                                    "type" => "accept" . "-" . $type,
                                    "communicationId" => (string) $common2->id,
                                    "info_id" => (string) $common2->info_id,
                                    "astrologerId" =>
                                    (string) $common2->astrologer_id,
                                    "customerId" => (string) $common2->user_id,
                                    "duration" => $common2->duration_time,
                                    "start_time" => $common2->start_time,
                                    "lon" => $UserInfo->lon ?? "",
                                    "lat" => $UserInfo->lat ?? "",
                                    "rashi" => $UserInfo->rashi ?? "",
                                    "OrderId" => (string) $common2->order_id,
                                    "DOB" => $UserInfo->dob,
                                    "POB" => $UserInfo->dob_place,
                                    "TOB" => $UserInfo->dob_time,
                                    "gender" => $UserInfo->gender,
                                    "customerName" =>
                                    $UserInfo->first_name .
                                        " " .
                                        $UserInfo->last_name,
                                    "is_freechat" =>
                                    (string) $common2->is_freechat,
                                    "astrologerName" => $user->name,
                                    "customerImage" => $customer->avatar,
                                ],
                                "android" => ["priority" => "high"],
                                "apns" => [
                                    "payload" => [
                                        "aps" => [
                                            "alert" => [
                                                "type" =>
                                                "accept" . "-" . $type,
                                                "communicationId" =>
                                                (string) $common2->id,
                                                "info_id" =>
                                                (string) $common2->info_id,
                                                "astrologerId" =>
                                                (string) $common2->astrologer_id,
                                                "customerId" =>
                                                (string) $common2->user_id,
                                                "duration" =>
                                                $common2->duration_time,
                                                "start_time" =>
                                                $common2->start_time,
                                                "lon" => $UserInfo->lon ?? "",
                                                "lat" => $UserInfo->lat ?? "",
                                                "rashi" =>
                                                $UserInfo->rashi ?? "",
                                                "OrderId" =>
                                                (string) $common2->order_id,
                                                "DOB" => $UserInfo->dob,
                                                "POB" => $UserInfo->dob_place,
                                                "TOB" => $UserInfo->dob_time,
                                                "gender" => $UserInfo->gender,
                                                "customerName" =>
                                                $UserInfo->first_name .
                                                    " " .
                                                    $UserInfo->last_name,
                                                "is_freechat" =>
                                                (string) $common2->is_freechat,
                                                "astrologerName" => $user->name,
                                                "customerImage" =>
                                                $customer->avatar,
                                            ],
                                            "content-available" => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    } elseif ($type == "chat") {
                        $messageData = [
                            "message" => [
                                "token" => $user->device_token,
                                "notification" => [
                                    "title" => "Jyotish",
                                    "body" => "You have a new message",
                                ],
                                "data" => [
                                    "type" => "accept" . "-" . $type,
                                    "communicationId" => (string) $common2->id,
                                    "info_id" => (string) $common2->info_id,
                                    "astrologerId" =>
                                    (string) $common2->astrologer_id,
                                    "customerId" => (string) $common2->user_id,
                                    "duration" => $common2->duration_time,
                                    "start_time" => $common2->start_time,
                                    "lon" => $UserInfo->lon ?? "",
                                    "lat" => $UserInfo->lat ?? "",
                                    "rashi" => $UserInfo->rashi ?? "",
                                    "OrderId" => (string) $common2->order_id,
                                    "DOB" => $UserInfo->dob,
                                    "POB" => $UserInfo->dob_place,
                                    "TOB" => $UserInfo->dob_time,
                                    "gender" => $UserInfo->gender,
                                    "customerName" =>
                                    $UserInfo->first_name .
                                        " " .
                                        $UserInfo->last_name,
                                    "is_freechat" =>
                                    (string) $common2->is_freechat,
                                    "astrologerName" => $user->name,
                                    "customerImage" => $customer->avatar,
                                ],
                                "android" => ["priority" => "high"],
                                "apns" => [
                                    "payload" => [
                                        "aps" => [
                                            "alert" => [
                                                "type" =>
                                                "accept" . "-" . $type,
                                                "communicationId" =>
                                                (string) $common2->id,
                                                "info_id" =>
                                                (string) $common2->info_id,
                                                "astrologerId" =>
                                                (string) $common2->astrologer_id,
                                                "customerId" =>
                                                (string) $common2->user_id,
                                                "duration" =>
                                                $common2->duration_time,
                                                "start_time" =>
                                                $common2->start_time,
                                                "lon" => $UserInfo->lon ?? "",
                                                "lat" => $UserInfo->lat ?? "",
                                                "rashi" =>
                                                $UserInfo->rashi ?? "",
                                                "OrderId" =>
                                                (string) $common2->order_id,
                                                "DOB" => $UserInfo->dob,
                                                "POB" => $UserInfo->dob_place,
                                                "TOB" => $UserInfo->dob_time,
                                                "gender" => $UserInfo->gender,
                                                "customerName" =>
                                                $UserInfo->first_name .
                                                    " " .
                                                    $UserInfo->last_name,
                                                "is_freechat" =>
                                                (string) $common2->is_freechat,
                                                "astrologerName" => $user->name,
                                                "customerImage" =>
                                                $customer->avatar,
                                            ],
                                            "content-available" => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    }
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }
            }
        } else {
            $common2 = Communication::where(
                "id",
                $request->communication_id
            )->first();
            if ($common2) {
                $user = User::where("id", $common2->astrologer_id)->first();
                if ($user && !empty($user->device_token)) {
                    $messageData = [
                        "message" => [
                            "token" => $user->device_token,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" => "Request",
                                "communicationId" => (string) $common2->id,
                            ],
                            "android" => ["priority" => "high"],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" => "Request",
                                            "communicationId" =>
                                            (string) $common2->id,
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }
            }
        }
    }
    public function UserInfoForm(Request $request)
    {
        try {
            $direct = Communication::where(
                "astrologer_id",
                $request->astrologer_id
            )
                ->where(function ($query) {
                    $query
                        ->where("accept_by_astrologer", 0)
                        ->orWhere("accept_by_astrologer", 1);
                })
                ->whereNull("end_time")
                ->first();
            if ($direct == null) {
                $credits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");
                $debits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));

                $checkAmount = $credits - $debits;
                if ($checkAmount < 0) {
                    $checkAmount = 0;
                }
                if (
                    isset($checkAmount) &&
                    $request->free_chat != 1 &&
                    $checkAmount <= 0
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "Insufficient Amount.",
                    ]);
                }

                $count = Communication::where(
                    "astrologer_id",
                    $request->astrologer_id
                )
                    ->where("order_count", 0)
                    ->orderBy("id", "DESC")
                    ->count();
                //    dd($count );
                if ($count <= 2) {
                    return $this->handleCommunication1($request);
                } else {
                    return response()->json([
                        "status" => false,
                        "message" => "Waitlist Full.",
                    ]);
                }
            } else {
                $credits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");
                $debits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));

                $checkAmount = $credits - $debits;
                if ($checkAmount < 0) {
                    $checkAmount = 0;
                }
                if (
                    isset($checkAmount) &&
                    $request->free_chat != 1 &&
                    $checkAmount <= 0
                ) {
                    return response()->json([
                        "status" => false,
                        "message" => "Insufficient Amount.",
                    ]);
                }
                $count = Communication::where(
                    "astrologer_id",
                    $request->astrologer_id
                )
                    ->where("order_count", 0)
                    ->orderBy("id", "DESC")
                    ->count();
                if ($count <= 2) {
                    return $this->handleCommunication($request);
                } else {
                    return response()->json([
                        "status" => false,
                        "message" => "Waitlist Full.",
                    ]);
                }
            }
        } catch (\Exception $e) {
            return response()->json([
                "status" => false,
                "message" => "Operation failed. Please try again later.",
                "cause" => $e->getMessage(),
            ]);
        }
    }

    private function handleCommunication1($request)
    {
        try {
            $rules = [
                "user_id" => "required",
                "astrologer_id" => "required",
                "first_name" => "required",
                "gender" => "required",
                "dob" => "required",
                "dob_place" => "required",
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    "status" => false,
                    "errors" => $validation->errors(),
                ]);
            }

            // Handle user information
            $not_exact_dob_time = $request->not_exact_dob_time;
            $dob_time = $request->dob_time;

            if ($not_exact_dob_time == 1) {
                $dob_time = $dob_time ?? "12:00 PM";
            }

            $relationship_status = Helper::mapRelationshipStatus([
                $request->relationship_status,
            ]);
            $topicConcern = Helper::mapTopicConcern([$request->topic_concern]);

            $otherText =
                $topicConcern[0] == "Others" ? $request->other_text : "";

            $userInfoData = [
                "user_id" => $request->input("user_id"),
                "astrologer_id" => $request->input("astrologer_id"),
                "first_name" => $request->first_name,
                "last_name" => $request->last_name,
                "gender" => $request->gender,
                "lon" => $request->lon,
                "lat" => $request->lat,
                "dob" => date("Y-m-d", strtotime($request->dob)),
                "not_exact_dob_time" => $not_exact_dob_time,
                "dob_time" => strtolower($dob_time),
                "dob_place" => $request->dob_place,
                "relationship_status" => $relationship_status[0],
                "occupation" => $request->occupation,
                "topic_concern" => $topicConcern[0],
                "other_text" => $otherText,
                "created_at" => now(),
            ];
            $user_id = $request->input("user_id");
            $astrologer_id = $request->input("astrologer_id");
            $type = $request->input("type");

            $existingCommunication3 = Communication::where([
                "user_id" => $user_id,
                "is_freechat" => 1,
            ])->first();
            if (
                $existingCommunication3 != null &&
                $request->free_chat == 1 &&
                ($type = "chat")
            ) {
                return response()->json([
                    "status" => false,
                    "message" => "Already chat Free complete",
                ]);
            }

            $astrologer = Astrologer::where("user_id", $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == "chat") {
                $price =
                    $astrologer->chat_discount_price != 0
                    ? $astrologer->chat_discount_price
                    : $astrologer->chat_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "call"
            ) {
                $price =
                    $astrologer->call_discount_price != 0
                    ? $astrologer->call_discount_price
                    : $astrologer->call_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "video"
            ) {
                $price =
                    $astrologer->video_discount_price != 0
                    ? $astrologer->video_discount_price
                    : $astrologer->video_price;
            }
            $currentTime = now();
            $existingCommunication = Communication::where("user_id", $user_id)
                ->orderBy("id", "DESC")
                ->first();

            if ($existingCommunication) {
                if (
                    ($existingCommunication->order_count == 0 &&
                        $existingCommunication->wait_time > 0) ||
                    ($existingCommunication->order_count == 1 &&
                        $existingCommunication->end_time > $currentTime)
                ) {
                    return response()->json([
                        "status" => false,
                        "message" =>
                        "You Cannot join multiple offers at the same time",
                    ]);
                }
                if ($existingCommunication->order_count == 0) {
                    return response()->json([
                        "status" => false,
                        "message" => "You already have an entry",
                    ]);
                }
            }

            $wallet = null;
            $callduration = 0; // Set a default value
            if ($price > 0) {
                $credits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");
                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));

                $commUserBalance = $credits - $debits;
                if ($commUserBalance < 0) {
                    $commUserBalance = 0;
                }
                // $wallet = Wallet::where('user_id', $user_id)->where('is_success', 1)->orderBy('id', 'DESC')->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        // dd('FIRST',$type);
                        if ($type == "chat") {
                            $callduration =
                                $astrologer->chat_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->chat_discount_price
                                : $commUserBalance /
                                $astrologer->chat_price;
                            // dd('CHAT',$callduration);
                            // dd($astrologer->chat_discount_price,$commUserBalance,$astrologer->chat_discount_price,$astrologer->chat_price );
                        } elseif ($type == "call") {
                            $callduration =
                                $astrologer->call_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->call_discount_price
                                : $commUserBalance /
                                $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == "video") {
                            $callduration =
                                $astrologer->video_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->video_discount_price
                                : $commUserBalance /
                                $astrologer->video_price;
                        }
                        $callduration = intval($callduration / 5) * 5;
                        // dd($callduration );
                    }
                    // dd('NOT',$callduration);
                }

                if ($commUserBalance < $price) {
                    return response()->json([
                        "status" => false,
                        "message" => "Insufficient balance",
                    ]);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where(
                "astrologer_id",
                $astrologer_id
            )
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1
                                ->where("start_time", "<=", $currentTime)
                                ->where("end_time", ">=", $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn("order_count", [0, 2]);
                        });
                })
                ->orderBy("start_time", "DESC")
                ->get();

            // $waitingTime3 = 0;
            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if (
                    $communication->order_count == 0 ||
                    $communication->order_count == 2
                ) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes(
                        $communication->end_time
                    );
                }
            }
            // Insert user info and get the ID
            if ($request->has("id")) {
                $id = $request->id;
                $userInfo = UserInfo::where("id", $id)->update($userInfoData);

                // $userInfo = UserInfo::where('id', $id)->update($userInfoData);
                $userInfoId = $id;
                if (!$userInfo) {
                    return response()->json([
                        "status" => false,
                        "message" => "UserInfo not found",
                    ]);
                }
            } else {
                $userInfo = new UserInfo();
                $userInfo->user_id = $request->user_id;

                $userInfoId = UserInfo::insertGetId($userInfoData);
            }

            // Check for existing free communication records
            $checkfree = Communication::where("user_id", $user_id)
                // ->where('total_price', 0)
                // ->where("is_freechat", 1)
                ->orderBy("id", "DESC")
                ->first();
            // dd($callduration);
            // Determine if the communication is chat, call, or video
            $isChat = $type == "chat";
            $isCallOrVideo = $type == "call" || $type == "video";
            if (
                ($isChat && $request->free_chat != "1" && isset($checkfree)) ||
                $astrologer->free_chat == 0
            ) {
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } else {
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => 3, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "is_freechat" => $request->free_chat,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            $UserInfo1 = User::join(
                "user_infos",
                "users.id",
                "=",
                "user_infos.user_id"
            )
                ->where("user_infos.id", $userInfoId)
                ->select("user_infos.*", "users.avatar")
                ->first();

            // $UserInfo1 = UserInfo::where('id', $userInfoId)->first();
            $UserInfo1 = User::join(
                "user_infos",
                "users.id",
                "=",
                "user_infos.user_id"
            )
                ->where("user_infos.id", $userInfoId)
                ->select("user_infos.*", "users.avatar")
                ->first();

            $message = $request->has("id")
                ? "UserInfo updated successfully!"
                : "UserInfo registered successfully!";
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where("id", $common)->update([
                // 'accept_by_astrologer' => 1,
                // 'call_count' => DB::raw('call_count + 1'),
                "call_count" => 1,
                "order_id" => str_pad(
                    $common,
                    1 + $paddingLength,
                    "0",
                    STR_PAD_LEFT
                ),
            ]);

            $common2 = Communication::where("id", $common)->first();
            // // dd($common2);
            // // Communication::where('id', $common)->where('accept_by_astrologer', 0)->delete();
            // $token = [];
            // if ($common2) {
            //     $user = User::where('id', $common2->astrologer_id)->first();
            //     $customer = User::where('id', $common2->user_id)->first();
            //     $UserInfo = UserInfo::where('id', $common2->info_id)->first();
            //     if ($user && !empty($user->device_token)) {
            //         $ch = curl_init();
            //         // Set cURL options
            //         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
            //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            //         // Execute cURL session
            //         $output = curl_exec($ch);
            //         // Close cURL session
            //         curl_close($ch);
            //         // Decode the JSON response
            //         $data = json_decode($output);
            //         if ($type == 'call' || $type == 'video') {
            //             $messageData = [
            //                 'message' => [
            //                     'token' => $user->device_token,
            //                     // 'contentAvailable' => true,
            //                     // 'mutableContent' => true,
            //                     'notification' => [
            //                         'title' => 'Jyotish',
            //                         'body' => 'You have a new message',
            //                     ],
            //                     'data' => [
            //                         'type' => 'accept' . '-' . $type,
            //                         'communicationId' => (string) $common,
            //                         'info_id' => (string) $common2->info_id,
            //                         'astrologerId' => (string) $common2->astrologer_id,
            //                         'customerId' => (string) $common2->user_id,
            //                         'duration' => $common2->duration_time,
            //                         'start_time' => $common2->start_time,
            //                         'lon' => $UserInfo->lon ?? "",
            //                         'lat' => $UserInfo->lat ?? "",
            //                         'rashi' => $UserInfo->rashi ?? "",
            //                         'OrderId' => (string) $common2->order_id,
            //                         'DOB' => $UserInfo->dob,
            //                         'POB' => $UserInfo->dob_place,
            //                         'TOB' => $UserInfo->dob_time,
            //                         'gender' => $UserInfo->gender,
            //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                         'is_freechat' => (string) $common2->is_freechat,
            //                         'astrologerName' => $user->name,
            //                         'customerImage' => $customer->avatar,
            //                     ],
            //                     'android' => [
            //                         'priority' => 'high',
            //                     ],
            //                     'apns' => [
            //                         'payload' => [
            //                             'aps' => [
            //                                 'alert' => [
            //                                     'type' => 'accept' . '-' . $type,
            //                                     'communicationId' => (string) $common,
            //                                     'info_id' => (string) $common2->info_id,
            //                                     'astrologerId' => (string) $common2->astrologer_id,
            //                                     'customerId' => (string) $common2->user_id,
            //                                     'duration' => $common2->duration_time,
            //                                     'start_time' => $common2->start_time,
            //                                     'lon' => $UserInfo->lon ?? "",
            //                                     'lat' => $UserInfo->lat ?? "",
            //                                     'rashi' => $UserInfo->rashi ?? "",
            //                                     'OrderId' => (string) $common2->order_id,
            //                                     'DOB' => $UserInfo->dob,
            //                                     'POB' => $UserInfo->dob_place,
            //                                     'TOB' => $UserInfo->dob_time,
            //                                     'gender' => $UserInfo->gender,
            //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                                     'is_freechat' => (string) $common2->is_freechat,
            //                                     'astrologerName' => $user->name,
            //                                     'customerImage' => $customer->avatar,
            //                                 ],
            //                                 'content-available' => 1,
            //                             ],
            //                         ],
            //                     ],
            //                 ],
            //             ];
            //         } elseif ($type == 'chat') {
            //             $messageData = [
            //                 'message' => [
            //                     'token' => $user->device_token,
            //                     'notification' => [
            //                         'title' => 'Jyotish',
            //                         'body' => 'You have a new message',
            //                     ],
            //                     'data' => [
            //                         'type' => 'accept' . '-' . $type,
            //                         'communicationId' => (string) $common,
            //                         'info_id' => (string) $common2->info_id,
            //                         'astrologerId' => (string) $common2->astrologer_id,
            //                         'customerId' => (string) $common2->user_id,
            //                         'duration' => $common2->duration_time,
            //                         'start_time' => $common2->start_time,
            //                         'lon' => $UserInfo->lon ?? "",
            //                         'lat' => $UserInfo->lat ?? "",
            //                         'rashi' => $UserInfo->rashi ?? "",
            //                         'OrderId' => (string) $common2->order_id,
            //                         'DOB' => $UserInfo->dob,
            //                         'POB' => $UserInfo->dob_place,
            //                         'TOB' => $UserInfo->dob_time,
            //                         'gender' => $UserInfo->gender,
            //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                         'is_freechat' => (string) $common2->is_freechat,
            //                         'astrologerName' => $user->name,
            //                         'customerImage' => $customer->avatar,
            //                     ],
            //                     'android' => [
            //                         'priority' => 'high',
            //                     ],
            //                     'apns' => [
            //                         'payload' => [
            //                             'aps' => [
            //                                 'alert' => [
            //                                     'type' => 'accept' . '-' . $type,
            //                                     'communicationId' => (string) $common,
            //                                     'info_id' => (string) $common2->info_id,
            //                                     'astrologerId' => (string) $common2->astrologer_id,
            //                                     'customerId' => (string) $common2->user_id,
            //                                     'duration' => $common2->duration_time,
            //                                     'start_time' => $common2->start_time,
            //                                     'lon' => $UserInfo->lon ?? "",
            //                                     'lat' => $UserInfo->lat ?? "",
            //                                     'rashi' => $UserInfo->rashi ?? "",
            //                                     'OrderId' => (string) $common2->order_id,
            //                                     'DOB' => $UserInfo->dob,
            //                                     'POB' => $UserInfo->dob_place,
            //                                     'TOB' => $UserInfo->dob_time,
            //                                     'gender' => $UserInfo->gender,
            //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                                     'is_freechat' => (string) $common2->is_freechat,
            //                                     'astrologerName' => $user->name,
            //                                     'customerImage' => $customer->avatar,
            //                                 ],
            //                                 'content-available' => 1,
            //                             ],
            //                         ],
            //                     ],
            //                 ],
            //             ];
            //         }
            //         $astrologerFCMService = new AstrologerFCMService();
            //         $astrologerFCMService->sendMessage($messageData);
            //     } else {
            //     }
            // }
            return response()->json([
                "status" => true,
                "message" => $message,
                "data" => $UserInfo1,
                "common" => $common2,
                "is_direct" => 1,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => true,
                "message" => "Operation failed. Please try again later1.",
                "cause" => $e->getMessage(),
            ]);
        }
    }

    private function handleCommunication($request)
    {
        try {
            $rules = [
                "user_id" => "required",
                "astrologer_id" => "required",
                "first_name" => "required",
                "gender" => "required",
                "dob" => "required",
                "dob_place" => "required",
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    "status" => false,
                    "errors" => $validation->errors(),
                ]);
            }

            // Handle user information
            $not_exact_dob_time = $request->not_exact_dob_time;
            $dob_time = $request->dob_time;

            if ($not_exact_dob_time == 1) {
                $dob_time = $dob_time ?? "12:00 PM";
            }

            $relationship_status = Helper::mapRelationshipStatus([
                $request->relationship_status,
            ]);
            $topicConcern = Helper::mapTopicConcern([$request->topic_concern]);

            $otherText =
                $topicConcern[0] == "Others" ? $request->other_text : "";

            $userInfoData = [
                "user_id" => $request->input("user_id"),
                "astrologer_id" => $request->input("astrologer_id"),
                "first_name" => $request->first_name,
                "last_name" => $request->last_name,
                "gender" => $request->gender,
                "dob" => date("Y-m-d", strtotime($request->dob)),
                "not_exact_dob_time" => $not_exact_dob_time,
                "dob_time" => $dob_time,
                "dob_place" => $request->dob_place,
                "relationship_status" => $relationship_status[0],
                "occupation" => $request->occupation,
                "topic_concern" => $topicConcern[0],
                "other_text" => $otherText,
                "created_at" => now(),
            ];
            $user_id = $request->input("user_id");
            $astrologer_id = $request->input("astrologer_id");
            $type = $request->input("type");

            $existingCommunication3 = Communication::where([
                "user_id" => $user_id,
                "is_freechat" => 1,
            ])->first();
            if (
                $existingCommunication3 != null &&
                $request->free_chat == 1 &&
                ($type = "chat")
            ) {
                return response()->json([
                    "status" => false,
                    "message" => "Already chat Free complete",
                ]);
            }

            $astrologer = Astrologer::where("user_id", $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == "chat") {
                $price =
                    $astrologer->chat_discount_price != 0
                    ? $astrologer->chat_discount_price
                    : $astrologer->chat_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "call"
            ) {
                $price =
                    $astrologer->call_discount_price != 0
                    ? $astrologer->call_discount_price
                    : $astrologer->call_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "video"
            ) {
                $price =
                    $astrologer->video_discount_price != 0
                    ? $astrologer->video_discount_price
                    : $astrologer->video_price;
            }

            $currentTime = now();
            $existingCommunication = Communication::where("user_id", $user_id)
                ->orderBy("id", "DESC")
                ->first();

            if ($existingCommunication) {
                if (
                    ($existingCommunication->order_count == 0 &&
                        $existingCommunication->wait_time > 0) ||
                    ($existingCommunication->order_count == 1 &&
                        $existingCommunication->end_time > $currentTime)
                ) {
                    return response()->json([
                        "status" => false,
                        "message" =>
                        "You Cannot join multiple offers at the same time",
                    ]);
                }
                if ($existingCommunication->order_count == 0) {
                    return response()->json([
                        "status" => false,
                        "message" => "You already have an entry",
                    ]);
                }
            }

            $wallet = null;

            $callduration = 0; // Set a default value
            if ($price > 0) {
                $credits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");

                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));

                $commUserBalance = $credits - $debits;
                if ($commUserBalance < 0) {
                    $commUserBalance = 0;
                }
                // $wallet = Wallet::where('user_id', $user_id)->where('is_success', 1)->orderBy('id', 'DESC')->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        if ($type == "chat") {
                            // $callduration = 5;
                            $callduration =
                                $astrologer->chat_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->chat_discount_price
                                : $commUserBalance /
                                $astrologer->chat_price;
                        } elseif ($type == "call") {
                            $callduration =
                                $astrologer->call_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->call_discount_price
                                : $commUserBalance /
                                $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == "video") {
                            $callduration =
                                $astrologer->video_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->video_discount_price
                                : $commUserBalance /
                                $astrologer->video_price;
                        }
                    }
                }

                if ($commUserBalance < $price) {
                    return response()->json([
                        "status" => false,
                        "message" => "Insufficient balance",
                    ]);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where(
                "astrologer_id",
                $astrologer_id
            )
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1
                                ->where("start_time", "<=", $currentTime)
                                ->where("end_time", ">=", $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn("order_count", [0, 2]);
                        });
                })
                ->orderBy("start_time", "DESC")
                ->get();

            // $waitingTime3 = 0;
            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if (
                    $communication->order_count == 0 ||
                    $communication->order_count == 2
                ) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes(
                        $communication->end_time
                    );
                }
            }
            // Insert user info and get the ID
            if ($request->has("id")) {
                $id = $request->id;
                $customer = $request->user_id;
                $astrologer = $request->astrologer_id;
                $userInfo = UserInfo::where("id", $id)->update($userInfoData);

                // $userInfo = UserInfo::where('id', $id)->update($userInfoData);
                $userInfoId = $id;
                if (!$userInfo) {
                    return response()->json([
                        "status" => false,
                        "message" => "UserInfo not found",
                    ]);
                }
            } else {
                $userInfo = new UserInfo();
                $userInfo->user_id = $request->user_id;

                $userInfoId = UserInfo::insertGetId($userInfoData);
            }

            // Check for existing free communication records
            $checkfree = Communication::where("user_id", $user_id)
                // ->where('total_price', 0)
                // ->where("is_freechat", 1)
                ->orderBy("id", "DESC")
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == "chat";
            $isCallOrVideo = $type == "call" || $type == "video";
            // if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
            if ($isChat && $request->free_chat != "1" && isset($checkfree)) {
                // dd('asdfj');
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
                // dd('asdfj2');
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } else {
                // dd('asdfj3');
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => 3, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "is_freechat" => $request->free_chat,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            // $UserInfo1 = UserInfo::where('id', $userInfoId)->first();
            $UserInfo1 = User::join(
                "user_infos",
                "users.id",
                "=",
                "user_infos.user_id"
            )
                ->where("user_infos.id", $userInfoId)
                ->select("user_infos.*", "users.avatar")
                ->first();

            $message = $request->has("id")
                ? "UserInfo updated successfully!"
                : "UserInfo registered successfully!";
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where("id", $common)->update([
                "call_count" => 1,
                "order_id" => str_pad(
                    $common,
                    1 + $paddingLength,
                    "0",
                    STR_PAD_LEFT
                ),
            ]);
            $common2 = Communication::where("id", $common)->first();
            // // $token = [];
            // if ($common2) {
            //     $user = User::where('id', $common2->astrologer_id)->first();
            //     if ($user && !empty($user->device_token)) {
            //         $messageData = [
            //             'message' => [
            //                 'token' => $user->device_token,
            //                 // 'contentAvailable' => true,
            //                 // 'mutableContent' => true,
            //                 'notification' => [
            //                     'title' => 'Jyotish',
            //                     'body' => 'You have a new message',
            //                 ],
            //                 'data' => [
            //                     'type' => "Request",
            //                     'communicationId' => (string) $common,
            //                 ],
            //                 'android' => [
            //                     'priority' => 'high',
            //                 ],
            //                 'apns' => [
            //                     'payload' => [
            //                         'aps' => [
            //                             'alert' => [
            //                                 'type' => "Request",
            //                                 'communicationId' => (string) $common,
            //                             ],
            //                             'content-available' => 1,
            //                         ],
            //                     ],
            //                 ],
            //             ],
            //         ];
            //         // $messageData = [
            //         //     'message' => [
            //         //         'token' => $user->device_token,
            //         //         'notification' => [
            //         //             'title' => 'Jyotish',
            //         //             'body' => 'You have a new message'
            //         //         ],
            //         //         'data' => [
            //         //             'type' => "Request",
            //         //             'communicationId' => (string) $common
            //         //         ]
            //         //     ]
            //         // ];
            //         $astrologerFCMService = new AstrologerFCMService();
            //         $astrologerFCMService->sendMessage($messageData);
            //     } else {
            //     }
            // }
            return response()->json([
                "status" => true,
                "message" => $message,
                "data" => $UserInfo1,
                "common" => $common2,
                "is_direct" => 0,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => true,
                "message" => "Operation failed. Please try again later.",
                "cause" => $e->getMessage(),
            ]);
        }
    }
    //         public function UserInfoFree(Request $request)
    // {
    //     try {
    //         $liveAstrologerIds = DB::table('astrologer_lives')->pluck('astrologer_id')->toArray();

    //         $freeChatEntry = AstrologerFreeChat::first();
    //         if (!$freeChatEntry) {
    //             $freeChatEntry = AstrologerFreeChat::create(['astrologer_id' => 0]);
    //         }

    //         $lastAstrologerId = User::select("astrologers.user_id")
    //             ->join("astrologers", "users.id", "=", "astrologers.user_id")
    //             ->leftJoin("communications", "astrologers.user_id", "=", "communications.astrologer_id")
    //             ->whereNotIn("communications.order_count", [0, 2])
    //             ->where("users.status", 1)
    //             ->whereNotNull("astrologers.status_chat")
    //             ->where("users.is_flag_free", 0)
    //             ->whereNotIn("astrologers.user_id", $liveAstrologerIds)
    //             ->where("astrologers.status_chat", 1)
    //             ->where("astrologers.free_chat", 1)
    //             ->where("users.is_complete", 1)
    //             ->where("users.approved", 1)
    //             // ->where('astrologers.user_id','!=', 1521)
    //             ->where("astrologers.user_id", 1521)
    //             ->groupBy("astrologers.user_id")
    //             ->orderBy("users.id", "ASC")
    //             ->pluck("astrologers.user_id")
    //             ->toArray();

    //         if (empty($lastAstrologerId)) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'No eligible astrologers found.',
    //             ]);
    //         }

    //         $ast_id = 0;
    //         foreach ($lastAstrologerId as $last) {
    //             if ($freeChatEntry->astrologer_id < $last) {
    //                 $ast_id = $last;
    //                 break;
    //             }
    //         }
    //         if ($ast_id == 0) {
    //             $ast_id = $lastAstrologerId[0];
    //         }

    //         $assignedAstrologerId = $ast_id;

    //         AstrologerFreeChat::updateOrCreate(
    //             ["id" => $freeChatEntry->id],
    //             ["astrologer_id" => $assignedAstrologerId]
    //         );

    //         $direct = Communication::where("astrologer_id", $assignedAstrologerId)
    //             ->where(function ($query) {
    //                 $query->where("accept_by_astrologer", 0)
    //                       ->orWhere("accept_by_astrologer", 1);
    //             })
    //             ->whereNull("end_time")
    //             ->first();

    //         // Common Wallet Balance Check
    //         $credits = Wallet::where("user_id", $request->user_id)
    //             ->where("payment_type", "credit")
    //             ->where("is_success", 1)
    //             ->sum("value");

    //         $debits = Wallet::where("user_id", $request->user_id)
    //             ->where("payment_type", "debit")
    //             ->where("is_success", 1)
    //             ->sum(DB::raw("wallet_deducted"));

    //         $checkAmount = max(0, $credits - $debits);

    //         if ($request->free_chat == 1) {
    //             if ($request->free_chat_price > 0 && $checkAmount < $request->free_chat_price) {
    //                 return response()->json(["status" => false, "message" => "Insufficient Amount."]);
    //             }
    //         } else {
    //             if ($checkAmount <= 0) {
    //                 return response()->json(["status" => false, "message" => "Insufficient Amount."]);
    //             }
    //         }

    //         // Communication count
    //         $count = Communication::where("astrologer_id", $assignedAstrologerId)
    //             ->where("order_count", 0)
    //             ->orderBy("id", "DESC")
    //             ->count();

    //         if ($count <= 2) {
    //             $method = $direct == null ? 'handleCommunication33' : 'handleCommunication22';
    //             return $this->$method($request, $assignedAstrologerId);
    //         } else {
    //             return response()->json(["status" => false, "message" => "Waitlist Full."]);
    //         }

    //     } catch (\Exception $e) {
    //         return response()->json([
    //             "status" => false,
    //             "message" => "Operation failed. Please try again later.",
    //             "cause" => $e->getMessage(),
    //             "line" => $e->getLine(),
    //         ]);
    //     }
    // }

    public function UserInfoFree(Request $request)
    {
        try {

            $liveAstrologerIds = DB::table('astrologer_lives')->pluck('astrologer_id')->toArray();
            // Step
            // 1: Ensure a zero entry exists in AstrologerFreeChat
            $freeChatEntry = AstrologerFreeChat::first();

            // Variable to store the newly assigned astrologer_id
            $lastAstrologerId = User::select("astrologers.user_id")
                ->join("astrologers", "users.id", "=", "astrologers.user_id")
                ->leftJoin(
                    "communications",
                    "astrologers.user_id",
                    "=",
                    "communications.astrologer_id"
                )
                // ->join('astrologer_free_chats', 'communications.astrologer_id', '=', 'astrologer_free_chats.astrologer_id')

                ->whereNotIn("communications.order_count", [0, 2])
                //   ->where('users.is_online', 1) // Only online users

                ->where("users.status", 1) // Only online users

                ->whereNotNull("astrologers.status_chat")
                ->Where("users.is_flag_free", 0)
                ->whereNotIn("astrologers.user_id", $liveAstrologerIds) // ✅ Exclude live astrologers
                ->Where("astrologers.status_chat", 1)
                ->where("astrologers.free_chat", 1) // Astrologers eligible for free chat

                ->where("users.is_complete", 1) // Complete profile

                ->where("users.approved", 1) // Approved by admin
                ->where('astrologers.user_id', '!=', 1521)
                // ->where('astrologers.user_id', 1521)

                ->groupBy("astrologers.user_id") // Group by astrologer ID

                ->orderBy("users.id", "ASC") // Order by user ID ascending

                ->pluck("astrologers.user_id")
                ->toArray();
            if (empty($lastAstrologerId)) {
                return response()->json([
                    'status' => false,
                    'message' => 'No eligible astrologers found.',
                ]);
            }


            // $assignedAstrologerId = $lastAstrologerId;
            //   dd($lastAstrologerId);
            $ast_id = 0;
            foreach ($lastAstrologerId as $key => $last) {
                // dd($last);
                if ($freeChatEntry->astrologer_id < $last) {
                    $ast_id = $last;
                    break;
                }
            }
            if ($ast_id == 0) {
                $ast_id = $lastAstrologerId[0];
            }

            $assignedAstrologerId = $ast_id;

            AstrologerFreeChat::updateOrCreate(
                ["id" => $freeChatEntry->id],
                ["astrologer_id" => $assignedAstrologerId]
            );

            $direct = Communication::where(
                "astrologer_id",
                $assignedAstrologerId
            )
                ->where(function ($query) {
                    $query
                        ->where("accept_by_astrologer", 0)
                        ->orWhere("accept_by_astrologer", 1);
                })
                ->whereNull("end_time")
                ->first();

            if ($direct == null) {
                $credits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");

                // Sum of debit values (including wallet_deducted)
                $debits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));


                $checkAmount = max(0, $credits - $debits); // Ensure it's never negative
                // Check balance for free and paid chat
                if ($request->free_chat == 1) {
                    if (
                        $request->free_chat_price > 0 &&
                        $checkAmount < $request->free_chat_price
                    ) {
                        return response()->json([
                            "status" => false,
                            "message" => "Insufficient Amount.",
                        ]);
                    }
                } else {
                    if ($checkAmount <= 0) {
                        return response()->json([
                            "status" => false,
                            "message" => "Insufficient Amount.",
                        ]);
                    }
                }

                $count = Communication::where(
                    "astrologer_id",
                    $assignedAstrologerId
                )
                    ->where("order_count", 0)
                    ->orderBy("id", "DESC")
                    ->count();
                //    dd($count );
                if ($count <= 2) {
                    return $this->handleCommunication33(
                        $request,
                        $assignedAstrologerId
                    );
                } else {
                    return response()->json([
                        "status" => false,
                        "message" => "Waitlist Full.",
                    ]);
                }
            } else {
                $credits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");

                // Sum of debit values (including wallet_deducted)
                $debits = Wallet::where("user_id", $request->user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));

                $checkAmount = max(0, $credits - $debits); // Ensure it's never negative
                // Check balance for free and paid chat
                if ($request->free_chat == 1) {
                    if (
                        $request->free_chat_price > 0 &&
                        $checkAmount < $request->free_chat_price
                    ) {
                        return response()->json([
                            "status" => false,
                            "message" => "Insufficient Amount.",
                        ]);
                    }
                } else {
                    if ($checkAmount <= 0) {
                        return response()->json([
                            "status" => false,
                            "message" => "Insufficient Amount.",
                        ]);
                    }
                }

                $count = Communication::where(
                    "astrologer_id",
                    $assignedAstrologerId
                )
                    ->where("order_count", 0)
                    ->orderBy("id", "DESC")
                    ->count();
                //    dd($count );
                if ($count <= 2) {
                    return $this->handleCommunication22(
                        $request,
                        $assignedAstrologerId
                    );
                } else {
                    return response()->json([
                        "status" => false,
                        "message" => "Waitlist Full.",
                    ]);
                }
            }
        } catch (\Exception $e) {
            return response()->json([
                "status" => false,
                "message" => "Operation failed. Please try again later.",
                "cause" => $e->getLine(),
            ]);
        }
    }

    private function handleCommunication33($request, $assignedAstrologerId)
    {
        try {
            $rules = [
                "user_id" => "required",
                // 'astrologer_id' => 'required',
                "first_name" => "required",
                "gender" => "required",
                "dob" => "required",
                "dob_place" => "required",
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    "status" => false,
                    "errors" => $validation->errors(),
                ]);
            }

            // Handle user information
            $not_exact_dob_time = $request->not_exact_dob_time;
            $dob_time = $request->dob_time;

            if ($not_exact_dob_time == 1) {
                $dob_time = $dob_time ?? "12:00 PM";
            }

            $relationship_status = Helper::mapRelationshipStatus([
                $request->relationship_status,
            ]);
            $topicConcern = Helper::mapTopicConcern([$request->topic_concern]);

            $otherText =
                $topicConcern[0] == "Others" ? $request->other_text : "";

            $userInfoData = [
                "user_id" => $request->input("user_id"),
                "astrologer_id" => $assignedAstrologerId,
                "first_name" => $request->first_name,
                "last_name" => $request->last_name,
                "gender" => $request->gender,
                "lon" => $request->lon,
                "lat" => $request->lat,
                "dob" => date("Y-m-d", strtotime($request->dob)),
                "not_exact_dob_time" => $not_exact_dob_time,
                "dob_time" => strtolower($dob_time),
                "dob_place" => $request->dob_place,
                "relationship_status" => $relationship_status[0],
                "occupation" => $request->occupation,
                "topic_concern" => $topicConcern[0],
                "other_text" => $otherText,
                "created_at" => now(),
            ];

            $user_id = $request->input("user_id");
            $astrologer_id = $assignedAstrologerId;
            $type = $request->input("type");

            $existingCommunication3 = Communication::where([
                "user_id" => $user_id,
                "is_freechat" => 1,
            ])->first();
            if (
                $existingCommunication3 != null &&
                $request->free_chat == 1 &&
                ($type == "chat")
            ) {
                return response()->json([
                    "status" => false,
                    "message" => "Already chat Free complete",
                ]);
            }

            $astrologer = Astrologer::where("user_id", $astrologer_id)->first();

            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == "chat") {
                $price =
                    $astrologer->chat_discount_price != 0
                    ? $astrologer->chat_discount_price
                    : $astrologer->chat_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "call"
            ) {
                $price =
                    $astrologer->call_discount_price != 0
                    ? $astrologer->call_discount_price
                    : $astrologer->call_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "video"
            ) {
                $price =
                    $astrologer->video_discount_price != 0
                    ? $astrologer->video_discount_price
                    : $astrologer->video_price;
            }
            $currentTime = now();
            $existingCommunication = Communication::where("user_id", $user_id)
                ->orderBy("id", "DESC")
                ->first();

            if ($existingCommunication) {
                if (
                    ($existingCommunication->order_count == 0 &&
                        $existingCommunication->wait_time > 0) ||
                    ($existingCommunication->order_count == 1 &&
                        $existingCommunication->end_time > $currentTime)
                ) {
                    return response()->json([
                        "status" => false,
                        "message" =>
                        "You Cannot join multiple offers at the same time",
                    ]);
                }
                if ($existingCommunication->order_count == 0) {
                    return response()->json([
                        "status" => false,
                        "message" => "You already have an entry",
                    ]);
                }
            }

            $wallet = null;
            $callduration = 0; // Set a default value
            if ($price > 0) {
                $commUserBalance = 0;
                $credits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");

                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));
                $commUserBalance = max(0, $credits - $debits); // never negative
                // Check if user has enough balance
                if ($commUserBalance < $price) {
                    return response()->json([
                        "status" => false,
                        "message" => "Insufficient balance",
                    ]);
                }

                // $wallet = Wallet::where('user_id', $user_id)
                //     ->where('is_success', 1)
                //     ->orderBy('id', 'DESC')
                //     ->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        if ($type == "chat") {
                            $callduration =
                                $astrologer->chat_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->chat_discount_price
                                : $commUserBalance /
                                $astrologer->chat_price;
                        } elseif ($type == "call") {
                            $callduration =
                                $astrologer->call_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->call_discount_price
                                : $commUserBalance /
                                $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == "video") {
                            $callduration =
                                $astrologer->video_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->video_discount_price
                                : $commUserBalance /
                                $astrologer->video_price;
                        }
                        $callduration = intval($callduration / 5) * 5;
                        // dd($callduration );
                    }
                }
                //  if (!$wallet || $commUserBalance < $price) {
                // // if (!$wallet || $wallet->total_value < $price) {
                //     return response()->json(['status' => false, 'message' => 'Insufficient balance5']);
                // }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where(
                "astrologer_id",
                $astrologer_id
            )
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1
                                ->where("start_time", "<=", $currentTime)
                                ->where("end_time", ">=", $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn("order_count", [0, 2]);
                        });
                })
                ->orderBy("start_time", "DESC")
                ->get();

            // $waitingTime3 = 0;
            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if (
                    $communication->order_count == 0 ||
                    $communication->order_count == 2
                ) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes(
                        $communication->end_time
                    );
                }
            }
            // Insert user info and get the ID
            if ($request->has("id")) {
                $id = $request->id;
                $userInfo = UserInfo::where("id", $id)->update($userInfoData);

                // $userInfo = UserInfo::where('id', $id)->update($userInfoData);
                $userInfoId = $id;
                if (!$userInfo) {
                    return response()->json([
                        "status" => false,
                        "message" => "UserInfo not found",
                    ]);
                }
            } else {
                $userInfo = new UserInfo();
                $userInfo->user_id = $request->user_id;

                $userInfoId = UserInfo::insertGetId($userInfoData);

                $customerProfile = [
                    "user_id" => $request->input("user_id"),
                    "gender" => $request->gender,
                    "lon" => $request->lon,
                    "lat" => $request->lat,
                    "dob" => date("Y-m-d", strtotime($request->dob)),
                    "dob_time" => strtolower($dob_time),
                    "dob_place" => $request->dob_place,
                    "created_at" => now(),
                ];
                $Profile = Customer::insertGetId($customerProfile);

                $userCustomter = User::where("id", $request->user_id)->update([
                    "name" => $request->first_name . $request->last_name,
                    "is_complete" => "1",
                    "updated_at" => date("Y-m-d H:i:s"),
                ]);
            }

            // Check for existing free communication records
            $checkfree = Communication::where("user_id", $user_id)
                // ->where('total_price', 0)
                ->where("is_freechat", 1)
                ->orderBy("id", "DESC")
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == "chat";
            $isCallOrVideo = $type == "call" || $type == "video";
            if (
                ($isChat && $request->free_chat != "1" && isset($checkfree)) ||
                $astrologer->free_chat == 0
            ) {
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } else {
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => (int) $request->free_chat_price ?? 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => 3, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "is_freechat" => $request->free_chat,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            // $UserInfo1 = UserInfo::where('id', $userInfoId)->first();
            $UserInfo1 = User::join(
                "user_infos",
                "users.id",
                "=",
                "user_infos.user_id"
            )
                ->where("user_infos.id", $userInfoId)
                ->select("user_infos.*", "users.avatar")
                ->first();

            $message = $request->has("id")
                ? "UserInfo updated successfully!"
                : "UserInfo registered successfully!";
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where("id", $common)->update([
                // 'accept_by_astrologer' => 1,
                "call_count" => DB::raw("call_count + 1"),
                "order_id" => str_pad(
                    $common,
                    1 + $paddingLength,
                    "0",
                    STR_PAD_LEFT
                ),
            ]);

            $common2 = Communication::where("id", $common)->first();
            // dd($common2);
            // Communication::where('id', $common)->where('accept_by_astrologer', 0)->delete();

            // $token = [];
            // if ($common2)
            // {
            //     $user = User::where('id', $common2->astrologer_id)
            //         ->first();
            //     $customer = User::where('id', $common2->user_id)
            //         ->first();
            //     $UserInfo = UserInfo::where('id', $common2->info_id)
            //         ->first();
            //     if ($user && !empty($user->device_token))
            //     {
            //         $ch = curl_init();
            //         // Set cURL options
            //         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
            //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            //         // Execute cURL session
            //         $output = curl_exec($ch);
            //         // Close cURL session
            //         curl_close($ch);
            //         // Decode the JSON response
            //         $data = json_decode($output);

            //         if ($type == 'call' || $type == 'video')
            //         {
            //             $messageData = ['message' => ['token' => $user->device_token,
            //             // 'contentAvailable' => true,
            //             // 'mutableContent' => true,
            //             'notification' => ['title' => 'Jyotish', 'body' => 'You have a new message', ], 'data' => ['type' => 'accept' . '-' . $type, 'communicationId' => (string)$common, 'info_id' => (string)$common2->info_id, 'astrologerId' => (string)$common2->astrologer_id, 'customerId' => (string)$common2->user_id, 'duration' => $common2->duration_time, 'start_time' => $common2->start_time, 'lon' => $UserInfo->lon ?? "", 'lat' => $UserInfo->lat ?? "", 'rashi' => $UserInfo->rashi ?? "", 'OrderId' => (string)$common2->order_id, 'DOB' => $UserInfo->dob, 'POB' => $UserInfo->dob_place, 'TOB' => $UserInfo->dob_time, 'gender' => $UserInfo->gender, 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name, 'is_freechat' => (string)$common2->is_freechat, 'astrologerName' => $user->name, 'customerImage' => $customer->avatar, ], 'android' => ['priority' => 'high', ], 'apns' => ['payload' => ['aps' => ['alert' => ['type' => 'accept' . '-' . $type, 'communicationId' => (string)$common, 'info_id' => (string)$common2->info_id, 'astrologerId' => (string)$common2->astrologer_id, 'customerId' => (string)$common2->user_id, 'duration' => $common2->duration_time, 'start_time' => $common2->start_time, 'lon' => $UserInfo->lon ?? "", 'lat' => $UserInfo->lat ?? "", 'rashi' => $UserInfo->rashi ?? "", 'OrderId' => (string)$common2->order_id, 'DOB' => $UserInfo->dob, 'POB' => $UserInfo->dob_place, 'TOB' => $UserInfo->dob_time, 'gender' => $UserInfo->gender, 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name, 'is_freechat' => (string)$common2->is_freechat, 'astrologerName' => $user->name, 'customerImage' => $customer->avatar, ], 'content-available' => 1, ], ], ], ], ];
            //         }
            //         elseif ($type == 'chat')
            //         {
            //             $messageData = ['message' => ['token' => $user->device_token,
            //             // 'contentAvailable' => true,
            //             // 'mutableContent' => true,
            //             'notification' => ['title' => 'Jyotish', 'body' => 'You have a new message', ], 'data' => ['type' => 'accept' . '-' . $type, 'communicationId' => (string)$common, 'info_id' => (string)$common2->info_id, 'astrologerId' => (string)$common2->astrologer_id, 'customerId' => (string)$common2->user_id, 'duration' => $common2->duration_time, 'start_time' => $common2->start_time, 'lon' => $UserInfo->lon ?? "", 'lat' => $UserInfo->lat ?? "", 'rashi' => $UserInfo->rashi ?? "", 'OrderId' => (string)$common2->order_id, 'DOB' => $UserInfo->dob, 'POB' => $UserInfo->dob_place, 'TOB' => $UserInfo->dob_time, 'gender' => $UserInfo->gender, 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name, 'is_freechat' => (string)$common2->is_freechat, 'astrologerName' => $user->name, 'customerImage' => $customer->avatar, ], 'android' => ['priority' => 'high', ], 'apns' => ['payload' => ['aps' => ['alert' => ['type' => 'accept' . '-' . $type, 'communicationId' => (string)$common, 'info_id' => (string)$common2->info_id, 'astrologerId' => (string)$common2->astrologer_id, 'customerId' => (string)$common2->user_id, 'duration' => $common2->duration_time, 'start_time' => $common2->start_time, 'lon' => $UserInfo->lon ?? "", 'lat' => $UserInfo->lat ?? "", 'rashi' => $UserInfo->rashi ?? "", 'OrderId' => (string)$common2->order_id, 'DOB' => $UserInfo->dob, 'POB' => $UserInfo->dob_place, 'TOB' => $UserInfo->dob_time, 'gender' => $UserInfo->gender, 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name, 'is_freechat' => (string)$common2->is_freechat, 'astrologerName' => $user->name, 'customerImage' => $customer->avatar, ], 'content-available' => 1, ], ], ], ], ];
            //         }
            //         $astrologerFCMService = new AstrologerFCMService();
            //         $astrologerFCMService->sendMessage($messageData);
            //     }
            // }

            return response()->json([
                "status" => true,
                "message" => $message,
                "data" => $UserInfo1,
                "common" => $common2,
                "is_direct" => 1,
                // 'live' => $live
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => true,
                "message" => "Operation failed. Please try again later1.",
                "cause" => $e->getMessage(),
            ]);
        }
    }

    private function handleCommunication22($request, $assignedAstrologerId)
    {
        try {
            $rules = [
                "user_id" => "required",
                // 'astrologer_id' => 'required',
                "first_name" => "required",
                "gender" => "required",
                "dob" => "required",
                "dob_place" => "required",
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    "status" => false,
                    "errors" => $validation->errors(),
                ]);
            }

            // Handle user information
            $not_exact_dob_time = $request->not_exact_dob_time;
            $dob_time = $request->dob_time;

            if ($not_exact_dob_time == 1) {
                $dob_time = $dob_time ?? "12:00 PM";
            }

            $relationship_status = Helper::mapRelationshipStatus([
                $request->relationship_status,
            ]);
            $topicConcern = Helper::mapTopicConcern([$request->topic_concern]);

            $otherText =
                $topicConcern[0] == "Others" ? $request->other_text : "";

            $userInfoData = [
                "user_id" => $request->input("user_id"),
                "astrologer_id" => $assignedAstrologerId,
                "first_name" => $request->first_name,
                "last_name" => $request->last_name,
                "gender" => $request->gender,
                "dob" => date("Y-m-d", strtotime($request->dob)),
                "not_exact_dob_time" => $not_exact_dob_time,
                "dob_time" => $dob_time,
                "dob_place" => $request->dob_place,
                "relationship_status" => $relationship_status[0],
                "occupation" => $request->occupation,
                "topic_concern" => $topicConcern[0],
                "other_text" => $otherText,
                "created_at" => now(),
            ];
            $user_id = $request->input("user_id");
            $astrologer_id = $assignedAstrologerId;
            $type = $request->input("type");

            $existingCommunication3 = Communication::where([
                "user_id" => $user_id,
                "is_freechat" => 1,
            ])->first();
            if (
                $existingCommunication3 != null &&
                $request->free_chat == 1 &&
                ($type = "chat")
            ) {
                return response()->json([
                    "status" => false,
                    "message" => "Already chat Free complete",
                ]);
            }

            $astrologer = Astrologer::where("user_id", $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == "chat") {
                $price =
                    $astrologer->chat_discount_price != 0
                    ? $astrologer->chat_discount_price
                    : $astrologer->chat_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "call"
            ) {
                $price =
                    $astrologer->call_discount_price != 0
                    ? $astrologer->call_discount_price
                    : $astrologer->call_price;
            } elseif (
                $astrologer &&
                $request->free_chat != 1 &&
                $type == "video"
            ) {
                $price =
                    $astrologer->video_discount_price != 0
                    ? $astrologer->video_discount_price
                    : $astrologer->video_price;
            }

            $currentTime = now();
            $existingCommunication = Communication::where("user_id", $user_id)
                ->orderBy("id", "DESC")
                ->first();

            if ($existingCommunication) {
                if (
                    ($existingCommunication->order_count == 0 &&
                        $existingCommunication->wait_time > 0) ||
                    ($existingCommunication->order_count == 1 &&
                        $existingCommunication->end_time > $currentTime)
                ) {
                    return response()->json([
                        "status" => false,
                        "message" =>
                        "You Cannot join multiple offers at the same time",
                    ]);
                }
                if ($existingCommunication->order_count == 0) {
                    return response()->json([
                        "status" => false,
                        "message" => "You already have an entry",
                    ]);
                }
            }

            $wallet = null;
            $callduration = 0; // Set a default value
            if ($price > 0) {
                // $wallet = Wallet::where('user_id', $user_id)
                //     ->where('is_success', 1)
                //     ->orderBy('id', 'DESC')
                //     ->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                $commUserBalance = 0;
                $credits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");

                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));
                $commUserBalance = $credits - $debits;
                // dd( $debits2, $credits,  $debits,$totalAval);
                if ($commUserBalance < 0) {
                    $commUserBalance = 0;
                }

                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        if ($type == "chat") {
                            // $callduration = 5;
                            $callduration =
                                $astrologer->chat_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->chat_discount_price
                                : $commUserBalance /
                                $astrologer->chat_price;
                        } elseif ($type == "call") {
                            $callduration =
                                $astrologer->call_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->call_discount_price
                                : $commUserBalance /
                                $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == "video") {
                            $callduration =
                                $astrologer->video_discount_price != 0
                                ? $commUserBalance /
                                $astrologer->video_discount_price
                                : $commUserBalance /
                                $astrologer->video_price;
                        }
                    }
                }

                if (!$wallet || $wallet->total_value < $price) {
                    return response()->json([
                        "status" => false,
                        "message" => "Insufficient balance",
                    ]);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where(
                "astrologer_id",
                $astrologer_id
            )
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1
                                ->where("start_time", "<=", $currentTime)
                                ->where("end_time", ">=", $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn("order_count", [0, 2]);
                        });
                })
                ->orderBy("start_time", "DESC")
                ->get();

            // $waitingTime3 = 0;
            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if (
                    $communication->order_count == 0 ||
                    $communication->order_count == 2
                ) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes(
                        $communication->end_time
                    );
                }
            }
            // Insert user info and get the ID
            if ($request->has("id")) {
                $id = $request->id;
                $customer = $request->user_id;
                $astrologer = $request->astrologer_id;
                $userInfo = UserInfo::where("id", $id)->update($userInfoData);

                // $userInfo = UserInfo::where('id', $id)->update($userInfoData);
                $userInfoId = $id;
                if (!$userInfo) {
                    return response()->json([
                        "status" => false,
                        "message" => "UserInfo not found",
                    ]);
                }
            } else {
                $userInfo = new UserInfo();
                $userInfo->user_id = $request->user_id;

                $userInfoId = UserInfo::insertGetId($userInfoData);

                $customerProfile = [
                    "user_id" => $request->input("user_id"),
                    "gender" => $request->gender,
                    "lon" => $request->lon,
                    "lat" => $request->lat,
                    "dob" => date("Y-m-d", strtotime($request->dob)),
                    "dob_time" => strtolower($dob_time),
                    "dob_place" => $request->dob_place,
                    "created_at" => now(),
                ];
                $Profile = Customer::insertGetId($customerProfile);

                $userCustomter = User::where("id", $request->user_id)->update([
                    "name" => $request->first_name . $request->last_name,
                    "is_complete" => "1",
                    "updated_at" => date("Y-m-d H:i:s"),
                ]);
            }

            // Check for existing free communication records
            $checkfree = Communication::where("user_id", $user_id)
                // ->where('total_price', 0)
                ->where("is_freechat", 1)
                ->orderBy("id", "DESC")
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == "chat";
            $isCallOrVideo = $type == "call" || $type == "video";
            // if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
            if ($isChat && $request->free_chat != "1" && isset($checkfree)) {
                // dd('asdfj');
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
                // dd('asdfj2');
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => (int) $callduration, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            } else {
                // dd('asdfj3');
                $comData = [
                    "user_id" => $user_id,
                    "astrologer_id" => $astrologer_id,
                    "type" => $type,
                    "total_price" => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    "duration_time" => 3, // Assuming this is set later
                    "wait_time" => $waitingTime3,
                    "is_freechat" => $request->free_chat,
                    "info_id" => $userInfoId,
                    "created_at" => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            // $UserInfo1 = UserInfo::where('id', $userInfoId)->first();
            $UserInfo1 = User::join(
                "user_infos",
                "users.id",
                "=",
                "user_infos.user_id"
            )
                ->where("user_infos.id", $userInfoId)
                ->select("user_infos.*", "users.avatar")
                ->first();

            $message = $request->has("id")
                ? "UserInfo updated successfully!"
                : "UserInfo registered successfully!";
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where("id", $common)->update([
                "order_id" => str_pad(
                    $common,
                    1 + $paddingLength,
                    "0",
                    STR_PAD_LEFT
                ),
            ]);
            $common2 = Communication::where("id", $common)->first();
            // $token = [];
            // if ($common2)
            // {
            //     $user = User::where('id', $common2->astrologer_id)
            //         ->first();
            //     if ($user && !empty($user->device_token))
            //     {
            //         $messageData = ['message' => ['token' => $user->device_token, 'contentAvailable' => true, 'mutableContent' => true, 'notification' => ['title' => 'Jyotish', 'body' => 'You have a new message', ], 'data' => ['type' => "Request", 'communicationId' => (string)$common, ], 'android' => ['priority' => 'high', ], 'apns' => ['payload' => ['aps' => ['alert' => ['type' => "Request", 'communicationId' => (string)$common, ], 'content-available' => 1, ], ], ], ], ];
            //         // $messageData = [
            //         //     'message' => [
            //         //         'token' => $user->device_token,
            //         //         'notification' => [
            //         //             'title' => 'Jyotish',
            //         //             'body' => 'You have a new message'
            //         //         ],
            //         //         'data' => [
            //         //             'type' => "Request",
            //         //             'communicationId' => (string) $common
            //         //         ]
            //         //     ]
            //         // ];
            //         $astrologerFCMService = new AstrologerFCMService();
            //         $astrologerFCMService->sendMessage($messageData);
            //     }

            // }

            return response()->json([
                "status" => true,
                "message" => $message,
                "data" => $UserInfo1,
                "common" => $common2,
                "is_direct" => 0,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => true,
                "message" => "Operation failed. Please try again later.",
                "cause" => $e->getMessage(),
            ]);
        }
    }
    public function NotificationRandomToAstrologer(Request $request)
    {
        $type = $request->type;
        if ($request->sendNotification == 1) {
            $common2 = Communication::where(
                "id",
                $request->communication_id
            )->first();

            $common2 = Communication::where(
                "id",
                $request->communication_id
            )->first();
            // dd($common2);
            // Communication::where('id', $common)->where('accept_by_astrologer', 0)->delete();

            $token = [];
            if ($common2) {
                $user = User::where("id", $common2->astrologer_id)->first();
                $customer = User::where("id", $common2->user_id)->first();
                $UserInfo = UserInfo::where("id", $common2->info_id)->first();
                if ($user && !empty($user->device_token)) {
                    $ch = curl_init();
                    // Set cURL options
                    curl_setopt(
                        $ch,
                        CURLOPT_URL,
                        "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                    );
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    // Execute cURL session
                    $output = curl_exec($ch);
                    // Close cURL session
                    curl_close($ch);
                    // Decode the JSON response
                    $data = json_decode($output);

                    if ($type == "call" || $type == "video") {
                        $messageData = [
                            "message" => [
                                "token" => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                "notification" => [
                                    "title" => "Jyotish",
                                    "body" => "You have a new message",
                                ],
                                "data" => [
                                    "type" => "accept" . "-" . $type,
                                    "communicationId" => (string) $common2->id,
                                    "info_id" => (string) $common2->info_id,
                                    "astrologerId" =>
                                    (string) $common2->astrologer_id,
                                    "customerId" => (string) $common2->user_id,
                                    "duration" => $common2->duration_time,
                                    "start_time" => $common2->start_time,
                                    "lon" => $UserInfo->lon ?? "",
                                    "lat" => $UserInfo->lat ?? "",
                                    "rashi" => $UserInfo->rashi ?? "",
                                    "OrderId" => (string) $common2->order_id,
                                    "DOB" => $UserInfo->dob,
                                    "POB" => $UserInfo->dob_place,
                                    "TOB" => $UserInfo->dob_time,
                                    "gender" => $UserInfo->gender,
                                    "customerName" =>
                                    $UserInfo->first_name .
                                        " " .
                                        $UserInfo->last_name,
                                    "is_freechat" =>
                                    (string) $common2->is_freechat,
                                    "astrologerName" => $user->name,
                                    "customerImage" => $customer->avatar,
                                ],
                                "android" => ["priority" => "high"],
                                "apns" => [
                                    "payload" => [
                                        "aps" => [
                                            "alert" => [
                                                "type" =>
                                                "accept" . "-" . $type,
                                                "communicationId" =>
                                                (string) $common2->id,
                                                "info_id" =>
                                                (string) $common2->info_id,
                                                "astrologerId" =>
                                                (string) $common2->astrologer_id,
                                                "customerId" =>
                                                (string) $common2->user_id,
                                                "duration" =>
                                                $common2->duration_time,
                                                "start_time" =>
                                                $common2->start_time,
                                                "lon" => $UserInfo->lon ?? "",
                                                "lat" => $UserInfo->lat ?? "",
                                                "rashi" =>
                                                $UserInfo->rashi ?? "",
                                                "OrderId" =>
                                                (string) $common2->order_id,
                                                "DOB" => $UserInfo->dob,
                                                "POB" => $UserInfo->dob_place,
                                                "TOB" => $UserInfo->dob_time,
                                                "gender" => $UserInfo->gender,
                                                "customerName" =>
                                                $UserInfo->first_name .
                                                    " " .
                                                    $UserInfo->last_name,
                                                "is_freechat" =>
                                                (string) $common2->is_freechat,
                                                "astrologerName" => $user->name,
                                                "customerImage" =>
                                                $customer->avatar,
                                            ],
                                            "content-available" => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    } elseif ($type == "chat") {
                        $messageData = [
                            "message" => [
                                "token" => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                "notification" => [
                                    "title" => "Jyotish",
                                    "body" => "You have a new message",
                                ],
                                "data" => [
                                    "type" => "accept" . "-" . $type,
                                    "communicationId" => (string) $common2->id,
                                    "info_id" => (string) $common2->info_id,
                                    "astrologerId" =>
                                    (string) $common2->astrologer_id,
                                    "customerId" => (string) $common2->user_id,
                                    "duration" => $common2->duration_time,
                                    "start_time" => $common2->start_time,
                                    "lon" => $UserInfo->lon ?? "",
                                    "lat" => $UserInfo->lat ?? "",
                                    "rashi" => $UserInfo->rashi ?? "",
                                    "OrderId" => (string) $common2->order_id,
                                    "DOB" => $UserInfo->dob,
                                    "POB" => $UserInfo->dob_place,
                                    "TOB" => $UserInfo->dob_time,
                                    "gender" => $UserInfo->gender,
                                    "customerName" =>
                                    $UserInfo->first_name .
                                        " " .
                                        $UserInfo->last_name,
                                    "is_freechat" =>
                                    (string) $common2->is_freechat,
                                    "astrologerName" => $user->name,
                                    "customerImage" => $customer->avatar,
                                ],
                                "android" => ["priority" => "high"],
                                "apns" => [
                                    "payload" => [
                                        "aps" => [
                                            "alert" => [
                                                "type" =>
                                                "accept" . "-" . $type,
                                                "communicationId" =>
                                                (string) $common2->id,
                                                "info_id" =>
                                                (string) $common2->info_id,
                                                "astrologerId" =>
                                                (string) $common2->astrologer_id,
                                                "customerId" =>
                                                (string) $common2->user_id,
                                                "duration" =>
                                                $common2->duration_time,
                                                "start_time" =>
                                                $common2->start_time,
                                                "lon" => $UserInfo->lon ?? "",
                                                "lat" => $UserInfo->lat ?? "",
                                                "rashi" =>
                                                $UserInfo->rashi ?? "",
                                                "OrderId" =>
                                                (string) $common2->order_id,
                                                "DOB" => $UserInfo->dob,
                                                "POB" => $UserInfo->dob_place,
                                                "TOB" => $UserInfo->dob_time,
                                                "gender" => $UserInfo->gender,
                                                "customerName" =>
                                                $UserInfo->first_name .
                                                    " " .
                                                    $UserInfo->last_name,
                                                "is_freechat" =>
                                                (string) $common2->is_freechat,
                                                "astrologerName" => $user->name,
                                                "customerImage" =>
                                                $customer->avatar,
                                            ],
                                            "content-available" => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    }
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }
            }
        } else {
            $common2 = Communication::where(
                "id",
                $request->communication_id
            )->first();
            if ($common2) {
                $user = User::where("id", $common2->astrologer_id)->first();
                if ($user && !empty($user->device_token)) {
                    $messageData = [
                        "message" => [
                            "token" => $user->device_token,
                            "contentAvailable" => true,
                            "mutableContent" => true,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" => "Request",
                                "communicationId" => (string) $common2->id,
                            ],
                            "android" => ["priority" => "high"],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" => "Request",
                                            "communicationId" =>
                                            (string) $common2->id,
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }
            }
        }
    }

    public function reject(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = [
                    "communication_id" => "required|exists:communications,id",
                ];

                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }

                $id = $request->input("communication_id");

                // Update communication to reject call
                $updatedCommunication = Communication::where("id", $id)->update(
                    [
                        "accept_by_astrologer" => 0,
                    ]
                );

                $communication2 = Communication::where("id", $id)->first();

                if ($communication2) {
                    $communicationsWithOrderCountZero = Communication::where(
                        "astrologer_id",
                        $communication2->astrologer_id
                    )
                        ->where("order_count", 0)
                        ->get();

                    $newWaitTime = "";
                    foreach (
                        $communicationsWithOrderCountZero
                        as $key => $comm
                    ) {
                        $commWallet = Wallet::where("user_id", $comm->user_id)
                            ->where("is_success", 1)
                            ->orderBy("id", "DESC")
                            ->first();

                        $co = Communication::where(
                            "astrologer_id",
                            $communication2->astrologer_id
                        )
                            ->where("order_count", 1)
                            ->where("id", $comm->id) // ensure it's not the same communication
                            ->orderBy("id", "DESC")
                            ->first();

                        if ($co) {
                            $newWaitTime = max(
                                0,
                                $comm->wait_time - $co->duration_time
                            );
                            Communication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update([
                                    "wait_time" => $newWaitTime,
                                ]);
                        }

                        if ($key == 1) {
                            Communication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update([
                                    "wait_time" => 0,
                                ]);
                            $newWaitTime = $comm->id;
                        }

                        if ($key > 1) {
                            $co1 = Communication::where("id", $newWaitTime)
                                ->orderBy("id", "DESC")
                                ->first();

                            if (isset($co1)) {
                                $wait_t = $co1->wait_time + $co1->duration_time;
                            }

                            Communication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update([
                                    "wait_time" => $wait_t,
                                ]);

                            $newWaitTime = $comm->id;
                        }
                    }
                }

                // Delete the communication record
                // $astro_id = $communication2->astrologer_id ?? "";
                $communication = Communication::where('order_count', 0)->where("id", $id)->delete();
                if ($communication) {
                    DB::table("connect_lists")
                        ->where("communication_id", $id)
                        ->delete();
                }

                $userListInfo = UserInfo::where(
                    "id",
                    $communication2->info_id
                )->first();
                // if ($request->user_type == "astrologer") {
                $communicationWait = Communication::where(
                    "astrologer_id",
                    $communication2->astrologer_id
                )
                    ->orderBy("id", "asc")
                    ->whereNull("end_time")
                    ->first();
                // if ($communicationWait) {
                //     $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                //     $customer = User::where('id', $communicationWait->user_id)->first();
                //     $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                //     if ($astrologer && !empty($astrologer->device_token)) {
                //         $ch = curl_init();
                //         // Set cURL options
                //         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                //         // Execute cURL session
                //         $output = curl_exec($ch);
                //         // Close cURL session
                //         curl_close($ch);
                //         // Decode the JSON response
                //         $data = json_decode($output);

                //         $messageData = [
                //             'message' => [
                //                 'token' => $astrologer->device_token,
                //                 'notification' => [
                //                     'title' => 'Jyotish',
                //                     'body' => 'You have a new message',
                //                 ],
                //                 'data' => [
                //                     'type' => 'accept' . '-' . $communicationWait->type,
                //                     'communicationId' => (string) $communicationWait->id,
                //                     'info_id' => (string) $communicationWait->info_id,
                //                     'astrologerId' => (string) $communicationWait->astrologer_id,
                //                     'customerId' => (string) $communicationWait->user_id,
                //                     'duration' => $communicationWait->duration_time,
                //                     'lon' => $UserInfo->lon ?? "",
                //                     'lat' => $UserInfo->lat ?? "",
                //                     'rashi' => $UserInfo->rashi ?? "",
                //                     'OrderId' => (string) $communicationWait->order_id,
                //                     'DOB' => $UserInfo->dob,
                //                     'POB' => $UserInfo->dob_place,
                //                     'TOB' => $UserInfo->dob_time,
                //                     'gender' => $UserInfo->gender,
                //                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                     'is_freechat' => (string) $communicationWait->is_freechat,
                //                     'customerImage' => $customer->avatar,
                //                 ],
                //                 'android' => [
                //                     'priority' => 'high',
                //                 ],
                //                 'apns' => [
                //                     'payload' => [
                //                         'aps' => [
                //                             'alert' => [
                //                                 'type' => 'accept' . '-' . $communicationWait->type,
                //                                 'communicationId' => (string) $communicationWait->id,
                //                                 'info_id' => (string) $communicationWait->info_id,
                //                                 'astrologerId' => (string) $communicationWait->astrologer_id,
                //                                 'customerId' => (string) $communicationWait->user_id,
                //                                 'duration' => $communicationWait->duration_time,
                //                                 'lon' => $UserInfo->lon ?? "",
                //                                 'lat' => $UserInfo->lat ?? "",
                //                                 'rashi' => $UserInfo->rashi ?? "",
                //                                 'OrderId' => (string) $communicationWait->order_id,
                //                                 'DOB' => $UserInfo->dob,
                //                                 'POB' => $UserInfo->dob_place,
                //                                 'TOB' => $UserInfo->dob_time,
                //                                 'gender' => $UserInfo->gender,
                //                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                                 'is_freechat' => (string) $communicationWait->is_freechat,
                //                                 'customerImage' => $customer->avatar,
                //                             ],
                //                             'content-available' => 1,
                //                         ],
                //                     ],
                //                 ],
                //             ],
                //         ];

                //         $astrologerFCMService = new AstrologerFCMService();
                //         $astrologerFCMService->sendMessage($messageData);
                //     }
                //     if ($customer && !empty($customer->device_token)) {
                //         $ch = curl_init();
                //         // Set cURL options
                //         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                //         // Execute cURL session
                //         $output = curl_exec($ch);
                //         // Close cURL session
                //         curl_close($ch);
                //         // Decode the JSON response
                //         $data = json_decode($output);

                //         $messageData = [
                //             'message' => [
                //                 'token' => $customer->device_token,
                //                 'notification' => [
                //                     'title' => 'Jyotish',
                //                     'body' => 'You have a new message',
                //                 ],
                //                 'data' => [
                //                     'type' => 'accept' . '-' . $communicationWait->type,
                //                     'communicationId' => (string) $communicationWait->id,
                //                     'info_id' => (string) $communicationWait->info_id,
                //                     'astrologerId' => (string) $communicationWait->astrologer_id,
                //                     'customerId' => (string) $communicationWait->user_id,
                //                     'duration' => $communicationWait->duration_time,
                //                     'lon' => $UserInfo->lon ?? "",
                //                     'lat' => $UserInfo->lat ?? "",
                //                     'rashi' => $UserInfo->rashi ?? "",
                //                     'OrderId' => (string) $communicationWait->order_id,
                //                     'DOB' => $UserInfo->dob,
                //                     'POB' => $UserInfo->dob_place,
                //                     'TOB' => $UserInfo->dob_time,
                //                     'gender' => $UserInfo->gender,
                //                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                     'is_freechat' => (string) $communicationWait->is_freechat,
                //                     'customerImage' => $customer->avatar,
                //                 ],
                //                 'android' => [
                //                     'priority' => 'high',
                //                 ],
                //                 'apns' => [
                //                     'payload' => [
                //                         'aps' => [
                //                             'alert' => [
                //                                 'type' => 'accept' . '-' . $communicationWait->type,
                //                                 'communicationId' => (string) $communicationWait->id,
                //                                 'info_id' => (string) $communicationWait->info_id,
                //                                 'astrologerId' => (string) $communicationWait->astrologer_id,
                //                                 'customerId' => (string) $communicationWait->user_id,
                //                                 'duration' => $communicationWait->duration_time,
                //                                 'lon' => $UserInfo->lon ?? "",
                //                                 'lat' => $UserInfo->lat ?? "",
                //                                 'rashi' => $UserInfo->rashi ?? "",
                //                                 'OrderId' => (string) $communicationWait->order_id,
                //                                 'DOB' => $UserInfo->dob,
                //                                 'POB' => $UserInfo->dob_place,
                //                                 'TOB' => $UserInfo->dob_time,
                //                                 'gender' => $UserInfo->gender,
                //                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                //                                 'is_freechat' => (string) $communicationWait->is_freechat,
                //                                 'customerImage' => $customer->avatar,
                //                             ],
                //                             'content-available' => 1,
                //                         ],
                //                     ],
                //                 ],
                //             ],
                //         ];

                //         $customerFCMService2 = new CustomerFCMService();
                //         $customerFCMService2->sendMessage($messageData);
                //     }
                // }

                return response()->json([
                    "status" => true,
                    "communication" => $communicationWait,
                ]);
            } catch (\Exception $e) {
                //  \Log::error('Exception: ' . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getLine(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }

    public function rejectNotification(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = [
                    "communication_id" => "required|exists:communications,id",
                ];

                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }

                $id = $request->input("communication_id");

                // // Update communication to reject call
                // $updatedCommunication = Communication::where('id', $id)->update([
                //     'accept_by_astrologer' => 0,
                // ]);

                $communication2 = Communication::where('order_count', 0)->where("id", $id)->first();

                // if ($communication2) {
                //     $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication2->astrologer_id)
                //         ->where('order_count', 0)
                //         ->get();

                //     $newWaitTime = '';
                //     foreach ($communicationsWithOrderCountZero as $key => $comm) {
                //         $commWallet = Wallet::where('user_id', $comm->user_id)
                //             ->where('is_success', 1)
                //             ->orderBy('id', 'DESC')
                //             ->first();

                //         $co = Communication::where('astrologer_id', $communication2->astrologer_id)
                //             ->where('order_count', 1)
                //             ->where('id', $comm->id) // ensure it's not the same communication
                //             ->orderBy('id', 'DESC')
                //             ->first();

                //         if ($co) {
                //             $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                //             Communication::where('astrologer_id', $communication2->astrologer_id)
                //                 ->where('order_count', 0)
                //                 ->where('id', $comm->id)
                //                 ->update([
                //                     'wait_time' => $newWaitTime,
                //                 ]);
                //         }

                //         if ($key == 1) {
                //             Communication::where('astrologer_id', $communication2->astrologer_id)
                //                 ->where('order_count', 0)
                //                 ->where('id', $comm->id)
                //                 ->update([
                //                     'wait_time' => 0,
                //                 ]);
                //             $newWaitTime = $comm->id;
                //         }

                //         if ($key > 1) {
                //             $co1 = Communication::where('id', $newWaitTime)
                //                 ->orderBy('id', 'DESC')
                //                 ->first();

                //             if (isset($co1)) {
                //                 $wait_t = $co1->wait_time + $co1->duration_time;
                //             }

                //             Communication::where('astrologer_id', $communication2->astrologer_id)
                //                 ->where('order_count', 0)
                //                 ->where('id', $comm->id)
                //                 ->update([
                //                     'wait_time' => $wait_t,
                //                 ]);

                //             $newWaitTime = $comm->id;
                //         }
                //     }
                // }

                // // Delete the communication record
                // // $astro_id = $communication2->astrologer_id ?? "";
                // $communication = Communication::where('id', $id)->delete();
                // DB::table('connect_lists')
                //     ->where('communication_id', $id)
                //     ->delete();

                $userListInfo = UserInfo::where(
                    "id",
                    $communication2->info_id
                )->first();
                // if ($request->user_type == "astrologer") {
                $communicationWait = Communication::where(
                    "astrologer_id",
                    $communication2->astrologer_id
                )
                    ->orderBy("id", "asc")
                    ->whereNull("end_time")
                    ->first();
                if ($communicationWait) {
                    $astrologer = User::where(
                        "id",
                        $communicationWait->astrologer_id
                    )->first();
                    $customer = User::where(
                        "id",
                        $communicationWait->user_id
                    )->first();
                    $UserInfo = UserInfo::where(
                        "id",
                        $communicationWait->info_id
                    )->first();
                    if ($astrologer && !empty($astrologer->device_token)) {
                        $ch = curl_init();
                        // Set cURL options
                        curl_setopt(
                            $ch,
                            CURLOPT_URL,
                            "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                        );
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                        // Execute cURL session
                        $output = curl_exec($ch);
                        // Close cURL session
                        curl_close($ch);
                        // Decode the JSON response
                        $data = json_decode($output);

                        $messageData = [
                            "message" => [
                                "token" => $astrologer->device_token,
                                "notification" => [
                                    "title" => "Jyotish",
                                    "body" => "You have a new message",
                                ],
                                "data" => [
                                    "type" =>
                                    "accept" .
                                        "-" .
                                        $communicationWait->type,
                                    "communicationId" =>
                                    (string) $communicationWait->id,
                                    "info_id" =>
                                    (string) $communicationWait->info_id,
                                    "astrologerId" =>
                                    (string) $communicationWait->astrologer_id,
                                    "customerId" =>
                                    (string) $communicationWait->user_id,
                                    "duration" =>
                                    $communicationWait->duration_time,
                                    "lon" => $UserInfo->lon ?? "",
                                    "lat" => $UserInfo->lat ?? "",
                                    "rashi" => $UserInfo->rashi ?? "",
                                    "OrderId" =>
                                    (string) $communicationWait->order_id,
                                    "DOB" => $UserInfo->dob,
                                    "POB" => $UserInfo->dob_place,
                                    "TOB" => $UserInfo->dob_time,
                                    "gender" => $UserInfo->gender,
                                    "customerName" =>
                                    $UserInfo->first_name .
                                        " " .
                                        $UserInfo->last_name,
                                    "is_freechat" =>
                                    (string) $communicationWait->is_freechat,
                                    "customerImage" => $customer->avatar,
                                ],
                                "android" => [
                                    "priority" => "high",
                                ],
                                "apns" => [
                                    "payload" => [
                                        "aps" => [
                                            "alert" => [
                                                "type" =>
                                                "accept" .
                                                    "-" .
                                                    $communicationWait->type,
                                                "communicationId" =>
                                                (string) $communicationWait->id,
                                                "info_id" =>
                                                (string) $communicationWait->info_id,
                                                "astrologerId" =>
                                                (string) $communicationWait->astrologer_id,
                                                "customerId" =>
                                                (string) $communicationWait->user_id,
                                                "duration" =>
                                                $communicationWait->duration_time,
                                                "lon" => $UserInfo->lon ?? "",
                                                "lat" => $UserInfo->lat ?? "",
                                                "rashi" =>
                                                $UserInfo->rashi ?? "",
                                                "OrderId" =>
                                                (string) $communicationWait->order_id,
                                                "DOB" => $UserInfo->dob,
                                                "POB" => $UserInfo->dob_place,
                                                "TOB" => $UserInfo->dob_time,
                                                "gender" => $UserInfo->gender,
                                                "customerName" =>
                                                $UserInfo->first_name .
                                                    " " .
                                                    $UserInfo->last_name,
                                                "is_freechat" =>
                                                (string) $communicationWait->is_freechat,
                                                "customerImage" =>
                                                $customer->avatar,
                                            ],
                                            "content-available" => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];

                        $astrologerFCMService = new AstrologerFCMService();
                        $astrologerFCMService->sendMessage($messageData);
                    }
                    if ($customer && !empty($customer->device_token)) {
                        $ch = curl_init();
                        // Set cURL options
                        curl_setopt(
                            $ch,
                            CURLOPT_URL,
                            "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                        );
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                        // Execute cURL session
                        $output = curl_exec($ch);
                        // Close cURL session
                        curl_close($ch);
                        // Decode the JSON response
                        $data = json_decode($output);

                        $messageData = [
                            "message" => [
                                "token" => $customer->device_token,
                                "notification" => [
                                    "title" => "Jyotish",
                                    "body" => "You have a new message",
                                ],
                                "data" => [
                                    "type" =>
                                    "accept" .
                                        "-" .
                                        $communicationWait->type,
                                    "communicationId" =>
                                    (string) $communicationWait->id,
                                    "info_id" =>
                                    (string) $communicationWait->info_id,
                                    "astrologerId" =>
                                    (string) $communicationWait->astrologer_id,
                                    "customerId" =>
                                    (string) $communicationWait->user_id,
                                    "duration" =>
                                    $communicationWait->duration_time,
                                    "lon" => $UserInfo->lon ?? "",
                                    "lat" => $UserInfo->lat ?? "",
                                    "rashi" => $UserInfo->rashi ?? "",
                                    "OrderId" =>
                                    (string) $communicationWait->order_id,
                                    "DOB" => $UserInfo->dob,
                                    "POB" => $UserInfo->dob_place,
                                    "TOB" => $UserInfo->dob_time,
                                    "gender" => $UserInfo->gender,
                                    "customerName" =>
                                    $UserInfo->first_name .
                                        " " .
                                        $UserInfo->last_name,
                                    "is_freechat" =>
                                    (string) $communicationWait->is_freechat,
                                    "customerImage" => $customer->avatar,
                                ],
                                "android" => [
                                    "priority" => "high",
                                ],
                                "apns" => [
                                    "payload" => [
                                        "aps" => [
                                            "alert" => [
                                                "type" =>
                                                "accept" .
                                                    "-" .
                                                    $communicationWait->type,
                                                "communicationId" =>
                                                (string) $communicationWait->id,
                                                "info_id" =>
                                                (string) $communicationWait->info_id,
                                                "astrologerId" =>
                                                (string) $communicationWait->astrologer_id,
                                                "customerId" =>
                                                (string) $communicationWait->user_id,
                                                "duration" =>
                                                $communicationWait->duration_time,
                                                "lon" => $UserInfo->lon ?? "",
                                                "lat" => $UserInfo->lat ?? "",
                                                "rashi" =>
                                                $UserInfo->rashi ?? "",
                                                "OrderId" =>
                                                (string) $communicationWait->order_id,
                                                "DOB" => $UserInfo->dob,
                                                "POB" => $UserInfo->dob_place,
                                                "TOB" => $UserInfo->dob_time,
                                                "gender" => $UserInfo->gender,
                                                "customerName" =>
                                                $UserInfo->first_name .
                                                    " " .
                                                    $UserInfo->last_name,
                                                "is_freechat" =>
                                                (string) $communicationWait->is_freechat,
                                                "customerImage" =>
                                                $customer->avatar,
                                            ],
                                            "content-available" => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];

                        $customerFCMService2 = new CustomerFCMService();
                        $customerFCMService2->sendMessage($messageData);
                    }
                }

                return response()->json([
                    "status" => true,
                    // 'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                //  \Log::error('Exception: ' . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getLine(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }

    public function misscall(Request $request)
    {
        $rules = [
            "communication_id" => "required",
            "user_id" => "required|exists:users,id", // Assuming user_id is passed in the request
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                "status" => false,
                "errors" => $validation->errors(),
            ]);
        }

        $id = $request->input("communication_id");
        $user_id = $request->input("user_id"); // Get user_id from request

        // Retrieve communication for deletion
        $communication2 = Communication::where("id", $id)
            ->where("accept_by_astrologer", 0)
            ->first();

        if ($communication2) {
            MissCall::create([
                "info_id" => $communication2->info_id,
                "astrologer_id" => $communication2->astrologer_id,
                "user_id" => $communication2->user_id,
                "type" => $communication2->type,
                "created_at" => now(),
            ]);
        } else {
            return response()->json([
                "status" => false,
                "message" => "Communication not found or already deleted",
            ]);
        }
        // DD($DATA);
        if ($communication2) {
            $communicationsWithOrderCountZero = Communication::where(
                "astrologer_id",
                $communication2->astrologer_id
            )
                ->where("order_count", 0)
                ->get();

            $newWaitTime = null;
            foreach ($communicationsWithOrderCountZero as $key => $comm) {
                // Fetch wallet data for the user
                $commWallet = Wallet::where("user_id", $comm->user_id)
                    ->where("is_success", 1)
                    ->orderBy("id", "DESC")
                    ->first();

                // Find previous order count 1 communication
                $co = Communication::where(
                    "astrologer_id",
                    $communication2->astrologer_id
                )
                    ->where("order_count", 1)
                    ->where("id", $comm->id)
                    ->orderBy("id", "DESC")
                    ->first();

                if ($co) {
                    $newWaitTime = max(
                        0,
                        $comm->wait_time - $co->duration_time
                    );
                    $comm->update(["wait_time" => $newWaitTime]);
                }

                if ($key == 0) {
                    // First communication
                    $comm->update(["wait_time" => 0]);
                    $newWaitTime = $comm->id;
                } elseif ($key > 0) {
                    // For remaining communications
                    $co1 = Communication::find($newWaitTime);
                    if ($co1) {
                        $wait_t = $co1->wait_time + $co1->duration_time;
                        $comm->update(["wait_time" => $wait_t]);
                        $newWaitTime = $comm->id;
                    }
                }
            }

            // Deleting the communication and associated data
            $mis = Communication::where("id", $id)->where('order_count', 0)
                ->where("accept_by_astrologer", 0)
                ->delete();
            if ($mis) {

                DB::table("connect_lists")
                    ->where("communication_id", $id)
                    ->delete();
            }

            $communicationWait = Communication::where("astrologer_id", $user_id)
                ->orderBy("id", "asc")
                ->whereNull("end_time")
                ->first();
            // if ($communicationWait) {
            //     $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
            //     $customer = User::where('id', $communicationWait->user_id)->first();
            //     $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
            //     if ($astrologer && !empty($astrologer->device_token)) {
            //         $ch = curl_init();
            //         // Set cURL options
            //         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
            //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            //         // Execute cURL session
            //         $output = curl_exec($ch);
            //         // Close cURL session
            //         curl_close($ch);
            //         // Decode the JSON response
            //         $data = json_decode($output);

            //         $messageData = [
            //             'message' => [
            //                 'token' => $astrologer->device_token,
            //                 'notification' => [
            //                     'title' => 'Jyotish',
            //                     'body' => 'You have a new message',
            //                 ],
            //                 'data' => [
            //                     'type' => 'accept' . '-' . $communicationWait->type,
            //                     'communicationId' => (string) $communicationWait->id,
            //                     'info_id' => (string) $communicationWait->info_id,
            //                     'astrologerId' => (string) $communicationWait->astrologer_id,
            //                     'customerId' => (string) $communicationWait->user_id,
            //                     'duration' => $communicationWait->duration_time,
            //                     'lon' => $UserInfo->lon ?? "",
            //                     'lat' => $UserInfo->lat ?? "",
            //                     'rashi' => $UserInfo->rashi ?? "",
            //                     'OrderId' => (string) $communicationWait->order_id,
            //                     'DOB' => $UserInfo->dob,
            //                     'POB' => $UserInfo->dob_place,
            //                     'TOB' => $UserInfo->dob_time,
            //                     'gender' => $UserInfo->gender,
            //                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                     'is_freechat' => (string) $communicationWait->is_freechat,
            //                     'customerImage' => $customer->avatar,
            //                 ],
            //                 'android' => [
            //                     'priority' => 'high',
            //                 ],
            //                 'apns' => [
            //                     'payload' => [
            //                         'aps' => [
            //                             'alert' => [
            //                                 'type' => 'accept' . '-' . $communicationWait->type,
            //                                 'communicationId' => (string) $communicationWait->id,
            //                                 'info_id' => (string) $communicationWait->info_id,
            //                                 'astrologerId' => (string) $communicationWait->astrologer_id,
            //                                 'customerId' => (string) $communicationWait->user_id,
            //                                 'duration' => $communicationWait->duration_time,
            //                                 'lon' => $UserInfo->lon ?? "",
            //                                 'lat' => $UserInfo->lat ?? "",
            //                                 'rashi' => $UserInfo->rashi ?? "",
            //                                 'OrderId' => (string) $communicationWait->order_id,
            //                                 'DOB' => $UserInfo->dob,
            //                                 'POB' => $UserInfo->dob_place,
            //                                 'TOB' => $UserInfo->dob_time,
            //                                 'gender' => $UserInfo->gender,
            //                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                                 'is_freechat' => (string) $communicationWait->is_freechat,
            //                                 'customerImage' => $customer->avatar,
            //                             ],
            //                             'content-available' => 1,
            //                         ],
            //                     ],
            //                 ],
            //             ],
            //         ];

            //         $astrologerFCMService = new AstrologerFCMService();
            //         $astrologerFCMService->sendMessage($messageData);
            //     }

            //     // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
            //     // $customer = User::where('id', $communicationWait->user_id)->first();
            //     // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
            //     if ($customer && !empty($customer->device_token)) {
            //         $ch = curl_init();
            //         // Set cURL options
            //         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
            //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            //         // Execute cURL session
            //         $output = curl_exec($ch);
            //         // Close cURL session
            //         curl_close($ch);
            //         // Decode the JSON response
            //         $data = json_decode($output);

            //         $messageData = [
            //             'message' => [
            //                 'token' => $customer->device_token,
            //                 'notification' => [
            //                     'title' => 'Jyotish',
            //                     'body' => 'You have a new message',
            //                 ],
            //                 'data' => [
            //                     'type' => 'accept' . '-' . $communicationWait->type,
            //                     'communicationId' => (string) $communicationWait->id,
            //                     'info_id' => (string) $communicationWait->info_id,
            //                     'astrologerId' => (string) $communicationWait->astrologer_id,
            //                     'customerId' => (string) $communicationWait->user_id,
            //                     'duration' => $communicationWait->duration_time,
            //                     'lon' => $UserInfo->lon ?? "",
            //                     'lat' => $UserInfo->lat ?? "",
            //                     'rashi' => $UserInfo->rashi ?? "",
            //                     'OrderId' => (string) $communicationWait->order_id,
            //                     'DOB' => $UserInfo->dob,
            //                     'POB' => $UserInfo->dob_place,
            //                     'TOB' => $UserInfo->dob_time,
            //                     'gender' => $UserInfo->gender,
            //                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                     'is_freechat' => (string) $communicationWait->is_freechat,
            //                     'customerImage' => $customer->avatar,
            //                 ],
            //                 'android' => [
            //                     'priority' => 'high',
            //                 ],
            //                 'apns' => [
            //                     'payload' => [
            //                         'aps' => [
            //                             'alert' => [
            //                                 'type' => 'accept' . '-' . $communicationWait->type,
            //                                 'communicationId' => (string) $communicationWait->id,
            //                                 'info_id' => (string) $communicationWait->info_id,
            //                                 'astrologerId' => (string) $communicationWait->astrologer_id,
            //                                 'customerId' => (string) $communicationWait->user_id,
            //                                 'duration' => $communicationWait->duration_time,
            //                                 'lon' => $UserInfo->lon ?? "",
            //                                 'lat' => $UserInfo->lat ?? "",
            //                                 'rashi' => $UserInfo->rashi ?? "",
            //                                 'OrderId' => (string) $communicationWait->order_id,
            //                                 'DOB' => $UserInfo->dob,
            //                                 'POB' => $UserInfo->dob_place,
            //                                 'TOB' => $UserInfo->dob_time,
            //                                 'gender' => $UserInfo->gender,
            //                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
            //                                 'is_freechat' => (string) $communicationWait->is_freechat,
            //                                 'customerImage' => $customer->avatar,
            //                             ],
            //                             'content-available' => 1,
            //                         ],
            //                     ],
            //                 ],
            //             ],
            //         ];

            //         $customerFCMService2 = new CustomerFCMService();
            //         $customerFCMService2->sendMessage($messageData);
            //     }
            // }

            $currentMonth = Carbon::now()->month;
            $currentYear = Carbon::now()->year;
            // dd( $request->user_id);
            $astrologer = DB::table("miss_calls")
                ->where("astrologer_id", $request->user_id)
                ->whereMonth("created_at", $currentMonth)
                ->whereYear("created_at", $currentYear)
                ->select(
                    DB::raw("COUNT(*) as total_entries"), // Count all entries for the astrologer in the month/year
                    DB::raw(
                        'COUNT(CASE WHEN type = "call" THEN 1 END) as call_count'
                    ), // Count 'call' entries
                    DB::raw(
                        'COUNT(CASE WHEN type = "chat" THEN 1 END) as chat_count'
                    ), // Count 'chat' entries
                    DB::raw(
                        'COUNT(CASE WHEN type = "flag" THEN 1 END) as flag_count'
                    ) // Count 'call' entries
                )
                ->first();

            if (!$astrologer) {
                return response()->json([
                    "status" => false,
                    "message" => "User not found",
                ]);
            }
            $callCount = $astrologer->call_count ?? 0;
            $chatCount = $astrologer->chat_count ?? 0;
            $flagCount = $astrologer->flag_count ?? 0;
            $total = $chatCount + $callCount + $flagCount;
            if ($total >= 60) {
                $randomNumber = Str::random(10);

                $walletgit = Wallet::where("astrologer_id", $request->user_id)
                    ->where("is_success", 1)
                    ->orderBy("id", "DESC")
                    ->first();
                if (isset($walletgit)) {
                    $remainingBalance2 = $walletgit->total_value - 1;
                } else {
                    $remainingBalance2 = 1;
                }

                Wallet::create([
                    "customer_d_id" => 1,
                    "astrologer_id" => $request->user_id,
                    "payment_type" => "debit",
                    "value" => 1,
                    "total_value" => $remainingBalance2,
                    "payment_id" => "Not Attended -" . $randomNumber,
                    "remark" => "Not Attended Call/Chat/Video",
                    "is_success" => 1,
                    "is_miss_call" => 1,
                ]);
                return response()->json([
                    "status" => true,
                    "message" =>
                    "Maximum missed calls limit reached (60). Rs 1 deducted, and communication deleted successfully.",
                ]);
            }

            return response()->json([
                "status" => true,
                "message" =>
                "Missed call recorded and communication deleted successfully",
            ]);
        }

        return response()->json([
            "status" => false,
            "message" => "Communication not found or already attended",
        ]);
    }

    public function misscallNotification(Request $request)
    {
        $rules = [
            "communication_id" => "required",
            "user_id" => "required|exists:users,id", // Assuming user_id is passed in the request
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                "status" => false,
                "errors" => $validation->errors(),
            ]);
        }

        $id = $request->input("communication_id");
        $user_id = $request->input("user_id"); // Get user_id from request

        // // Retrieve communication for deletion
        $communication2 = Communication::where("id", $id)
            ->where("accept_by_astrologer", 0)
            ->first();

        // if ($communication2) {
        //     MissCall::create([
        //         'info_id' => $communication2->info_id,
        //         'astrologer_id' => $communication2->astrologer_id,
        //         'user_id' => $communication2->user_id,
        //         'type' => $communication2->type,
        //         'created_at' => now(),
        //     ]);
        // } else {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'Communication not found or already deleted',
        //     ]);
        // }
        // DD($DATA);
        if ($communication2) {
            // $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication2->astrologer_id)
            //     ->where('order_count', 0)
            //     ->get();

            // $newWaitTime = null;
            // foreach ($communicationsWithOrderCountZero as $key => $comm) {
            //     // Fetch wallet data for the user
            //     $commWallet = Wallet::where('user_id', $comm->user_id)
            //         ->where('is_success', 1)
            //         ->orderBy('id', 'DESC')
            //         ->first();

            //     // Find previous order count 1 communication
            //     $co = Communication::where('astrologer_id', $communication2->astrologer_id)
            //         ->where('order_count', 1)
            //         ->where('id', $comm->id)
            //         ->orderBy('id', 'DESC')
            //         ->first();

            //     if ($co) {
            //         $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
            //         $comm->update(['wait_time' => $newWaitTime]);
            //     }

            //     if ($key == 0) {
            //         // First communication
            //         $comm->update(['wait_time' => 0]);
            //         $newWaitTime = $comm->id;
            //     } elseif ($key > 0) {
            //         // For remaining communications
            //         $co1 = Communication::find($newWaitTime);
            //         if ($co1) {
            //             $wait_t = $co1->wait_time + $co1->duration_time;
            //             $comm->update(['wait_time' => $wait_t]);
            //             $newWaitTime = $comm->id;
            //         }
            //     }
            // }

            // // Deleting the communication and associated data
            // Communication::where('id', $id)
            //     ->where('accept_by_astrologer', 0)
            //     ->delete();
            // DB::table('connect_lists')
            //     ->where('communication_id', $id)
            //     ->delete();

            $communicationWait = Communication::where("astrologer_id", $user_id)
                ->orderBy("id", "asc")
                ->whereNull("end_time")
                ->first();
            if ($communicationWait) {
                $astrologer = User::where(
                    "id",
                    $communicationWait->astrologer_id
                )->first();
                $customer = User::where(
                    "id",
                    $communicationWait->user_id
                )->first();
                $UserInfo = UserInfo::where(
                    "id",
                    $communicationWait->info_id
                )->first();
                if ($astrologer && !empty($astrologer->device_token)) {
                    $ch = curl_init();
                    // Set cURL options
                    curl_setopt(
                        $ch,
                        CURLOPT_URL,
                        "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                    );
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    // Execute cURL session
                    $output = curl_exec($ch);
                    // Close cURL session
                    curl_close($ch);
                    // Decode the JSON response
                    $data = json_decode($output);

                    $messageData = [
                        "message" => [
                            "token" => $astrologer->device_token,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" =>
                                "accept" . "-" . $communicationWait->type,
                                "communicationId" =>
                                (string) $communicationWait->id,
                                "info_id" =>
                                (string) $communicationWait->info_id,
                                "astrologerId" =>
                                (string) $communicationWait->astrologer_id,
                                "customerId" =>
                                (string) $communicationWait->user_id,
                                "duration" => $communicationWait->duration_time,
                                "lon" => $UserInfo->lon ?? "",
                                "lat" => $UserInfo->lat ?? "",
                                "rashi" => $UserInfo->rashi ?? "",
                                "OrderId" =>
                                (string) $communicationWait->order_id,
                                "DOB" => $UserInfo->dob,
                                "POB" => $UserInfo->dob_place,
                                "TOB" => $UserInfo->dob_time,
                                "gender" => $UserInfo->gender,
                                "customerName" =>
                                $UserInfo->first_name .
                                    " " .
                                    $UserInfo->last_name,
                                "is_freechat" =>
                                (string) $communicationWait->is_freechat,
                                "customerImage" => $customer->avatar,
                            ],
                            "android" => [
                                "priority" => "high",
                            ],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" =>
                                            "accept" .
                                                "-" .
                                                $communicationWait->type,
                                            "communicationId" =>
                                            (string) $communicationWait->id,
                                            "info_id" =>
                                            (string) $communicationWait->info_id,
                                            "astrologerId" =>
                                            (string) $communicationWait->astrologer_id,
                                            "customerId" =>
                                            (string) $communicationWait->user_id,
                                            "duration" =>
                                            $communicationWait->duration_time,
                                            "lon" => $UserInfo->lon ?? "",
                                            "lat" => $UserInfo->lat ?? "",
                                            "rashi" => $UserInfo->rashi ?? "",
                                            "OrderId" =>
                                            (string) $communicationWait->order_id,
                                            "DOB" => $UserInfo->dob,
                                            "POB" => $UserInfo->dob_place,
                                            "TOB" => $UserInfo->dob_time,
                                            "gender" => $UserInfo->gender,
                                            "customerName" =>
                                            $UserInfo->first_name .
                                                " " .
                                                $UserInfo->last_name,
                                            "is_freechat" =>
                                            (string) $communicationWait->is_freechat,
                                            "customerImage" =>
                                            $customer->avatar,
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];

                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }

                // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                // $customer = User::where('id', $communicationWait->user_id)->first();
                // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                if ($customer && !empty($customer->device_token)) {
                    $ch = curl_init();
                    // Set cURL options
                    curl_setopt(
                        $ch,
                        CURLOPT_URL,
                        "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
                    );
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    // Execute cURL session
                    $output = curl_exec($ch);
                    // Close cURL session
                    curl_close($ch);
                    // Decode the JSON response
                    $data = json_decode($output);

                    $messageData = [
                        "message" => [
                            "token" => $customer->device_token,
                            "notification" => [
                                "title" => "Jyotish",
                                "body" => "You have a new message",
                            ],
                            "data" => [
                                "type" =>
                                "accept" . "-" . $communicationWait->type,
                                "communicationId" =>
                                (string) $communicationWait->id,
                                "info_id" =>
                                (string) $communicationWait->info_id,
                                "astrologerId" =>
                                (string) $communicationWait->astrologer_id,
                                "customerId" =>
                                (string) $communicationWait->user_id,
                                "duration" => $communicationWait->duration_time,
                                "lon" => $UserInfo->lon ?? "",
                                "lat" => $UserInfo->lat ?? "",
                                "rashi" => $UserInfo->rashi ?? "",
                                "OrderId" =>
                                (string) $communicationWait->order_id,
                                "DOB" => $UserInfo->dob,
                                "POB" => $UserInfo->dob_place,
                                "TOB" => $UserInfo->dob_time,
                                "gender" => $UserInfo->gender,
                                "customerName" =>
                                $UserInfo->first_name .
                                    " " .
                                    $UserInfo->last_name,
                                "is_freechat" =>
                                (string) $communicationWait->is_freechat,
                                "customerImage" => $customer->avatar,
                            ],
                            "android" => [
                                "priority" => "high",
                            ],
                            "apns" => [
                                "payload" => [
                                    "aps" => [
                                        "alert" => [
                                            "type" =>
                                            "accept" .
                                                "-" .
                                                $communicationWait->type,
                                            "communicationId" =>
                                            (string) $communicationWait->id,
                                            "info_id" =>
                                            (string) $communicationWait->info_id,
                                            "astrologerId" =>
                                            (string) $communicationWait->astrologer_id,
                                            "customerId" =>
                                            (string) $communicationWait->user_id,
                                            "duration" =>
                                            $communicationWait->duration_time,
                                            "lon" => $UserInfo->lon ?? "",
                                            "lat" => $UserInfo->lat ?? "",
                                            "rashi" => $UserInfo->rashi ?? "",
                                            "OrderId" =>
                                            (string) $communicationWait->order_id,
                                            "DOB" => $UserInfo->dob,
                                            "POB" => $UserInfo->dob_place,
                                            "TOB" => $UserInfo->dob_time,
                                            "gender" => $UserInfo->gender,
                                            "customerName" =>
                                            $UserInfo->first_name .
                                                " " .
                                                $UserInfo->last_name,
                                            "is_freechat" =>
                                            (string) $communicationWait->is_freechat,
                                            "customerImage" =>
                                            $customer->avatar,
                                        ],
                                        "content-available" => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];

                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                }
            }

            // $currentMonth = Carbon::now()->month;
            // $currentYear = Carbon::now()->year;
            // // dd( $request->user_id);
            // $astrologer = DB::table('miss_calls')
            //     ->where('astrologer_id', $request->user_id)
            //     ->whereMonth('created_at', $currentMonth)
            //     ->whereYear('created_at', $currentYear)
            //     ->select(
            //         DB::raw('COUNT(*) as total_entries'), // Count all entries for the astrologer in the month/year
            //         DB::raw('COUNT(CASE WHEN type = "call" THEN 1 END) as call_count'), // Count 'call' entries
            //         DB::raw('COUNT(CASE WHEN type = "chat" THEN 1 END) as chat_count'), // Count 'chat' entries
            //         DB::raw('COUNT(CASE WHEN type = "flag" THEN 1 END) as flag_count') // Count 'call' entries
            //     )
            //     ->first();

            // if (!$astrologer) {
            //     return response()->json(['status' => false, 'message' => 'User not found']);
            // }
            // $callCount = $astrologer->call_count ?? 0;
            // $chatCount = $astrologer->chat_count ?? 0;
            // $flagCount = $astrologer->flag_count ?? 0;
            // $total = $chatCount + $callCount + $flagCount;
            // if ($total >= 60) {
            //     $randomNumber = Str::random(10);

            //     $walletgit = Wallet::where('astrologer_id', $request->user_id)
            //         ->where('is_success', 1)
            //         ->orderBy('id', 'DESC')
            //         ->first();
            //     if (isset($walletgit)) {
            //         $remainingBalance2 = $walletgit->total_value - 1;
            //     } else {
            //         $remainingBalance2 = 1;
            //     }

            //     Wallet::create([
            //         'customer_d_id' => 1,
            //         'astrologer_id' => $request->user_id,
            //         'payment_type' => 'debit',
            //         'value' => 1,
            //         'total_value' => $remainingBalance2,
            //         'payment_id' => 'Not Attended -' . $randomNumber,
            //         'remark' => 'Not Attended Call/Chat/Video',
            //         'is_success' => 1,
            //         'is_miss_call' => 1,
            //     ]);
            //     return response()->json([
            //         'status' => true,
            //         'message' => 'Maximum missed calls limit reached (60). Rs 1 deducted, and communication deleted successfully.',
            //     ]);
            // }

            return response()->json([
                "status" => true,
                "message" =>
                "Missed call recorded and communication deleted successfully",
            ]);
        }

        return response()->json([
            "status" => false,
            "message" => "Communication not found or already attended",
        ]);
    }


    public function cancel(Request $request)
    {
        // Validate request
        $rules = [
            'id' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $id = $request->input('id');

        // Update communication to reject call
        $updatedCommunication = Communication::where('id', $id)->update([
            'accept_by_astrologer' => 0,
        ]);

        $communication2 = Communication::where('id', $id)->first();

        if ($communication2) {
            $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication2->astrologer_id)
                ->where('order_count', 0)
                ->get();

            $newWaitTime = '';
            foreach ($communicationsWithOrderCountZero as $key => $comm) {
                $commWallet = Wallet::where('user_id', $comm->user_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();

                $co = Communication::where('astrologer_id', $communication2->astrologer_id)
                    ->where('order_count', 1)
                    ->where('id', $comm->id) // ensure it's not the same communication
                    ->orderBy('id', 'DESC')
                    ->first();

                if ($co) {
                    $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                    Communication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => $newWaitTime,
                        ]);
                }

                if ($key == 1) {
                    Communication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => 0,
                        ]);
                    $newWaitTime = $comm->id;
                }

                if ($key > 1) {
                    $co1 = Communication::where('id', $newWaitTime)
                        ->orderBy('id', 'DESC')
                        ->first();

                    if (isset($co1)) {
                        $wait_t = $co1->wait_time + $co1->duration_time;
                    }

                    Communication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => $wait_t,
                        ]);

                    $newWaitTime = $comm->id;
                }
            }
        }

        // Delete the communication record
        $communication = Communication::where('id', $id)->delete();

        DB::table('connect_lists')
            ->where('communication_id', $id)
            ->delete();

        if ($communication) {
            return response()->json([
                'status' => true,
            ]);
        } else {
            return response()->json(['status' => false]);
        }
    }


    public function seenPoojaRemedyMessage(Request $request)
    {
        $from_id = $request->input('from_id');
        $to_id = $request->input('to_id');
        $order_pooja_id = $request->input('order_pooja_id');
        $order_remedy_id = $request->input('remedy_order_id');

        // Validate input
        if (!$from_id || !$to_id || $from_id == $to_id) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid input data',
            ]);
        }

        if (!$order_pooja_id && !$order_remedy_id) {
            return response()->json([
                'status' => false,
                'message' => 'Order ID is required',
            ]);
        }

        $messages = collect(); // Default empty collection

        if ($order_pooja_id) {
            $messages = DB::table('ch_messages')
                ->where('from_id', $from_id)
                ->where('to_id', $to_id)
                ->where('order_pooja_id', $order_pooja_id)
                ->orderBy('created_at', 'DESC')
                ->get();
        } elseif ($order_remedy_id) {
            $messages = DB::table('ch_messages')
                ->where('from_id', $from_id)
                ->where('to_id', $to_id)
                ->where('remedy_order_id', $order_remedy_id)
                ->orderBy('created_at', 'DESC')
                ->get();
        }

        // Check if messages exist and update seen status
        if ($messages->isNotEmpty()) {
            $messageIds = $messages->pluck('id');
            DB::table('ch_messages')
                ->whereIn('id', $messageIds)
                ->update(['seen' => 1]);

            return response()->json([
                'status' => true,
                'message' => 'Seen status updated and notification sent',
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'No messages found',
            ]);
        }



        // // Retrieve user details for from_id and to_id
        // $ms = DB::table('users')
        //     ->where('id', $from_id)
        //     ->first();
        // $ts = DB::table('users')
        //     ->where('id', $to_id)
        //     ->first();

        // // Validate users
        // if (!$ms || !$ts) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'User not found',
        //     ]);
        // }

        // // Ensure the receiver has a device token
        // if (!$ts->device_token) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'Recipient has no device token',
        //     ]);
        // }

        // // Prepare the FCM notification data
        // $messageData = [
        //     'message' => [
        //         'token' => $ts->device_token,
        //         'notification' => [
        //             'title' => $ms->display_name ?? $ms->name,
        //         ],
        //         'data' => [
        //             'id' => (string) $ms->id,
        //             'type' => "seen-status",
        //         ],
        //     ],
        // ];

        // // Send FCM notification based on user type
        // if ($ms->user_type == 1) {
        //     $customerFCMService = new CustomerFCMService();
        //     $customerFCMService->sendMessage($messageData);
        // } else {
        //     $astrologerFCMService = new AstrologerFCMService();
        //     $astrologerFCMService->sendMessage($messageData);
        // }

        // Return success response
        // return response()->json([
        //     'status' => true,
        //     'message' => 'Seen status updated and notification sent',
        // ]);
    }

    public function seenPoojaRemedyMessageNotification(Request $request)
    {
        $from_id = $request->input('from_id');
        $to_id = $request->input('to_id');
        $order_pooja_id = $request->input('order_pooja_id');
        $order_remedy_id = $request->input('remedy_order_id');

        // Validate input
        if (!$from_id || !$to_id || $from_id == $to_id) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid input data',
            ]);
        }

        if (!$order_pooja_id && !$order_remedy_id) {
            return response()->json([
                'status' => false,
                'message' => 'Order ID is required',
            ]);
        }

        $messages = collect(); // Default empty collection

        if ($order_pooja_id) {
            $messages = DB::table('ch_messages')
                ->where('from_id', $from_id)
                ->where('to_id', $to_id)
                ->where('order_pooja_id', $order_pooja_id)
                ->orderBy('created_at', 'DESC')
                ->get();
        } elseif ($order_remedy_id) {
            $messages = DB::table('ch_messages')
                ->where('from_id', $from_id)
                ->where('to_id', $to_id)
                ->where('remedy_order_id', $order_remedy_id)
                ->orderBy('created_at', 'DESC')
                ->get();
        }

        // Check if messages exist and update seen status
        // if ($messages->isNotEmpty()) {
        //     $messageIds = $messages->pluck('id');
        //     DB::table('ch_messages')
        //         ->whereIn('id', $messageIds)
        //         ->update(['seen' => 1]);
        // } else {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'No messages found',
        //     ]);
        // }

        // Retrieve user details for from_id and to_id
        $ms = DB::table('users')
            ->where('id', $from_id)
            ->first();
        $ts = DB::table('users')
            ->where('id', $to_id)
            ->first();

        // Validate users
        if (!$ms || !$ts) {
            return response()->json([
                'status' => false,
                'message' => 'User not found',
            ]);
        }

        // Ensure the receiver has a device token
        if (!$ts->device_token) {
            return response()->json([
                'status' => false,
                'message' => 'Recipient has no device token',
            ]);
        }

        // Prepare the FCM notification data
        $messageData = [
            'message' => [
                'token' => $ts->device_token,
                'notification' => [
                    'title' => $ms->display_name ?? $ms->name,
                ],
                'data' => [
                    'id' => (string) $ms->id,
                    'type' => "seen-status",
                ],
            ],
        ];

        // Send FCM notification based on user type
        if ($ms->user_type == 1) {
            $customerFCMService = new CustomerFCMService();
            $customerFCMService->sendMessage($messageData);
        } else {
            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
        }

        // Return success response
        return response()->json([
            'status' => true,
            'message' => 'Seen status updated and notification sent',
        ]);
    }

    public function poojaRemedyCallOneToOne(Request $request)
    {
        try {
            $pooja_id = $request->input('product_id');
            $customer_id = $request->input('customer_id');
            $astrologer_id = $request->input('astrologer_id');
            $type = $request->input('type');
            $order_pooja_id = $request->input('order_pooja_id');

            // Check if the record is successfully deleted
            DB::table('connect_lists')
                ->where('order_pooja_id', $order_pooja_id)
                ->where('pooja_id', $pooja_id)
                ->where('astrologer_id', $astrologer_id)
                ->where('user_id', $customer_id)
                ->delete();

            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            // Execute cURL session
            $output = curl_exec($ch);
            // Close cURL session
            curl_close($ch);
            // Decode the JSON response
            $data = json_decode($output);

            $insert_id = DB::table('connect_lists')->insertGetId([
                'astrologer_id' => $astrologer_id,
                'order_pooja_id' => $order_pooja_id,
                'pooja_id' => $pooja_id,
                'user_id' => $customer_id, // Corrected to use customer's ID
                'connect_token' => $data->token,
                'channel_name' => $data->channelName,
                'type' => 'pooja-' . $type,
                'created_at' => now(), // Use Laravel's helper function for current timestamp
            ]);
            // Fetch the inserted record
            $live = DB::table('connect_lists')
                ->where('id', $insert_id)
                ->first();

            $common1 = DB::table('connect_lists')
                ->where('order_pooja_id', $order_pooja_id)
                ->first();
            if ($common1) {
                $user = User::where('id', $common1->user_id)->first();
                $user2 = User::where('id', $common1->astrologer_id)
                    ->select('users.*')
                    ->first();
            }
            $data = [
                'type' => 'pooja-' . $type,
                'order_pooja_id' => (string) $order_pooja_id,
                'astrologerId' => (string) $astrologer_id,
                'customerId' => (string) $customer_id,
                'image' => $user2->avatar,
                'pooja_id' => $pooja_id,
                'name' => $user2->display_name ?? $user2->name,
                'token' => $live->connect_token,
                'channel' => $live->channel_name,
            ];



            // // dd($user->device_token);

            // $messageData = [
            //     'message' => [
            //         'token' => $user->device_token,
            //         'notification' => [
            //             'title' => 'Jyotish',
            //             'body' => 'You have a new message',
            //         ],
            //         'data' => [
            //             'type' => 'pooja-' . $type,
            //             'order_pooja_id' => (string) $order_pooja_id,
            //             'astrologerId' => (string) $astrologer_id,
            //             'customerId' => (string) $customer_id,
            //             'image' => $user2->avatar,
            //             'pooja_id' => $pooja_id,
            //             'name' => $user2->display_name ?? $user2->name,
            //             'token' => $live->connect_token,
            //             'channel' => $live->channel_name,
            //         ],
            //     ],
            // ];
            // //    dd($messageData);

            // $customerFCMService2 = new CustomerFCMService();
            // $customerFCMService2->sendMessage($messageData);
            return response()->json([
                'status' => true,
                'data' => $data, // Changed to reflect the updated communication record
            ]);
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function poojaRemedyCallOneToOneNotification(Request $request)
    {
        try {
            $pooja_id = $request->input('product_id');
            $customer_id = $request->input('customer_id');
            $astrologer_id = $request->input('astrologer_id');
            $type = $request->input('type');
            $order_pooja_id = $request->input('order_pooja_id');

            // // Check if the record is successfully deleted
            // DB::table('connect_lists')
            //     ->where('order_pooja_id', $order_pooja_id)
            //     ->where('pooja_id', $pooja_id)
            //     ->where('astrologer_id', $astrologer_id)
            //     ->where('user_id', $customer_id)
            //     ->delete();

            // $ch = curl_init();
            // // Set cURL options
            // curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
            // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            // curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            // // Execute cURL session
            // $output = curl_exec($ch);
            // // Close cURL session
            // curl_close($ch);
            // // Decode the JSON response
            // $data = json_decode($output);

            // $insert_id = DB::table('connect_lists')->insertGetId([
            //     'astrologer_id' => $astrologer_id,
            //     'order_pooja_id' => $order_pooja_id,
            //     'pooja_id' => $pooja_id,
            //     'user_id' => $customer_id, // Corrected to use customer's ID
            //     'connect_token' => $data->token,
            //     'channel_name' => $data->channelName,
            //     'type' => 'pooja-' . $type,
            //     'created_at' => now(), // Use Laravel's helper function for current timestamp
            // ]);
            // // Fetch the inserted record
            // $live = DB::table('connect_lists')
            //     ->where('id', $insert_id)
            //     ->first();

            $common1 = DB::table('connect_lists')
                ->where('order_pooja_id', $order_pooja_id)
                ->first();
            if ($common1) {
                $user = User::where('id', $common1->user_id)->first();
                $user2 = User::where('id', $common1->astrologer_id)
                    ->select('users.*')
                    ->first();
            }
            // dd($user->device_token);

            $messageData = [
                'message' => [
                    'token' => $user->device_token,
                    'notification' => [
                        'title' => 'Jyotish',
                        'body' => 'You have a new message',
                    ],
                    'data' => [
                        'type' => 'pooja-' . $type,
                        'order_pooja_id' => (string) $order_pooja_id,
                        'astrologerId' => (string) $astrologer_id,
                        'customerId' => (string) $customer_id,
                        'image' => $user2->avatar,
                        'pooja_id' => $pooja_id,
                        'name' => $user2->display_name ?? $user2->name,
                        'token' => $common1->connect_token,
                        'channel' => $common1->channel_name,
                    ],
                ],
            ];
            //    dd($messageData);

            $customerFCMService2 = new CustomerFCMService();
            $customerFCMService2->sendMessage($messageData);
            return response()->json([
                'status' => true,
                'data' => $live, // Changed to reflect the updated communication record
            ]);
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }


    public function commentsSend(Request $request)
    {
        $user_id = $request->user_id;
        $userExists = DB::table('users')
            ->where('id', $user_id)
            ->exists();
        $user = [
            'live_id' => $request->input('live_id'),
            'comment' => $request->comment,
            'user_id' => $userExists ? $user_id : -1,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ];
        $comment_id = DB::table('comment_lives')->insertGetId($user);
        $comment_id1 = DB::table('comment_lives')
            ->where('id', $comment_id)
            ->first();
        return response()->json([
            'status' => true,
            'Live' => $comment_id1,
        ]);
    }


    public function commentsGet(Request $request)
    {
        $live_id = $request->live_id;

        // Get comments for the given live_id
        $comments = DB::table('comment_lives')
            ->where('live_id', $live_id)
            ->get();

        // Iterate through each comment to fetch user details
        $formattedComments = [];
        foreach ($comments as $comment) {
            // Initialize userImage variable
            $userImage = null;

            // Fetch user details if user_id exists
            if ($comment->user_id != -1) {
                $user = DB::table('users')
                    ->where('id', $comment->user_id)
                    ->first();

                if ($user != null) {
                    if ($user->avatar != null && file_exists(public_path() . '/uploads/customers/' . $user->avatar)) {
                        $userImage = url('uploads/customer/' . $user->avatar);
                    } else {
                        $userImage = url('uploads/customer/avatar.png');
                    }
                }
                $userName = $user->name;
            } else {
                $userName = 'Guest User';
                $userImage = url('uploads/customer/avatar.png');
            }

            $formattedComment = [
                'comment_id' => $comment->id,
                'live_id' => $comment->live_id,
                'comment' => $comment->comment,
                'user_id' => $comment->user_id,
                'user_name' => $userName,
                'user_image' => $userImage,
                'created_at' => $comment->created_at,
            ];

            // Add formatted comment to the array
            $formattedComments[] = $formattedComment;
        }

        return response()->json([
            'status' => true,
            'comments' => $formattedComments,
        ]);
    }





    // public function UserInfoLive($request)
    // {
    //     try {
    //         $rules = [
    //             'user_id' => 'required',
    //             'astrologer_id' => 'required',
    //             'first_name' => 'required',
    //             'gender' => 'required',
    //             'dob' => 'required',
    //             'dob_place' => 'required',
    //         ];

    //         $validation = Validator::make($request->all(), $rules);

    //         if ($validation->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validation->errors(),
    //             ]);
    //         }

    //         // Handle user information
    //         $not_exact_dob_time = $request->not_exact_dob_time;
    //         $dob_time = $request->dob_time;

    //         if ($not_exact_dob_time == 1) {
    //             $dob_time = $dob_time ?? '12:00 PM';
    //         }

    //         $relationship_status = Helper::mapRelationshipStatus([$request->relationship_status]);
    //         $topicConcern = Helper::mapTopicConcern([$request->topic_concern]);

    //         $otherText = $topicConcern[0] == 'Others' ? $request->other_text : "";

    //         $userInfoData = [
    //             'user_id' => $request->input('user_id'),
    //             'astrologer_id' => $request->input('astrologer_id'),
    //             'first_name' => $request->first_name,
    //             'last_name' => $request->last_name,
    //             'gender' => $request->gender,
    //             'dob' => date('Y-m-d', strtotime($request->dob)),
    //             'not_exact_dob_time' => $not_exact_dob_time,
    //             'dob_time' => $dob_time,
    //             'dob_place' => $request->dob_place,
    //             'relationship_status' => $relationship_status[0],
    //             'occupation' => $request->occupation,
    //             'topic_concern' => $topicConcern[0],
    //             'other_text' => $otherText,
    //             'created_at' => now(),
    //         ];
    //         $user_id = $request->input('user_id');
    //         $astrologer_id = $request->input('astrologer_id');
    //         $type = $request->input('type');

    //         $existingCommunication3 = LiveCommunication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
    //         if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
    //             return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
    //         }

    //         $astrologer = Astrologer::where('user_id', $astrologer_id)->first();
    //         $price = 0;

    //         if ($astrologer && $request->free_chat != 1 && $type == 'audio-call-live') {
    //             $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
    //         } elseif ($astrologer && $request->free_chat != 1 && $type == 'anonymous-call-live') {
    //             $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
    //         } elseif ($astrologer && $request->free_chat != 1 && $type == 'private-call-live') {
    //             $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
    //         } elseif ($astrologer && $request->free_chat != 1 && $type == 'video-call-live') {
    //             $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
    //         }

    //         $currentTime = now();
    //         $existingCommunication = LiveCommunication::where('user_id', $user_id)
    //             ->orderBy('id', 'DESC')
    //             ->first();

    //         if ($existingCommunication) {
    //             if (($existingCommunication->order_count == 0 && $existingCommunication->wait_time > 0) || ($existingCommunication->order_count == 1 && $existingCommunication->end_time > $currentTime)) {
    //                 return response()->json(['status' => false, 'message' => 'You Cannot join multiple offers at the same time']);
    //             }
    //             if ($existingCommunication->order_count == 0) {
    //                 return response()->json(['status' => false, 'message' => 'You already have an entry']);
    //             }
    //         }

    //         $wallet = null;
    //         $callduration = 0; // Set a default value
    //         if ($price > 0) {
    //             $wallet = Wallet::where('user_id', $user_id)
    //                 ->where('is_success', 1)
    //                 ->orderBy('id', 'DESC')
    //                 ->first();
    //             $commUserBalance = $wallet->total_value ?? 0;
    //             if ($astrologer) {
    //                 if ($request->free_chat != 1) {
    //                     if ($type == 'private-call-live') {
    //                         $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
    //                     } elseif ($type == 'audio-call-live') {
    //                         $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
    //                         // dd($callduration);
    //                     } elseif ($type == 'anonymous-call-live') {
    //                         $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
    //                     } elseif ($type == 'video-call-live') {
    //                         $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
    //                     }
    //                 }
    //             }

    //             if (!$wallet || $wallet->total_value < $price) {
    //                 return response()->json(['status' => false, 'message' => 'Insufficient balance']);
    //             }
    //         }

    //         $latestCommunications = LiveCommunication::where('astrologer_id', $astrologer_id)
    //             ->where(function ($query) use ($currentTime) {
    //                 $query
    //                     ->where(function ($query1) use ($currentTime) {
    //                         $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
    //                     })
    //                     ->orWhere(function ($query2) {
    //                         $query2->where('order_count', 0);
    //                     });
    //             })
    //             ->orderBy('start_time', 'DESC')
    //             ->get();

    //         $waitingTime3 = 0;

    //         foreach ($latestCommunications as $communication) {
    //             $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
    //         }

    //         if ($request->has('id')) {
    //             $id = $request->id;
    //             $customer = $request->user_id;
    //             $astrologer = $request->astrologer_id;
    //             $userInfo = UserInfo::where('id', $id)->update($userInfoData);

    //             $userInfoId = $id;
    //             if (!$userInfo) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'UserInfo not found',
    //                 ]);
    //             }
    //         } else {
    //             $userInfo = new UserInfo();
    //             $userInfo->user_id = $request->user_id;

    //             $userInfoId = UserInfo::insertGetId($userInfoData);
    //         }

    //         // Check for existing free communication records
    //         $checkfree = LiveCommunication::where('user_id', $user_id)
    //             // ->where('total_price', 0)
    //             ->where('is_freechat', 1)
    //             ->orderBy('id', 'DESC')
    //             ->first();
    //         $isCallOrVideo = $type == 'private-call-live' || $type == 'audio-call-live' || $type == 'anonymous-call-live' || $type == 'video-call-live';

    //         if ($isCallOrVideo && $request->free_chat != 1) {
    //             $comData = [
    //                 'user_id' => $user_id,
    //                 'astrologer_id' => $astrologer_id,
    //                 'type' => $type,
    //                 'total_price' => $price,
    //                 'duration_time' => (int) $callduration, // Assuming this is set later
    //                 'wait_time' => $waitingTime3,
    //                 'info_id' => $userInfoId,
    //                 'created_at' => now(),
    //             ];
    //         }

    //         $common = LiveCommunication::insertGetId($comData);

    //         $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

    //         $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
    //         $paddingLength = $common < 10 ? 11 : 10;
    //         LiveCommunication::where('id', $common)->update([
    //             'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
    //         ]);
    //         $common2 = LiveCommunication::where('id', $common)->first();
    //         // $token = [];
    //         // if ($common2) {
    //         //     $user = User::where('id', $common2->astrologer_id)->first();
    //         //     if ($user && !empty($user->device_token)) {
    //         //         $messageData = [
    //         //             'message' => [
    //         //                 'token' => $user->device_token,
    //         //                 'notification' => [
    //         //                     'title' => 'Jyotish',
    //         //                     'body' => 'You have a new message',
    //         //                 ],
    //         //                 'data' => [
    //         //                     'type' => "Request",
    //         //                     'communicationId' => (string) $common,
    //         //                 ],
    //         //                 'android' => [
    //         //                     'priority' => 'high',
    //         //                 ],
    //         //                 'apns' => [
    //         //                     'payload' => [
    //         //                         'aps' => [
    //         //                             'alert' => [
    //         //                                 'type' => "Request",
    //         //                                 'communicationId' => (string) $common,
    //         //                             ],
    //         //                             'content-available' => 1,
    //         //                         ],
    //         //                     ],
    //         //                 ],
    //         //             ],
    //         //         ];

    //         //         $astrologerFCMService = new AstrologerFCMService();
    //         //         $astrologerFCMService->sendMessage($messageData);
    //         //     } else {
    //         //     }
    //         // }
    //         return response()->json([
    //             'status' => true,
    //             'message' => $message,
    //             'data' => $UserInfo1,
    //             'common' => $common2,
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Operation failed. Please try again later.',
    //             'cause' => $e->getMessage(),
    //         ]);
    //     }
    // }

    public function UserInfoLive(Request $request)
    {

        try {
            $rules = [
                "user_id" => "required",
                "astrologer_id" => "required",
                "first_name" => "required",
                "gender" => "required",
                "dob" => "required",
                "dob_place" => "required",
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    "status" => false,
                    "errors" => $validation->errors(),
                ]);
            }

            // Handle user information
            $not_exact_dob_time = $request->not_exact_dob_time;
            $dob_time = $request->dob_time;

            if ($not_exact_dob_time == 1) {
                $dob_time = $dob_time ?? "12:00 PM";
            }

            $relationship_status = Helper::mapRelationshipStatus([
                $request->relationship_status,
            ]);
            $topicConcern = Helper::mapTopicConcern([$request->topic_concern]);

            $otherText =
                $topicConcern[0] == "Others" ? $request->other_text : "";

            $userInfoData = [
                "user_id" => $request->input("user_id"),
                "astrologer_id" => $request->input("astrologer_id"),
                "first_name" => $request->first_name,
                "last_name" => $request->last_name,
                "gender" => $request->gender,
                "lon" => $request->lon,
                "lat" => $request->lat,
                "dob" => date("Y-m-d", strtotime($request->dob)),
                "not_exact_dob_time" => $not_exact_dob_time,
                "dob_time" => strtolower($dob_time),
                "dob_place" => $request->dob_place,
                "relationship_status" => $relationship_status[0],
                "occupation" => $request->occupation,
                "topic_concern" => $topicConcern[0],
                "other_text" => $otherText,
                "created_at" => now(),
            ];
            $user_id = $request->input("user_id");
            $astrologer_id = $request->input("astrologer_id");
            $type = $request->input("type");

            $existingCommunication3 = LiveCommunication::where([
                "user_id" => $user_id,
                "is_freechat" => 1,
            ])->first();

            $astrologer = Astrologer::where("user_id", $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == 'audio-call-live') {
                $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'anonymous-call-live') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'private-call-live') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'video-call-live') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            }
            $currentTime = now();
            $existingCommunication = LiveCommunication::where("user_id", $user_id)
                ->orderBy("id", "DESC")
                ->first();

            if ($existingCommunication) {
                if (
                    ($existingCommunication->order_count == 0 &&
                        $existingCommunication->wait_time > 0) ||
                    ($existingCommunication->order_count == 1 &&
                        $existingCommunication->end_time > $currentTime)
                ) {
                    return response()->json([
                        "status" => false,
                        "message" =>
                        "You Cannot join multiple offers at the same time",
                    ]);
                }
                if ($existingCommunication->order_count == 0) {
                    return response()->json([
                        "status" => false,
                        "message" => "You already have an entry",
                    ]);
                }
            }

            $wallet = null;
            $callduration = 0; // Set a default value
            if ($price > 0) {
                $credits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "credit")
                    ->where("is_success", 1)
                    ->sum("value");
                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where("user_id", $user_id)
                    ->where("payment_type", "debit")
                    ->where("is_success", 1)
                    ->sum(DB::raw("wallet_deducted"));

                $commUserBalance = $credits - $debits;
                // dd($commUserBalance);
                if ($commUserBalance < 0) {
                    $commUserBalance = 0;
                }
                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        if ($type == 'private-call-live') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        } elseif ($type == 'audio-call-live') {
                            $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == 'anonymous-call-live') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        } elseif ($type == 'video-call-live') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        }
                    }
                }
                if ($commUserBalance < $price) {
                    return response()->json([
                        "status" => false,
                        "message" => "Insufficient balance",
                    ]);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = LiveCommunication::where(
                "astrologer_id",
                $astrologer_id
            )
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1
                                ->where("start_time", "<=", $currentTime)
                                ->where("end_time", ">=", $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn("order_count", [0, 2]);
                        });
                })
                ->orderBy("start_time", "DESC")
                ->get();

            // $waitingTime3 = 0;
            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if (
                    $communication->order_count == 0 ||
                    $communication->order_count == 2
                ) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes(
                        $communication->end_time
                    );
                }
            }
            // Insert user info and get the ID
            if ($request->has("id")) {
                $id = $request->id;
                $userInfo = UserInfo::where("id", $id)->update($userInfoData);

                // $userInfo = UserInfo::where('id', $id)->update($userInfoData);
                $userInfoId = $id;
                if (!$userInfo) {
                    return response()->json([
                        "status" => false,
                        "message" => "UserInfo not found",
                    ]);
                }
            } else {
                $userInfo = new UserInfo();
                $userInfo->user_id = $request->user_id;

                $userInfoId = UserInfo::insertGetId($userInfoData);
            }

            // Check for existing free communication records
            $checkfree = LiveCommunication::where("user_id", $user_id)
                // ->where('total_price', 0)
                ->where("is_freechat", 1)
                ->orderBy("id", "DESC")
                ->first();
            // dd($callduration);
            // Determine if the communication is chat, call, or video
            $isCallOrVideo = $type == 'private-call-live' || $type == 'audio-call-live' || $type == 'anonymous-call-live' || $type == 'video-call-live';
            if ($isCallOrVideo && $request->free_chat != 1) {
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => $price,
                    'duration_time' => (int) $callduration, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }

            $common = LiveCommunication::insertGetId($comData);

            $UserInfo1 = User::join(
                "user_infos",
                "users.id",
                "=",
                "user_infos.user_id"
            )
                ->where("user_infos.id", $userInfoId)
                ->select("user_infos.*", "users.avatar")
                ->first();

            // $UserInfo1 = UserInfo::where('id', $userInfoId)->first();
            $UserInfo1 = User::join(
                "user_infos",
                "users.id",
                "=",
                "user_infos.user_id"
            )
                ->where("user_infos.id", $userInfoId)
                ->select("user_infos.*", "users.avatar")
                ->first();

            $message = $request->has("id")
                ? "UserInfo updated successfully!"
                : "UserInfo registered successfully!";
            $paddingLength = $common < 10 ? 11 : 10;
            LiveCommunication::where("id", $common)->update([
                // 'accept_by_astrologer' => 1,
                // 'call_count' => DB::raw('call_count + 1'),
                "call_count" => 1,
                "order_id" => str_pad(
                    $common,
                    1 + $paddingLength,
                    "0",
                    STR_PAD_LEFT
                ),
            ]);

            $common2 = LiveCommunication::where("id", $common)->first();

            return response()->json([
                "status" => true,
                "message" => $message,
                "data" => $UserInfo1,
                "common" => $common2,
                "is_direct" => 1,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => true,
                "message" => "Operation failed. Please try again later1.",
                "cause" => $e->getMessage(),
            ]);
        }
    }

    public function rejectLive(Request $request)
    {
        if ($request->isMethod("post")) {
            try {
                $rules = [
                    "communication_id" => "required|exists:live_communications,id",
                ];

                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        "status" => false,
                        "errors" => $validation->errors(),
                    ]);
                }

                $id = $request->input("communication_id");

                $updatedCommunication = LiveCommunication::where("id", $id)->update(
                    [
                        "accept_by_astrologer" => 0,
                    ]
                );

                $communication2 = LiveCommunication::where("id", $id)->first();

                if ($communication2) {
                    $communicationsWithOrderCountZero = LiveCommunication::where(
                        "astrologer_id",
                        $communication2->astrologer_id
                    )
                        ->where("order_count", 0)
                        ->get();

                    $newWaitTime = "";
                    foreach (
                        $communicationsWithOrderCountZero
                        as $key => $comm
                    ) {
                        $commWallet = Wallet::where("user_id", $comm->user_id)
                            ->where("is_success", 1)
                            ->orderBy("id", "DESC")
                            ->first();

                        $co = Communication::where(
                            "astrologer_id",
                            $communication2->astrologer_id
                        )
                            ->where("order_count", 1)
                            ->where("id", $comm->id) // ensure it's not the same communication
                            ->orderBy("id", "DESC")
                            ->first();

                        if ($co) {
                            $newWaitTime = max(
                                0,
                                $comm->wait_time - $co->duration_time
                            );
                            LiveCommunication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update([
                                    "wait_time" => $newWaitTime,
                                ]);
                        }

                        if ($key == 1) {
                            LiveCommunication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update([
                                    "wait_time" => 0,
                                ]);
                            $newWaitTime = $comm->id;
                        }

                        if ($key > 1) {
                            $co1 = LiveCommunication::where("id", $newWaitTime)
                                ->orderBy("id", "DESC")
                                ->first();

                            if (isset($co1)) {
                                $wait_t = $co1->wait_time + $co1->duration_time;
                            }

                            LiveCommunication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update([
                                    "wait_time" => $wait_t,
                                ]);

                            $newWaitTime = $comm->id;
                        }
                    }
                }

                // Delete the communication record
                // $astro_id = $communication2->astrologer_id ?? "";
                $communication = LiveCommunication::where('order_count', 0)->where("id", $id)->delete();
                if ($communication) {

                    DB::table("connect_lists")
                        ->where("communication_id", $id)
                        ->delete();
                }

                $userListInfo = UserInfo::where(
                    "id",
                    $communication2->info_id
                )->first();
                // if ($request->user_type == "astrologer") {
                $communicationWait = LiveCommunication::where(
                    "astrologer_id",
                    $communication2->astrologer_id
                )
                    ->orderBy("id", "asc")
                    ->whereNull("end_time")
                    ->first();


                return response()->json([
                    "status" => true,
                    "communication" => $communicationWait,
                ]);
            } catch (\Exception $e) {
                //  \Log::error('Exception: ' . $e->getMessage());
                return response()->json([
                    "status" => false,
                    "message" => "Exception: " . $e->getLine(),
                ]);
            }
        } else {
            return response()->json([
                "status" => false,
                "message" => "Invalid request method",
            ]);
        }
    }
    public function NotificationLiveToAstrologer(Request $request)
    {
        $common = $request->input('communicationId');
        $common2 = LiveCommunication::where('id', $common)->first();
        // $token = [];
        if ($common2) {
            $user = User::where('id', $common2->astrologer_id)->first();
            if ($user && !empty($user->device_token)) {
                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => "Request",
                            'communicationId' => (string) $common,
                        ],
                        'android' => [
                            'priority' => 'high',
                        ],
                        'apns' => [
                            'payload' => [
                                'aps' => [
                                    'alert' => [
                                        'type' => "Request",
                                        'communicationId' => (string) $common,
                                    ],
                                    'content-available' => 1,
                                ],
                            ],
                        ],
                    ],
                ];

                $astrologerFCMService = new AstrologerFCMService();
                $astrologerFCMService->sendMessage($messageData);
            } else {
            }
        }
    }
    //   public function sendMessage(Request $request)
    // {
    //     \Log::info($request->all());
    //     $data = [
    //         'sender_id' => $request->sender_id,
    //         'receiver_id' => $request->receiver_id,
    //         'text' => $request->message,
    //     ];
    //     $chatMessage = ChatMessage::insert($data);
    //     return response()->json([
    //         'status' => true,
    //         'message' => $data
    //     ]);
    // }
}
