<?php

namespace App\Http\Controllers;
// use App\Events\StartChat;
use App\Events\EndCalls;
use App\Events\ResumeChat;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\Skill;
use App\Models\State;
use App\Models\City;
use App\Models\FreeChatPrice;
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
use App\Models\AstroProduct;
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
class ChatCallVideoController extends Controller
{
    public function acceptByAstrologer(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'accept_by_astrologer' => 'required',
                    'communication_id' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                $accept_by_astrologer = $request->input('accept_by_astrologer');

                $communication = Communication::where('id', $id)->first();

                if (!$communication) {
                    return response()->json(['status' => false, 'message' => 'Communication not found']);
                }
                if ($communication->end_time != null || $communication->order_count == 1) {
                    return response()->json(['status' => false, 'message' => 'You have completed your chat']);
                }
                $common = Communication::Where('id', $id)->Update([
                    'accept_by_astrologer' => $accept_by_astrologer,
                    // 'call_count' => DB::raw('call_count + 1'),
                    'call_count' => 1,
                ]);

                // $communication = Communication::where('id', $id)->first();
                $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();
                if ($astrologer) {
                    $pricePerMinute = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
                }
                // dd( $pricePerMinute);

                $token = [];
                $common1 = Communication::find($id);
                if ($common1) {
                    $user = User::where('id', $common1->user_id)->first();
                    $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $common1->astrologer_id)
                        ->select('users.*', 'astrologers.display_name')
                        ->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                $userListInfo = UserInfo::where('id', $common1->info_id)->first();

                $message = [
                    'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    'dob' => $userListInfo->dob,
                    'dob_place' => $userListInfo->dob_place,
                    'gender' => $userListInfo->gender,
                    'dob_time' => $userListInfo->dob_time,
                    'lon' => $userListInfo->lon,
                    'lat' => $userListInfo->lat,
                    'rashi' => $userListInfo->rashi,
                ];

                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => 'Accept',
                            'is_waitlist_empty' => (string) true,
                            'user_id' => (string) $communication->user_id,
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'image' => $user2->avatar,
                            'astrologerName' => $user2->display_name ?? $user2->name,
                            'chat_price' => (string) $pricePerMinute,
                            'astrologer_id' => (string) $user2->id,
                            'orderId' => $communication->order_id,
                            'is_freechat' => (string) $communication->is_freechat,
                            'duration_time' => $communication->duration_time,
                            'info' => json_encode($message),
                        ],
                    ],
                ];

                $customerFCMService = new CustomerFCMService();
                $customerFCMService->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                    'accept_by_astrologer' => $common,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function acceptByAstrologernew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'accept_by_astrologer' => 'required',
                    'communication_id' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                $accept_by_astrologer = $request->input('accept_by_astrologer');
                // Retrieve the communication record
                $communication = Communication::find($id);

                if ($communication) {
                    // Update the communication record
                    $communication->update([
                        'accept_by_astrologer' => $accept_by_astrologer,
                    ]);

                    // Create the MissCall record using the updated communication instance
                    MissCall::create([
                        'astrologer_id' => $communication->astrologer_id,
                        'user_id' => $communication->user_id,
                        'communication_id' => $id,
                    ]);
                }

                // $common = Communication::Where('id', $id)->Update([
                //     'accept_by_astrologer' => $accept_by_astrologer,
                // ]);

                // MissCall::create([
                //     'astrologer_id' =>$common ->astrologer_id,
                //     'user_id' => $common ->user_id,
                //     'communication_id' => $id,
                // ]);
                // $communication = Communication::where('id', $id)->first();
                $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();
                if ($astrologer) {
                    $pricePerMinute = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
                }
                // dd( $pricePerMinute);

                $token = [];
                $common1 = Communication::find($id);
                if ($common1) {
                    $user = User::where('id', $common1->user_id)->first();
                    $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $common1->astrologer_id)
                        ->select('users.*', 'astrologers.display_name')
                        ->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                $userListInfo = UserInfo::where('id', $common1->info_id)->first();

                $message = [
                    'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    'dob' => $userListInfo->dob,
                    'dob_place' => $userListInfo->dob_place,
                    'gender' => $userListInfo->gender,
                    'dob_time' => $userListInfo->dob_time,
                    'lon' => $userListInfo->lon,
                    'lat' => $userListInfo->lat,
                    'rashi' => $userListInfo->rashi,
                ];

                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => 'Accept',
                            'is_waitlist_empty' => (string) true,
                            'user_id' => (string) $communication->user_id,
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'image' => $user2->avatar,
                            'astrologerName' => $user2->display_name ?? $user2->name,
                            'chat_price' => (string) $pricePerMinute,
                            'astrologer_id' => (string) $user2->id,
                            'orderId' => $communication->order_id,
                            'is_freechat' => (string) $communication->is_freechat,
                            'duration_time' => $communication->duration_time,
                            'info' => json_encode($message),
                        ],
                    ],
                ];

                $customerFCMService = new CustomerFCMService();
                $customerFCMService->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                    'accept_by_astrologer' => $communication,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
             \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    // public function communicationResumeRequestNew(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $id = $request->input('communication_id');
    //             // $chat_duration = $request->input('chat_duration');
    //             $is_resume = filter_var($request->input('is_resume'), FILTER_VALIDATE_BOOLEAN);
    //             $communication2 = Communication::where('id', $id)->first();
    //             $astrologer = Astrologer::where('user_id', $communication2->astrologer_id)->first();
    //             $type = $communication2->type; // Ensure type is correctly set
    //             $customer = User::where('id', $communication2->user_id)->first();
    //             // Convert end_time to DateTime instance
    //             $end_time = new DateTime($communication2->end_time);
    //             if ($is_resume == 'true') {
    //                 if ($communication2->total_price == 0) {
    //                     // If communication is free, set duration time to 3 + 5 minutes
    //                     $updatedDurationTime = $communication2->duration_time + 5;
    //                     if ($astrologer && $type == 'chat') {
    //                         $pricePerMinute = ($astrologer->chat_discount_price != 0) ? $astrologer->chat_discount_price * 5 : $astrologer->chat_price * 5;
    //                     }
    //                     $communication = Communication::where('id', $id)->first();

    //                     $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
    //                         ->where('order_count', 0)
    //                         ->get();
    //                     $newWaitTime = '';
    //                     foreach ($communicationsWithOrderCountZero as $key => $comm) {

    //                         $co = Communication::where('astrologer_id', $communication->astrologer_id)
    //                             ->where('order_count', 1)
    //                             ->where('id', $comm->id)
    //                             ->orderBy('id', 'DESC') // ensure it's not the same communication
    //                             ->first();

    //                         if ($co) {
    //                             $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                             Communication::where('astrologer_id', $communication->astrologer_id)
    //                                 ->where('order_count', 0)
    //                                 ->where('id', $comm->id)
    //                                 ->update([
    //                                     'wait_time' => $newWaitTime,
    //                                 ]);
    //                         }
    //                         if ($key == 0) {
    //                             Communication::where('astrologer_id', $communication->astrologer_id)
    //                                 ->where('order_count', 0)
    //                                 ->where('id', $comm->id)
    //                                 ->update([
    //                                     'wait_time' => 0,
    //                                 ]);
    //                             $newWaitTime = $comm->id;
    //                         }

    //                         if ($key > 0) {
    //                             $co1 = Communication::where('id', $newWaitTime)->orderBy('id', 'DESC')->first();
    //                             if (isset($co1)) {
    //                                 $wait_t = $co1->wait_time + $co1->duration_time;
    //                             }

    //                             Communication::where('astrologer_id', $communication->astrologer_id)
    //                                 ->where('order_count', 0)
    //                                 ->where('id', $comm->id)
    //                                 ->update([
    //                                     'wait_time' => $wait_t,
    //                                 ]);

    //                             $newWaitTime = $comm->id;
    //                         }
    //                     }
    //                     // Add 5 minutes to end_time
    //                     $end_time->modify('+5 minutes');

    //                     Communication::where('id', $id)->update([
    //                         'end_time' => $end_time->format('Y-m-d H:i:s'),
    //                         'duration_time' => $updatedDurationTime,
    //                         'total_price' => $communication2->total_price + $pricePerMinute,
    //                     ]);
    //                 } else {
    //                     // If communication is not free, set duration time to 5 + 5 minutes
    //                     $updatedDurationTime = $communication2->duration_time + 5;
    //                     if ($astrologer && $type == 'chat') {
    //                         $pricePerMinute = ($astrologer->chat_discount_price != 0) ? $astrologer->chat_discount_price * 5 : $astrologer->chat_price * 5;
    //                     }
    //                     $communication = Communication::where('id', $id)->first();

    //                     $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
    //                         ->where('order_count', 0)
    //                         ->get();
    //                     $newWaitTime = '';
    //                     foreach ($communicationsWithOrderCountZero as $key => $comm) {

    //                         $co = Communication::where('astrologer_id', $communication->astrologer_id)
    //                             ->where('order_count', 1)
    //                             ->where('id', $comm->id)
    //                             ->orderBy('id', 'DESC') // ensure it's not the same communication
    //                             ->first();

    //                         if ($co) {
    //                             $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                             Communication::where('astrologer_id', $communication->astrologer_id)
    //                                 ->where('order_count', 0)
    //                                 ->where('id', $comm->id)
    //                                 ->update([
    //                                     'wait_time' => $newWaitTime,
    //                                 ]);
    //                         }
    //                         if ($key == 0) {
    //                             Communication::where('astrologer_id', $communication->astrologer_id)
    //                                 ->where('order_count', 0)
    //                                 ->where('id', $comm->id)
    //                                 ->update([
    //                                     'wait_time' => 0,
    //                                 ]);
    //                             $newWaitTime = $comm->id;
    //                         }

    //                         if ($key > 0) {
    //                             $co1 = Communication::where('id', $newWaitTime)->orderBy('id', 'DESC')->first();
    //                             if (isset($co1)) {
    //                                 $wait_t = $co1->wait_time + $co1->duration_time;
    //                             }

    //                             Communication::where('astrologer_id', $communication->astrologer_id)
    //                                 ->where('order_count', 0)
    //                                 ->where('id', $comm->id)
    //                                 ->update([
    //                                     'wait_time' => $wait_t,
    //                                 ]);

    //                             $newWaitTime = $comm->id;
    //                         }
    //                     }
    //                     // Add 5 minutes to end_time
    //                     $end_time->modify('+5 minutes');

    //                     Communication::where('id', $id)->update([
    //                         'update_start_time' => now(),
    //                         'end_time' => $end_time->format('Y-m-d H:i:s'),
    //                         'duration_time' => $updatedDurationTime,
    //                         'total_price' => $communication2->total_price + $pricePerMinute,
    //                     ]);

    //                 }
    //                 // Update wait_time for all communications with order_count == 0 for the same astrologer, excluding the current one
    //                 Communication::where('astrologer_id', $communication2->astrologer_id)
    //                     ->where('order_count', 0)
    //                     // ->where('type', 'chat')
    //                     ->where('id', '!=', $id)
    //                     ->update([
    //                         'wait_time' => DB::raw('wait_time + 5')
    //                     ]);
    //                 // dd($pricePerMinute);
    //                 $communication = Communication::where('id', $id)->first();

    //                 $astrologer = User::where('id', $communication->astrologer_id)->first();
    //                 $customer = User::where('id', $communication->user_id)->first();
    //                 // dd($astrologer->name);
    //                 $wallet = Wallet::where('user_id', $communication->user_id)->orderBy('id', 'DESC')->first();
    //                 // Calculate payment

    //                 $price = $pricePerMinute;
    //                 $newTotalValue = ($wallet->total_value ?? 0) - $price;
    //                 $randomNumber = Str::random(10);
    //                 // Create payment record
    //                 $payment = Wallet::create([
    //                     'user_id' => $customer->id,
    //                     'astrologer_id' => $astrologer->id,
    //                     'payment_type' => 'debit',
    //                     'value' => $price,
    //                     'is_success' => 1,
    //                     'total_value' => $newTotalValue,
    //                     'payment_id' => 'CHAT-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
    //                     'remark' => 'Chat with ' . $astrologer->name . 'for ' . $communication->duration_time . ' minutes',
    //                 ]);

    //                 $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)->whereNotNull('customer_d_id')->orderBy('id', 'DESC')->first();
    //                 $price2 = $pricePerMinute;

    //                 $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
    //                 //  dd($newTotalValue2);
    //                 $payment2 = Wallet::create([
    //                     'customer_d_id' => $customer->id,
    //                     'astrologer_id' => $communication2->astrologer_id,
    //                     'payment_type' => 'credit',
    //                     'value' => $price2,
    //                     'is_success' => 1,
    //                     'total_value' => $newTotalValue2,
    //                     'payment_id' => $payment->payment_id,
    //                     'remark' => 'Chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
    //                 ]);
    //             } else {
    //                 $communication = Communication::where('id', $id)->first();
    //                 $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
    //                     ->where('order_count', 0)
    //                     ->get();
    //                 $newWaitTime = '';
    //                 foreach ($communicationsWithOrderCountZero as $key => $comm) {

    //                     $co = Communication::where('astrologer_id', $communication->astrologer_id)
    //                         ->where('order_count', 1)
    //                         ->where('id', $comm->id)
    //                         ->orderBy('id', 'DESC') // ensure it's not the same communication
    //                         ->first();

    //                     if ($co) {
    //                         $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                         Communication::where('astrologer_id', $communication->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => $newWaitTime,
    //                             ]);
    //                     }
    //                     if ($key == 0) {
    //                         Communication::where('astrologer_id', $communication->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => 0,
    //                             ]);
    //                         $newWaitTime = $comm->id;
    //                     }

    //                     if ($key > 0) {
    //                         $co1 = Communication::where('id', $newWaitTime)->orderBy('id', 'DESC')->first();
    //                         $wait_t = $co1->wait_time + $co1->duration_time;

    //                         Communication::where('astrologer_id', $communication->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => $wait_t,
    //                             ]);

    //                         $newWaitTime = $comm->id;
    //                     }
    //                 }
    //                 // Add 5 minutes to end_time
    //                 //  $end_time->modify('+5 minutes');

    //                 Communication::where('id', $id)->update([
    //                     'order_count' => 1
    //                 ]);

    //             }

    //             $common1 = Communication::find($id);
    //             $token = [];
    //             if ($common1) {
    //                 $user = User::where('id', $common1->astrologer_id)->first();
    //                 if ($user) {
    //                     $token[] = $user->device_token;
    //                 }
    //             }
    //             $messageData = [
    //                 'message' => [
    //                     'token' => $user->device_token,
    //                     'notification' => [
    //                         'title' => 'Jyotish',
    //                         'body' => 'You have a new message'
    //                     ],

    //                     'data' => [
    //                         'type' => "Resume",
    //                         'communicationId' => $id,
    //                         'info_id' => (string) $communication->info_id,
    //                         'astrologerId' => (string) $common1->astrologer_id,
    //                         'customerId' => (string) $common1->user_id,
    //                         'duration' => $common1->duration_time,
    //                         'is_resume' => (string) $is_resume ?? false,
    //                         'customerName' => $customer->name,
    //                         'customerImage' => $customer->avatar
    //                     ]
    //                 ]
    //             ];

    //             $astrologerFCMService = new AstrologerFCMService();
    //             $astrologerFCMService->sendMessage($messageData);
    //             return response()->json([
    //                 'status' => true,
    //                 'communication' => $communication,
    //             ]);

    //         } catch (\Exception $e) {
    //             // \Log::error('Exception: ' . $e->getMessage());
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     } else {
    //         return response()->json(['status' => false, 'message' => 'Invalid request method']);
    //     }
    // }
    public function endByAstrologer(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('communication_id');
                $communication = Communication::where('id', $id)->first();
                $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();
                $type = $communication->type; // Ensure type is correctly set
                $customer = User::where('id', $communication->user_id)->first();

                $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                    ->where('order_count', 0)
                    ->get();
                $newWaitTime = '';
                foreach ($communicationsWithOrderCountZero as $key => $comm) {
                    $co = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->where('order_count', 1)
                        ->where('id', $comm->id)
                        ->orderBy('id', 'DESC') // ensure it's not the same communication
                        ->first();

                    if ($co) {
                        $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                        Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update([
                                'wait_time' => $newWaitTime,
                            ]);
                    }
                    if ($key == 0) {
                        Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update([
                                'wait_time' => 0,
                            ]);
                        $newWaitTime = $comm->id;
                    }

                    if ($key > 0) {
                        $co1 = Communication::where('id', $newWaitTime)
                            ->orderBy('id', 'DESC')
                            ->first();
                        $wait_t = $co1->wait_time + $co1->duration_time;

                        Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update([
                                'wait_time' => $wait_t,
                            ]);

                        $newWaitTime = $comm->id;
                    }
                }

                Communication::where('id', $id)->update([
                    'order_count' => 1,
                ]);

                $token = [];
                if ($communication) {
                    $user = User::where('id', $communication->user_id)->first();
                }
                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],

                        'data' => [
                            'type' => "end-resume",
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'astrologerId' => (string) $communication->astrologer_id,
                            'customerId' => (string) $communication->user_id,
                            'duration' => $communication->duration_time,
                            'customerName' => $customer->name,
                            'customerImage' => $customer->avatar,
                        ],
                    ],
                ];

                $customerFCMService2 = new CustomerFCMService();
                $customerFCMService2->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
             \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getLine()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }
    public function endByChat(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('communication_id');
                $communication = Communication::where('id', $id)->first();
                $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $communication->astrologer_id)
                    ->select('users.*', 'astrologers.display_name')
                    ->first();
                $type = $communication->type; // Ensure type is correctly set
                $customer = User::where('id', $communication->user_id)->first();
                $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                    ->where('order_count', 0)
                    ->get();
                $newWaitTime = '';
                foreach ($communicationsWithOrderCountZero as $key => $comm) {
                    $co = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->where('order_count', 1)
                        ->where('id', $comm->id)
                        ->orderBy('id', 'DESC') // ensure it's not the same communication
                        ->first();

                    if ($co) {
                        $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                        Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update([
                                'wait_time' => $newWaitTime,
                            ]);
                    }
                    if ($key == 0) {
                        Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update([
                                'wait_time' => 0,
                            ]);
                        $newWaitTime = $comm->id;
                    }

                    if ($key > 0) {
                        $co1 = Communication::where('id', $newWaitTime)
                            ->orderBy('id', 'DESC')
                            ->first();
                        $wait_t = $co1->wait_time + $co1->duration_time;

                        Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update([
                                'wait_time' => $wait_t,
                            ]);

                        $newWaitTime = $comm->id;
                    }
                }
                Communication::where('id', $id)->update([
                    'order_count' => 1,
                ]);
                $userListInfo = UserInfo::where('id', $communication->info_id)->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "chat-end",
                                'user_type' => "customer",
                                'communicationId' => $id,
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $customer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                        ],
                    ];
                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        'message' => [
                            'token' => $astrologer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "chat-end",
                                'communicationId' => $id,
                                'user_type' => "astrologer",
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $astrologer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                        ],
                    ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getLine()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }
    public function acceptByAstrologerCall(Request $request)
    {
        try {
            $rules = [
                'accept_by_astrologer' => 'required',
                'communication_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            // Extracting inputs from the request
            $id = $request->input('communication_id');
            $accept_by_astrologer = $request->input('accept_by_astrologer');

            $communication = Communication::where('id', $id)->first();

            if (!$communication) {
                return response()->json(['status' => false, 'message' => 'Communication not found']);
            }
            if ($communication->end_time != null || $communication->order_count == 1) {
                return response()->json(['status' => false, 'message' => 'You have completed your chat']);
            }

            $updatedCommunication = Communication::where('id', $id)->update([
                'accept_by_astrologer' => $accept_by_astrologer,
                // 'call_count' => DB::raw('call_count + 1'),
                'call_count' => 1,
            ]);

            $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();

            if ($astrologer) {
                $pricePerMinute = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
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
                    'astrologer_id' => $astrologer->id,
                    'communication_id' => $id,
                    'user_id' => $customer->id, // Corrected to use customer's ID
                    'connect_token' => $data->token,
                    'channel_name' => $data->channelName,
                    'type' => 'call',
                    'created_at' => now(), // Use Laravel's helper function for current timestamp
                ]);
                // Fetch the inserted record
                $live = DB::table('connect_lists')
                    ->where('id', $insert_id)
                    ->first();

                // $common2 = Communication::find($id);
                $common1 = DB::table('connect_lists')
                    ->where('communication_id', $id)
                    ->first();
                $token = [];
                if ($common1) {
                    $user = User::where('id', $common1->user_id)->first();
                    $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $common1->astrologer_id)
                        ->select('users.*', 'astrologers.display_name')
                        ->first();
                    // $user2 = User::where('id', $common1->astrologer_id)->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                // dd($user->device_token);
                $userListInfo = UserInfo::where('id', $communication->info_id)->first();

                $message = [
                    'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    'dob' => $userListInfo->dob,
                    'dob_place' => $userListInfo->dob_place,
                    'gender' => $userListInfo->gender,
                    'dob_time' => $userListInfo->dob_time,
                    'lon' => $userListInfo->lon,
                    'lat' => $userListInfo->lat,
                    'rashi' => $userListInfo->rashi,
                ];
                // dd( $user->device_token);
                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => "Call",
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'astrologerId' => (string) $communication->astrologer_id,
                            'customerId' => (string) $communication->user_id,
                            'image' => $astrologer->avatar,
                            'orderId' => $communication->order_id,
                            'name' => $user2->display_name ?? $user2->name,
                            'duration' => $communication->duration_time,
                            'token' => $live->connect_token,
                            'channel' => $live->channel_name,
                            'call_price' => (string) $pricePerMinute,
                            'info' => json_encode($message),
                        ],
                    ],
                ];

                $customerFCMService2 = new CustomerFCMService();
                $customerFCMService2->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                    'accept_by_astrologer' => $updatedCommunication,
                    'data' => $live, // Changed to reflect the updated communication record
                ]);
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
         \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function acceptByAstrologerCallnew(Request $request)
    {
        try {
            $rules = [
                'accept_by_astrologer' => 'required',
                'communication_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            // Extracting inputs from the request
            $id = $request->input('communication_id');
            $accept_by_astrologer = $request->input('accept_by_astrologer');

            $updatedCommunication = Communication::where('id', $id)->update([
                'accept_by_astrologer' => $accept_by_astrologer,
            ]);

            $communication = Communication::where('id', $id)->first();
            MissCall::create([
                'astrologer_id' => $communication->astrologer_id,
                'user_id' => $communication->user_id,
                'communication_id' => $communication->id,
            ]);
            $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();

            if ($astrologer) {
                $pricePerMinute = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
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
                    'astrologer_id' => $astrologer->id,
                    'communication_id' => $id,
                    'user_id' => $customer->id, // Corrected to use customer's ID
                    'connect_token' => $data->token,
                    'channel_name' => $data->channelName,
                    'type' => 'call',
                    'created_at' => now(), // Use Laravel's helper function for current timestamp
                ]);
                // Fetch the inserted record
                $live = DB::table('connect_lists')
                    ->where('id', $insert_id)
                    ->first();

                // $common2 = Communication::find($id);
                $common1 = DB::table('connect_lists')
                    ->where('communication_id', $id)
                    ->first();
                $token = [];
                if ($common1) {
                    $user = User::where('id', $common1->user_id)->first();
                    $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $common1->astrologer_id)
                        ->select('users.*', 'astrologers.display_name')
                        ->first();
                    // $user2 = User::where('id', $common1->astrologer_id)->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                // dd($user->device_token);
                $userListInfo = UserInfo::where('id', $communication->info_id)->first();

                $message = [
                    'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    'dob' => $userListInfo->dob,
                    'dob_place' => $userListInfo->dob_place,
                    'gender' => $userListInfo->gender,
                    'dob_time' => $userListInfo->dob_time,
                    'lon' => $userListInfo->lon,
                    'lat' => $userListInfo->lat,
                    'rashi' => $userListInfo->rashi,
                ];
                // dd( $user->device_token);
                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => "Call",
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'astrologerId' => (string) $communication->astrologer_id,
                            'customerId' => (string) $communication->user_id,
                            'image' => $astrologer->avatar,
                            'orderId' => $communication->order_id,
                            'name' => $user2->display_name ?? $user2->name,
                            'duration' => $communication->duration_time,
                            'token' => $live->connect_token,
                            'channel' => $live->channel_name,
                            'call_price' => (string) $pricePerMinute,
                            'info' => json_encode($message),
                        ],
                    ],
                ];

                $customerFCMService2 = new CustomerFCMService();
                $customerFCMService2->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                    'accept_by_astrologer' => $updatedCommunication,
                    'data' => $live, // Changed to reflect the updated communication record
                ]);
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
         \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }


    public function acceptByCustomerAstrologer(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('communication_id');
                $communication1 = Communication::where('id', $id)->first();

                if (!$communication1) {
                    return response()->json(['status' => false, 'message' => 'Communication not found']);
                }
                if ($communication1->end_time != null || $communication1->order_count == 1) {
                    return response()->json(['status' => false, 'message' => 'You have completed your chat']);
                }
                $user = User::where('id', $request->astrologer_id)->first();
                if ($user) {
                    $token[] = $user->device_token;
                }

                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => 'Accept',
                        ],
                    ],
                ];
                // dd($messageData);
                Communication::where('id', $id)->update([
                    'order_count' => 2,
                    'accept_by_customer' => 1,
                    'start_time' => now(),
                ]);

                $astrologerFCMService = new AstrologerFCMService();
                $astrologerFCMService->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                 \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function dismiss(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'communication_id' => 'required',
                    'user_type' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                $communication = Communication::where('id', $id)->first();
                $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $communication->astrologer_id)
                    ->select('users.*', 'astrologers.display_name')
                    ->first();
                $customer = User::where('id', $communication->user_id)->first();
                $userListInfo = UserInfo::where('id', $communication->info_id)->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "dismiss",
                                'user_type' => "customer",
                                'communicationId' => $id,
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $customer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                        ],
                    ];
                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        'message' => [
                            'token' => $astrologer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "dismiss",
                                'communicationId' => $id,
                                'user_type' => "astrologer",
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $astrologer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                        ],
                    ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                 \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }
    public function callCount(Request $request)
    {
        // Validate request
        $rules = [
            'communication_id' => 'required|exists:communications,id',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $id = $request->input('communication_id');

        $updatedCommunication = Communication::where('id', $id)->update([
            'accept_by_astrologer' => 0,
        ]);

        $communication2 = Communication::where('id', $id)
            ->where('call_count', 1)
            ->first();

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
                    ->where('id', $comm->id)
                    ->orderBy('id', 'DESC') // ensure it's not the same communication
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

        // $communication = Communication::where('id', $id)
        //     ->where('call_count', 1)
        //     ->delete();

        // DB::table('connect_lists')
        //     ->where('communication_id', $id)
        //     ->delete();

        return response()->json(['status' => true]);
    }

    // public function rejectCall(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $rules = [
    //                 'communication_id' => 'required|exists:communications,id',
    //             ];

    //             $validation = Validator::make($request->all(), $rules);

    //             if ($validation->fails()) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'errors' => $validation->errors(),
    //                 ]);
    //             }

    //             $id = $request->input('communication_id');

    //             // Update communication to reject call
    //             $updatedCommunication = Communication::where('id', $id)->update([
    //                 'accept_by_astrologer' => 0,
    //             ]);

    //             $communication2 = Communication::where('id', $id)->first();

    //             if ($communication2) {
    //                 $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication2->astrologer_id)
    //                     ->where('order_count', 0)
    //                     ->get();

    //                 $newWaitTime = '';
    //                 foreach ($communicationsWithOrderCountZero as $key => $comm) {
    //                     $commWallet = Wallet::where('user_id', $comm->user_id)
    //                         ->where('is_success', 1)
    //                         ->orderBy('id', 'DESC')
    //                         ->first();

    //                     $co = Communication::where('astrologer_id', $communication2->astrologer_id)
    //                         ->where('order_count', 1)
    //                         ->where('id', $comm->id) // ensure it's not the same communication
    //                         ->orderBy('id', 'DESC')
    //                         ->first();

    //                     if ($co) {
    //                         $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                         Communication::where('astrologer_id', $communication2->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => $newWaitTime,
    //                             ]);
    //                     }

    //                     if ($key == 1) {
    //                         Communication::where('astrologer_id', $communication2->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => 0,
    //                             ]);
    //                         $newWaitTime = $comm->id;
    //                     }

    //                     if ($key > 1) {
    //                         $co1 = Communication::where('id', $newWaitTime)
    //                             ->orderBy('id', 'DESC')
    //                             ->first();

    //                         if (isset($co1)) {
    //                             $wait_t = $co1->wait_time + $co1->duration_time;
    //                         }

    //                         Communication::where('astrologer_id', $communication2->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => $wait_t,
    //                             ]);

    //                         $newWaitTime = $comm->id;
    //                     }
    //                 }
    //             }

    //             // Delete the communication record
    //             // $astro_id = $communication2->astrologer_id ?? "";
    //             $communication = Communication::where('id', $id)->delete();
    //             DB::table('connect_lists')
    //                 ->where('communication_id', $id)
    //                 ->delete();

    //             $userListInfo = UserInfo::where('id', $communication2->info_id)->first();
    //             // if ($request->user_type == "astrologer") {
    //             $communicationWait = Communication::where('astrologer_id', $communication2->astrologer_id)
    //                 ->orderBy('id', 'asc')
    //                 ->whereNull('end_time')
    //                 ->first();
    //             if ($communicationWait) {
    //                 $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
    //                 $customer = User::where('id', $communicationWait->user_id)->first();
    //                 $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
    //                 if ($astrologer && !empty($astrologer->device_token)) {
    //                     $ch = curl_init();
    //                     // Set cURL options
    //                     curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //                     curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                     curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                     // Execute cURL session
    //                     $output = curl_exec($ch);
    //                     // Close cURL session
    //                     curl_close($ch);
    //                     // Decode the JSON response
    //                     $data = json_decode($output);

    //                     $messageData = [
    //                         'message' => [
    //                             'token' => $astrologer->device_token,
    //                             'notification' => [
    //                                 'title' => 'Jyotish',
    //                                 'body' => 'You have a new message',
    //                             ],
    //                             'data' => [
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
    //                             'android' => [
    //                                 'priority' => 'high',
    //                             ],
    //                             'apns' => [
    //                                 'payload' => [
    //                                     'aps' => [
    //                                         'alert' => [
    //                                             'type' => 'accept' . '-' . $communicationWait->type,
    //                                             'communicationId' => (string) $communicationWait->id,
    //                                             'info_id' => (string) $communicationWait->info_id,
    //                                             'astrologerId' => (string) $communicationWait->astrologer_id,
    //                                             'customerId' => (string) $communicationWait->user_id,
    //                                             'duration' => $communicationWait->duration_time,
    //                                             'lon' => $UserInfo->lon ?? "",
    //                                             'lat' => $UserInfo->lat ?? "",
    //                                             'rashi' => $UserInfo->rashi ?? "",
    //                                             'OrderId' => (string) $communicationWait->order_id,
    //                                             'DOB' => $UserInfo->dob,
    //                                             'POB' => $UserInfo->dob_place,
    //                                             'TOB' => $UserInfo->dob_time,
    //                                             'gender' => $UserInfo->gender,
    //                                             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                                             'is_freechat' => (string) $communicationWait->is_freechat,
    //                                             'customerImage' => $customer->avatar,
    //                                         ],
    //                                         'content-available' => 1,
    //                                     ],
    //                                 ],
    //                             ],
    //                         ],
    //                     ];

    //                     $astrologerFCMService = new AstrologerFCMService();
    //                     $astrologerFCMService->sendMessage($messageData);
    //                 }
    //                 if ($customer && !empty($customer->device_token)) {
    //                     $ch = curl_init();
    //                     // Set cURL options
    //                     curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //                     curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                     curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                     // Execute cURL session
    //                     $output = curl_exec($ch);
    //                     // Close cURL session
    //                     curl_close($ch);
    //                     // Decode the JSON response
    //                     $data = json_decode($output);

    //                     $messageData = [
    //                         'message' => [
    //                             'token' => $customer->device_token,
    //                             'notification' => [
    //                                 'title' => 'Jyotish',
    //                                 'body' => 'You have a new message',
    //                             ],
    //                             'data' => [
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
    //                             'android' => [
    //                                 'priority' => 'high',
    //                             ],
    //                             'apns' => [
    //                                 'payload' => [
    //                                     'aps' => [
    //                                         'alert' => [
    //                                             'type' => 'accept' . '-' . $communicationWait->type,
    //                                             'communicationId' => (string) $communicationWait->id,
    //                                             'info_id' => (string) $communicationWait->info_id,
    //                                             'astrologerId' => (string) $communicationWait->astrologer_id,
    //                                             'customerId' => (string) $communicationWait->user_id,
    //                                             'duration' => $communicationWait->duration_time,
    //                                             'lon' => $UserInfo->lon ?? "",
    //                                             'lat' => $UserInfo->lat ?? "",
    //                                             'rashi' => $UserInfo->rashi ?? "",
    //                                             'OrderId' => (string) $communicationWait->order_id,
    //                                             'DOB' => $UserInfo->dob,
    //                                             'POB' => $UserInfo->dob_place,
    //                                             'TOB' => $UserInfo->dob_time,
    //                                             'gender' => $UserInfo->gender,
    //                                             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                                             'is_freechat' => (string) $communicationWait->is_freechat,
    //                                             'customerImage' => $customer->avatar,
    //                                         ],
    //                                         'content-available' => 1,
    //                                     ],
    //                                 ],
    //                             ],
    //                         ],
    //                     ];

    //                     $customerFCMService2 = new CustomerFCMService();
    //                     $customerFCMService2->sendMessage($messageData);
    //                 }
    //             }

    //             // } elseif ($request->user_type == "customer") {

    //             //     $communicationWait = Communication::where('astrologer_id', $communication2->astrologer_id)->orderBy('id', 'asc')
    //             //         ->whereNull('end_time')
    //             //         ->first();
    //             //     // dd(   $communicationWait);
    //             //     if ($communicationWait) {
    //             //         $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
    //             //         $customer = User::where('id', $communicationWait->user_id)->first();
    //             //         $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
    //             //         if ($astrologer && !empty($astrologer->device_token)) {

    //             //             $ch = curl_init();
    //             //             // Set cURL options
    //             //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //             //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //             //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //             //             // Execute cURL session
    //             //             $output = curl_exec($ch);
    //             //             // Close cURL session
    //             //             curl_close($ch);
    //             //             // Decode the JSON response
    //             //             $data = json_decode($output);

    //             //             $messageData = [
    //             //                 'message' => [
    //             //                     'token' => $astrologer->device_token,
    //             //                     'notification' => [
    //             //                        'title' => 'Jyotish',
    //             //                         'body' => 'You have a new message'
    //             //                     ],
    //             //                     'data' => [
    //             //                         'type' => 'accept' . '-' . $communicationWait->type,
    //             //                         'communicationId' => (string) $communicationWait->id,
    //             //                         'info_id' => (string) $communicationWait->info_id,
    //             //                         'astrologerId' => (string) $communicationWait->astrologer_id,
    //             //                         'customerId' => (string) $communicationWait->user_id,
    //             //                         'duration' => $communicationWait->duration_time,
    //             //                         'lon' => $UserInfo->lon ?? "",
    //             //                         'lat' => $UserInfo->lat ?? "",
    //             //                         'rashi' => $UserInfo->rashi ?? "",
    //             //                         'OrderId' => (string) $communicationWait->order_id,
    //             //                         'DOB' => $UserInfo->dob,
    //             //                         'POB' => $UserInfo->dob_place,
    //             //                         'TOB' => $UserInfo->dob_time,
    //             //                         'gender' => $UserInfo->gender,
    //             //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //             //                         'is_freechat' => (string) $communicationWait->is_freechat,
    //             //                         'customerImage' => $customer->avatar
    //             //                     ],
    //             //                     'android' => [
    //             //                         'priority' => 'high',
    //             //                     ],
    //             //                     'apns' => [
    //             //                         'payload' => [
    //             //                             'aps' => [
    //             //                                 'alert' => [
    //             //                                     'type' => 'accept' . '-' . $communicationWait->type,
    //             //                                     'communicationId' => (string) $communicationWait->id,
    //             //                                     'info_id' => (string) $communicationWait->info_id,
    //             //                                     'astrologerId' => (string) $communicationWait->astrologer_id,
    //             //                                     'customerId' => (string) $communicationWait->user_id,
    //             //                                     'duration' => $communicationWait->duration_time,
    //             //                                     'lon' => $UserInfo->lon ?? "",
    //             //                                     'lat' => $UserInfo->lat ?? "",
    //             //                                     'rashi' => $UserInfo->rashi ?? "",
    //             //                                     'OrderId' => (string) $communicationWait->order_id,
    //             //                                     'DOB' => $UserInfo->dob,
    //             //                                     'POB' => $UserInfo->dob_place,
    //             //                                     'TOB' => $UserInfo->dob_time,
    //             //                                     'gender' => $UserInfo->gender,
    //             //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //             //                                     'is_freechat' => (string) $communicationWait->is_freechat,
    //             //                                     'customerImage' => $customer->avatar
    //             //                                             ],
    //             //                                 'content-available' => 1,
    //             //                             ],
    //             //                         ],
    //             //                     ],
    //             //                 ],
    //             //             ];

    //             //             $astrologerFCMService = new AstrologerFCMService();
    //             //             $astrologerFCMService->sendMessage($messageData);
    //             //         }

    //             //         if ($customer && !empty($customer->device_token)) {

    //             //             $ch = curl_init();
    //             //             // Set cURL options
    //             //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //             //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //             //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //             //             // Execute cURL session
    //             //             $output = curl_exec($ch);
    //             //             // Close cURL session
    //             //             curl_close($ch);
    //             //             // Decode the JSON response
    //             //             $data = json_decode($output);

    //             //             $messageData = [
    //             //                 'message' => [
    //             //                     'token' => $customer->device_token,
    //             //                     'notification' => [
    //             //                        'title' => 'Jyotish',
    //             //                         'body' => 'You have a new message'
    //             //                     ],
    //             //                     'data' => [
    //             //                         'type' => 'accept' . '-' . $communicationWait->type,
    //             //                         'communicationId' => (string) $communicationWait->id,
    //             //                         'info_id' => (string) $communicationWait->info_id,
    //             //                         'astrologerId' => (string) $communicationWait->astrologer_id,
    //             //                         'customerId' => (string) $communicationWait->user_id,
    //             //                         'duration' => $communicationWait->duration_time,
    //             //                         'lon' => $UserInfo->lon ?? "",
    //             //                         'lat' => $UserInfo->lat ?? "",
    //             //                         'rashi' => $UserInfo->rashi ?? "",
    //             //                         'OrderId' => (string) $communicationWait->order_id,
    //             //                         'DOB' => $UserInfo->dob,
    //             //                         'POB' => $UserInfo->dob_place,
    //             //                         'TOB' => $UserInfo->dob_time,
    //             //                         'gender' => $UserInfo->gender,
    //             //                         'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //             //                         'is_freechat' => (string) $communicationWait->is_freechat,
    //             //                         'customerImage' => $customer->avatar
    //             //                     ],
    //             //                     'android' => [
    //             //                         'priority' => 'high',
    //             //                     ],
    //             //                     'apns' => [
    //             //                         'payload' => [
    //             //                             'aps' => [
    //             //                                 'alert' => [
    //             //                                     'type' => 'accept' . '-' . $communicationWait->type,
    //             //                                     'communicationId' => (string) $communicationWait->id,
    //             //                                     'info_id' => (string) $communicationWait->info_id,
    //             //                                     'astrologerId' => (string) $communicationWait->astrologer_id,
    //             //                                     'customerId' => (string) $communicationWait->user_id,
    //             //                                     'duration' => $communicationWait->duration_time,
    //             //                                     'lon' => $UserInfo->lon ?? "",
    //             //                                     'lat' => $UserInfo->lat ?? "",
    //             //                                     'rashi' => $UserInfo->rashi ?? "",
    //             //                                     'OrderId' => (string) $communicationWait->order_id,
    //             //                                     'DOB' => $UserInfo->dob,
    //             //                                     'POB' => $UserInfo->dob_place,
    //             //                                     'TOB' => $UserInfo->dob_time,
    //             //                                     'gender' => $UserInfo->gender,
    //             //                                     'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //             //                                     'is_freechat' => (string) $communicationWait->is_freechat,
    //             //                                     'customerImage' => $customer->avatar
    //             //                                             ],
    //             //                                 'content-available' => 1,
    //             //                             ],
    //             //                         ],
    //             //                     ],
    //             //                 ],
    //             //             ];

    //             //             $customerFCMService2 = new CustomerFCMService();
    //             //             $customerFCMService2->sendMessage($messageData);
    //             //         }
    //             //     }
    //             // }

    //             return response()->json([
    //                 'status' => true,
    //                 // 'communication' => $communication,
    //             ]);
    //         } catch (\Exception $e) {
    //             //  \Log::error('Exception: ' . $e->getMessage());
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getLine()]);
    //         }
    //     } else {
    //         return response()->json(['status' => false, 'message' => 'Invalid request method']);
    //     }
    // }
    // public function rejectCall(Request $request)
    // {
    //     $rules = [
    //         'communication_id' => 'required|exists:communications,id',
    //     ];

    //     $validation = Validator::make($request->all(), $rules);

    //     if ($validation->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'errors' => $validation->errors()
    //         ]);
    //     }

    //     $id = $request->input('communication_id');

    //     // Update communication to reject call
    //     $updatedCommunication = Communication::where('id', $id)->update([
    //         'accept_by_astrologer' => 0,
    //     ]);

    //     $communication2 = Communication::where('id', $id)->first();

    //     if ($communication2) {
    //         $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication2->astrologer_id)
    //             ->where('order_count', 0)
    //             ->get();

    //         $newWaitTime = '';
    //         foreach ($communicationsWithOrderCountZero as $key => $comm) {
    //             $commWallet = Wallet::where('user_id', $comm->user_id)
    //                 ->where('is_success', 1)
    //                 ->orderBy('id', 'DESC')
    //                 ->first();

    //             $co = Communication::where('astrologer_id', $communication2->astrologer_id)
    //                 ->where('order_count', 1)
    //                 ->where('id', $comm->id) // ensure it's not the same communication
    //                 ->orderBy('id', 'DESC')
    //                 ->first();

    //             if ($co) {
    //                 $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                 Communication::where('astrologer_id', $communication2->astrologer_id)
    //                     ->where('order_count', 0)
    //                     ->where('id', $comm->id)
    //                     ->update([
    //                         'wait_time' => $newWaitTime,
    //                     ]);
    //             }

    //             if ($key == 1) {
    //                 Communication::where('astrologer_id', $communication2->astrologer_id)
    //                     ->where('order_count', 0)
    //                     ->where('id', $comm->id)
    //                     ->update([
    //                         'wait_time' => 0,
    //                     ]);
    //                 $newWaitTime = $comm->id;
    //             }

    //             if ($key > 1) {
    //                 $co1 = Communication::where('id', $newWaitTime)->orderBy('id', 'DESC')->first();

    //                 if (isset($co1)) {
    //                     $wait_t = $co1->wait_time + $co1->duration_time;
    //                 }

    //                 Communication::where('astrologer_id', $communication2->astrologer_id)
    //                     ->where('order_count', 0)
    //                     ->where('id', $comm->id)
    //                     ->update([
    //                         'wait_time' => $wait_t,
    //                     ]);

    //                 $newWaitTime = $comm->id;
    //             }
    //         }
    //     }

    //     // Delete the communication record
    //     $communication = Communication::where('id', $id)->delete();
    //     DB::table('connect_lists')->where('communication_id', $id)->delete();

    //     if ($communication) {
    //         return response()->json([
    //             'status' => true,
    //         ]);
    //     } else {
    //         return response()->json(['status' => false]);
    //     }
    // }

    public function cancelChatRequest(Request $request)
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
        $communication = Communication::where('order_count', 0)->where('id', $id)->delete();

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

    public function acceptByAstrologerVideoCall(Request $request)
    {
        try {
            $rules = [
                'accept_by_astrologer' => 'required',
                'communication_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            // Extracting inputs from the request
            $id = $request->input('communication_id');
            $accept_by_astrologer = $request->input('accept_by_astrologer');

            // Update the communication record
            $updatedCommunication = Communication::where('id', $id)->update([
                'accept_by_astrologer' => $accept_by_astrologer,
                // 'call_count' => DB::raw('call_count + 1'),
                'call_count' => 1,
            ]);
            $communication = Communication::where('id', $id)->first();
            $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();
            if ($astrologer) {
                $pricePerMinute = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            }
            // Check if the update was successful
            if ($updatedCommunication) {
                // Fetch the communication details
                $communication = Communication::find($id);
                $customer = User::find($communication->user_id); // Fetching customer details
                $astrologer = User::find($communication->astrologer_id);
                // Initialize cURL session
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
                    'astrologer_id' => $astrologer->id,
                    'communication_id' => $id,
                    'user_id' => $customer->id, // Corrected to use customer's ID
                    'connect_token' => $data->token,
                    'channel_name' => $data->channelName,
                    'type' => 'video',
                    'created_at' => now(), // Use Laravel's helper function for current timestamp
                ]);
                // Fetch the inserted record
                $live = DB::table('connect_lists')
                    ->where('id', $insert_id)
                    ->first();
                // dd($live);
                // // Check if cURL execution was successful
                // if ($output === FALSE) {
                //     die('Curl failed: ' . curl_error($ch));
                // }

                $common2 = Communication::find($id);
                $common1 = DB::table('connect_lists')
                    ->where('communication_id', $id)
                    ->first();
                $token = [];
                if ($common1) {
                    $user = User::where('id', $common1->user_id)->first();
                    $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $common1->astrologer_id)
                        ->select('users.*', 'astrologers.display_name')
                        ->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                $userListInfo = UserInfo::where('id', $common2->info_id)->first();

                $message = [
                    'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    'dob' => $userListInfo->dob,
                    'dob_place' => $userListInfo->dob_place,
                    'gender' => $userListInfo->gender,
                    'dob_time' => $userListInfo->dob_time,
                    'lon' => $userListInfo->lon,
                    'lat' => $userListInfo->lat,
                    'rashi' => $userListInfo->rashi,
                ];
                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => "Video",
                            'communicationId' => $id,
                            'astrologerId' => (string) $communication->astrologer_id,
                            'customerId' => (string) $communication->user_id,
                            'image' => $user2->avatar,
                            'info_id' => (string) $communication->info_id,
                            'name' => $user2->display_name ?? $user2->name,
                            'duration' => $communication->duration_time,
                            'token' => $live->connect_token,
                            'channel' => $live->channel_name,
                            'orderId' => $communication->order_id,
                            'call_price' => (string) $pricePerMinute,
                            'info' => json_encode($message),
                        ],
                    ],
                ];
                // dd( $messageData);
                $customerFCMService = new CustomerFCMService();
                $customerFCMService->sendMessage($messageData);

                return response()->json([
                    'status' => true,
                    'accept_by_astrologer' => $updatedCommunication,
                    'data' => $live, // Changed to reflect the updated communication record
                ]);
            } else {
                return response()->json(['status' => false, 'message' => 'Communication record not found']);
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function acceptByCustomerVideoCall(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'accept_by_customer' => 'required',
                    'communication_id' => 'required',
                    'video_duration' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                $video_duration = $request->input('video_duration');
                $accept_by_customer = $request->input('accept_by_customer');
                $communication2 = Communication::where('id', $id)
                    ->where('total_price', '!=', 0)
                    ->first();
                if ($communication2->end_time) {
                    return response()->json(['status' => false, 'message' => 'Already call complete']);
                }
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
                            ->where('id', $comm->id)
                            ->orderBy('id', 'DESC') // ensure it's not the same communication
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
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            Communication::where('astrologer_id', $communication2->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => $wait_t,
                                ]);

                            $newWaitTime = $comm->id;
                        }
                    }

                    if ($video_duration < 5 && $video_duration >= 0) {
                        $video_duration = 5; // Set duration to 1 minute
                    }
                    // dd($video_duration);
                    $commDurationTime = $video_duration * $communication2->total_price;
                    // dd($commDurationTime);
                    Communication::where('id', $id)->update([
                        'accept_by_customer' => $accept_by_customer,
                        'start_time' => now()->subMinutes($request->input('video_duration')),
                        'end_time' => now(),
                        'duration_time' => $video_duration,
                        'total_price' => $commDurationTime,
                        'call_count' => 0,
                    ]);

                    Communication::where('id', $id)->update([
                        'order_count' => 1,
                    ]);

                    Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');
                    $communication = Communication::where('id', $id)->first();

                    $astrologer = User::where('id', $communication->astrologer_id)->first();
                    $user = User::where('id', $communication->user_id)->first();
                    $wallet = Wallet::where('user_id', $communication->user_id)
                        ->orderBy('id', 'DESC')
                        ->first();
                    // Calculate payment
                    $price = $communication->total_price;
                    $newTotalValue = ($wallet->total_value ?? 0) - $price;
                    $randomNumber = Str::random(10);
                    // Create payment record
                    $payment = Wallet::create([
                        'user_id' => $user->id,
                        'astrologer_id' => $astrologer->id,
                        'payment_type' => 'debit',
                        'value' => $price,
                        'is_success' => 1,
                        'total_value' => $newTotalValue,
                        'payment_id' => 'Video-NEW' . $randomNumber . '-' . ($wallet->id ?? $user->id) . '',
                        'remark' => 'Video with ' . $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
                    ]);

                    $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                        ->whereNotNull('customer_d_id')
                        ->orderBy('id', 'DESC')
                        ->first();

                    $price2 = $communication->total_price;
                    $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                    $payment2 = Wallet::create([
                        'customer_d_id' => $user->id,
                        'astrologer_id' => $communication2->astrologer_id,
                        'payment_type' => 'credit',
                        'value' => $price2,
                        'is_success' => 1,
                        'total_value' => $newTotalValue2,
                        'payment_id' => $payment->payment_id,
                        'remark' => 'Video with ' . $user->name . ' for ' . $communication->duration_time . ' minutes',
                    ]);
                }

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                 \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function onlineAndOfflineAstrolgoer(Request $request)
    {
        $rules = [
            'astrologer_id' => 'required',
            'status' => 'required',
        ];
        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }
        $id = $request->input('astrologer_id');
        $status = $request->input('status');
        $existingAstrologer = User::where('id', $id)->first();

        if ($existingAstrologer) {
            $existingAstrologer->update([
                'is_online' => $status,
            ]);

            $followers = DB::table('followers')
                ->where('astrologer_id', $id)
                ->where('status', 1) // Active followers
                ->select('followers.*') // Select customer_id from the followers table
                ->orderBy('id', 'DESC')
                ->get();

            foreach ($followers as $follower) {
                // Get the device token for each customer_id (follower)
                $user = DB::table('users')
                    ->where('id', $follower->customer_id)
                    ->where('user_type', 2)
                    ->first();
                $astrologer = User::with('astrologer')->find($follower->astrologer_id);
                // Check if the user exists and has a device token
                $name = $astrologer->astrologer->display_name ?? $astrologer->name;
                $image = $astrologer->avatar;
                if (!$user || empty($user->device_token)) {
                    // If no user or no device token, skip to the next iteration
                    continue;
                }
                if ($status == 1) {
                    // Prepare the message data
                    $messageData = [
                        'message' => [
                            'token' => $user->device_token,
                            'notification' => [
                                'image' => $image,
                                'title' => "🌟 $name" . " is Online !!",
                                'body' => "  $name " . " is now available for chat/call.\nBook now to unlock answers to your questions!",
                            ],
                        ],
                    ];

                    // Send the notification to the user's device
                    $customerFCMService = new CustomerFCMService();

                    if (isset($status) && $status === true) {
                        // Send the message when $status is true
                        $customerFCMService->sendMessage($messageData);
                    } else {
                        // Handle the case where $status is false or not set
                        // Log or handle the exception appropriately
                        error_log(json_encode(["status" => false, "message" => "Invalid status or status is false."]));
                        continue; // Assuming this is inside a loop and you want to skip to the next iteration
                    }
                }
            }
            return response()->json(['status' => true]);
        } else {
            return response()->json(['status' => false]);
        }
    }

    public function filterAstrologer1(Request $request)
    {
        // Retrieve inputs from the request
        $type = $request->input('type');
        $user_id = $request->input('user_id');
        $fetched_ids = $request->input('fetched_ids', []);

        // Initialize the base query
        $query = User::where('users.status', 1)
            ->where('users.user_type', 1)
            ->where('users.interview_status', 4)
            ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
            ->select(
                'users.id',
                'users.name',
                'users.label',
                'users.avatar',
                'users.is_online as is_online_astrologer',
                DB::raw('COALESCE(SUM(astrologers.order_count), 0) as total_order_count'),
                DB::raw('COALESCE(SUM(astrologers.experience_year), 0) as total_experience_year'),
                DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END) as max_chat_price'),
                DB::raw('MAX(CASE WHEN astrologers.call_discount_price != 0 THEN astrologers.call_discount_price ELSE astrologers.call_price END) as max_call_price'),
                DB::raw('MAX(CASE WHEN astrologers.video_discount_price != 0 THEN astrologers.video_discount_price ELSE astrologers.video_price END) as max_video_price'),
                DB::raw('AVG(reviews.rate) as rating') // Assuming rate is a column in reviews table
            )
            ->groupBy('users.id', 'users.name', 'users.label', 'users.avatar', 'users.is_online')
            ->with([
                'astrologer' => function ($query) {
                    $query->select(
                        'id',
                        'user_id',
                        'gender',
                        'primary_skill_id',
                        'all_skill_id',
                        'language_id',
                        'experience_year',
                        'bio',
                        'free_chat',
                        'order_count',
                        'is_online',
                        'chat_price',
                        'chat_discount_price',
                        'call_price',
                        'call_discount_price',
                        'video_price',
                        'video_discount_price',
                        'display_name',
                        'status_call',
                        'status_chat',
                        'status_video'
                    );
                },
                'astrologer.gallery' => function ($query) {
                    $query->select('astrologer_id', 'image');
                },
            ]);

        // Conditionally order by price based on type
        if ($request->has('price')) {
            switch ($type) {
                case 'chat':
                    $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END)'), 'DESC');
                    break;
                case 'call':
                    $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.call_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.call_discount_price AS UNSIGNED) ELSE CAST(astrologers.call_price AS UNSIGNED) END)'), 'DESC');
                    break;
                case 'video':
                    $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.video_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.video_discount_price AS UNSIGNED) ELSE CAST(astrologers.video_price AS UNSIGNED) END)'), 'DESC');
                    break;
                default:
                // // Default to ordering by max_chat_price if no specific type is provided
                // $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END)'), 'DESC');
            }
        }

        // Filter by type (chat, call, video)
        if ($request->has('type')) {
            $type = $request->type;

            $query->whereHas('astrologer', function ($q) use ($type) {
                if ($type == 'call') {
                    $q->where('status_call', 1);
                } elseif ($type == 'chat') {
                    $q->where('status_chat', 1);
                } elseif ($type == 'video') {
                    $q->where('status_video', 1);
                }
            });
        }

        // Filter by skills
        if ($request->has('skill')) {
            $skill = $request->skill;
            $query->whereHas('astrologer', function ($q) use ($skill) {
                $q->whereIn('primary_skill_id', $skill);
            });
        }

        // Filter by language
        if ($request->has('language')) {
            $language = $request->language;
            $query->whereHas('astrologer', function ($q) use ($language) {
                $q->whereIn('language_id', $language);
            });
        }

        // Filter by gender
        if ($request->has('gender')) {
            $gender = $request->gender;
            if (is_array($gender) && $gender[0] != '') {
                $query->whereHas('astrologer', function ($q) use ($gender) {
                    $q->whereIn('gender', $gender);
                });
            }
        }

        // Filter by country
        if ($request->has('country')) {
            $country = $request->country;
            $query->whereHas('astrologer', function ($q) use ($country) {
                $q->whereIn('country', $country);
            });
        }

        // Filter by label
        if ($request->has('label')) {
            $query->whereIn('users.label', $request->label);
        }
        if ($request->has('online')) {
            $query->whereIn('users.is_online', $request->online);
        }

        // Order by experience year
        if ($request->has('experience_year')) {
            $experienceYearOrder = $request->experience_year == 'high' ? 'DESC' : 'ASC';
            $query->orderBy('total_experience_year', $experienceYearOrder);
        }

        // Order by order count
        if ($request->has('order')) {
            $order = $request->order == 'high' ? 'DESC' : 'ASC';
            $query->orderBy('total_order_count', $order);
        }

        // Order by rating
        if ($request->has('rating')) {
            $ratingOrder = $request->rating == 'high' ? 'DESC' : 'ASC';
            $query->orderBy('rating', $ratingOrder);
        }

        // Paginate the results
        $users = $query->paginate(20);
        if (
            $request->has('online') ||
            $request->has('rating') ||
            $request->has('type') ||
            $request->has('price') ||
            $request->has('skill') ||
            $request->has('order') ||
            $request->has('label') ||
            $request->has('experience_year') ||
            $request->has('country') ||
            $request->has('gender') ||
            $request->has('language')
        ) {
        } else {
            $usersCollection = $users->getCollection()->shuffle();
            $users->setCollection($usersCollection);
        }

        $userIds = $users->pluck('id');

        // Fetch all necessary data in a single query
        $communications = Communication::whereIn('astrologer_id', $userIds)
            ->select('astrologer_id', 'type', DB::raw('SUM(duration_time) as total_duration'))
            ->groupBy('astrologer_id', 'type')
            ->get();

        $reviews = Review::whereIn('astrologer_id', $userIds)
            ->select('astrologer_id', DB::raw('AVG(rate) as rating'))
            ->groupBy('astrologer_id')
            ->get();
        $communicationIds = Communication::where('user_id', $user_id)
            ->pluck('user_id')
            ->toArray();

        // Process users
        $users->each(function ($user) use ($communications, $reviews, $communicationIds, $user_id, $type) {
            if ($type == 'chat') {
                $user->astrologer->free_chat = in_array($user_id, $communicationIds) ? 0 : ($user->astrologer->free_chat == 0 ? 0 : 1);
            } elseif (in_array($type, ['call', 'video'])) {
                $user->astrologer->free_chat = 0;
            }
            $user->rating = $user->rating ?? 0;
            $userCommunication = $communications->where('astrologer_id', $user->id);
            $wait_time = Communication::where('astrologer_id', $user->id)
                ->where('order_count', 0)
                ->sum('wait_time');
            $user->astrologer->wait_time = $wait_time ?? 0;
            $total_duration_chat = $userCommunication->where('type', 'chat')->sum('total_duration');
            $total_duration_call = $userCommunication->where('type', 'call')->sum('total_duration');

            $user->astrologer->total_duration_chat = $this->formatDuration($total_duration_chat);
            $user->astrologer->total_duration_call = $this->formatDuration($total_duration_call);
            $user->astrologer->rating = $reviews->where('astrologer_id', $user->id)->avg('rating') ?? 0;
            $user->astrologer->display_name = $user->astrologer->display_name ?? "";
            // Set skill and language names
            $user->astrologer->label_text = AstrologerChoice::where('value', $user->label)
                ->pluck('name')
                ->first();

            $user->astrologer->primary_skill_name = Skill::whereIn('id', explode(',', $user->astrologer->primary_skill_id))
                ->pluck('skill')
                ->implode(',');
            $user->astrologer->all_skill_name = Skill::whereIn('id', explode(',', $user->astrologer->all_skill_id))
                ->pluck('skill')
                ->implode(',');
            $user->astrologer->language_name = Language::whereIn('id', explode(',', $user->astrologer->language_id))
                ->pluck('language')
                ->implode(',');
        });

        $reviews = DB::table('reviews')
            ->join('users', 'reviews.customer_id', '=', 'users.id')
            ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
            ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
            ->whereIn('astrologer_id', $users->pluck('id'))
            ->where('reviews.status', 1)
            ->get();

        // Assign reviews to each user
        foreach ($users as $user) {
            $user->astrologer->reviews = $reviews
                ->where('astrologer_id', $user->id)
                ->values()
                ->map(function ($review) {
                    $review->customer_image = url('/uploads/customer/' . $review->customer_image);
                    $review->reply = $review->reply ?? "";
                    $review->is_like = $review->is_like ?? "";
                    $review->comment_r_delete = $review->comment_r_delete ?? "";
                    return $review;
                })
                ->toArray();
        }

        $newFetchedIds = array_unique(array_merge($fetched_ids, $users->pluck('id')->toArray()));

        return response()->json([
            'status' => true,
            // 'fetched_ids' => $newFetchedIds,
            'astrologers' => $users,
        ]);
    }

    private function formatDuration($duration)
    {
        $ext = "";
        $number_of_digits = Helper::count_digit($duration);
        $divider = $number_of_digits > 3 ? Helper::divider($number_of_digits % 2 != 0 ? $number_of_digits - 1 : $number_of_digits) : 1;
        $fraction = number_format($duration / $divider, 1);

        if ($number_of_digits == 4 || $number_of_digits == 5) {
            $ext = "k ";
        } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
            $ext = "L ";
        } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
            $ext = "Cr ";
        }

        return $fraction . " " . $ext . 'mins';
    }

    // public function astrologerOffer(Request $request)
    // {
    //     if ($request->isMethod('get')) {
    //         $id = $request->input('astrologer_id');
    //         $existingAstrologer = Astrologer::where('user_id', $id)
    //             ->select('user_id', 'offer_one_status', 'offer_two_status', 'offer_three_status')->first();
    //         $existingAstrologer->user_id = (int) $existingAstrologer->user_id;
    //         return response()->json(['status' => true, 'data' => $existingAstrologer]);
    //     }
    //     if ($request->isMethod('post')) {
    //         $rules = [
    //             'astrologer_id' => 'required',
    //             'offer_one_status' => 'required_without_all:offer_two_status,offer_three_status',
    //             'offer_two_status' => 'required_without_all:offer_one_status,offer_three_status',
    //             'offer_three_status' => 'required_without_all:offer_one_status,offer_two_status',
    //         ];
    //         $validation = Validator::make($request->all(), $rules);

    //         if ($validation->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validation->errors()
    //             ]);
    //         }

    //         $id = $request->input('astrologer_id');
    //         $status1 = $request->input('offer_one_status');
    //         $status2 = $request->input('offer_two_status');
    //         $status3 = $request->input('offer_three_status');
    //         $time = now();
    //         $existingAstrologer = Astrologer::where('user_id', $id)->first();

    //         if ($existingAstrologer) {

    //             // $offerUpdatedAt = $existingAstrologer->offer_updated_at;
    //             // $now = new \DateTime();  // Current date and time
    //             // $offerUpdatedAt = new \DateTime($offerUpdatedAt);  // The date and time from your database

    //             // // Get the difference between now and the offer_updated_at
    //             // $interval = $now->diff($offerUpdatedAt);

    //             // // Convert the difference to minutes
    //             // $hours = $interval->h + ($interval->days * 24); // Total hours including days
    //             // $minutes = $interval->i; // Minutes

    //             // $totalMinutes = ($hours * 60) + $minutes;  // Convert everything to minutes
    //             // if ($totalMinutes < 90) {  // Less than 1.5 hours
    //             //     return response()->json([
    //             //         'status' => false,
    //             //         'message' => 'Update available 1.5 hours after the last change.'
    //             //     ]);
    //             // }
    //             $data = [];
    //             if ($status1 == 1 ) {
    //                 $data['offer_one_status'] = $status1;
    //                 $chat_price_new = (int) ($existingAstrologer->chat_price * 0.75);
    //                 $data['chat_discount_price'] = $existingAstrologer->chat_price - $chat_price_new;
    //                 $call_price_new = (int) ($existingAstrologer->call_price * 0.75);
    //                 $data['call_discount_price'] = $existingAstrologer->call_price - $call_price_new;
    //                 $video_price_new = (int) ($existingAstrologer->video_price * 0.75);
    //                 $data['video_discount_price'] = $existingAstrologer->video_price - $video_price_new;
    //                 $data['offer_two_status'] = 0;
    //                 $data['offer_three_status'] = 0;
    //                 $data['offer_updated_at'] =$time;
    //             } elseif ($status2 == 1 && $totalMinutes < 90) {
    //                 $data['offer_two_status'] = $status2;
    //                 $data['chat_discount_price'] = (int) ($existingAstrologer->chat_price * 0.50);
    //                 $data['call_discount_price'] = (int) ($existingAstrologer->call_price * 0.50);
    //                 $data['video_discount_price'] = (int) ($existingAstrologer->video_price * 0.50);
    //                 $data['offer_one_status'] = 0;
    //                 $data['offer_three_status'] = 0;
    //                 $data['offer_updated_at'] =$time;

    //             } elseif ($status3 == 1) {
    //                 $data['offer_three_status'] = $status3;
    //                 $chat_price_new = (int) ($existingAstrologer->chat_price * 0.20);
    //                 $data['chat_discount_price'] = $existingAstrologer->chat_price - $chat_price_new;
    //                 $call_price_new = (int) ($existingAstrologer->call_price * 0.20);
    //                 $data['call_discount_price'] = $existingAstrologer->call_price - $call_price_new;
    //                 $video_price_new = (int) ($existingAstrologer->video_price * 0.20);
    //                 $data['video_discount_price'] = $existingAstrologer->video_price - $video_price_new;

    //                 $data['offer_one_status'] = 0;
    //                 $data['offer_two_status'] = 0;
    //                 $data['offer_updated_at'] =$time;
    //             } elseif ($status3 == 0) {
    //                 $data['offer_three_status'] = $status3;
    //                 $chat_price_new = (int) ($existingAstrologer->chat_price);
    //                 $data['chat_discount_price'] = $chat_price_new;
    //                 $call_price_new = (int) ($existingAstrologer->call_price);
    //                 $data['call_discount_price'] = $call_price_new;
    //                 $video_price_new = (int) ($existingAstrologer->video_price);
    //                 $data['video_discount_price'] = $video_price_new;
    //                 $data['offer_one_status'] = 0;
    //                 $data['offer_two_status'] = 0;
    //                 $data['offer_three_status'] = 0;
    //                 $data['offer_updated_at'] =$time;

    //             } elseif ($status2 == 0) {
    //                 $data['offer_two_status'] = $status2;
    //                 $chat_price_new = (int) ($existingAstrologer->chat_price);
    //                 $data['chat_discount_price'] = $chat_price_new;
    //                 $call_price_new = (int) ($existingAstrologer->call_price);
    //                 $data['call_discount_price'] = $call_price_new;
    //                 $video_price_new = (int) ($existingAstrologer->video_price);
    //                 $data['video_discount_price'] = $video_price_new;
    //                 $data['offer_one_status'] = 0;
    //                 $data['offer_two_status'] = 0;
    //                 $data['offer_three_status'] = 0;
    //                 $data['offer_updated_at'] =$time;

    //             } elseif ($status1 == 0) {
    //                 $data['offer_one_status'] = $status1;
    //                 $chat_price_new = (int) ($existingAstrologer->chat_price);
    //                 $data['chat_discount_price'] = $chat_price_new;
    //                 $call_price_new = (int) ($existingAstrologer->call_price);
    //                 $data['call_discount_price'] = $call_price_new;
    //                 $video_price_new = (int) ($existingAstrologer->video_price);
    //                 $data['video_discount_price'] = $video_price_new;
    //                 $data['offer_one_status'] = 0;
    //                 $data['offer_two_status'] = 0;
    //                 $data['offer_three_status'] = 0;
    //                 $data['offer_updated_at'] =$time;

    //             }

    //             $existingAstrologer->update($data);

    //             $followers = DB::table('followers')
    //                 ->join('users', 'followers.astrologer_id', '=', 'users.id')  // Join followers with users to get device_token
    //                 ->where('followers.astrologer_id', $id)
    //                 ->where('followers.status', 1) // Active followers
    //                 ->select('followers.customer_id') // Select the device_token from the users table
    //                 ->orderBy('followers.id', 'DESC')
    //                 ->get();
    //                 // $followers
    //                  // $user = User::where('id', $id)->first();
    //                 // dd($followers);
    //                 foreach ($followers as $follower) {
    //                     if (!empty($follower->device_token)) {
    //                         $messageData = [
    //                             'message' => [
    //                                 'token' => $follower->device_token,
    //                                 'notification' => [
    //                                     'title' => 'Jyotish',
    //                                     'body' => 'Get your offer price via chat or call.'
    //                                 ],
    //                             ]
    //                         ];

    //                         // Send the notification
    //                         $customerFCMService = new CustomerFCMService();
    //                         $customerFCMService->sendMessage($messageData);
    //                     }
    //                 }

    //             return response()->json(['status' => true]);
    //         } else {
    //             return response()->json(['status' => false]);
    //         }
    //     }
    // }

    public function astrologerOffer(Request $request)
    {
        if ($request->isMethod('get')) {
            $id = $request->input('astrologer_id');
            $existingAstrologer = Astrologer::where('user_id', $id)
                ->select('user_id', 'offer_one_status', 'offer_two_status', 'offer_three_status')
                ->first();
            $existingAstrologer->user_id = (int) $existingAstrologer->user_id;
            return response()->json(['status' => true, 'data' => $existingAstrologer]);
        }

        if ($request->isMethod('post')) {
            $rules = [
                'astrologer_id' => 'required',
                'offer_one_status' => 'required_without_all:offer_two_status,offer_three_status',
                'offer_two_status' => 'required_without_all:offer_one_status,offer_three_status',
                'offer_three_status' => 'required_without_all:offer_one_status,offer_two_status',
            ];
            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            $id = $request->input('astrologer_id');
            $status1 = $request->input('offer_one_status');
            $status2 = $request->input('offer_two_status');
            $status3 = $request->input('offer_three_status');
            $time = now();
            $existingAstrologer = Astrologer::where('user_id', $id)->first();

            if ($existingAstrologer) {
                $offerUpdatedAt = $existingAstrologer->offer_updated_at;
                $now = new \DateTime(); // Current date and time
                $offerUpdatedAt = new \DateTime($offerUpdatedAt); // The date and time from your database

                // Get the difference between now and the offer_updated_at
                $interval = $now->diff($offerUpdatedAt);

                // Convert the difference to minutes
                $hours = $interval->h + $interval->days * 24; // Total hours including days
                $minutes = $interval->i; // Minutes

                $totalMinutes = $hours * 60 + $minutes; // Convert everything to minutes
                if ($totalMinutes < 90) {
                    // Less than 1.5 hours
                    return response()->json([
                        'status' => false,
                        'message' => 'Update available 1.5 hours after the last change.',
                    ]);
                }
                $data = [
                    'offer_updated_at' => $time,
                    'offer_one_status' => 0,
                    'offer_two_status' => 0,
                    'offer_three_status' => 0,
                    'chat_discount_price' => (int) $existingAstrologer->chat_price,
                    'call_discount_price' => (int) $existingAstrologer->call_price,
                    'video_discount_price' => (int) $existingAstrologer->video_price,
                ];

                // Handling different offer statuses
                if ($status1 == 1) {
                    $data['offer_one_status'] = $status1;
                    $data['chat_discount_price'] = $existingAstrologer->chat_price - (int) ($existingAstrologer->chat_price * 0.2);
                    $data['call_discount_price'] = $existingAstrologer->call_price - (int) ($existingAstrologer->call_price * 0.2);
                    $data['video_discount_price'] = $existingAstrologer->video_price - (int) ($existingAstrologer->video_price * 0.2);
                } elseif ($status2 == 1) {
                    $data['offer_two_status'] = $status2;
                    $data['chat_discount_price'] = $existingAstrologer->chat_price - (int) ($existingAstrologer->chat_price * 0.5);
                    $data['call_discount_price'] = $existingAstrologer->call_price - (int) ($existingAstrologer->call_price * 0.5);
                    $data['video_discount_price'] = $existingAstrologer->video_price - (int) ($existingAstrologer->video_price * 0.5);
                } elseif ($status3 == 1) {
                    $data['offer_three_status'] = $status3;
                    $data['chat_discount_price'] = $existingAstrologer->chat_price - (int) ($existingAstrologer->chat_price * 0.75);
                    $data['call_discount_price'] = $existingAstrologer->call_price - (int) ($existingAstrologer->call_price * 0.75);
                    $data['video_discount_price'] = $existingAstrologer->video_price - (int) ($existingAstrologer->video_price * 0.75);
                }

                // Update astrologer data with new offer details
                $existingAstrologer->update($data);

                // Get all followers for the astrologer (no need to filter by offer status)
                $followers = DB::table('followers')
                    ->where('astrologer_id', $id)
                    ->where('status', 1) // Active followers
                    ->select('followers.*') // Select customer_id from the followers table
                    ->orderBy('id', 'DESC')
                    ->get();

                foreach ($followers as $follower) {
                    if ($status1 == 1) {
                        $offerPercentage = 75;
                    } elseif ($status2 == 1) {
                        $offerPercentage = 50; // 50% off
                    } elseif ($status3 == 1) {
                        $offerPercentage = 20; // 20% off
                    } else {
                        $offerPercentage = 0; // Default to 50% if no specific offer is set
                    }
                    // Get the device token for each customer_id (follower)
                    $user = DB::table('users')
                        ->where('id', $follower->customer_id)
                        ->where('user_type', 2)
                        ->first();
                    $astrologer = User::with('astrologer')->find($follower->astrologer_id);
                    $name = $astrologer->astrologer->display_name ?? $astrologer->name;
                    $image = $astrologer->avatar;
                    // Check if the user exists and has a device token
                    if (!$user || empty($user->device_token)) {
                        // If no user or no device token, skip to the next iteration
                        continue;
                    }

                    // Prepare the message data
                    $messageData = [
                        'message' => [
                            'token' => $user->device_token,
                            'notification' => [
                                'image' => $image,
                                'title' => "🌟 $offerPercentage% Off on Chat/Call with " . $name ?? "" . "! 🌟",
                                'body' => "Enjoy $offerPercentage% off on chat/call with " . $name ?? "" . "! Book now for insightful guidance!",
                            ],
                        ],
                    ];

                    // Send the notification to the user's device
                    $customerFCMService = new CustomerFCMService();

                    if (isset($status) && $status === true) {
                        // Send the message when $status is true
                        $customerFCMService->sendMessage($messageData);
                    } else {
                        // Handle the case where $status is false or not set
                        // Log or handle the exception appropriately
                        error_log(json_encode(["status" => false, "message" => "Invalid status or status is false."]));
                        continue; // Assuming this is inside a loop and you want to skip to the next iteration
                    }
                }

                return response()->json(['status' => true, 'message' => 'Notifications sent to all followers.']);
            } else {
                return response()->json(['status' => false, 'message' => 'Astrologer not found.']);
            }
        }
    }

    public function communicationResumeRequestNew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('communication_id');
                $chat_duration = $request->input('chat_duration');
                $is_resume = filter_var($request->input('is_resume'), FILTER_VALIDATE_BOOLEAN);
                $communication2 = Communication::where('id', $id)->first();
                $astrologer = Astrologer::where('user_id', $communication2->astrologer_id)->first();
                $type = $communication2->type; // Ensure type is correctly set
                $customer = User::where('id', $communication2->user_id)->first();
                // Convert end_time to DateTime instance
                // $end_time = new DateTime($communication2->end_time);
                if ($is_resume == 'true') {
                    if ($communication2->total_price == 0) {
                        // If communication is free, set duration time to 3 + 5 minutes
                        $updatedDurationTime = $communication2->duration_time + $chat_duration;
                        // dd(  $updatedDurationTime );
                        if ($astrologer && $type == 'chat') {
                            $pricePerMinute = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price * 5 : $astrologer->chat_price * 5;
                        }
                        $communication = Communication::where('id', $id)->first();

                        $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->get();
                        $newWaitTime = '';
                        foreach ($communicationsWithOrderCountZero as $key => $comm) {
                            $co = Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 1)
                                ->where('id', $comm->id)
                                ->orderBy('id', 'DESC') // ensure it's not the same communication
                                ->first();

                            if ($co) {
                                $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $newWaitTime,
                                    ]);
                            }
                            if ($key == 0) {
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => 0,
                                    ]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 0) {
                                $co1 = Communication::where('id', $newWaitTime)
                                    ->orderBy('id', 'DESC')
                                    ->first();
                                if (isset($co1)) {
                                    $wait_t = $co1->wait_time + $co1->duration_time;
                                }

                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $wait_t,
                                    ]);

                                $newWaitTime = $comm->id;
                            }
                        }
                        // Add 5 minutes to end_time
                        //   $end_time->modify("+$chat_duration");

                        Communication::where('id', $id)->update([
                            // 'start_time' => $communication2->created_at,
                            // 'end_time' => $end_time->format('Y-m-d H:i:s'),
                            'duration_time' => $updatedDurationTime,
                            // 'total_price' => $communication2->total_price + $pricePerMinute,
                        ]);
                    } else {
                        // If communication is not free, set duration time to 5 + 5 minutes
                        $updatedDurationTime = $communication2->duration_time + $chat_duration;
                        // dd(  $updatedDurationTime );
                        if ($astrologer && $type == 'chat') {
                            $pricePerMinute = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price * 5 : $astrologer->chat_price * 5;
                        }
                        $communication = Communication::where('id', $id)->first();

                        $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->get();
                        $newWaitTime = '';
                        foreach ($communicationsWithOrderCountZero as $key => $comm) {
                            $co = Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 1)
                                ->where('id', $comm->id)
                                ->orderBy('id', 'DESC') // ensure it's not the same communication
                                ->first();

                            if ($co) {
                                $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $newWaitTime,
                                    ]);
                            }
                            if ($key == 0) {
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => 0,
                                    ]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 0) {
                                $co1 = Communication::where('id', $newWaitTime)
                                    ->orderBy('id', 'DESC')
                                    ->first();
                                if (isset($co1)) {
                                    $wait_t = $co1->wait_time + $co1->duration_time;
                                }

                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $wait_t,
                                    ]);

                                $newWaitTime = $comm->id;
                            }
                        }
                        // Add 5 minutes to end_time
                        //   $end_time->modify("+$chat_duration");

                        Communication::where('id', $id)->update([
                            'update_start_time' => now(),
                            // 'start_time' => $communication2->created_at,
                            // 'end_time' => $end_time->format('Y-m-d H:i:s'),
                            'duration_time' => $updatedDurationTime,
                            // 'total_price' => $communication2->total_price + $pricePerMinute ,s
                        ]);
                    }
                    // Update wait_time for all communications with order_count == 0 for the same astrologer, excluding the current one
                    Communication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', '!=', $id)
                        ->update([
                            'wait_time' => DB::raw("wait_time + $chat_duration"),
                        ]);
                    // dd($pricePerMinute);
                    // $communication = Communication::where('id', $id)->first();

                    // $astrologer = User::where('id', $communication->astrologer_id)->first();
                    // $customer = User::where('id', $communication->user_id)->first();
                    // // dd($astrologer->name);
                    // $wallet = Wallet::where('user_id', $communication->user_id)->orderBy('id', 'DESC')->first();
                    // // Calculate payment

                    //  $price = $pricePerMinute ;
                    //  $newTotalValue = ($wallet->total_value ?? 0) - $price;
                    //  $randomNumber = Str::random(10);
                    //  // Create payment record
                    //  $payment = Wallet::create([
                    //      'user_id'      => $customer->id,
                    //      'astrologer_id'  => $astrologer->id,
                    //      'payment_type' => 'debit',
                    //      'value'        => $price,
                    //      'is_success'  => 1,
                    //      'total_value'  => $newTotalValue,
                    //      'payment_id'   => 'CHAT-NEW'.$randomNumber .'-'. ($wallet->id ?? $customer->id).'',
                    //      'remark'       => 'Chat with ' . $astrologer->name . 'for ' . $communication->duration_time . ' minutes',
                    //  ]);

                    //  $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)->whereNotNull('customer_d_id')->orderBy('id', 'DESC')->first();
                    //  $price2 = $pricePerMinute ;

                    //  $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                    // //  dd($newTotalValue2);
                    //  $payment2 = Wallet::create([
                    //     'customer_d_id'      => $customer->id,
                    //     'astrologer_id'      => $communication2->astrologer_id,
                    //     'payment_type' => 'credit',
                    //     'value'        => $price2,
                    //     'is_success'  => 1,
                    //     'total_value'  => $newTotalValue2,
                    //     'payment_id'   =>  $payment->payment_id,
                    //     'remark'       => 'Chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                    // ]);
                } else {
                    $communication = Communication::where('id', $id)->first();
                    $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->where('order_count', 0)
                        ->get();
                    $newWaitTime = '';
                    foreach ($communicationsWithOrderCountZero as $key => $comm) {
                        $co = Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 1)
                            ->where('id', $comm->id)
                            ->orderBy('id', 'DESC') // ensure it's not the same communication
                            ->first();

                        if ($co) {
                            $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                            Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => $newWaitTime,
                                ]);
                        }
                        if ($key == 0) {
                            Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => 0,
                                ]);
                            $newWaitTime = $comm->id;
                        }

                        if ($key > 0) {
                            $co1 = Communication::where('id', $newWaitTime)
                                ->orderBy('id', 'DESC')
                                ->first();
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => $wait_t,
                                ]);

                            $newWaitTime = $comm->id;
                        }
                    }
                    // Add 5 minutes to end_time
                    //  $end_time->modify('+5 minutes');

                    Communication::where('id', $id)->update([
                        'order_count' => 1,
                    ]);
                }
                $communicationnew = Communication::where('id', $id)->first();

                $common1 = Communication::find($id);
                $token = [];
                if ($common1) {
                    $user = User::where('id', $common1->astrologer_id)->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }

                $b = [
                    'communication_id' => $request->input('communication_id', ''),
                    'is_resume' => $request->input('is_resume', ''),
                    'chat_duration' => $request->input('chat_duration', ''),
                ];

                $channelName = $request->input('channelName');
                $eventName = $request->input('eventName');

                event(new SeenSent($b, $channelName, $eventName));
                // $userListInfo = UserInfo::where('id', $common1->info_id)->first();
                // $messageData = [
                //     'message' => [
                //         'token' => $user->device_token,
                //         'notification' => [
                //             'title' => 'Jyotish',
                //             'body' => 'You have a new message'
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
                //         ]
                //     ]
                // ];

                // $astrologerFCMService = new AstrologerFCMService();
                // $astrologerFCMService->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                    'communication' => $communicationnew,
                ]);
            } catch (\Exception $e) {
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function communicationResumeRequestNew2(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('communication_id');
                $chat_duration = $request->input('chat_duration');
                $is_resume = filter_var($request->input('is_resume'), FILTER_VALIDATE_BOOLEAN);
                $communication2 = Communication::where('id', $id)->first();
                $astrologer = Astrologer::where('user_id', $communication2->astrologer_id)->first();
                $type = $communication2->type; // Ensure type is correctly set
                $customer = User::where('id', $communication2->user_id)->first();
                // Convert end_time to DateTime instance
                // $end_time = new DateTime($communication2->end_time);
                if ($is_resume == 'true') {
                    if ($communication2->total_price == 0) {
                        // If communication is free, set duration time to 3 + 5 minutes
                        $updatedDurationTime = $communication2->duration_time + $chat_duration;
                        // dd(  $updatedDurationTime );
                        if ($astrologer && $type == 'chat') {
                            $pricePerMinute = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price * 5 : $astrologer->chat_price * 5;
                        }
                        $communication = Communication::where('id', $id)->first();

                        $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->get();
                        $newWaitTime = '';
                        foreach ($communicationsWithOrderCountZero as $key => $comm) {
                            $co = Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 1)
                                ->where('id', $comm->id)
                                ->orderBy('id', 'DESC') // ensure it's not the same communication
                                ->first();

                            if ($co) {
                                $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $newWaitTime,
                                    ]);
                            }
                            if ($key == 0) {
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => 0,
                                    ]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 0) {
                                $co1 = Communication::where('id', $newWaitTime)
                                    ->orderBy('id', 'DESC')
                                    ->first();
                                if (isset($co1)) {
                                    $wait_t = $co1->wait_time + $co1->duration_time;
                                }

                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $wait_t,
                                    ]);

                                $newWaitTime = $comm->id;
                            }
                        }
                        // Add 5 minutes to end_time
                        //   $end_time->modify("+$chat_duration");

                        Communication::where('id', $id)->update([
                            // 'start_time' => $communication2->created_at,
                            // 'end_time' => $end_time->format('Y-m-d H:i:s'),
                            'duration_time' => $updatedDurationTime,
                            // 'total_price' => $communication2->total_price + $pricePerMinute,
                        ]);
                    } else {
                        // If communication is not free, set duration time to 5 + 5 minutes
                        $updatedDurationTime = $communication2->duration_time + $chat_duration;
                        // dd(  $updatedDurationTime );
                        if ($astrologer && $type == 'chat') {
                            $pricePerMinute = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price * 5 : $astrologer->chat_price * 5;
                        }
                        $communication = Communication::where('id', $id)->first();

                        $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 0)
                            ->get();
                        $newWaitTime = '';
                        foreach ($communicationsWithOrderCountZero as $key => $comm) {
                            $co = Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 1)
                                ->where('id', $comm->id)
                                ->orderBy('id', 'DESC') // ensure it's not the same communication
                                ->first();

                            if ($co) {
                                $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $newWaitTime,
                                    ]);
                            }
                            if ($key == 0) {
                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => 0,
                                    ]);
                                $newWaitTime = $comm->id;
                            }

                            if ($key > 0) {
                                $co1 = Communication::where('id', $newWaitTime)
                                    ->orderBy('id', 'DESC')
                                    ->first();
                                if (isset($co1)) {
                                    $wait_t = $co1->wait_time + $co1->duration_time;
                                }

                                Communication::where('astrologer_id', $communication->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $wait_t,
                                    ]);

                                $newWaitTime = $comm->id;
                            }
                        }
                        // Add 5 minutes to end_time
                        //   $end_time->modify("+$chat_duration");

                        Communication::where('id', $id)->update([
                            'update_start_time' => now(),
                            // 'start_time' => $communication2->created_at,
                            // 'end_time' => $end_time->format('Y-m-d H:i:s'),
                            'duration_time' => $updatedDurationTime,
                            // 'total_price' => $communication2->total_price + $pricePerMinute ,s
                        ]);
                    }
                    // Update wait_time for all communications with order_count == 0 for the same astrologer, excluding the current one
                    Communication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', '!=', $id)
                        ->update([
                            'wait_time' => DB::raw("wait_time + $chat_duration"),
                        ]);
                    // dd($pricePerMinute);
                    // $communication = Communication::where('id', $id)->first();

                    // $astrologer = User::where('id', $communication->astrologer_id)->first();
                    // $customer = User::where('id', $communication->user_id)->first();
                    // // dd($astrologer->name);
                    // $wallet = Wallet::where('user_id', $communication->user_id)->orderBy('id', 'DESC')->first();
                    // // Calculate payment

                    //  $price = $pricePerMinute ;
                    //  $newTotalValue = ($wallet->total_value ?? 0) - $price;
                    //  $randomNumber = Str::random(10);
                    //  // Create payment record
                    //  $payment = Wallet::create([
                    //      'user_id'      => $customer->id,
                    //      'astrologer_id'  => $astrologer->id,
                    //      'payment_type' => 'debit',
                    //      'value'        => $price,
                    //      'is_success'  => 1,
                    //      'total_value'  => $newTotalValue,
                    //      'payment_id'   => 'CHAT-NEW'.$randomNumber .'-'. ($wallet->id ?? $customer->id).'',
                    //      'remark'       => 'Chat with ' . $astrologer->name . 'for ' . $communication->duration_time . ' minutes',
                    //  ]);

                    //  $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)->whereNotNull('customer_d_id')->orderBy('id', 'DESC')->first();
                    //  $price2 = $pricePerMinute ;

                    //  $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                    // //  dd($newTotalValue2);
                    //  $payment2 = Wallet::create([
                    //     'customer_d_id'      => $customer->id,
                    //     'astrologer_id'      => $communication2->astrologer_id,
                    //     'payment_type' => 'credit',
                    //     'value'        => $price2,
                    //     'is_success'  => 1,
                    //     'total_value'  => $newTotalValue2,
                    //     'payment_id'   =>  $payment->payment_id,
                    //     'remark'       => 'Chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                    // ]);
                } else {
                    $communication = Communication::where('id', $id)->first();
                    $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->where('order_count', 0)
                        ->get();
                    $newWaitTime = '';
                    foreach ($communicationsWithOrderCountZero as $key => $comm) {
                        $co = Communication::where('astrologer_id', $communication->astrologer_id)
                            ->where('order_count', 1)
                            ->where('id', $comm->id)
                            ->orderBy('id', 'DESC') // ensure it's not the same communication
                            ->first();

                        if ($co) {
                            $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                            Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => $newWaitTime,
                                ]);
                        }
                        if ($key == 0) {
                            Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => 0,
                                ]);
                            $newWaitTime = $comm->id;
                        }

                        if ($key > 0) {
                            $co1 = Communication::where('id', $newWaitTime)
                                ->orderBy('id', 'DESC')
                                ->first();
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            Communication::where('astrologer_id', $communication->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => $wait_t,
                                ]);

                            $newWaitTime = $comm->id;
                        }
                    }
                    // Add 5 minutes to end_time
                    //  $end_time->modify('+5 minutes');

                    Communication::where('id', $id)->update([
                        'order_count' => 1,
                    ]);
                }
                $communicationnew = Communication::where('id', $id)->first();

                $common1 = Communication::find($id);
                $token = [];
                if ($common1) {
                    $user = User::where('id', $common1->astrologer_id)->first();
                    if ($user) {
                        $token[] = $user->device_token;
                    }
                }
                $userListInfo = UserInfo::where('id', $common1->info_id)->first();
                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],

                        'data' => [
                            'type' => "Resume",
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'astrologerId' => (string) $common1->astrologer_id,
                            'customerId' => (string) $common1->user_id,
                            'duration' => $common1->duration_time,
                            'is_resume' => (string) $is_resume ?? false,
                            'customerName' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                            'customerImage' => $customer->avatar,
                            'chat_duration_ext' => (string) $request->chat_duration,
                        ],
                    ],
                ];

                $astrologerFCMService = new AstrologerFCMService();
                $astrologerFCMService->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                    'communication' => $communicationnew,
                ]);
            } catch (\Exception $e) {
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    // public function acceptByChatStart(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $id = $request->input('communication_id');

    //             $communication1 = Communication::where('id', $id)->first();

    //             if (!$communication1) {
    //                 return response()->json(['status' => false, 'message' => 'Communication not found']);
    //             }
    //             if ($communication1->end_time != null || $communication1->order_count == 1) {
    //                 return response()->json(['status' => false, 'message' => 'You have completed your chat']);
    //             }
    //             $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //                 ->where('users.id', $communication1->astrologer_id)
    //                 ->select('users.*', 'astrologers.display_name')
    //                 ->first();
    //             $customer = User::find($communication1->user_id);
    //             if (!$astrologer || !$customer) {
    //                 return response()->json(['status' => false, 'message' => 'Astrologer or Customer not found']);
    //             }

    //             // Update communication status
    //             Communication::where('id', $id)->update([
    //                 'order_count' => 2,
    //                 'accept_by_customer' => 1,
    //                 'start_time' => now(),
    //             ]);
    //             $this->sendFirstMessageStart($id, $request, $astrologer);
    //             $this->sendNotificationStart($id, $communication1, $customer);

    //             $b = [
    //                 'communication_id' => $request->input('communication_id', ''),
    //             ];
    //             $channelName = $request->input('channelName');
    //             $eventName = $request->input('eventName');

    //             event(new StartChat($b, $channelName, $eventName));

    //             return response()->json(['status' => true, 'message' => 'Chat accepted successfully', 'communication' => $communication1]);
    //         } catch (\Exception $e) {
    //             \Log::error('Exception: ' . $e->getMessage());
    //             return response()->json(['status' => false, 'message' => 'Exception at line ' . $e->getLine(), 'message2' => $e->getMessage()]);
    //         }
    //     } else {
    //         return response()->json(['status' => false, 'message' => 'Invalid request method']);
    //     }
    // }

    // public function acceptByChatStartNew2(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $id = $request->input('communication_id');
    //             $communication1 = Communication::where('id', $id)->first();

    //             if (!$communication1) {
    //                 return response()->json(['status' => false, 'message' => 'Communication not found']);
    //             }
    //             if ($communication1->end_time != null || $communication1->order_count == 1) {
    //                 return response()->json(['status' => false, 'message' => 'You have completed your chat']);
    //             }
    //             $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //                 ->where('users.id', $communication1->astrologer_id)
    //                 ->select('users.*', 'astrologers.display_name')
    //                 ->first();
    //             $customer = User::find($communication1->user_id);
    //             if (!$astrologer || !$customer) {
    //                 return response()->json(['status' => false, 'message' => 'Astrologer or Customer not found']);
    //             }

    //             // Update communication status
    //             Communication::where('id', $id)->update([
    //                 'order_count' => 2,
    //                 'accept_by_customer' => 1,
    //                 'start_time' => now(),
    //             ]);
    //             $this->sendFirstMessageStart($id, $request, $astrologer);
    //             $this->sendNotificationStart($id, $communication1, $customer);

    //             return response()->json(['status' => true, 'message' => 'Chat accepted successfully', 'communication' => $communication1]);
    //         } catch (\Exception $e) {
    //             \Log::error('Exception: ' . $e->getMessage());
    //             return response()->json(['status' => false, 'message' => 'Exception at line ' . $e->getLine(), 'message2' => $e->getMessage()]);
    //         }
    //     } else {
    //         return response()->json(['status' => false, 'message' => 'Invalid request method']);
    //     }
    // }

    // private function sendFirstMessageStartOld($id, $request, $astrologer)
    // {
    //     $common1 = Communication::find($id);
    //     $userListInfo = UserInfo::where('id', $common1->info_id)->first();
    //     $attachment = null;
    //     $attachment_title = null;

    //     // Check if message already exists from user to astrologer
    //     $userToAstrologerMessageExists = DB::table('ch_messages')
    //         ->where('from_id', $common1->user_id)
    //         ->where('to_id', $common1->astrologer_id)
    //         ->where('chat_info_id', $common1->info_id)
    //         ->exists();

    //     if (!$userToAstrologerMessageExists) {
    //         // Create a new message from the user to the astrologer
    //         $message = Chatify::newMessage([
    //             'from_id' => $common1->user_id,
    //             'to_id' => $common1->astrologer_id,
    //             'body' => $request->input('body'),
    //             'attachment' => ($attachment) ? json_encode([
    //                 'new_name' => $attachment,
    //                 'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
    //                 'type' => 'image', // Assuming the attachment type is always 'image'
    //             ]) : null,
    //         ]);

    //         if ($common1->user_id != $common1->astrologer_id) {
    //             $messageData = [
    //                 'id' => $message->id,
    //                 'from_id' => $common1->user_id,
    //                 'to_id' => $common1->astrologer_id,
    //                 'attachment' => $attachment,
    //                 'message' => $request->input('body'),
    //                 'reference_id' => $request->input('reference_id'),
    //                 'chat_info_id' => $common1->info_id,
    //                 'timeAgo' => "1 second ago",
    //                 'created_at' => date('Y-m-d H:i:s'),
    //                 'isSender' => true,
    //                 'seen' => null
    //             ];

    //             // Push the message to the appropriate channel
    //             Chatify::push("private-chatify." . $common1->astrologer_id, 'messaging', [
    //                 'from_id' => $common1->user_id,
    //                 'to_id' => $common1->astrologer_id,
    //                 'message' => Chatify::messageCard($messageData, true)
    //             ]);

    //             // Update the first message with user details
    //             DB::table('ch_messages')->where('id', $message->id)
    //                 ->update([
    //                     'reference_id' => $request->input('reference_id'),
    //                     'chat_info_id' => $common1->info_id,
    //                     'body' => "Hi, " . ($astrologer->display_name ?? $astrologer->name) . "\n" .
    //                         "Below are my details:" . "\n" .
    //                         "Name: " . $userListInfo->first_name . " " . $userListInfo->last_name . "\n" .
    //                         "Gender: " . $userListInfo->gender . "\n" .
    //                         "DOB: " . $userListInfo->dob . "\n" .
    //                         "TOB: " . $userListInfo->dob_time . "\n" .
    //                         "Address: " . $userListInfo->dob_place,
    //                 ]);
    //         }
    //     }

    //     // Check if message already exists from astrologer to user
    //     $astrologerToUserMessageExists = DB::table('ch_messages')
    //         ->where('from_id', $common1->astrologer_id)
    //         ->where('to_id', $common1->user_id)
    //         ->where('chat_info_id', $common1->info_id)
    //         ->exists();

    //     if (!$astrologerToUserMessageExists) {
    //         // Create a new message from the astrologer to the user
    //         $astrologerMessage = Chatify::newMessage([
    //             'from_id' => $common1->astrologer_id,
    //             'to_id' => $common1->user_id,
    //             'body' => 'Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile',
    //             'attachment' => ($attachment) ? json_encode([
    //                 'new_name' => $attachment,
    //                 'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
    //                 'type' => 'image', // Assuming the attachment type is always 'image'
    //             ]) : null,
    //         ]);

    //         if ($common1->astrologer_id != $common1->user_id) {
    //             $astrologerMessageData = [
    //                 'id' => $astrologerMessage->id,
    //                 'from_id' => $common1->astrologer_id,
    //                 'to_id' => $common1->user_id,
    //                 'attachment' => $attachment,
    //                 'message' => 'Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile',
    //                 'reference_id' => $request->input('reference_id'),
    //                 'chat_info_id' => $common1->info_id,
    //                 'timeAgo' => "1 second ago",
    //                 'created_at' => date('Y-m-d H:i:s'),
    //                 'isSender' => true,
    //                 'seen' => null
    //             ];

    //             // Push the astrologer's message to the appropriate channel
    //             Chatify::push("private-chatify." . $common1->user_id, 'messaging', [
    //                 'from_id' => $common1->astrologer_id,
    //                 'to_id' => $common1->user_id,
    //                 'message' => Chatify::messageCard($astrologerMessageData, true)
    //             ]);

    //             // Update the first message with the astrologer's welcome message
    //             DB::table('ch_messages')->where('id', $astrologerMessage->id)
    //                 ->update([
    //                     'reference_id' => $request->input('reference_id'),
    //                     'chat_info_id' => $common1->info_id,
    //                     'body' => 'Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile',
    //                 ]);
    //         }
    //     }
    // }

    private function sendFirstMessageStart($id, $request, $astrologer)
    {
        $common1 = Communication::find($id);
        $userListInfo = UserInfo::where('id', $common1->info_id)->first();
        $attachment = null;
        $attachment_title = null;

        // Check if message already exists from user to astrologer
        // $userToAstrologerMessageExists = DB::table('ch_messages')
        //     ->where('from_id', $common1->user_id)
        //     ->where('to_id', $common1->astrologer_id)
        //     ->where('chat_info_id', $common1->info_id)
        //     ->exists();

        // if (!$userToAstrologerMessageExists) {
        // Create a new message from the user to the astrologer
        $message = Chatify::newMessage([
            'from_id' => $common1->user_id,
            'to_id' => $common1->astrologer_id,
            'body' => $request->input('body'),
            'attachment' => $attachment
                ? json_encode([
                    'new_name' => $attachment,
                    'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                    'type' => 'image', // Assuming the attachment type is always 'image'
                ])
                : null,
        ]);

        if ($common1->user_id != $common1->astrologer_id) {
            $messageData = [
                'id' => $message->id,
                'from_id' => $common1->user_id,
                'to_id' => $common1->astrologer_id,
                'attachment' => $attachment,
                'message' => $request->input('body'),
                'reference_id' => $request->input('reference_id'),
                'chat_info_id' => $common1->info_id,
                'timeAgo' => "1 second ago",
                'created_at' => date('Y-m-d H:i:s'),
                'isSender' => true,
                'seen' => null,
            ];

            // Push the message to the appropriate channel
            Chatify::push("private-chatify." . $common1->astrologer_id, 'messaging', [
                'from_id' => $common1->user_id,
                'to_id' => $common1->astrologer_id,
                'message' => Chatify::messageCard($messageData, true),
            ]);

            // Update the first message with user details
            DB::table('ch_messages')
                ->where('id', $message->id)
                ->update([
                    'reference_id' => $request->input('reference_id'),
                    'chat_info_id' => $common1->info_id,
                    'body' =>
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
        // }

        // Check if message already exists from astrologer to user
        // $astrologerToUserMessageExists = DB::table('ch_messages')
        //     ->where('from_id', $common1->astrologer_id)
        //     ->where('to_id', $common1->user_id)
        //     ->where('chat_info_id', $common1->info_id)
        //     ->exists();

        // if (!$astrologerToUserMessageExists) {
        // Create a new message from the astrologer to the user
        $astrologerMessage = Chatify::newMessage([
            'from_id' => $common1->astrologer_id,
            'to_id' => $common1->user_id,
            'body' => 'Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile',
            'attachment' => $attachment
                ? json_encode([
                    'new_name' => $attachment,
                    'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                    'type' => 'image', // Assuming the attachment type is always 'image'
                ])
                : null,
        ]);

        if ($common1->astrologer_id != $common1->user_id) {
            $astrologerMessageData = [
                'id' => $astrologerMessage->id,
                'from_id' => $common1->astrologer_id,
                'to_id' => $common1->user_id,
                'attachment' => $attachment,
                'message' => 'Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile',
                'reference_id' => $request->input('reference_id'),
                'chat_info_id' => $common1->info_id,
                'timeAgo' => "1 second ago",
                'created_at' => date('Y-m-d H:i:s'),
                'isSender' => true,
                'seen' => null,
            ];

            // Push the astrologer's message to the appropriate channel
            Chatify::push("private-chatify." . $common1->user_id, 'messaging', [
                'from_id' => $common1->astrologer_id,
                'to_id' => $common1->user_id,
                'message' => Chatify::messageCard($astrologerMessageData, true),
            ]);

            // Update the first message with the astrologer's welcome message
            DB::table('ch_messages')
                ->where('id', $astrologerMessage->id)
                ->update([
                    'reference_id' => $request->input('reference_id'),
                    'chat_info_id' => $common1->info_id,
                    'body' => 'Welcome to Jyotish Rahsaya. Consultant will take a minute to analyze your details. You may ask your questions in the meanwhile',
                ]);
        }
        // }
    }
    private function sendNotificationStart($id, $communication1, $customer)
    {
        $common1 = Communication::find($id);
        if (!$common1) {
         \Log::error('Communication not found for ID: ' . $id);
            return;
        }

        $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->where('users.id', $common1->astrologer_id)
            ->select('users.*', 'astrologers.display_name')
            ->first();

        if ($astrologer) {
            $token[] = $astrologer->device_token;
        } else {
         \Log::error('Astrologer not found for communication ID: ' . $id);
            return;
        }

        $userListInfo = UserInfo::find($common1->info_id);
        $messageData = [
            'message' => [
                'token' => $astrologer->device_token,
                'notification' => [
                    'title' => 'Jyotish',
                    'body' => 'You have a new message',
                ],
                'data' => [
                    'type' => "Chat",
                    'communicationId' => $id,
                    'info_id' => (string) $common1->info_id,
                    'astrologerId' => (string) $common1->astrologer_id,
                    'duration' => (string) $common1->duration_time,
                    'customerName' => (string) $userListInfo->first_name . " " . $userListInfo->last_name,
                    'customerId' => (string) $common1->user_id,
                    'DOB' => (string) $userListInfo->dob,
                    'is_freechat' => (string) $common1->is_freechat,
                    'TOB' => (string) $userListInfo->dob_time,
                    'OrderId' => (string) $common1->order_id,
                    'POB' => (string) $userListInfo->dob_place,
                    'gender' => (string) $userListInfo->gender,
                    'created_at' => (string) $common1->created_at,
                    'lon' => $userListInfo->lon ?? "",
                    'lat' => $userListInfo->lat ?? "",
                    'rashi' => $userListInfo->rashi ?? "",
                    'customerImage' => $customer->avatar,
                ],
            ],
        ];

        $astrologerFCMService = new AstrologerFCMService();
        $astrologerFCMService->sendMessage($messageData);
    }

    public function payload(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('id');

                $customer = User::where('id', $id)->first();
                $astrologer = User::where('id', $id)->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'payload' => $request->payload,
                            ],
                        ],
                    ];
                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        'message' => [
                            'token' => $astrologer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'payload' => $request->payload,
                            ],
                        ],
                    ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }

                return response()->json([
                    'status' => true,
                    'message' => 'Invalid request method',
                ]);
            } catch (\Exception $e) {
             \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getLine()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function poojaOrderNotification(Request $request)
    {
        try {
            // Validate the request
            $rules = ['pooja_id' => 'required'];
            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            // Extract the pooja ID from the request
            $id = $request->input('pooja_id');
            $astrologer_id = $request->input('astrologer_id');
            // Fetch the order communication details

            $communications = DB::table('order_poojas')
                ->where('poojas_id', $id)
                ->where('astrologer_id', $astrologer_id)
                ->get();
            if ($communications->isEmpty()) {
                return response()->json(['status' => false, 'message' => 'Pooja order not found']);
            }
            // Iterate through all communications to send notifications
            $notif = 0;
            foreach ($communications as $communication) {
                // Fetch the customer and astrologer details
                // $notif++;
                // if($notif<=2){
                //     continue;
                // }
                $customer = User::find($communication->customer_id);
                $astrologer = User::find($communication->astrologer_id);

                if (!$customer || !$astrologer) {
                    continue; // Skip this iteration if user or astrologer not found
                }
                // dd($customer->device_token);

                $live = DB::table('connect_lists')
                    ->where('pooja_id', $id)
                    ->where('astrologer_id', $astrologer_id)
                    ->first();
                // dd( $live);
                // Prepare the device token
                $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $communication->astrologer_id)
                    ->select('users.*', 'astrologers.display_name')
                    ->first();

                // Prepare the message data
                $messageData = [
                    'message' => [
                        'token' => $customer->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => "pooja-video-call",
                            'poojaId' => $id,
                            'astrologerId' => (string) $communication->astrologer_id,
                            'customerId' => (string) $communication->customer_id,
                            'image' => $customer->avatar,
                            'name' => $user2->display_name ?? $user2->name,
                            'token' => $live->connect_token,
                            'channel' => $live->channel_name,
                        ],
                    ],
                ];

                // Send the notification
                $customerFCMService2 = new CustomerFCMService();
                $customerFCMService2->sendMessage($messageData);
            }

            $updatedRows = DB::table('order_poojas')
                ->where('astrologer_id', $astrologer_id)
                ->update(['start_time' => now()]);
            return response()->json([
                'status' => true,
                'message' => 'Notifications sent successfully',
            ]);
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function goLivePooja(Request $request)
    {
        if ($request->has('user_id') && $request->has('is_live_pooja') && !$request->has('id')) {
            // $checklive = DB::table('astrologer_lives')->where('astrologer_id', $request->user_id)->first();
            // if ($checklive) {
            //     return response()->json(['status' => false, 'message' => 'already exists for this Astrologer.']);
            // }

            try {
                $id = $request->input('user_id');
                $is_live_pooja_input = $request->input('is_live_pooja');
                $pooja_id = $request->input('pooja_id');
                $astrologer = Astrologer::where('user_id', $id)->first();
                if (!$astrologer) {
                    return response()->json(['status' => false, 'message' => 'Astrologer not found']);
                }

                DB::table('connect_lists')
                    ->where('pooja_id', $pooja_id)
                    ->where('astrologer_id', $id)
                    ->whereNull('communication_id')
                    ->delete();

                $astrologer->update(['is_live_pooja' => $is_live_pooja_input]);

                // $updatedRows = DB::table('order_poojas')
                // ->where('astrologer_id', $request->user_id)
                // ->update(['start_time' => now()]);

                $ch = curl_init();
                #leave:hover,
                curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                // SSL important
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                // curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                $output = curl_exec($ch);
                curl_close($ch);
                $data = json_decode($output);
                // dd($data);
                if ($is_live_pooja_input != 2) {
                    $insert_id = DB::table('connect_lists')->insertGetId([
                        'astrologer_id' => $astrologer->user_id,
                        'pooja_id' => $pooja_id,
                        'user_id' => "",
                        'connect_token' => $data->token,
                        'channel_name' => $data->channelName,
                        'type' => 'pooja-video-call',
                        'created_at' => now(),
                    ]);

                    $live = DB::table('connect_lists')
                        ->where('id', $insert_id)
                        ->first();

                    if ($live) {
                        $live->is_live_pooja = $request->input('is_live_pooja');
                    }

                    return response()->json(['status' => true, 'data' => $live, 'message' => 'Astrologer Go to Live']);
                    // Delete previous live data of the astrologer
                } else {
                    // dd($request->live_id);
                    DB::table('connect_lists')
                        ->where('order_pooja_id', $request->order_pooja_id)
                        ->delete();
                    DB::table('astrologer_views_live')
                        ->where('live_id', $request->live_id)
                        ->delete();
                    $order_pooja_id = $request->input('order_pooja_id');
                    // dd( $order_pooja_id);

                    // Check if order_pooja_id exists in the database
                    $checkRemedy = DB::table('order_poojas')
                        ->where('id', $order_pooja_id)
                        ->first();

                    if (!$checkRemedy) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Order remedy ID does not exist.',
                        ]);
                    }

                    // Update status if exists
                    DB::table('order_poojas')
                        ->where('id', $order_pooja_id)
                        ->update(['status' => 2]);
                    Astrologer::where('user_id', $id)->update(['is_live_pooja' => 0]);
                    $communications = DB::table('order_poojas')
                        ->where('poojas_id', $pooja_id)
                        ->where('astrologer_id', $id)
                        ->get();
                    if ($communications->isEmpty()) {
                        return response()->json(['status' => false, 'message' => 'Pooja order not found']);
                    }
                    // Iterate through all communications to send notifications
                    foreach ($communications as $communication) {
                        $customer = User::find($communication->customer_id);
                        // if (!$customer || !$astrologer) {
                        //     continue; // Skip this iteration if user or astrologer not found
                        // }
                        // dd($customer->device_token);

                        // Prepare the message data
                        $messageData = [
                            'message' => [
                                'token' => $customer->device_token,
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => "pooja-live-end",
                                ],
                            ],
                        ];

                        // Send the notification
                        $customerFCMService2 = new CustomerFCMService();
                        $customerFCMService2->sendMessage($messageData);
                    }

                    return response()->json(['status' => true, 'data' => $is_live_pooja_input, 'message' => 'Astrologer Go to Offline']);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } elseif ($request->has('id') && $request->has('user_id') && $request->has('is_live_pooja')) {
            try {
                $id = $request->input('id');
                $user_id = $request->input('user_id');
                $is_live_pooja_input = $request->input('is_live_pooja');
                $pooja_id = $request->input('pooja_id');
                $astrologer = Astrologer::where('user_id', $user_id)->first();
                if (!$astrologer) {
                    return response()->json(['status' => false, 'message' => 'Astrologer not found']);
                }
                $astrologer->update(['is_live_pooja' => $is_live_pooja_input]);
                // $updatedRows = DB::table('order_poojas')
                // ->where('astrologer_id', $request->user_id)
                // ->update(['start_time' => now()]);
                $liveEvent = ScheduleEvent::where('id', $id)
                    ->where('user_id', $user_id)
                    ->first();
                if (!$liveEvent) {
                    return response()->json(['status' => false, 'message' => 'Live Event Id Not found']);
                }

                $liveEvent->update(['status' => $is_live_pooja_input]);

                // cURL request
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                // SSL important
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                $output = curl_exec($ch);
                curl_close($ch);
                $data = json_decode($output);
                if ($is_live_pooja_input != 2) {
                    // Inserting data into the database
                    $insert_id = DB::table('connect_lists')->insertGetId([
                        'astrologer_id' => $astrologer->id,
                        'pooja_id' => $pooja_id,
                        'user_id' => "",
                        'connect_token' => $data->token,
                        'channel_name' => $data->channelName,
                        'type' => 'pooja-video-call',
                        'created_at' => now(),
                    ]);
                    $live = DB::table('connect_lists')
                        ->where('id', $insert_id)
                        ->first();

                    if ($live) {
                        $live->is_live_pooja = $request->input('is_live_pooja');
                    }
                    return response()->json(['status' => true, 'data' => $live, 'message' => 'Live Event Started']);
                } else {
                    DB::table('connect_lists')
                        ->where('order_pooja_id', $request->order_pooja_id)
                        ->delete();
                    Astrologer::where('user_id', $user_id)->update(['is_live_pooja' => 0]);

                    return response()->json(['status' => true, 'data' => $is_live_pooja_input, 'message' => 'Live Event Finished']);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request data']);
        }
    }
    public function goPoojaLiveOneToOne(Request $request)
    {
        if ($request->has('user_id') && $request->has('is_live_pooja') && !$request->has('id')) {
            try {
                $id = $request->input('user_id');
                $is_live_pooja_input = $request->input('is_live_pooja');
                // $order_pooja_id = $request->input('order_pooja_id');
                $pooja_id = $request->input('pooja_id');
                $astrologer = Astrologer::where('user_id', $id)->first();
                if (!$astrologer) {
                    return response()->json(['status' => false, 'message' => 'Astrologer not found']);
                }

                $astrologer->update(['is_live_pooja' => $is_live_pooja_input]);

                $ch = curl_init();
                #leave:hover,
                curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                // SSL important
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                // curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                $output = curl_exec($ch);
                curl_close($ch);
                $data = json_decode($output);
                // dd($data);
                if ($is_live_pooja_input != 2) {
                    $insert_id = DB::table('astrologer_lives')->insertGetId([
                        'astrologer_id' => $id,
                        'live_token' => $data->token,
                        'pooja_id' => $pooja_id,
                        // 'order_pooja_id' =>$order_pooja_id,
                        'channel_name' => $data->channelName,
                        'created_at' => date('Y-m-d H:i:s'),
                        // 'status' => 1,
                    ]);

                    $live = DB::table('astrologer_lives')
                        ->where('id', $insert_id)
                        ->first();

                    if ($live) {
                        $live->is_live_pooja = $request->input('is_live_pooja');
                    }
                    return response()->json(['status' => true, 'is_live_pooja' => $live, 'message' => 'Astrologer Go to Live']);
                    // Delete previous live data of the astrologer
                } else {
                    // dd($request->live_id);
                    DB::table('astrologer_lives')
                        ->where('astrologer_id', $id)
                        ->delete();
                    Astrologer::where('user_id', $id)->update(['is_live_pooja_o_t_o' => 0]);
                    return response()->json(['status' => true, 'is_live_pooja' => $is_live_pooja_input, 'message' => 'Astrologer Go to Offline']);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                 \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } elseif ($request->has('id') && $request->has('user_id') && $request->has('is_live_pooja')) {
            try {
                $id = $request->input('id');
                $user_id = $request->input('user_id');
                $is_live_pooja_input = $request->input('is_live_pooja');
                // $order_pooja_id = $request->input('order_pooja_id');
                $pooja_id = $request->input('pooja_id');
                $astrologer = Astrologer::where('user_id', $user_id)->first();
                if (!$astrologer) {
                    return response()->json(['status' => false, 'message' => 'Astrologer not found']);
                }
                $astrologer->update(['is_live_pooja' => $is_live_pooja_input]);
                $liveEvent = ScheduleEvent::where('id', $id)
                    ->where('user_id', $user_id)
                    ->first();
                if (!$liveEvent) {
                    return response()->json(['status' => false, 'message' => 'Live Event Id Not found']);
                }

                $liveEvent->update(['status' => $is_live_pooja_input]);

                // cURL request
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                // SSL important
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                $output = curl_exec($ch);
                curl_close($ch);
                $data = json_decode($output);
                if ($is_live_pooja_input != 2) {
                    // Inserting data into the database
                    $insert_id = DB::table('astrologer_lives')->insertGetId([
                        'astrologer_id' => $user_id,
                        'live_token' => $data->token,
                        'pooja_id' => $pooja_id,
                        // 'order_pooja_id' =>$order_pooja_id,
                        'channel_name' => $data->channelName,
                        'created_at' => now(), // Use Carbon for timestamps
                        // 'status' => 1, // Assuming you want to use the updated status
                    ]);
                    $live = DB::table('astrologer_lives')
                        ->where('id', $insert_id)
                        ->first();

                    if ($live) {
                        $live->is_live_pooja = $request->input('is_live_pooja');
                    }
                    return response()->json(['status' => true, 'is_live_pooja' => $live, 'message' => 'Live Event Started']);
                } else {
                    // dd($user_id);
                    DB::table('astrologer_lives')
                        ->where('astrologer_id', $user_id)
                        ->delete();
                    Astrologer::where('user_id', $user_id)->update(['is_live_pooja_o_t_o' => 0]);
                    return response()->json(['status' => true, 'is_live_pooja' => $is_live_pooja_input, 'message' => 'Live Event Finished']);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request data']);
        }
    }

    // public function poojaOneToOneNotification(Request $request) {
    //     try {
    //         // Validate the request
    //         $rules = ['pooja_id' => 'required',
    //     'customer_id'=> 'required'];
    //         $validation = Validator::make($request->all(), $rules);

    //         if ($validation->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validation->errors()
    //             ]);
    //         }

    //         // Extract the pooja ID from the request
    //         $id = $request->input('pooja_id');
    //         $customer_id = $request->input('customer_id');
    //         // Fetch the order communication details
    //         $communication = DB::table('order_poojas')->where('poojas_id', $id)->where('customer_id', $customer_id)->first();
    //         if (!$communication) {
    //             return response()->json(['status' => false, 'message' => 'Pooja order not found']);
    //         }

    //         // Initialize cURL session to get the token
    //         $ch = curl_init();
    //         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //         $output = curl_exec($ch);
    //         curl_close($ch);

    //         $data = json_decode($output);
    //         if (!$data || !isset($data->token) || !isset($data->channelName)) {
    //             return response()->json(['status' => false, 'message' => 'Failed to retrieve token']);
    //         }

    //         // Fetch the customer and astrologer details
    //         $customer = User::find($communication->customer_id);
    //         $astrologer = User::find($communication->astrologer_id);

    //         if (!$customer || !$astrologer) {
    //             return response()->json(['status' => false, 'message' => 'Customer or Astrologer not found']);
    //         }

    //         // Insert into connect_lists table
    //         $insert_id = DB::table('connect_lists')->insertGetId([
    //             'astrologer_id' => $astrologer->id,
    //             'pooja_id' => $id,
    //             'user_id' => $customer->id,
    //             'connect_token' => $data->token,
    //             'channel_name' => $data->channelName,
    //             'type' => 'video-one-to-one',
    //             'created_at' => now(),
    //         ]);

    //         // Fetch the inserted record
    //         $live = DB::table('connect_lists')->where('id', $insert_id)->first();

    //         // Prepare the device token
    //         $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //             ->where('users.id', $communication->astrologer_id)
    //             ->select('users.*', 'astrologers.display_name')
    //             ->first();

    //         // Prepare the message data
    //         $messageData = [
    //             'message' => [
    //                 'token' => $customer->device_token,
    //                 'notification' => [
    //                     'title' => 'Jyotish',
    //                     'body' => 'You have a new message'
    //                 ],
    //                 'data' => [
    //                     'type' => "video-one-to-one",
    //                     'poojaId' => $id,
    //                     'astrologerId' => (string) $communication->astrologer_id,
    //                     'customerId' => (string) $communication->customer_id,
    //                     'image' => $customer->avatar,
    //                     'name' => ($user2->display_name ?? $user2->name),
    //                     'token' => $live->connect_token,
    //                     'channel' => $live->channel_name,
    //                 ]
    //             ]
    //         ];
    //             // dd($messageData);
    //         // Send the notification
    //         $customerFCMService2 = new CustomerFCMService();
    //         $customerFCMService2->sendMessage($messageData);

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Notification sent successfully'
    //         ]);
    //     } catch (\Exception $e) {
    //         // Log the exception for debugging
    //         // \Log::error('Exception: ' . $e->getMessage());

    //         return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getLine()]);
    //     }
    // }

    public function acceptByCustomerPoojaLive(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('order_pooja_id');
                $user = User::where('id', $request->astrologer_id)->first();

                $messageData = [
                    'message' => [
                        'token' => $user->device_token,
                        'notification' => [
                            'title' => 'Jyotish',
                            'body' => 'You have a new message',
                        ],
                        'data' => [
                            'type' => 'accept-pooja',
                        ],
                    ],
                ];
                // dd($messageData);
                $astrologerFCMService = new AstrologerFCMService();
                $astrologerFCMService->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                 \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function endByChatNew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'communication_id' => 'required',
                    // 'chat_duration' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                // $chat_duration = $request->input('chat_duration');
                $communication1 = Communication::where('id', $id)->first();
                if ($communication1->total_price == 0) {
                    $communicationfree = Communication::where('id', $id)
                        ->where('total_price', 0)
                        ->first();
                    if ($communicationfree->end_time) {
                        return response()->json(['status' => false, 'message' => 'Already chat complete']);
                    }
                    if ($communicationfree) {
                        $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communicationfree->astrologer_id)
                            ->where('order_count', 0)
                            ->get();
                        $newWaitTime = '';
                        foreach ($communicationsWithOrderCountZero as $key => $comm) {
                            $commWallet = Wallet::where('user_id', $comm->user_id)
                                ->where('is_success', 1)
                                ->orderBy('id', 'DESC')
                                ->first();

                            $co = Communication::where('astrologer_id', $communicationfree->astrologer_id)
                                ->where('order_count', 1)
                                ->where('id', $comm->id)
                                ->orderBy('id', 'DESC') // ensure it's not the same communication
                                ->first();

                            if ($co) {
                                $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                                Communication::where('astrologer_id', $communicationfree->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $newWaitTime,
                                    ]);
                            }
                            if ($key == 1) {
                                Communication::where('astrologer_id', $communicationfree->astrologer_id)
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
                                $wait_t = $co1->wait_time + $co1->duration_time;

                                Communication::where('astrologer_id', $communicationfree->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $wait_t,
                                    ]);

                                $newWaitTime = $comm->id;
                            }
                        }

                        // dd($chat_duration);

                        $endTime = now();
                        $startTime = $communicationfree->start_time;
                        $durationInSeconds = $endTime->diffInSeconds($startTime);

                        // Calculate the duration in minutes and round up to the nearest minute
                        $durationtotal = ceil($durationInSeconds / 60);
                        // Calculate the duration in minutes
                        // $durationtotal = $endTime->diffInMinutes($startTime);

                        if ($durationtotal < 3 && $durationtotal >= 0) {
                            $durationtotal = 3; // Set duration to 1 minute
                        }
                        $commDurationTime = $durationtotal * $communicationfree->total_price;
                        Communication::where('id', $id)->update([
                            'end_time' => $endTime,
                            'duration_time' => $durationtotal,
                            'total_price' => $commDurationTime,
                            'call_count' => 0,
                        ]);

                        Communication::where('id', $id)->update([
                            'order_count' => 1,
                        ]);

                        Astrologer::where('user_id', $communicationfree->astrologer_id)->increment('order_count');
                        $communication = Communication::where('id', $id)->first();

                        $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                            ->where('users.id', $communication->astrologer_id)
                            ->select('users.*', 'astrologers.display_name', 'astrologers.commision_percentage')
                            ->first();
                        $astroName = $astrologer->display_name ?? $astrologer->name;
                        $customer = User::where('id', $communication->user_id)->first();
                        $wallet = Wallet::where('user_id', $communication->user_id)
                            ->orderBy('id', 'DESC')
                            ->first();
                        // Calculate payment

                        // dd($customer->device_token,$astrologer->device_token);
                        $price = $communication->total_price;
                        $userInfoId = $communication->info_id;
                        $newTotalValue = ($wallet->total_value ?? 0) - $price;
                        $randomNumber = Str::random(10);
                        // Create payment record
                        $payment = Wallet::create([
                            'user_id' => $customer->id,
                            'astrologer_id' => $astrologer->id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'user_info_id' => $userInfoId,
                            'is_success' => 1,
                            'total_value' => $newTotalValue,
                            'payment_id' => 'chat-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
                            'remark' => 'chat with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
                        ]);

                        $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                            ->whereNotNull('customer_d_id')
                            ->orderBy('id', 'DESC')
                            ->first();

                        // $price2 = $communication->total_price;

                        // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
                        // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
                        // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
                        // $price2 = ($price22 * $totalPercentAstrologer) / 100;

                        $price22 = $communication->total_price;
                        $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
                        $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                        // dd(  $astrologer->commision_percentage,$price22);
                        $payment2 = Wallet::create([
                            'customer_d_id' => $customer->id,
                            'astrologer_id' => $communicationfree->astrologer_id,
                            'payment_type' => 'credit',
                            'value' => $price2,
                            'user_info_id' => $userInfoId,
                            'is_success' => 1,
                            'total_value' => $newTotalValue2,
                            'payment_id' => $payment->payment_id,
                            'remark' => 'chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                        ]);
                    }
                } else {
                    $communication2 = Communication::where('id', $id)
                        ->where('total_price', '!=', 0)
                        ->first();
                    if ($communication2->end_time) {
                        return response()->json(['status' => false, 'message' => 'Already chat complete']);
                    }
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
                                ->where('id', $comm->id)
                                ->orderBy('id', 'DESC') // ensure it's not the same communication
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
                                $wait_t = $co1->wait_time + $co1->duration_time;

                                Communication::where('astrologer_id', $communication2->astrologer_id)
                                    ->where('order_count', 0)
                                    ->where('id', $comm->id)
                                    ->update([
                                        'wait_time' => $wait_t,
                                    ]);

                                $newWaitTime = $comm->id;
                            }
                        }

                        $endTime = now();
                        $startTime = $communication2->start_time;
                        $durationInSeconds = $endTime->diffInSeconds($startTime);

                        // Calculate the duration in minutes and round up to the nearest minute
                        $durationtotal = ceil($durationInSeconds / 60);
                        // Calculate the duration in minutes
                        // $durationtotal = $endTime->diffInMinutes($startTime);

                        // if ($durationtotal < 5 && $durationtotal >= 0) {
                        //     $durationtotal = 5; // Set duration to 1 minute
                        //     }
                        $commDurationTime = $durationtotal * $communication2->total_price;
                        Communication::where('id', $id)->update([
                            'end_time' => $endTime,
                            'duration_time' => $durationtotal,
                            'total_price' => $commDurationTime,
                            'call_count' => 0,
                        ]);

                        Communication::where('id', $id)->update([
                            'order_count' => 1,
                        ]);

                        Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');
                        $communication = Communication::where('id', $id)->first();

                        $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                            ->where('users.id', $communication->astrologer_id)
                            ->select('users.*', 'astrologers.display_name', 'astrologers.commision_percentage')
                            ->first();
                        $customer = User::where('id', $communication->user_id)->first();
                        $wallet = Wallet::where('user_id', $communication->user_id)
                            ->orderBy('id', 'DESC')
                            ->first();
                        // Calculate payment

                        // dd($customer->device_token,$astrologer->device_token);
                        $price = $communication->total_price;
                        $userInfoId = $communication->info_id;
                        $newTotalValue = ($wallet->total_value ?? 0) - $price;
                        $randomNumber = Str::random(10);
                        // Create payment record
                        $payment = Wallet::create([
                            'user_id' => $customer->id,
                            'astrologer_id' => $astrologer->id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'user_info_id' => $userInfoId,
                            'is_success' => 1,
                            'total_value' => $newTotalValue,
                            'payment_id' => 'chat-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
                            'remark' => 'chat with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
                        ]);

                        $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                            ->whereNotNull('customer_d_id')
                            ->orderBy('id', 'DESC')
                            ->first();

                        // $price2 = $communication->total_price;
                        // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
                        // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
                        // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
                        // $price2 = ($price22 * $totalPercentAstrologer) / 100;
                        $price22 = $communication->total_price;
                        $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
                        $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                        // dd(  $astrologer->commision_percentage,$price22);
                        $payment2 = Wallet::create([
                            'customer_d_id' => $customer->id,
                            'astrologer_id' => $communication2->astrologer_id,
                            'payment_type' => 'credit',
                            'value' => $price2,
                            'user_info_id' => $userInfoId,
                            'is_success' => 1,
                            'total_value' => $newTotalValue2,
                            'payment_id' => $payment->payment_id,
                            'remark' => 'chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                        ]);
                    }
                }

                $userListInfo = UserInfo::where('id', $communication->info_id)->first();
                $b = [
                    'communication_id' => $request->input('communication_id', ''),
                    'user_type' => $request->input('user_type', ''),
                ];
                $channelName = $request->input('channelName');
                $eventName = $request->input('eventName');

                if ($b['user_type'] == "astrologer") {
                    $this->sendFirstMessageEnd($id, $request, $astrologer);
                    event(new EndCalls($b, $channelName, $eventName));
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $customer->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],
                    //         'data' => [
                    //             'type' => "chat-end",
                    //             'user_type' => "customer",
                    //             'communicationId' => $id,
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $customer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    // $customerFCMService2 = new CustomerFCMService();
                    // $customerFCMService2->sendMessage($messageData);

                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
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
                            curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                } elseif ($b['user_type'] == "customer") {
                    $this->sendFirstMessageEnd($id, $request, $astrologer);
                    event(new EndCalls($b, $channelName, $eventName));
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $astrologer->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],
                    //         'data' => [
                    //             'type' => "chat-end",
                    //             'communicationId' => $id,
                    //             'user_type' => "astrologer",
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $astrologer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    // $astrologerFCMService = new AstrologerFCMService();
                    // $astrologerFCMService->sendMessage($messageData);

                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    // dd(   $communicationWait);
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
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
                            curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    private function sendFirstMessageEnd($id, $request, $astrologer)
    {
        if ($request->user_type == "astrologer") {
            $common1 = Communication::find($id);
            $userListInfo = UserInfo::where('id', $common1->info_id)->first();
            $attachment = null;
            $attachment_title = null;
            $astrologerMessage = Chatify::newMessage([
                'from_id' => $common1->astrologer_id,
                'to_id' => $common1->user_id,
                'body' => $astrologer->display_name . 'Ended the Chat' ?? $astrologer->name . 'Ended the Chat',
                'attachment' => $attachment
                    ? json_encode([
                        'new_name' => $attachment,
                        'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                        'type' => 'image',
                    ])
                    : null,
            ]);

            if ($common1->astrologer_id != $common1->user_id) {
                $astrologerMessageData = [
                    'id' => $astrologerMessage->id,
                    'from_id' => $common1->astrologer_id,
                    'to_id' => $common1->user_id,
                    'attachment' => $attachment,
                    'message' => $astrologer->display_name ?? $astrologer->name . 'Ended the Chat',
                    'reference_id' => $request->input('reference_id'),
                    'chat_info_id' => $common1->info_id,
                    'timeAgo' => "1 second ago",
                    'created_at' => date('Y-m-d H:i:s'),
                    'isSender' => true,
                    'message_type' => "bot",
                    'seen' => null,
                ];

                Chatify::push("private-chatify." . $common1->user_id, 'messaging', [
                    'from_id' => $common1->astrologer_id,
                    'to_id' => $common1->user_id,
                    'message' => Chatify::messageCard($astrologerMessageData, true),
                ]);

                DB::table('ch_messages')
                    ->where('id', $astrologerMessage->id)
                    ->update([
                        'reference_id' => $request->input('reference_id'),
                        'chat_info_id' => $common1->info_id,
                        'body' => $astrologer->display_name . 'Ended the Chat' ?? $astrologer->name . 'Ended the Chat',
                        'message_type' => "bot",
                    ]);
            }
        } else {
            $common1 = Communication::find($id);
            $userListInfo = UserInfo::where('id', $common1->info_id)->first();
            $attachment = null;
            $attachment_title = null;
            $astrologerMessage = Chatify::newMessage([
                'from_id' => $common1->astrologer_id,
                'to_id' => $common1->user_id,
                'body' => $userListInfo->first_name . ' ' . $userListInfo->last_name . 'Ended the Chat',
                'attachment' => $attachment
                    ? json_encode([
                        'new_name' => $attachment,
                        'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                        'type' => 'image',
                    ])
                    : null,
            ]);

            if ($common1->astrologer_id != $common1->user_id) {
                $astrologerMessageData = [
                    'id' => $astrologerMessage->id,
                    'from_id' => $common1->astrologer_id,
                    'to_id' => $common1->user_id,
                    'attachment' => $attachment,
                    'message' => $userListInfo->first_name . ' ' . $userListInfo->last_name . 'Ended the Chat',
                    'reference_id' => $request->input('reference_id'),
                    'chat_info_id' => $common1->info_id,
                    'timeAgo' => "1 second ago",
                    'created_at' => date('Y-m-d H:i:s'),
                    'isSender' => true,
                    'message_type' => "bot",
                    'seen' => null,
                ];

                Chatify::push("private-chatify." . $common1->user_id, 'messaging', [
                    'from_id' => $common1->astrologer_id,
                    'to_id' => $common1->user_id,
                    'message' => Chatify::messageCard($astrologerMessageData, true),
                ]);

                DB::table('ch_messages')
                    ->where('id', $astrologerMessage->id)
                    ->update([
                        'reference_id' => $request->input('reference_id'),
                        'chat_info_id' => $common1->info_id,
                        'body' => $userListInfo->first_name . ' ' . $userListInfo->last_name . ' Ended the Chat',
                        'message_type' => "bot",
                    ]);
            }
        }
    }

    public function endByCall(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'communication_id' => 'required',
                    // 'call_duration' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                // $call_duration = $request->input('call_duration');
                $communication2 = Communication::where('id', $id)
                    ->where('total_price', '!=', 0)
                    ->first();
                if ($communication2->end_time) {
                    return response()->json(['status' => false, 'message' => 'Already call complete']);
                }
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
                            ->where('id', $comm->id)
                            ->orderBy('id', 'DESC') // ensure it's not the same communication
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
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            Communication::where('astrologer_id', $communication2->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => $wait_t,
                                ]);

                            $newWaitTime = $comm->id;
                        }
                    }

                    // if ($call_duration < 5 && $call_duration >= 0) {
                    //     $call_duration = 5; // Set duration to 1 minute
                    //     }
                    //     // dd($call_duration);
                    // $commDurationTime = $call_duration * $communication2->total_price;
                    // // dd($commDurationTime);
                    // Communication::where('id', $id)->update([
                    //     'start_time' => now()->subMinutes($request->input('call_duration')),
                    //     'end_time' => now(),
                    //     'duration_time' => $call_duration,
                    //     'total_price' => $commDurationTime,
                    //     'call_count' => 0,
                    // ]);

                    $endTime = now();
                    $startTime = $communication2->start_time;
                    $durationInSeconds = $endTime->diffInSeconds($startTime);

                    // Calculate the duration in minutes and round up to the nearest minute
                    $durationtotal = ceil($durationInSeconds / 60);
                    // // Calculate the duration in minutes
                    // $durationtotal = $endTime->diffInMinutes($startTime);

                    // if ($durationtotal < 5 && $durationtotal >= 0) {
                    //     $durationtotal = 5; // Set duration to 1 minute
                    //     }
                    $commDurationTime = $durationtotal * $communication2->total_price;
                    Communication::where('id', $id)->update([
                        'end_time' => $endTime,
                        'duration_time' => $durationtotal,
                        'total_price' => $commDurationTime,
                        'call_count' => 0,
                    ]);

                    Communication::where('id', $id)->update([
                        'order_count' => 1,
                    ]);

                    Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');
                    $communication = Communication::where('id', $id)->first();

                    $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $communication->astrologer_id)
                        ->select('users.*', 'astrologers.display_name', 'astrologers.commision_percentage')
                        ->first();
                    $customer = User::where('id', $communication->user_id)->first();
                    $wallet = Wallet::where('user_id', $communication->user_id)
                        ->orderBy('id', 'DESC')
                        ->first();
                    // Calculate payment

                    // dd($customer->device_token,$astrologer->device_token);
                    $price = $communication->total_price;
                    $newTotalValue = ($wallet->total_value ?? 0) - $price;
                    $randomNumber = Str::random(10);
                    // Create payment record
                    $payment = Wallet::create([
                        'user_id' => $customer->id,
                        'astrologer_id' => $astrologer->id,
                        'payment_type' => 'debit',
                        'value' => $price,
                        'is_success' => 1,
                        'total_value' => $newTotalValue,
                        'payment_id' => 'Call-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
                        'remark' => 'Call with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
                    ]);

                    $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                        ->whereNotNull('customer_d_id')
                        ->orderBy('id', 'DESC')
                        ->first();

                    // $price22 = $communication->total_price;
                    // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
                    // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
                    // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
                    // $price2 = ($price22 * $totalPercentAstrologer) / 100;

                    $price22 = $communication->total_price;
                    $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
                    $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                    // dd($astrologer->commision_percentage,$price22,$price2,);
                    $payment2 = Wallet::create([
                        'customer_d_id' => $customer->id,
                        'astrologer_id' => $communication2->astrologer_id,
                        'payment_type' => 'credit',
                        'value' => $price2,
                        'is_success' => 1,
                        'total_value' => $newTotalValue2,
                        'payment_id' => $payment->payment_id,
                        'remark' => 'Call with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                    ]);
                }
                $userListInfo = UserInfo::where('id', $communication->info_id)->first();
                $b = [
                    'communication_id' => $request->input('communication_id', ''),
                    'user_type' => $request->input('user_type', ''),
                ];
                $channelName = $request->input('channelName');
                $eventName = $request->input('eventName');

                if ($b['user_type'] == "astrologer") {
                    event(new EndCalls($b, $channelName, $eventName));
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $customer->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],
                    //         'data' => [
                    //             'type' => "call-end",
                    //             'user_type' => "customer",
                    //             'communicationId' => $id,
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $customer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    // $customerFCMService2 = new CustomerFCMService();
                    // $customerFCMService2->sendMessage($messageData);
                    // sleep(10);

                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];

                            // $messageData = [
                            //     'message' => [
                            //         'token' => $astrologer->device_token,
                            //         'notification' => [
                            //                 'title' => 'Jyotish',
                            //                 'body' => 'You have a new message'
                            //             ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }

                        // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        // $customer = User::where('id', $communicationWait->user_id)->first();
                        // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($customer && !empty($customer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $customer->device_token,
                            //         'notification' => [
                            //                 'title' => 'Jyotish',
                            //                 'body' => 'You have a new message'
                            //             ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                } elseif ($b['user_type'] == "customer") {
                    event(new EndCalls($b, $channelName, $eventName));
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $astrologer->device_token,
                    //         'notification' => [
                    //                 'title' => 'Jyotish',
                    //                 'body' => 'You have a new message'
                    //             ],
                    //         'data' => [
                    //             'type' => "call-end",
                    //             'communicationId' => $id,
                    //             'user_type' => "astrologer",
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $astrologer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    // $astrologerFCMService = new AstrologerFCMService();
                    // $astrologerFCMService->sendMessage($messageData);

                    // sleep(10);
                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    // dd(   $communicationWait);
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $astrologer->device_token,
                            //         'notification' => [
                            //             'title' => 'Jyotish',
                            //             'body' => 'You have a new message'
                            //         ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }

                        // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        // $customer = User::where('id', $communicationWait->user_id)->first();
                        // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($customer && !empty($customer->device_token)) {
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
                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $customer->device_token,
                            //         'notification' => [
                            //             'title' => 'Jyotish',
                            //             'body' => 'You have a new message'
                            //         ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
             \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }



    //  public function endByChatNew2(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $rules = [
    //                 'communication_id' => 'required',
    //                 // 'chat_duration' => 'required',
    //             ];
    //             $validation = Validator::make($request->all(), $rules);

    //             if ($validation->fails()) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'errors' => $validation->errors(),
    //                 ]);
    //             }
    //             $id = $request->input('communication_id');
    //             // $chat_duration = $request->input('chat_duration');
    //                  $freeChat = FreeChatPrice::first();
    //                 $free_chat_price = (int) $freeChat->price ?? 0;
    //             $communication1 = Communication::where('id', $id)->first();
    //             if ($communication1->total_price ==  $free_chat_price ) {
    //                 $communicationfree = Communication::where('id', $id)
    //                     ->where('total_price', $free_chat_price )
    //                     ->first();
    //                 if ($communicationfree->end_time) {
    //                     return response()->json(['status' => false, 'message' => 'Already chat complete']);
    //                 }
    //                 if ($communicationfree) {
    //                         $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communicationfree->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->get();
    //                         $newWaitTime = '';
    //                         foreach ($communicationsWithOrderCountZero as $key => $comm) {
    //                             $commWallet = Wallet::where('user_id', $comm->user_id)
    //                                 ->where('is_success', 1)
    //                                 ->orderBy('id', 'DESC')
    //                                 ->first();

    //                             $co = Communication::where('astrologer_id', $communicationfree->astrologer_id)
    //                                 ->where('order_count', 1)
    //                                 ->where('id', $comm->id)
    //                                 ->orderBy('id', 'DESC') // ensure it's not the same communication
    //                                 ->first();

    //                             if ($co) {
    //                                 $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                                 Communication::where('astrologer_id', $communicationfree->astrologer_id)
    //                                     ->where('order_count', 0)
    //                                     ->where('id', $comm->id)
    //                                     ->update([
    //                                         'wait_time' => $newWaitTime,
    //                                     ]);
    //                             }
    //                             if ($key == 1) {
    //                                 Communication::where('astrologer_id', $communicationfree->astrologer_id)
    //                                     ->where('order_count', 0)
    //                                     ->where('id', $comm->id)
    //                                     ->update([
    //                                         'wait_time' => 0,
    //                                     ]);
    //                                 $newWaitTime = $comm->id;
    //                             }

    //                             if ($key > 1) {
    //                                 $co1 = Communication::where('id', $newWaitTime)
    //                                     ->orderBy('id', 'DESC')
    //                                     ->first();
    //                                 $wait_t = $co1->wait_time + $co1->duration_time;

    //                                 Communication::where('astrologer_id', $communicationfree->astrologer_id)
    //                                     ->where('order_count', 0)
    //                                     ->where('id', $comm->id)
    //                                     ->update([
    //                                         'wait_time' => $wait_t,
    //                                     ]);

    //                                 $newWaitTime = $comm->id;
    //                             }
    //                         }

    //                         // dd($chat_duration);

    //                         $endTime = now();
    //                         // dd(   $endTime);
    //                         $startTime = $communicationfree->start_time;
    //                         $durationInSeconds = $endTime->diffInSeconds($startTime);

    //                         // Calculate the duration in minutes and round up to the nearest minute
    //                         $durationtotal = ceil($durationInSeconds / 60);
    //                         $duration_time = $communicationfree->duration_time;
    //                         // Calculate the duration in minutes
    //                         if ($durationtotal >= $duration_time) {
    //                             $durationtotal = $duration_time;
    //                         }
    //                         // Calculate the duration in minutes
    //                         // $durationtotal = $endTime->diffInMinutes($startTime);

    //                         if ($durationtotal < 3 && $durationtotal >= 0) {
    //                             $durationtotal = 3; // Set duration to 1 minute
    //                         }
    //                         // $commDurationTime = $durationtotal * $communicationfree->total_price;
    //                          $commDurationTime = $communicationfree->total_price;
    //                         Communication::where('id', $id)->update([
    //                             'end_time' => $endTime,
    //                             'duration_time' => $durationtotal,
    //                             'total_price' => $commDurationTime,
    //                             'call_count' => 0,
    //                             'order_count' => 1,
    //                         ]);

    //                         // Communication::where('id', $id)->update([
    //                         //     'order_count' => 1,
    //                         // ]);

    //                         Astrologer::where('user_id', $communicationfree->astrologer_id)->increment('order_count');
    //                         $communication = Communication::where('id', $id)->first();

    //                         $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //                             ->where('users.id', $communication->astrologer_id)
    //                             ->select('users.*', 'astrologers.commision_percentage')
    //                             ->first();
    //                         $customer = User::where('id', $communication->user_id)->first();
    //                         $wallet = Wallet::where('user_id', $communication->user_id)
    //                             ->orderBy('id', 'DESC')
    //                             ->first();
    //                         // Calculate payment

    //                         // dd($customer->device_token,$astrologer->device_token);
    //                         $price = $communication->total_price;
    //                         $userInfoId = $communication->info_id;
    //                         $communicationId = $id;
    //                         $newTotalValue = ($wallet->total_value ?? 0) - $price;
    //                         $randomNumber = Str::random(10);
    //                         // Create payment record


    //                         $check = Wallet::where('communication_id', $communicationId)->exists();
    //                         \Log::info('Latest Communication ID: ' . ($check->communication_id ?? 'NULL') . ' | Current: ' . $communicationId);
    //                         if (!$check ){
    //                             $payment = Wallet::create([
    //                                 'communication_id' => $communicationId,
    //                                 'user_id' => $customer->id,
    //                                 'astrologer_id' => $astrologer->id,
    //                                 'payment_type' => 'debit',
    //                                 'value' => $price,
    //                                 'user_info_id' => $userInfoId,
    //                                 'is_success' => 1,
    //                                 'wallet_deducted' => $price,
    //                                 'total_value' => $newTotalValue,
    //                                 'payment_id' => 'chat-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
    //                                 'remark' => 'chat with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
    //                             ]);

    //                             $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
    //                                 ->whereNotNull('customer_d_id')
    //                                 ->orderBy('id', 'DESC')
    //                                 ->first();

    //                             // $price2 = $communication->total_price;

    //                             // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
    //                             // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
    //                             // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
    //                             // $price2 = ($price22 * $totalPercentAstrologer) / 100;

    //                             $price22 = $communication->total_price;
    //                             $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
    //                             $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
    //                             // dd(  $astrologer->commision_percentage,$price22);
    //                             $payment2 = Wallet::create([
    //                                 'communication_id' => $communicationId,
    //                                 'customer_d_id' => $customer->id,
    //                                 'astrologer_id' => $communicationfree->astrologer_id,
    //                                 'payment_type' => 'credit',
    //                                 'value' => $price2,
    //                                 'user_info_id' => $userInfoId,
    //                                 'wallet_deducted' => $price2,
    //                                 'is_success' => 1,
    //                                 'total_value' => $newTotalValue2,
    //                                 'payment_id' => $payment->payment_id,
    //                                 'remark' => 'chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
    //                             ]);

    //                             User::where('id', $customer->id)->update([
    //                                 'is_flag_free' => 1,
    //                             ]);
    //                         }
    //                     }
    //             } else
    //             {
    //                     $communication2 = Communication::where('id', $id)
    //                         ->where('total_price', '!=', 0)
    //                         ->first();
    //                     if ($communication2->end_time) {
    //                         return response()->json(['status' => false, 'message' => 'Already chat complete']);
    //                     }
    //                     if ($communication2) {
    //                         $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication2->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->get();
    //                         $newWaitTime = '';
    //                         foreach ($communicationsWithOrderCountZero as $key => $comm) {
    //                             $commWallet = Wallet::where('user_id', $comm->user_id)
    //                                 ->where('is_success', 1)
    //                                 ->orderBy('id', 'DESC')
    //                                 ->first();

    //                             $co = Communication::where('astrologer_id', $communication2->astrologer_id)
    //                                 ->where('order_count', 1)
    //                                 ->where('id', $comm->id)
    //                                 ->orderBy('id', 'DESC') // ensure it's not the same communication
    //                                 ->first();

    //                             if ($co) {
    //                                 $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                                 Communication::where('astrologer_id', $communication2->astrologer_id)
    //                                     ->where('order_count', 0)
    //                                     ->where('id', $comm->id)
    //                                     ->update([
    //                                         'wait_time' => $newWaitTime,
    //                                     ]);
    //                             }
    //                             if ($key == 1) {
    //                                 Communication::where('astrologer_id', $communication2->astrologer_id)
    //                                     ->where('order_count', 0)
    //                                     ->where('id', $comm->id)
    //                                     ->update([
    //                                         'wait_time' => 0,
    //                                     ]);
    //                                 $newWaitTime = $comm->id;
    //                             }

    //                             if ($key > 1) {
    //                                 $co1 = Communication::where('id', $newWaitTime)
    //                                     ->orderBy('id', 'DESC')
    //                                     ->first();
    //                                 $wait_t = $co1->wait_time + $co1->duration_time;

    //                                 Communication::where('astrologer_id', $communication2->astrologer_id)
    //                                     ->where('order_count', 0)
    //                                     ->where('id', $comm->id)
    //                                     ->update([
    //                                         'wait_time' => $wait_t,
    //                                     ]);

    //                                 $newWaitTime = $comm->id;
    //                             }
    //                         }

    //                         $endTime = now();
    //                         $startTime = $communication2->start_time;
    //                         $durationInSeconds = $endTime->diffInSeconds($startTime);

    //                         // Calculate the duration in minutes and round up to the nearest minute
    //                         $durationtotal = ceil($durationInSeconds / 60);
    //                         if( $durationtotal == 0){
    //                             $durationtotal = 1;
    //                         }
    //                         $duration_time = $communication2->duration_time;
    //                         // Calculate the duration in minutes
    //                         if ($durationtotal >= $duration_time) {
    //                             $durationtotal = $duration_time;
    //                         }
    //                         // Calculate the duration in minutes
    //                         // $durationtotal = $endTime->diffInMinutes($startTime);

    //                         // if ($durationtotal < 5 && $durationtotal >= 0) {
    //                         //     $durationtotal = 5; // Set duration to 1 minute
    //                         //     }
    //                         $commDurationTime = $durationtotal * $communication2->total_price;
    //                         Communication::where('id', $id)->update([
    //                             'end_time' => $endTime,
    //                             'duration_time' => $durationtotal,
    //                             'total_price' => $commDurationTime,
    //                             'call_count' => 0,
    //                             'order_count' => 1,
    //                         ]);

    //                         // Communication::where('id', $id)->update([
    //                         //     'order_count' => 1,
    //                         // ]);

    //                         Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');
    //                         $communication = Communication::where('id', $id)->first();

    //                         $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //                             ->where('users.id', $communication->astrologer_id)
    //                             ->select('users.*', 'astrologers.commision_percentage')
    //                             ->first();
    //                         $customer = User::where('id', $communication->user_id)->first();
    //                         $wallet = Wallet::where('user_id', $communication->user_id)
    //                             ->orderBy('id', 'DESC')
    //                             ->first();
    //                         // Calculate payment

    //                         // dd($customer->device_token,$astrologer->device_token);
    //                         $price = $communication->total_price;
    //                         $userInfoId = $communication->info_id;
    //                         $communicationId = $id;
    //                         $newTotalValue = ($wallet->total_value ?? 0) - $price;
    //                         $randomNumber = Str::random(10);
    //                         // Create payment record

    //                         $check = Wallet::where('communication_id', $communicationId)->exists();
    //                         \Log::info('Latest Communication ID: ' . ($check->communication_id ?? 'NULL') . ' | Current: ' . $communicationId);
    //                             if (!$check ){
    //                                 $payment = Wallet::create([
    //                                     'communication_id' => $communicationId,
    //                                     'user_id' => $customer->id,
    //                                     'astrologer_id' => $astrologer->id,
    //                                     'payment_type' => 'debit',
    //                                     'value' => $price,
    //                                     'user_info_id' => $userInfoId,
    //                                     'wallet_deducted' => $price,
    //                                     'is_success' => 1,
    //                                     'total_value' => $newTotalValue,
    //                                     'payment_id' => 'chat-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
    //                                     'remark' => 'chat with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
    //                                 ]);

    //                                 $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
    //                                     ->whereNotNull('customer_d_id')
    //                                     ->orderBy('id', 'DESC')
    //                                     ->first();

    //                                 // $price2 = $communication->total_price;
    //                                 // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
    //                                 // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
    //                                 // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
    //                                 // $price2 = ($price22 * $totalPercentAstrologer) / 100;
    //                                 $price22 = $communication->total_price;
    //                                 $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
    //                                 $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
    //                                 // dd(  $astrologer->commision_percentage,$price22);
    //                                 $payment2 = Wallet::create([
    //                                     'communication_id' => $communicationId,
    //                                     'customer_d_id' => $customer->id,
    //                                     'astrologer_id' => $communication2->astrologer_id,
    //                                     'payment_type' => 'credit',
    //                                     'value' => $price2,
    //                                     'user_info_id' => $userInfoId,
    //                                     'wallet_deducted' => $price2,
    //                                     'is_success' => 1,
    //                                     'total_value' => $newTotalValue2,
    //                                     'payment_id' => $payment->payment_id,
    //                                     'remark' => 'chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
    //                                 ]);

    //                                 //  User::where('id',$customer->id)->update([
    //                                 //     'is_flag_free' => 1
    //                                 // ]);
    //                             }
    //                     }
    //             }

    //             $userListInfo = UserInfo::where('id', $communication->info_id)->first();
    //             if ($request->user_type == "astrologer") {
    //                 $this->sendFirstMessageEnd($id, $request, $astrologer);

    //                 $messageData = [
    //                     'message' => [
    //                         'token' => $customer->device_token,
    //                         'notification' => [
    //                             'title' => 'Jyotish',
    //                             'body' => 'You have a new message',
    //                         ],
    //                         'data' => [
    //                             'type' => "chat-end",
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
    //                         'android' => [
    //                             'priority' => 'high',
    //                         ],
    //                         'apns' => [
    //                             'payload' => [
    //                                 'aps' => [
    //                                     'alert' => [
    //                                         'type' => "chat-end",
    //                                         'user_type' => "customer",
    //                                         'communicationId' => $id,
    //                                         'info_id' => (string) $communication->info_id,
    //                                         'astrologerId' => (string) $communication->astrologer_id,
    //                                         'customerId' => (string) $communication->user_id,
    //                                         'image' => $customer->avatar,
    //                                         'orderId' => $communication->order_id,
    //                                         'name' => $astrologer->display_name ?? $astrologer->name,
    //                                         'duration' => $communication->duration_time,
    //                                         'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
    //                                         'dob' => $userListInfo->dob,
    //                                         'dob_place' => $userListInfo->dob_place,
    //                                         'gender' => $userListInfo->gender,
    //                                         'dob_time' => $userListInfo->dob_time,
    //                                         'lon' => $userListInfo->lon,
    //                                         'lat' => $userListInfo->lat,
    //                                         'rashi' => $userListInfo->rashi ?? "",
    //                                     ],
    //                                     'content-available' => 1,
    //                                 ],
    //                             ],
    //                         ],
    //                     ],
    //                 ];
    //                 // $messageData = [
    //                 //     'message' => [
    //                 //         'token' => $customer->device_token,
    //                 //         'notification' => [
    //                 //             'title' => 'Jyotish',
    //                 //             'body' => 'You have a new message'
    //                 //         ],
    //                 //         'data' => [
    //                 //             'type' => "chat-end",
    //                 //             'user_type' => "customer",
    //                 //             'communicationId' => $id,
    //                 //             'info_id' => (string) $communication->info_id,
    //                 //             'astrologerId' => (string) $communication->astrologer_id,
    //                 //             'customerId' => (string) $communication->user_id,
    //                 //             'image' => $customer->avatar,
    //                 //             'orderId' => $communication->order_id,
    //                 //             'name' => ($astrologer->display_name ?? $astrologer->name),
    //                 //             'duration' => $communication->duration_time,
    //                 //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
    //                 //             'dob' => $userListInfo->dob,
    //                 //             'dob_place' => $userListInfo->dob_place,
    //                 //             'gender' => $userListInfo->gender,
    //                 //             'dob_time' => $userListInfo->dob_time,
    //                 //             'lon' => $userListInfo->lon,
    //                 //             'lat' => $userListInfo->lat,
    //                 //             'rashi' => $userListInfo->rashi ?? "",
    //                 //         ]
    //                 //     ]
    //                 // ];
    //                 $customerFCMService2 = new CustomerFCMService();
    //                 $customerFCMService2->sendMessage($messageData);

    //                 $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
    //                     ->orderBy('id', 'asc')
    //                     ->whereNull('end_time')
    //                     ->first();
    //                 if ($communicationWait) {
    //                     $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
    //                     $customer = User::where('id', $communicationWait->user_id)->first();
    //                     $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
    //                     if ($astrologer && !empty($astrologer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             'message' => [
    //                                 'token' => $astrologer->device_token,
    //                                 'notification' => [
    //                                     'title' => 'Jyotish',
    //                                     'body' => 'You have a new message',
    //                                 ],
    //                                 'data' => [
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
    //                                 'android' => [
    //                                     'priority' => 'high',
    //                                 ],
    //                                 'apns' => [
    //                                     'payload' => [
    //                                         'aps' => [
    //                                             'alert' => [
    //                                                 'type' => 'accept' . '-' . $communicationWait->type,
    //                                                 'communicationId' => (string) $communicationWait->id,
    //                                                 'info_id' => (string) $communicationWait->info_id,
    //                                                 'astrologerId' => (string) $communicationWait->astrologer_id,
    //                                                 'customerId' => (string) $communicationWait->user_id,
    //                                                 'duration' => $communicationWait->duration_time,
    //                                                 'lon' => $UserInfo->lon ?? "",
    //                                                 'lat' => $UserInfo->lat ?? "",
    //                                                 'rashi' => $UserInfo->rashi ?? "",
    //                                                 'OrderId' => (string) $communicationWait->order_id,
    //                                                 'DOB' => $UserInfo->dob,
    //                                                 'POB' => $UserInfo->dob_place,
    //                                                 'TOB' => $UserInfo->dob_time,
    //                                                 'gender' => $UserInfo->gender,
    //                                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                                                 'is_freechat' => (string) $communicationWait->is_freechat,
    //                                                 'customerImage' => $customer->avatar,
    //                                             ],
    //                                             'content-available' => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];
    //                         // $messageData = [
    //                         //     'message' => [
    //                         //         'token' => $astrologer->device_token,
    //                         //         'notification' => [
    //                         //                 'title' => 'Jyotish',
    //                         //                 'body' => 'You have a new message'
    //                         //             ],

    //                         //         'data' => [
    //                         //             'type' => 'accept' . '-' . $communicationWait->type,
    //                         //             'communicationId' => (string) $communicationWait->id,
    //                         //             'info_id' => (string) $communicationWait->info_id,
    //                         //             'astrologerId' => (string) $communicationWait->astrologer_id,
    //                         //             'customerId' => (string) $communicationWait->user_id,
    //                         //             'duration' => $communicationWait->duration_time,
    //                         //             'lon' => $UserInfo->lon ?? "",
    //                         //             'lat' => $UserInfo->lat ?? "",
    //                         //             'rashi' => $UserInfo->rashi ?? "",
    //                         //             'OrderId' => (string) $communicationWait->order_id,
    //                         //             'DOB' => $UserInfo->dob,
    //                         //             'POB' => $UserInfo->dob_place,
    //                         //             'TOB' => $UserInfo->dob_time,
    //                         //             'gender' => $UserInfo->gender,
    //                         //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                         //             'is_freechat' => (string) $communicationWait->is_freechat,
    //                         //             'customerImage' => $customer->avatar
    //                         //         ]
    //                         //     ]
    //                         // ];

    //                         $astrologerFCMService = new AstrologerFCMService();
    //                         $astrologerFCMService->sendMessage($messageData);
    //                     }

    //                     // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
    //                     // $customer = User::where('id', $communicationWait->user_id)->first();
    //                     // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
    //                     if ($customer && !empty($customer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             'message' => [
    //                                 'token' => $customer->device_token,
    //                                 'notification' => [
    //                                     'title' => 'Jyotish',
    //                                     'body' => 'You have a new message',
    //                                 ],
    //                                 'data' => [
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
    //                                 'android' => [
    //                                     'priority' => 'high',
    //                                 ],
    //                                 'apns' => [
    //                                     'payload' => [
    //                                         'aps' => [
    //                                             'alert' => [
    //                                                 'type' => 'accept' . '-' . $communicationWait->type,
    //                                                 'communicationId' => (string) $communicationWait->id,
    //                                                 'info_id' => (string) $communicationWait->info_id,
    //                                                 'astrologerId' => (string) $communicationWait->astrologer_id,
    //                                                 'customerId' => (string) $communicationWait->user_id,
    //                                                 'duration' => $communicationWait->duration_time,
    //                                                 'lon' => $UserInfo->lon ?? "",
    //                                                 'lat' => $UserInfo->lat ?? "",
    //                                                 'rashi' => $UserInfo->rashi ?? "",
    //                                                 'OrderId' => (string) $communicationWait->order_id,
    //                                                 'DOB' => $UserInfo->dob,
    //                                                 'POB' => $UserInfo->dob_place,
    //                                                 'TOB' => $UserInfo->dob_time,
    //                                                 'gender' => $UserInfo->gender,
    //                                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                                                 'is_freechat' => (string) $communicationWait->is_freechat,
    //                                                 'customerImage' => $customer->avatar,
    //                                             ],
    //                                             'content-available' => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];
    //                         // $messageData = [
    //                         //     'message' => [
    //                         //         'token' => $customer->device_token,
    //                         //         'notification' => [
    //                         //                 'title' => 'Jyotish',
    //                         //                 'body' => 'You have a new message'
    //                         //             ],

    //                         //         'data' => [
    //                         //             'type' => 'accept' . '-' . $communicationWait->type,
    //                         //             'communicationId' => (string) $communicationWait->id,
    //                         //             'info_id' => (string) $communicationWait->info_id,
    //                         //             'astrologerId' => (string) $communicationWait->astrologer_id,
    //                         //             'customerId' => (string) $communicationWait->user_id,
    //                         //             'duration' => $communicationWait->duration_time,
    //                         //             'lon' => $UserInfo->lon ?? "",
    //                         //             'lat' => $UserInfo->lat ?? "",
    //                         //             'rashi' => $UserInfo->rashi ?? "",
    //                         //             'OrderId' => (string) $communicationWait->order_id,
    //                         //             'DOB' => $UserInfo->dob,
    //                         //             'POB' => $UserInfo->dob_place,
    //                         //             'TOB' => $UserInfo->dob_time,
    //                         //             'gender' => $UserInfo->gender,
    //                         //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                         //             'is_freechat' => (string) $communicationWait->is_freechat,
    //                         //             'customerImage' => $customer->avatar
    //                         //         ]
    //                         //     ]
    //                         // ];

    //                         $customerFCMService2 = new CustomerFCMService();
    //                         $customerFCMService2->sendMessage($messageData);
    //                     }
    //                 }
    //             } elseif ($request->user_type == "customer") {
    //                 $this->sendFirstMessageEnd($id, $request, $astrologer);

    //                 $messageData = [
    //                     'message' => [
    //                         'token' => $astrologer->device_token,
    //                         'notification' => [
    //                             'title' => 'Jyotish',
    //                             'body' => 'You have a new message',
    //                         ],
    //                         'data' => [
    //                             'type' => "chat-end",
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
    //                         'android' => [
    //                             'priority' => 'high',
    //                         ],
    //                         'apns' => [
    //                             'payload' => [
    //                                 'aps' => [
    //                                     'alert' => [
    //                                         'type' => "chat-end",
    //                                         'communicationId' => $id,
    //                                         'user_type' => "astrologer",
    //                                         'info_id' => (string) $communication->info_id,
    //                                         'astrologerId' => (string) $communication->astrologer_id,
    //                                         'customerId' => (string) $communication->user_id,
    //                                         'image' => $astrologer->avatar,
    //                                         'orderId' => $communication->order_id,
    //                                         'name' => $astrologer->display_name ?? $astrologer->name,
    //                                         'duration' => $communication->duration_time,
    //                                         'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
    //                                         'dob' => $userListInfo->dob,
    //                                         'dob_place' => $userListInfo->dob_place,
    //                                         'gender' => $userListInfo->gender,
    //                                         'dob_time' => $userListInfo->dob_time,
    //                                         'lon' => $userListInfo->lon,
    //                                         'lat' => $userListInfo->lat,
    //                                         'rashi' => $userListInfo->rashi ?? "",
    //                                     ],
    //                                     'content-available' => 1,
    //                                 ],
    //                             ],
    //                         ],
    //                     ],
    //                 ];
    //                 // $messageData = [
    //                 //     'message' => [
    //                 //         'token' => $astrologer->device_token,
    //                 //         'notification' => [
    //                 //             'title' => 'Jyotish',
    //                 //             'body' => 'You have a new message'
    //                 //         ],
    //                 //         'data' => [
    //                 //             'type' => "chat-end",
    //                 //             'communicationId' => $id,
    //                 //             'user_type' => "astrologer",
    //                 //             'info_id' => (string) $communication->info_id,
    //                 //             'astrologerId' => (string) $communication->astrologer_id,
    //                 //             'customerId' => (string) $communication->user_id,
    //                 //             'image' => $astrologer->avatar,
    //                 //             'orderId' => $communication->order_id,
    //                 //             'name' => ($astrologer->display_name ?? $astrologer->name),
    //                 //             'duration' => $communication->duration_time,
    //                 //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
    //                 //             'dob' => $userListInfo->dob,
    //                 //             'dob_place' => $userListInfo->dob_place,
    //                 //             'gender' => $userListInfo->gender,
    //                 //             'dob_time' => $userListInfo->dob_time,
    //                 //             'lon' => $userListInfo->lon,
    //                 //             'lat' => $userListInfo->lat,
    //                 //             'rashi' => $userListInfo->rashi ?? "",
    //                 //         ]
    //                 //     ]
    //                 // ];
    //                 $astrologerFCMService = new AstrologerFCMService();
    //                 $astrologerFCMService->sendMessage($messageData);

    //                 $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
    //                     ->orderBy('id', 'asc')
    //                     ->whereNull('end_time')
    //                     ->first();
    //                 // dd(   $communicationWait);
    //                 if ($communicationWait) {
    //                     $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
    //                     $customer = User::where('id', $communicationWait->user_id)->first();
    //                     $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
    //                     if ($astrologer && !empty($astrologer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             'message' => [
    //                                 'token' => $astrologer->device_token,
    //                                 'notification' => [
    //                                     'title' => 'Jyotish',
    //                                     'body' => 'You have a new message',
    //                                 ],
    //                                 'data' => [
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
    //                                 'android' => [
    //                                     'priority' => 'high',
    //                                 ],
    //                                 'apns' => [
    //                                     'payload' => [
    //                                         'aps' => [
    //                                             'alert' => [
    //                                                 'type' => 'accept' . '-' . $communicationWait->type,
    //                                                 'communicationId' => (string) $communicationWait->id,
    //                                                 'info_id' => (string) $communicationWait->info_id,
    //                                                 'astrologerId' => (string) $communicationWait->astrologer_id,
    //                                                 'customerId' => (string) $communicationWait->user_id,
    //                                                 'duration' => $communicationWait->duration_time,
    //                                                 'lon' => $UserInfo->lon ?? "",
    //                                                 'lat' => $UserInfo->lat ?? "",
    //                                                 'rashi' => $UserInfo->rashi ?? "",
    //                                                 'OrderId' => (string) $communicationWait->order_id,
    //                                                 'DOB' => $UserInfo->dob,
    //                                                 'POB' => $UserInfo->dob_place,
    //                                                 'TOB' => $UserInfo->dob_time,
    //                                                 'gender' => $UserInfo->gender,
    //                                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                                                 'is_freechat' => (string) $communicationWait->is_freechat,
    //                                                 'customerImage' => $customer->avatar,
    //                                             ],
    //                                             'content-available' => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];
    //                         // $messageData = [
    //                         //     'message' => [
    //                         //         'token' => $astrologer->device_token,
    //                         //         'notification' => [
    //                         //             'title' => 'Jyotish',
    //                         //             'body' => 'You have a new message'
    //                         //         ],

    //                         //         'data' => [
    //                         //             'type' => 'accept' . '-' . $communicationWait->type,
    //                         //             'communicationId' => (string) $communicationWait->id,
    //                         //             'info_id' => (string) $communicationWait->info_id,
    //                         //             'astrologerId' => (string) $communicationWait->astrologer_id,
    //                         //             'customerId' => (string) $communicationWait->user_id,
    //                         //             'duration' => $communicationWait->duration_time,
    //                         //             'lon' => $UserInfo->lon ?? "",
    //                         //             'lat' => $UserInfo->lat ?? "",
    //                         //             'rashi' => $UserInfo->rashi ?? "",
    //                         //             'OrderId' => (string) $communicationWait->order_id,
    //                         //             'DOB' => $UserInfo->dob,
    //                         //             'POB' => $UserInfo->dob_place,
    //                         //             'TOB' => $UserInfo->dob_time,
    //                         //             'gender' => $UserInfo->gender,
    //                         //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                         //             'is_freechat' => (string) $communicationWait->is_freechat,
    //                         //             'customerImage' => $customer->avatar
    //                         //         ]
    //                         //     ]
    //                         // ];

    //                         $astrologerFCMService = new AstrologerFCMService();
    //                         $astrologerFCMService->sendMessage($messageData);
    //                     }

    //                     // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
    //                     // $customer = User::where('id', $communicationWait->user_id)->first();
    //                     // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
    //                     if ($customer && !empty($customer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             'message' => [
    //                                 'token' => $customer->device_token,
    //                                 'notification' => [
    //                                     'title' => 'Jyotish',
    //                                     'body' => 'You have a new message',
    //                                 ],
    //                                 'data' => [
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
    //                                 'android' => [
    //                                     'priority' => 'high',
    //                                 ],
    //                                 'apns' => [
    //                                     'payload' => [
    //                                         'aps' => [
    //                                             'alert' => [
    //                                                 'type' => 'accept' . '-' . $communicationWait->type,
    //                                                 'communicationId' => (string) $communicationWait->id,
    //                                                 'info_id' => (string) $communicationWait->info_id,
    //                                                 'astrologerId' => (string) $communicationWait->astrologer_id,
    //                                                 'customerId' => (string) $communicationWait->user_id,
    //                                                 'duration' => $communicationWait->duration_time,
    //                                                 'lon' => $UserInfo->lon ?? "",
    //                                                 'lat' => $UserInfo->lat ?? "",
    //                                                 'rashi' => $UserInfo->rashi ?? "",
    //                                                 'OrderId' => (string) $communicationWait->order_id,
    //                                                 'DOB' => $UserInfo->dob,
    //                                                 'POB' => $UserInfo->dob_place,
    //                                                 'TOB' => $UserInfo->dob_time,
    //                                                 'gender' => $UserInfo->gender,
    //                                                 'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                                                 'is_freechat' => (string) $communicationWait->is_freechat,
    //                                                 'customerImage' => $customer->avatar,
    //                                             ],
    //                                             'content-available' => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];
    //                         // $messageData = [
    //                         //     'message' => [
    //                         //         'token' => $customer->device_token,
    //                         //         'notification' => [
    //                         //             'title' => 'Jyotish',
    //                         //             'body' => 'You have a new message'
    //                         //         ],

    //                         //         'data' => [
    //                         //             'type' => 'accept' . '-' . $communicationWait->type,
    //                         //             'communicationId' => (string) $communicationWait->id,
    //                         //             'info_id' => (string) $communicationWait->info_id,
    //                         //             'astrologerId' => (string) $communicationWait->astrologer_id,
    //                         //             'customerId' => (string) $communicationWait->user_id,
    //                         //             'duration' => $communicationWait->duration_time,
    //                         //             'lon' => $UserInfo->lon ?? "",
    //                         //             'lat' => $UserInfo->lat ?? "",
    //                         //             'rashi' => $UserInfo->rashi ?? "",
    //                         //             'OrderId' => (string) $communicationWait->order_id,
    //                         //             'DOB' => $UserInfo->dob,
    //                         //             'POB' => $UserInfo->dob_place,
    //                         //             'TOB' => $UserInfo->dob_time,
    //                         //             'gender' => $UserInfo->gender,
    //                         //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
    //                         //             'is_freechat' => (string) $communicationWait->is_freechat,
    //                         //             'customerImage' => $customer->avatar
    //                         //         ]
    //                         //     ]
    //                         // ];

    //                         $customerFCMService2 = new CustomerFCMService();
    //                         $customerFCMService2->sendMessage($messageData);
    //                     }
    //                 }
    //             }

    //             return response()->json([
    //                 'status' => true,
    //                 'communication' => $communication,
    //             ]);
    //         } catch (\Exception $e) {
    //             \Log::error('Exception: ' . $e->getMessage());
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     } else {
    //         return response()->json(['status' => false, 'message' => 'Invalid request method']);
    //     }
    // }

       public function endByChatNew2(Request $request)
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
    public function endByChatNew1(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'communication_id' => 'required',
                    // 'chat_duration' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');


                //   $freeChat = FreeChatPrice::first();
                //     $free_chat_price = (int) $freeChat->price ?? 0;
                // $communication1 = Communication::where('id', $id)->first();
                // if ($communication1->total_price ==  $free_chat_price ) {
                //     $communicationfree = Communication::where('id', $id)
                //         ->where('total_price', $free_chat_price )
                //         ->first();
                //     if ($communicationfree->end_time) {
                //         return response()->json(['status' => false, 'message' => 'Already chat complete']);
                //     }
                // $chat_duration = $request->input('chat_duration');
                $communication1 = Communication::where('id', $id)->first();
                // dd($communication1->is_freechat);
                  if ($communication1->is_freechat == 1 ) {
                // if ($communication1->total_price == 0 ) {
                    $communicationfree = Communication::where('id', $id)
                        ->where('is_freechat',1 )
                        ->first();
                    if ($communicationfree->end_time != null)  {
                        return response()->json(['status' => false, 'message' => 'Already chat complete']);
                    }
                    if ($communicationfree) {
                            $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communicationfree->astrologer_id)
                                ->where('order_count', 0)
                                ->get();
                            $newWaitTime = '';
                            foreach ($communicationsWithOrderCountZero as $key => $comm) {
                                $commWallet = Wallet::where('user_id', $comm->user_id)
                                    ->where('is_success', 1)
                                    ->orderBy('id', 'DESC')
                                    ->first();

                                $co = Communication::where('astrologer_id', $communicationfree->astrologer_id)
                                    ->where('order_count', 1)
                                    ->where('id', $comm->id)
                                    ->orderBy('id', 'DESC') // ensure it's not the same communication
                                    ->first();

                                if ($co) {
                                    $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                                    Communication::where('astrologer_id', $communicationfree->astrologer_id)
                                        ->where('order_count', 0)
                                        ->where('id', $comm->id)
                                        ->update([
                                            'wait_time' => $newWaitTime,
                                        ]);
                                }
                                if ($key == 1) {
                                    Communication::where('astrologer_id', $communicationfree->astrologer_id)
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
                                    $wait_t = $co1->wait_time + $co1->duration_time;

                                    Communication::where('astrologer_id', $communicationfree->astrologer_id)
                                        ->where('order_count', 0)
                                        ->where('id', $comm->id)
                                        ->update([
                                            'wait_time' => $wait_t,
                                        ]);

                                    $newWaitTime = $comm->id;
                                }
                            }

                            // dd($chat_duration);

                            $endTime = now();
                            // dd(   $endTime);
                            $startTime = $communicationfree->start_time;
                            $durationInSeconds = $endTime->diffInSeconds($startTime);

                            // Calculate the duration in minutes and round up to the nearest minute
                            $durationtotal = ceil($durationInSeconds / 60);
                            $duration_time = $communicationfree->duration_time;
                            // Calculate the duration in minutes
                            if ($durationtotal >= $duration_time) {
                                $durationtotal = $duration_time;
                            }
                            // Calculate the duration in minutes
                            // $durationtotal = $endTime->diffInMinutes($startTime);

                            if ($durationtotal < 3 && $durationtotal >= 0) {
                                $durationtotal = 3; // Set duration to 1 minute
                            }
                            // $commDurationTime = $durationtotal * $communicationfree->total_price;
                             $commDurationTime = $communicationfree->total_price;
                            Communication::where('id', $id)->update([
                                'end_time' => $endTime,
                                'duration_time' => $durationtotal,
                                'total_price' => $commDurationTime,
                                'call_count' => 0,
                                'order_count' => 1,
                            ]);

                            // Communication::where('id', $id)->update([
                            //     'order_count' => 1,
                            // ]);

                            Astrologer::where('user_id', $communicationfree->astrologer_id)->increment('order_count');
                            $communication = Communication::where('id', $id)->first();

                            $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                                ->where('users.id', $communication->astrologer_id)
                                ->select('users.*', 'astrologers.commision_percentage')
                                ->first();
                            $customer = User::where('id', $communication->user_id)->first();
                            $wallet = Wallet::where('user_id', $communication->user_id)
                                ->orderBy('id', 'DESC')
                                ->first();
                            // Calculate payment

                            // dd($customer->device_token,$astrologer->device_token);
                            $price = $communication->total_price;
                            $userInfoId = $communication->info_id;
                            $communicationId = $id;
                            $newTotalValue = ($wallet->total_value ?? 0) - $price;
                            $randomNumber = Str::random(10);
                            // Create payment record


                            $check = Wallet::where('communication_id', $communicationId)->exists();
                            \Log::info('Latest Communication ID: ' . ($check->communication_id ?? 'NULL') . ' | Current: ' . $communicationId);
                            if (!$check ){
                                $payment = Wallet::create([
                                    'communication_id' => $communicationId,
                                    'user_id' => $customer->id,
                                    'astrologer_id' => $astrologer->id,
                                    'payment_type' => 'debit',
                                    'value' => $price,
                                    'user_info_id' => $userInfoId,
                                    'is_success' => 1,
                                    'wallet_deducted' => $price,
                                    'total_value' => $newTotalValue,
                                    'payment_id' => 'chat-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
                                    'remark' => 'chat with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
                                ]);

                                $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                                    ->whereNotNull('customer_d_id')
                                    ->orderBy('id', 'DESC')
                                    ->first();

                                // $price2 = $communication->total_price;

                                // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
                                // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
                                // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
                                // $price2 = ($price22 * $totalPercentAstrologer) / 100;

                                $price22 = $communication->total_price;
                                $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
                                $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                                // dd(  $astrologer->commision_percentage,$price22);
                                $payment2 = Wallet::create([
                                    'communication_id' => $communicationId,
                                    'customer_d_id' => $customer->id,
                                    'astrologer_id' => $communicationfree->astrologer_id,
                                    'payment_type' => 'credit',
                                    'value' => $price2,
                                    'user_info_id' => $userInfoId,
                                    'wallet_deducted' => $price2,
                                    'is_success' => 1,
                                    'total_value' => $newTotalValue2,
                                    'payment_id' => $payment->payment_id,
                                    'remark' => 'chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                                ]);

                                User::where('id', $customer->id)->update([
                                    'is_flag_free' => 1,
                                ]);
                            }
                        }
                } else
                {
                        $communication2 = Communication::where('id', $id)
                            ->where('total_price', '!=', 0)
                            ->first();
                        if ($communication2->end_time) {
                            return response()->json(['status' => false, 'message' => 'Already chat complete']);
                        }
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
                                    ->where('id', $comm->id)
                                    ->orderBy('id', 'DESC') // ensure it's not the same communication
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
                                    $wait_t = $co1->wait_time + $co1->duration_time;

                                    Communication::where('astrologer_id', $communication2->astrologer_id)
                                        ->where('order_count', 0)
                                        ->where('id', $comm->id)
                                        ->update([
                                            'wait_time' => $wait_t,
                                        ]);

                                    $newWaitTime = $comm->id;
                                }
                            }

                            $endTime = now();
                            $startTime = $communication2->start_time;
                            $durationInSeconds = $endTime->diffInSeconds($startTime);

                            // Calculate the duration in minutes and round up to the nearest minute
                            $durationtotal = ceil($durationInSeconds / 60);
                            if( $durationtotal == 0){
                                $durationtotal = 1;
                            }
                            $duration_time = $communication2->duration_time;
                            // Calculate the duration in minutes
                            if ($durationtotal >= $duration_time) {
                                $durationtotal = $duration_time;
                            }
                            // Calculate the duration in minutes
                            // $durationtotal = $endTime->diffInMinutes($startTime);

                            // if ($durationtotal < 5 && $durationtotal >= 0) {
                            //     $durationtotal = 5; // Set duration to 1 minute
                            //     }
                            $commDurationTime = $durationtotal * $communication2->total_price;
                            Communication::where('id', $id)->update([
                                'end_time' => $endTime,
                                'duration_time' => $durationtotal,
                                'total_price' => $commDurationTime,
                                'call_count' => 0,
                                'order_count' => 1,
                            ]);

                            // Communication::where('id', $id)->update([
                            //     'order_count' => 1,
                            // ]);

                            Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');
                            $communication = Communication::where('id', $id)->first();

                            $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                                ->where('users.id', $communication->astrologer_id)
                                ->select('users.*', 'astrologers.commision_percentage')
                                ->first();
                            $customer = User::where('id', $communication->user_id)->first();
                            $wallet = Wallet::where('user_id', $communication->user_id)
                                ->orderBy('id', 'DESC')
                                ->first();
                            // Calculate payment

                            // dd($customer->device_token,$astrologer->device_token);
                            $price = $communication->total_price;
                            $userInfoId = $communication->info_id;
                            $communicationId = $id;
                            $newTotalValue = ($wallet->total_value ?? 0) - $price;
                            $randomNumber = Str::random(10);
                            // Create payment record

                            $check = Wallet::where('communication_id', $communicationId)->exists();
                            \Log::info('Latest Communication ID: ' . ($check->communication_id ?? 'NULL') . ' | Current: ' . $communicationId);
                                if (!$check ){
                                    $payment = Wallet::create([
                                        'communication_id' => $communicationId,
                                        'user_id' => $customer->id,
                                        'astrologer_id' => $astrologer->id,
                                        'payment_type' => 'debit',
                                        'value' => $price,
                                        'user_info_id' => $userInfoId,
                                        'wallet_deducted' => $price,
                                        'is_success' => 1,
                                        'total_value' => $newTotalValue,
                                        'payment_id' => 'chat-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
                                        'remark' => 'chat with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
                                    ]);

                                    $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                                        ->whereNotNull('customer_d_id')
                                        ->orderBy('id', 'DESC')
                                        ->first();

                                    // $price2 = $communication->total_price;
                                    // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
                                    // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
                                    // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
                                    // $price2 = ($price22 * $totalPercentAstrologer) / 100;
                                    $price22 = $communication->total_price;
                                    $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
                                    $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                                    // dd(  $astrologer->commision_percentage,$price22);
                                    $payment2 = Wallet::create([
                                        'communication_id' => $communicationId,
                                        'customer_d_id' => $customer->id,
                                        'astrologer_id' => $communication2->astrologer_id,
                                        'payment_type' => 'credit',
                                        'value' => $price2,
                                        'user_info_id' => $userInfoId,
                                        'wallet_deducted' => $price2,
                                        'is_success' => 1,
                                        'total_value' => $newTotalValue2,
                                        'payment_id' => $payment->payment_id,
                                        'remark' => 'chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                                    ]);

                                    //  User::where('id',$customer->id)->update([
                                    //     'is_flag_free' => 1
                                    // ]);
                                }
                        }
                }

                $userListInfo = UserInfo::where('id', $communication->info_id)->first();
                if ($request->user_type == "astrologer") {
                    $this->sendFirstMessageEnd($id, $request, $astrologer);

                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "chat-end",
                                'user_type' => "customer",
                                'communicationId' => $id,
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $customer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                            'android' => [
                                'priority' => 'high',
                            ],
                            'apns' => [
                                'payload' => [
                                    'aps' => [
                                        'alert' => [
                                            'type' => "chat-end",
                                            'user_type' => "customer",
                                            'communicationId' => $id,
                                            'info_id' => (string) $communication->info_id,
                                            'astrologerId' => (string) $communication->astrologer_id,
                                            'customerId' => (string) $communication->user_id,
                                            'image' => $customer->avatar,
                                            'orderId' => $communication->order_id,
                                            'name' => $astrologer->display_name ?? $astrologer->name,
                                            'duration' => $communication->duration_time,
                                            'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                            'dob' => $userListInfo->dob,
                                            'dob_place' => $userListInfo->dob_place,
                                            'gender' => $userListInfo->gender,
                                            'dob_time' => $userListInfo->dob_time,
                                            'lon' => $userListInfo->lon,
                                            'lat' => $userListInfo->lat,
                                            'rashi' => $userListInfo->rashi ?? "",
                                        ],
                                        'content-available' => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $customer->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],
                    //         'data' => [
                    //             'type' => "chat-end",
                    //             'user_type' => "customer",
                    //             'communicationId' => $id,
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $customer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);

                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $astrologer->device_token,
                            //         'notification' => [
                            //                 'title' => 'Jyotish',
                            //                 'body' => 'You have a new message'
                            //             ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }

                        // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        // $customer = User::where('id', $communicationWait->user_id)->first();
                        // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($customer && !empty($customer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $customer->device_token,
                            //         'notification' => [
                            //                 'title' => 'Jyotish',
                            //                 'body' => 'You have a new message'
                            //             ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                } elseif ($request->user_type == "customer") {
                    $this->sendFirstMessageEnd($id, $request, $astrologer);

                    $messageData = [
                        'message' => [
                            'token' => $astrologer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "chat-end",
                                'communicationId' => $id,
                                'user_type' => "astrologer",
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $astrologer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                            'android' => [
                                'priority' => 'high',
                            ],
                            'apns' => [
                                'payload' => [
                                    'aps' => [
                                        'alert' => [
                                            'type' => "chat-end",
                                            'communicationId' => $id,
                                            'user_type' => "astrologer",
                                            'info_id' => (string) $communication->info_id,
                                            'astrologerId' => (string) $communication->astrologer_id,
                                            'customerId' => (string) $communication->user_id,
                                            'image' => $astrologer->avatar,
                                            'orderId' => $communication->order_id,
                                            'name' => $astrologer->display_name ?? $astrologer->name,
                                            'duration' => $communication->duration_time,
                                            'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                            'dob' => $userListInfo->dob,
                                            'dob_place' => $userListInfo->dob_place,
                                            'gender' => $userListInfo->gender,
                                            'dob_time' => $userListInfo->dob_time,
                                            'lon' => $userListInfo->lon,
                                            'lat' => $userListInfo->lat,
                                            'rashi' => $userListInfo->rashi ?? "",
                                        ],
                                        'content-available' => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $astrologer->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],
                    //         'data' => [
                    //             'type' => "chat-end",
                    //             'communicationId' => $id,
                    //             'user_type' => "astrologer",
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $astrologer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);

                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    // dd(   $communicationWait);
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $astrologer->device_token,
                            //         'notification' => [
                            //             'title' => 'Jyotish',
                            //             'body' => 'You have a new message'
                            //         ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }

                        // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        // $customer = User::where('id', $communicationWait->user_id)->first();
                        // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($customer && !empty($customer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $customer->device_token,
                            //         'notification' => [
                            //             'title' => 'Jyotish',
                            //             'body' => 'You have a new message'
                            //         ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function endByCallNew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'communication_id' => 'required',
                    // 'call_duration' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                // $call_duration = $request->input('call_duration');
                $communication2 = Communication::where('id', $id)
                    ->where('total_price', '!=', 0)
                    ->first();
                if ($communication2->end_time) {
                    return response()->json(['status' => false, 'message' => 'Already call complete']);
                }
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
                            ->where('id', $comm->id)
                            ->orderBy('id', 'DESC') // ensure it's not the same communication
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
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            Communication::where('astrologer_id', $communication2->astrologer_id)
                                ->where('order_count', 0)
                                ->where('id', $comm->id)
                                ->update([
                                    'wait_time' => $wait_t,
                                ]);

                            $newWaitTime = $comm->id;
                        }
                    }

                    // if ($call_duration < 5 && $call_duration >= 0) {
                    //     $call_duration = 5; // Set duration to 1 minute
                    //     }
                    //     // dd($call_duration);
                    // $commDurationTime = $call_duration * $communication2->total_price;
                    // // dd($commDurationTime);
                    // Communication::where('id', $id)->update([
                    //     'start_time' => now()->subMinutes($request->input('call_duration')),
                    //     'end_time' => now(),
                    //     'duration_time' => $call_duration,
                    //     'total_price' => $commDurationTime,
                    //     'call_count' => 0,
                    // ]);

                    $endTime = now();
                    $startTime = $communication2->start_time;
                    $durationInSeconds = $endTime->diffInSeconds($startTime);

                    // Calculate the duration in minutes and round up to the nearest minute
                    $durationtotal = ceil($durationInSeconds / 60);
                    if( $durationtotal == 0){
                        $durationtotal =1;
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
                    $commDurationTime = $durationtotal * $communication2->total_price;
                    Communication::where('id', $id)->update([
                        'end_time' => $endTime,
                        'duration_time' => $durationtotal,
                        'total_price' => $commDurationTime,
                        'call_count' => 0,
                        'order_count' => 1,
                    ]);


                    // Communication::where('id', $id)->update([
                    //     'order_count' => 1,
                    // ]);

                    Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');
                    $communication = Communication::where('id', $id)->first();

                    $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $communication->astrologer_id)
                        ->select('users.*', 'astrologers.display_name', 'astrologers.commision_percentage')
                        ->first();
                    $customer = User::where('id', $communication->user_id)->first();
                    $wallet = Wallet::where('user_id', $communication->user_id)
                        ->orderBy('id', 'DESC')
                        ->first();

                    $price = $communication->total_price;
                    $userInfoId = $communication->info_id;
                    $communicationId = $id ;

                    $newTotalValue = ($wallet->total_value ?? 0) - $price;
                    $randomNumber = Str::random(10);
                    // Create payment record

                    // $check = Wallet::select('wallets.communication_id')->orderBy('id', 'DESC')->first();

                    // \Log::info('Latest Communication ID: ' . ($check->communication_id ?? 'NULL') . ' | Current: ' . $communicationId);

                    // if (!$check || $check->communication_id != $communicationId) {

                    $check = Wallet::where('communication_id', $communicationId)->exists();
                    \Log::info('Latest Communication ID: ' . ($check->communication_id ?? 'NULL') . ' | Current: ' . $communicationId);
                    if (!$check ){
                        $payment = Wallet::create([
                            'user_id' => $customer->id,
                            'communication_id' => $communicationId,
                            'astrologer_id' => $astrologer->id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'user_info_id' => $userInfoId,
                            'wallet_deducted' => $price,
                            'is_success' => 1,
                            'total_value' => $newTotalValue,
                            'payment_id' => 'Call-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
                            'remark' => 'Call with ' . $astrologer->display_name ?? $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
                        ]);

                        $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                            ->whereNotNull('customer_d_id')
                            ->orderBy('id', 'DESC')
                            ->first();

                        // $price22 = $communication->total_price;
                        // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
                        // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
                        // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
                        // $price2 = ($price22 * $totalPercentAstrologer) / 100;

                        $price22 = $communication->total_price;
                        $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
                        $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
                        // dd($astrologer->commision_percentage,$price22,$price2,);
                        $payment2 = Wallet::create([
                            'customer_d_id' => $customer->id,
                            'communication_id' => $communicationId,
                            'astrologer_id' => $communication2->astrologer_id,
                            'payment_type' => 'credit',
                            'value' => $price2,
                            'user_info_id' => $userInfoId,
                            'wallet_deducted' => $price2,
                            'is_success' => 1,
                            'total_value' => $newTotalValue2,
                            'payment_id' => $payment->payment_id,
                            'remark' => 'Call with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                        ]);
                    }
                }
                $userListInfo = UserInfo::where('id', $communication->info_id)->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "call-end",
                                'user_type' => "customer",
                                'communicationId' => $id,
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $customer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                            'android' => [
                                'priority' => 'high',
                            ],
                            'apns' => [
                                'payload' => [
                                    'aps' => [
                                        'alert' => [
                                            'type' => "call-end",
                                            'user_type' => "customer",
                                            'communicationId' => $id,
                                            'info_id' => (string) $communication->info_id,
                                            'astrologerId' => (string) $communication->astrologer_id,
                                            'customerId' => (string) $communication->user_id,
                                            'image' => $customer->avatar,
                                            'orderId' => $communication->order_id,
                                            'name' => $astrologer->display_name ?? $astrologer->name,
                                            'duration' => $communication->duration_time,
                                            'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                            'dob' => $userListInfo->dob,
                                            'dob_place' => $userListInfo->dob_place,
                                            'gender' => $userListInfo->gender,
                                            'dob_time' => $userListInfo->dob_time,
                                            'lon' => $userListInfo->lon,
                                            'lat' => $userListInfo->lat,
                                            'rashi' => $userListInfo->rashi ?? "",
                                        ],
                                        'content-available' => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $customer->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],
                    //         'data' => [
                    //             'type' => "call-end",
                    //             'user_type' => "customer",
                    //             'communicationId' => $id,
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $customer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                    // sleep(10);

                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $astrologer->device_token,
                            //         'notification' => [
                            //                 'title' => 'Jyotish',
                            //                 'body' => 'You have a new message'
                            //             ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }

                        // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        // $customer = User::where('id', $communicationWait->user_id)->first();
                        // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($customer && !empty($customer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $customer->device_token,
                            //         'notification' => [
                            //                 'title' => 'Jyotish',
                            //                 'body' => 'You have a new message'
                            //             ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        'message' => [
                            'token' => $astrologer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "call-end",
                                'communicationId' => $id,
                                'user_type' => "astrologer",
                                'info_id' => (string) $communication->info_id,
                                'astrologerId' => (string) $communication->astrologer_id,
                                'customerId' => (string) $communication->user_id,
                                'image' => $astrologer->avatar,
                                'orderId' => $communication->order_id,
                                'name' => $astrologer->display_name ?? $astrologer->name,
                                'duration' => $communication->duration_time,
                                'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                'dob' => $userListInfo->dob,
                                'dob_place' => $userListInfo->dob_place,
                                'gender' => $userListInfo->gender,
                                'dob_time' => $userListInfo->dob_time,
                                'lon' => $userListInfo->lon,
                                'lat' => $userListInfo->lat,
                                'rashi' => $userListInfo->rashi ?? "",
                            ],
                            'android' => [
                                'priority' => 'high',
                            ],
                            'apns' => [
                                'payload' => [
                                    'aps' => [
                                        'alert' => [
                                            'type' => "call-end",
                                            'communicationId' => $id,
                                            'user_type' => "astrologer",
                                            'info_id' => (string) $communication->info_id,
                                            'astrologerId' => (string) $communication->astrologer_id,
                                            'customerId' => (string) $communication->user_id,
                                            'image' => $astrologer->avatar,
                                            'orderId' => $communication->order_id,
                                            'name' => $astrologer->display_name ?? $astrologer->name,
                                            'duration' => $communication->duration_time,
                                            'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                                            'dob' => $userListInfo->dob,
                                            'dob_place' => $userListInfo->dob_place,
                                            'gender' => $userListInfo->gender,
                                            'dob_time' => $userListInfo->dob_time,
                                            'lon' => $userListInfo->lon,
                                            'lat' => $userListInfo->lat,
                                            'rashi' => $userListInfo->rashi ?? "",
                                        ],
                                        'content-available' => 1,
                                    ],
                                ],
                            ],
                        ],
                    ];
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $astrologer->device_token,
                    //         'notification' => [
                    //                 'title' => 'Jyotish',
                    //                 'body' => 'You have a new message'
                    //             ],
                    //         'data' => [
                    //             'type' => "call-end",
                    //             'communicationId' => $id,
                    //             'user_type' => "astrologer",
                    //             'info_id' => (string) $communication->info_id,
                    //             'astrologerId' => (string) $communication->astrologer_id,
                    //             'customerId' => (string) $communication->user_id,
                    //             'image' => $astrologer->avatar,
                    //             'orderId' => $communication->order_id,
                    //             'name' => ($astrologer->display_name ?? $astrologer->name),
                    //             'duration' => $communication->duration_time,
                    //             'name' => $userListInfo->first_name . ' ' . $userListInfo->last_name,
                    //             'dob' => $userListInfo->dob,
                    //             'dob_place' => $userListInfo->dob_place,
                    //             'gender' => $userListInfo->gender,
                    //             'dob_time' => $userListInfo->dob_time,
                    //             'lon' => $userListInfo->lon,
                    //             'lat' => $userListInfo->lat,
                    //             'rashi' => $userListInfo->rashi ?? "",
                    //         ]
                    //     ]
                    // ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);

                    // sleep(10);
                    $communicationWait = Communication::where('astrologer_id', $communication->astrologer_id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    // dd(   $communicationWait);
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $astrologer->device_token,
                            //         'notification' => [
                            //             'title' => 'Jyotish',
                            //             'body' => 'You have a new message'
                            //         ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }

                        // $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        // $customer = User::where('id', $communicationWait->user_id)->first();
                        // $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($customer && !empty($customer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],
                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                    'android' => [
                                        'priority' => 'high',
                                    ],
                                    'apns' => [
                                        'payload' => [
                                            'aps' => [
                                                'alert' => [
                                                    'type' => 'accept' . '-' . $communicationWait->type,
                                                    'communicationId' => (string) $communicationWait->id,
                                                    'info_id' => (string) $communicationWait->info_id,
                                                    'astrologerId' => (string) $communicationWait->astrologer_id,
                                                    'customerId' => (string) $communicationWait->user_id,
                                                    'duration' => $communicationWait->duration_time,
                                                    'lon' => $UserInfo->lon ?? "",
                                                    'lat' => $UserInfo->lat ?? "",
                                                    'rashi' => $UserInfo->rashi ?? "",
                                                    'OrderId' => (string) $communicationWait->order_id,
                                                    'DOB' => $UserInfo->dob,
                                                    'POB' => $UserInfo->dob_place,
                                                    'TOB' => $UserInfo->dob_time,
                                                    'gender' => $UserInfo->gender,
                                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                    'is_freechat' => (string) $communicationWait->is_freechat,
                                                    'customerImage' => $customer->avatar,
                                                ],
                                                'content-available' => 1,
                                            ],
                                        ],
                                    ],
                                ],
                            ];
                            // $messageData = [
                            //     'message' => [
                            //         'token' => $customer->device_token,
                            //         'notification' => [
                            //             'title' => 'Jyotish',
                            //             'body' => 'You have a new message'
                            //         ],

                            //         'data' => [
                            //             'type' => 'accept' . '-' . $communicationWait->type,
                            //             'communicationId' => (string) $communicationWait->id,
                            //             'info_id' => (string) $communicationWait->info_id,
                            //             'astrologerId' => (string) $communicationWait->astrologer_id,
                            //             'customerId' => (string) $communicationWait->user_id,
                            //             'duration' => $communicationWait->duration_time,
                            //             'lon' => $UserInfo->lon ?? "",
                            //             'lat' => $UserInfo->lat ?? "",
                            //             'rashi' => $UserInfo->rashi ?? "",
                            //             'OrderId' => (string) $communicationWait->order_id,
                            //             'DOB' => $UserInfo->dob,
                            //             'POB' => $UserInfo->dob_place,
                            //             'TOB' => $UserInfo->dob_time,
                            //             'gender' => $UserInfo->gender,
                            //             'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                            //             'is_freechat' => (string) $communicationWait->is_freechat,
                            //             'customerImage' => $customer->avatar
                            //         ]
                            //     ]
                            // ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                 \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function endPoojaLive(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $poojaId = $request->input('pooja_id');
                $astrologerId = $request->input('astrologer_id');

                $customers = User::where('id', $request->customer_id)->get();

                foreach ($customers as $customer) {
                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => 'end-pooja-live-call',
                            ],
                        ],
                    ];
                    $customerFCMService = new CustomerFCMService();
                    $customerFCMService->sendMessage($messageData);
                }

                $updatedRows = DB::table('order_poojas')
                    ->where('poojas_id', $poojaId)
                    ->where('astrologer_id', $astrologerId)
                    ->update(['end_time' => now()]);

                return response()->json([
                    'status' => true,
                    'message' => 'Pooja ended successfully',
                ]);
            } catch (\Exception $e) {
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function endCallNotification(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'communication_id' => 'required',
                    'user_type' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('communication_id');
                if ($request->user_type == "astrologer") {
                    sleep(10);

                    $communicationWait = Communication::where('id', $id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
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
                            curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                            // Execute cURL session
                            $output = curl_exec($ch);
                            // Close cURL session
                            curl_close($ch);
                            // Decode the JSON response
                            $data = json_decode($output);

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                } elseif ($request->user_type == "customer") {
                    sleep(10);
                    $communicationWait = Communication::where('id', $id)
                        ->orderBy('id', 'asc')
                        ->whereNull('end_time')
                        ->first();
                    if ($communicationWait) {
                        $astrologer = User::where('id', $communicationWait->astrologer_id)->first();
                        $customer = User::where('id', $communicationWait->user_id)->first();
                        $UserInfo = UserInfo::where('id', $communicationWait->info_id)->first();
                        if ($astrologer && !empty($astrologer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $astrologer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                ],
                            ];

                            $astrologerFCMService = new AstrologerFCMService();
                            $astrologerFCMService->sendMessage($messageData);
                        }
                        if ($customer && !empty($customer->device_token)) {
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

                            $messageData = [
                                'message' => [
                                    'token' => $customer->device_token,
                                    'notification' => [
                                        'title' => 'Jyotish',
                                        'body' => 'You have a new message',
                                    ],

                                    'data' => [
                                        'type' => 'accept' . '-' . $communicationWait->type,
                                        'communicationId' => (string) $communicationWait->id,
                                        'info_id' => (string) $communicationWait->info_id,
                                        'astrologerId' => (string) $communicationWait->astrologer_id,
                                        'customerId' => (string) $communicationWait->user_id,
                                        'duration' => $communicationWait->duration_time,
                                        'lon' => $UserInfo->lon ?? "",
                                        'lat' => $UserInfo->lat ?? "",
                                        'rashi' => $UserInfo->rashi ?? "",
                                        'OrderId' => (string) $communicationWait->order_id,
                                        'DOB' => $UserInfo->dob,
                                        'POB' => $UserInfo->dob_place,
                                        'TOB' => $UserInfo->dob_time,
                                        'gender' => $UserInfo->gender,
                                        'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                        'is_freechat' => (string) $communicationWait->is_freechat,
                                        'customerImage' => $customer->avatar,
                                    ],
                                ],
                            ];

                            $customerFCMService2 = new CustomerFCMService();
                            $customerFCMService2->sendMessage($messageData);
                        }
                    }
                }
                // $communication = Communication::where('id', $id)->first();
                return response()->json([
                    'status' => true,
                    'communication' => $communicationWait,
                ]);
            } catch (\Exception $e) {
                \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function poojaCallOneToOne(Request $request)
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
                $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $common1->astrologer_id)
                    ->select('users.*', 'astrologers.display_name')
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
                        'token' => $live->connect_token,
                        'channel' => $live->channel_name,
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

    public function typing(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $customer_id = $request->input('customer_id');
                $status = $request->input('status');
                $astrologer_id = $request->input('astrologer_id');
                $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $astrologer_id)
                    ->select('users.*', 'astrologers.display_name')
                    ->first();
                $customer = User::where('id', $customer_id)->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "typing",
                                'status' => $status,
                            ],
                        ],
                    ];
                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        'message' => [
                            'token' => $astrologer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "typing",
                                'status' => $status,
                            ],
                        ],
                    ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }
                return response()->json([
                    'status' => true,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function seen(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $customer_id = $request->input('customer_id');
                $chat_id = $request->input('chat_id');
                $astrologer_id = $request->input('astrologer_id');
                $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $astrologer_id)
                    ->select('users.*', 'astrologers.display_name')
                    ->first();
                $customer = User::where('id', $customer_id)->first();
                if ($request->user_type == "astrologer") {
                    $messageData = [
                        'message' => [
                            'token' => $customer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "seen",
                                'chat_id' => $chat_id,
                            ],
                        ],
                    ];
                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                } elseif ($request->user_type == "customer") {
                    $messageData = [
                        'message' => [
                            'token' => $astrologer->device_token,
                            'notification' => [
                                'title' => 'Jyotish',
                                'body' => 'You have a new message',
                            ],
                            'data' => [
                                'type' => "seen",
                                'chat_id' => $chat_id,
                            ],
                        ],
                    ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }
                return response()->json([
                    'status' => true,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
             \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function end(Request $request)
    {
        // Fetch events with null end_tim
        $events = Communication::whereIn('id', (array) $request->id)->get();
        // Start a transaction to ensure all updates happen or none if an error occurs
        DB::beginTransaction();

        try {
            // Iterate over the events without foreach
            $events->each(function ($event) {
                try {
                    // Parse start_time as DateTime
                    $startTime = new \DateTime($event->start_time);
                    $currentTime = new \DateTime();

                    // Calculate the elapsed time in minutes
                    $elapsedTimeInMinutes = ($currentTime->getTimestamp() - $startTime->getTimestamp()) / 60;

                    // Ensure `start_time` and `duration_time` are valid and elapsed time exceeds the duration
                    if (!empty($event->start_time) && !empty($event->duration_time) && $elapsedTimeInMinutes > $event->duration_time) {
                        // Duration in minutes
                        $durationInMinutes = (int) $event->duration_time; // Ensure it's an integer (in minutes)
                        $durationInSeconds = $durationInMinutes * 60; // Convert minutes to seconds

                        // Calculate end_time by adding duration to start_time
                        $endTime = clone $startTime;
                        $endTime->modify("+{$durationInSeconds} seconds");

                        // Calculate total price
                        $totalPrice = $durationInMinutes * $event->total_price; // Assuming price per minute

                        // Update the event with calculated duration and end_time
                        Communication::where('id', $event->id)->update([
                            'duration_time' => $durationInMinutes,
                            'end_time' => $endTime->format('Y-m-d H:i:s'),
                            'order_count' => 1,
                            'total_price' => $totalPrice,
                        ]);

                        // dd($event->id);
                        // Get updated event
                        $communication = Communication::where('id', $event->id)->first();

                        $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                            ->where('users.id', $communication->astrologer_id)
                            ->select('users.*', 'astrologers.commision_percentage')
                            ->first();

                        $customer = User::where('id', $communication->user_id)->first();
                        $wallet = Wallet::where('user_id', $communication->user_id)
                            ->orderBy('id', 'DESC')
                            ->first();

                        // Calculate payment
                        $price = $communication->total_price;
                        $userInfoId = $communication->info_id;
                        $newTotalValue = ($wallet->total_value ?? 0) - $price;
                        $randomNumber = Str::random(10);

                        // Create payment record for customer
                        $payment = Wallet::create([
                            'user_id' => $customer->id,
                            'astrologer_id' => $astrologer->id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'user_info_id' => $userInfoId,
                            'is_success' => 1,
                            'wallet_deducted' => $price,
                            'total_value' => $newTotalValue,
                            'payment_id' => 'chat-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
                            'remark' => 'chat with ' . ($astrologer->display_name ?? $astrologer->name) . ' for ' . $communication->duration_time . ' minutes',
                        ]);

                        // Handle astrologer payment (commission)
                        $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
                            ->whereNotNull('customer_d_id')
                            ->orderBy('id', 'DESC')
                            ->first();

                        $price2 = ($communication->total_price * ($astrologer->commision_percentage ?? 50)) / 100;
                        $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;

                        // Create payment record for astrologer
                        $payment2 = Wallet::create([
                            'customer_d_id' => $customer->id,
                            'astrologer_id' => $communication->astrologer_id,
                            'payment_type' => 'credit',
                            'value' => $price2,
                            'user_info_id' => $userInfoId,
                            'wallet_deducted' => $price2,
                            'is_success' => 1,
                            'total_value' => $newTotalValue2,
                            'payment_id' => $payment->payment_id,
                            'remark' => 'chat with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
                        ]);

                        // Update user status
                        User::where('id', $customer->id)->update(['is_flag_free' => 1]);
                    }
                } catch (\Exception $e) {
                    // Log any exceptions for debugging
                    \Log::error("Error updating event ID {$event->id}: " . $e->getMessage());
                }
            });

            // Commit transaction if everything is fine
            DB::commit();
        } catch (\Exception $e) {
            // Rollback the transaction if any error occurs
            DB::rollBack();

            // Log the error
        \Log::error("Error processing events: " . $e->getMessage());
        }

        // Optional: Logging
        \Log::info('Updated events with calculated durations: ' . $events->count());
    }
}
