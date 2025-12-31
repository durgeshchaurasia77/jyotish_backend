<?php

namespace App\Http\Controllers;
use App\Models\AstrologerOnlineTime;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\Skill;
use App\Models\State;
use App\Models\City;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Income;
use App\Models\Review;
use App\Models\Customer;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use App\Models\Gift;
use App\Events\AstrologerWentLive;
use App\Models\Recharge;
use App\Models\Product;
use App\Models\Coupon;
use App\Models\Degree;
use App\Models\Wallet;
use App\Models\Unavailability;
use App\Models\Availability;
use App\Models\BookSession;
use App\Models\ScheduleEvent;
use Carbon\Carbon;
use App\Models\Communication;
use App\Models\Follower;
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
use Illuminate\Support\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Models\AstrologerLive;
// use Illuminate\Support\Facades\Response;
use Illuminate\Http\Client\Response;
use App\Models\AstrologerGallery;
use App\Models\AstrologerNextOnlineTime;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use Log;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Support\Facades\Request as FacadesRequest;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
class AstrologerListController extends Controller
{
    // login and registration in customer
    public function sendOTPToNumber($mobileNumber, $otpValue)
    {
        $curl = curl_init();
        $data = [
            "template_id" => env('TEMPLATE_ID'),
            "recipients" => [
                [
                    "mobiles" => $mobileNumber,
                    "var1" => $otpValue,
                ],
            ],
        ];

        $json_data = json_encode($data);

        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://control.msg91.com/api/v5/flow/',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $json_data,
            CURLOPT_HTTPHEADER => ['authkey: ' . env('SEND_OTP_AUTH'), 'Content-Type: application/json'],
        ]);

        $response = curl_exec($curl);
        $response_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        return $response;
    }
    public function astrlogerLogin(Request $request)
    {
        \Log::info('Astrologer Login Request', ['request' => $request->all()]);
        // dd('dsafas');

        if ($request->type == 'login') {
            $user = User::where('mobile', $request->mobile)
                ->where('status', 1)
                ->where('approved', 1)
                ->where('interview_status', 4)
                ->where('user_type', 1)
                ->where('is_complete', 1)
                ->first();
            // dd( $user);
            if ($request->mobile == '8115555857') {
                $otpValue = '1111';
            } else {
                $otpValue = mt_rand(1000, 9999);
            }
            if ($user) {
                $mobileNumber = '+91' . $request->mobile;
                $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);

                $user->update([
                    'device_token' => $request->device_token,
                    'otp' => $otpValue,
                ]);
                return response()->json([
                    'status' => true,
                    'message' => 'OTP sent successfully.',
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'User not found or not complete.',
                ]);
            }
            // $otpValue   = mt_rand(1000, 9999);
            // $mobileNumber = '+91'.$request->mobile;
            // $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);
            //     $user = User::where('mobile', $request->mobile)->where('user_type', 1)->update([
            //     'device_token' => $request->device_token,
            //     'otp' => $otpValue,
            // ]);

            $loggedInUser = User::where('mobile', $request->mobile)
                ->where('approved', 1)
                ->where('interview_status', 4)
                ->where('user_type', 1)
                ->where('is_complete', 1)
                ->where('status', 1)
                ->with('astrologer')
                ->first();

            if ($loggedInUser != null) {
                if ($loggedInUser->avatar != null && file_exists(public_path() . '/uploads/astrologer/' . $loggedInUser->avatar)) {
                    $loggedInUser->avatar = url('uploads/astrologer/' . $loggedInUser->avatar);
                } else {
                    $loggedInUser->avatar = url('uploads/customer/avatar.png');
                }
            }
            if ($loggedInUser) {
                if ($loggedInUser->is_complete === '1') {
                    $userData = $loggedInUser->toArray();
                    unset($userData['otp']);
                    return response()->json([
                        'status' => true,
                        'data' => $userData,
                        'message' => 'Login Successfull!',
                    ]);
                }
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Your Account is Temporarily Suspended. Kindly Reach Astrologer Support',
                ]);
            }

            return response()->json([
                'status' => false,
                'message' => 'Not Registered or Incomplete Registration!',
            ]);
        }
    }

    public function astrologerTypeCall(Request $request)
    {
        $user_id = $request->input('user_id');

        $users = User::leftJoin('astrologer_next_online_times', 'astrologer_next_online_times.astrologer_id', '=', 'users.id')
            ->where('users.id', $user_id)
            ->where('users.status', 1)
            ->where('users.is_complete', 1)
            ->where('users.user_type', 1)
            ->where('users.interview_status', 4)
            ->select(
                'users.id',
                'users.name',
                'users.label',
                'users.avatar',
                'astrologer_next_online_times.chat_n_o_date',
                'astrologer_next_online_times.chat_n_o_time',
                'astrologer_next_online_times.call_n_o_date',
                'astrologer_next_online_times.call_n_o_time',
                'astrologer_next_online_times.video_n_o_date',
                'astrologer_next_online_times.video_n_o_time'
            )
            ->with([
                'astrologer' => function ($query) {
                    $query->select(
                        'id',
                        'user_id',
                        'call_price',
                        'call_discount_price',
                        'status_call',
                        'chat_price',
                        'video_discount_price',
                        'status_video',
                        'video_price',
                        'chat_discount_price',
                        'status_chat',
                        'status_emergency_chat',
                        'status_emergency_call'
                    );
                },
            ])
            ->get()
            ->groupBy('id')
            ->map(function ($items) {
               
                $now = now()->timezone('Asia/Kolkata');

                $firstItem = $items->first();
                // dd( $firstItem->id);

                // Chat
                $chatDate = $items->pluck('chat_n_o_date')->filter()->sortDesc()->first();
                $chatTime = $items->pluck('chat_n_o_time')->filter()->sortDesc()->first();
                if ($chatDate && $chatTime && \Carbon\Carbon::parse("$chatDate $chatTime")->greaterThanOrEqualTo($now)) {
                    $firstItem->chat_n_o_date = $chatDate;
                    $firstItem->chat_n_o_time = $chatTime;
                } else {
                    $firstItem->chat_n_o_date = null;
                    $firstItem->chat_n_o_time = null;
                    $data= [
                        'chat_n_o_date' => $firstItem->chat_n_o_date,
                        'chat_n_o_time' => $firstItem->chat_n_o_time,
                        ];
                        DB::table('astrologer_next_online_times')
                            ->where('astrologer_id', $firstItem->id)
                            ->update($data);

                }

                // Call
                $callDate = $items->pluck('call_n_o_date')->filter()->sortDesc()->first();
                $callTime = $items->pluck('call_n_o_time')->filter()->sortDesc()->first();
                if ($callDate && $callTime && \Carbon\Carbon::parse("$callDate $callTime")->greaterThanOrEqualTo($now)) {
                    $firstItem->call_n_o_date = $callDate;
                    $firstItem->call_n_o_time = $callTime;
                } else {
                    $firstItem->call_n_o_date = null;
                    $firstItem->call_n_o_time = null; 
                    $data= [
                        'call_n_o_date' => $firstItem->call_n_o_date,
                        'call_n_o_time' => $firstItem->call_n_o_time,
                            ];
                        DB::table('astrologer_next_online_times')
                            ->where('astrologer_id', $firstItem->id)
                            ->update($data);

                }

                // Video
                $videoDate = $items->pluck('video_n_o_date')->filter()->sortDesc()->first();
                $videoTime = $items->pluck('video_n_o_time')->filter()->sortDesc()->first();
                if ($videoDate && $videoTime && \Carbon\Carbon::parse("$videoDate $videoTime")->greaterThanOrEqualTo($now)) {
                    $firstItem->video_n_o_date = $videoDate;
                    $firstItem->video_n_o_time = $videoTime;
                } else {
                    $firstItem->video_n_o_date = null;
                    $firstItem->video_n_o_time = null;
                     $data= [
                        'video_n_o_date' => $firstItem->video_n_o_date,
                        'video_n_o_time' => $firstItem->video_n_o_time,
                        ];
                        DB::table('astrologer_next_online_times')
                            ->where('astrologer_id', $firstItem->id)
                            ->update($data);

                }

              
                return $firstItem;

            })
            ->values();
        // dd($users);
        if ($users->isEmpty()) {
            $users = User::where('id', $user_id)
                ->where('status', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->where('is_complete', 1)
                ->where('approved', 1)
                ->select('id', 'name', 'label', 'avatar')
                ->with([
                    'astrologer' => function ($query) {
                        $query->select(
                            'id',
                            'user_id',
                            'call_price',
                            'call_discount_price',
                            'status_call',
                            'chat_price',
                            'video_discount_price',
                            'status_video',
                            'video_price',
                            'chat_discount_price',
                            'status_chat',
                            'status_emergency_chat',
                            'status_emergency_call'
                        );
                    },
                ])
                ->get();

            if ($users) {
                $users->chat_n_o_date = null;
                $users->chat_n_o_time = null;
                $users->call_n_o_date = null;
                $users->call_n_o_time = null;
                $users->video_n_o_date = null;
                $users->video_n_o_time = null;
            }
        }

        foreach ($users as $user) {
            if (is_null($user->astrologer->status_call)) {
                $user->astrologer->status_call = 0;
            }
            if (is_null($user->astrologer->status_chat)) {
                $user->astrologer->status_chat = 0;
            }
            if (is_null($user->astrologer->status_video)) {
                $user->astrologer->status_video = 0;
            }
            if (is_null($user->astrologer->status_emergency_chat)) {
                $user->astrologer->status_emergency_chat = 0;
            }
            if (is_null($user->astrologer->status_emergency_call)) {
                $user->astrologer->status_emergency_call = 0;
            }
        }
        if ($users->count()) {
            return response()->json([
                'status' => true,
                'astrologers' => $users,
            ]);
        } else {
            return response()->json([
                'status' => false,
                'astrologers' => $users,
            ]);
        }
    }

    // public function astrologerTypeCall(Request $request)
    // {
    //     $user_id = $request->input('user_id');
    //     $users = User::join('astrologer_next_online_times', 'astrologer_next_online_times.astrologer_id', '=', 'users.id')
    //     ->where('users.id', $user_id)
    //     ->where('users.status', 1)
    //     ->where('users.user_type', 1)
    //     ->where('users.interview_status', 4)
    //     ->select('users.id', 'users.name', 'users.label', 'users.avatar', 'astrologer_next_online_times.chat_n_o_date','astrologer_next_online_times.call_n_o_date','astrologer_next_online_times.call_n_o_time','astrologer_next_online_times.chat_n_o_time',
    //     'astrologer_next_online_times.video_n_o_date','astrologer_next_online_times.video_n_o_time')
    //     ->with([
    //         'astrologer' => function ($query) {
    //             $query->select('id', 'user_id', 'call_price', 'call_discount_price', 'status_call', 'chat_price', 'video_discount_price', 'status_video', 'video_price', 'chat_discount_price', 'status_chat', 'status_emergency_chat', 'status_emergency_call'
    //                 // \DB::raw("COALESCE(chat_n_o_date, '') as chat_n_o_date"),
    //                 // \DB::raw("COALESCE(chat_n_o_time, '') as chat_n_o_time"),
    //                 // \DB::raw("COALESCE(call_n_o_date, '') as call_n_o_date"),
    //                 // \DB::raw("COALESCE(call_n_o_time, '') as call_n_o_time"),
    //                 // \DB::raw("COALESCE(video_n_o_date, '') as video_n_o_date"),
    //                 // \DB::raw("COALESCE(video_n_o_time, '') as video_n_o_time")

    //             );
    //         }
    //     ])
    //     ->inRandomOrder()
    //     ->get();

    //     if(count($users) == 0){
    //         $users = User::where('id', $user_id)
    //         ->where('status', 1)
    //         ->where('user_type', 1)
    //         ->where('interview_status', 4)
    //         ->select('id', 'name', 'label', 'avatar')
    //         ->with([
    //             'astrologer' => function ($query) {
    //                 $query->select('id', 'user_id', 'call_price', 'call_discount_price', 'status_call', 'chat_price', 'video_discount_price', 'status_video', 'video_price', 'chat_discount_price', 'status_chat', 'status_emergency_chat', 'status_emergency_call');
    //             }
    //         ])
    //         ->first();

    //         $users->chat_n_o_date =null;
    //         $users->chat_n_o_time =null;
    //         $users->call_n_o_date =null;
    //         $users->call_n_o_time =null;
    //         $users->video_n_o_date =null;
    //         $users->video_n_o_time =null;
    //     }
    //     return response()->json([
    //         'status' => true,
    //         'astrologers' => $users,
    //     ]);
    // }

    public function astrologerCallStatus(Request $request)
    {
        $userID = $request->input('user_id');
        if ($request->type != 'chat' && $request->type != 'call' && $request->type != 'video' && $request->type != 'report' && $request->type != 'emergency_chat' && $request->type != 'emergency_call') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid type',
            ]);
        }
        $rules = [
            'status' => 'required_if:type,==,chat',
            'status' => 'required_if:type,==,call',
            'status' => 'required_if:type,==,video',
            'status' => 'required_if:type,==,report',
            'status' => 'required_if:type,==,emergency_chat',
            'status' => 'required_if:type,==,emergency_call',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }



        $today = date('Y-m-d');
        $type = $request->type;
        // Find today's record for the astrologer
        $AstrologerOnlineTime = AstrologerOnlineTime::where('astrologer_id', $userID)
            ->where('days', $today)
            ->where('type', $type)
            ->first();
        if (!$AstrologerOnlineTime ) {
            // Create new entry
            if($request->status == 1){
                $AstrologerOnlineTime = new AstrologerOnlineTime();
                $AstrologerOnlineTime->astrologer_id = $userID;
                $AstrologerOnlineTime->days = $today;
                $AstrologerOnlineTime->type = $type;
                $AstrologerOnlineTime->created_at = now();
                $AstrologerOnlineTime->updated_at = null;
                $AstrologerOnlineTime->started_at = now();
                $AstrologerOnlineTime->total_time = 0; // initialize with 0 minutes
                $AstrologerOnlineTime->save();
            }else{
                $AstrologerOnlineTime = new AstrologerOnlineTime();
                $AstrologerOnlineTime->astrologer_id = $userID;
                $AstrologerOnlineTime->days = $today;
                $AstrologerOnlineTime->type = $type;
                $AstrologerOnlineTime->created_at = null;
                $AstrologerOnlineTime->updated_at = now();
                $AstrologerOnlineTime->started_at = now();
                $AstrologerOnlineTime->total_time = 0; // initialize with 0 minutes
                $AstrologerOnlineTime->save();
          
            }
        } else {
            // If session start time is null, start new session
            if ($AstrologerOnlineTime->created_at == null) {
                $AstrologerOnlineTime->created_at = now();
                $AstrologerOnlineTime->updated_at = null;
                $AstrologerOnlineTime->save();
            } else {
                // Calculate session duration in minutes
                $start = Carbon::parse($AstrologerOnlineTime->created_at);
                $end = now();
                $diffInSeconds = $start->diffInSeconds($end);

                // Add to existing total_time (default 0 if null)
                $existingTime = $AstrologerOnlineTime->total_time ?? 0;

                // Save total_time in seconds
                $AstrologerOnlineTime->total_time = $existingTime + $diffInSeconds;


                $AstrologerOnlineTime->created_at = null;
                $AstrologerOnlineTime->updated_at = now();
                $AstrologerOnlineTime->save();
            }
        }



        if ($request->type == 'chat') {
            $astrologer = Astrologer::where('user_id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new Astrologer();
            } else {
                $astrologer->user_id = $userID;
            }

            // Update status based on call type
            $statusField = 'status_' . $request->type;

            $astrologer->$statusField = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();



            if ($request->status = '1') {

                AstrologerNextOnlineTime::where('astrologer_id', $userID)
                    ->where('type', 'chat')
                    ->update([
                        'chat_n_o_date' => null,
                        'chat_n_o_time' => null,
                    ]);
            }

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        } elseif ($request->type == 'call') {
            $astrologer = Astrologer::where('user_id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new Astrologer();
            } else {
                $astrologer->user_id = $userID;
            }

            // Update status based on call type
            $statusField = 'status_' . $request->type;

            $astrologer->$statusField = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();
            if ($request->status = '1') {
                AstrologerNextOnlineTime::where('astrologer_id', $userID)
                    ->where('type', 'call')
                    ->update([
                        'call_n_o_date' => null,
                        'call_n_o_time' => null,
                    ]);
            }

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully1',
            ]);
        } elseif ($request->type == 'emergency_chat') {
            $astrologer = Astrologer::where('user_id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new Astrologer();
            } else {
                $astrologer->user_id = $userID;
            }

            // Update status based on call type
            $statusField = 'status_' . $request->type;

            $astrologer->$statusField = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        } elseif ($request->type == 'video') {
            $astrologer = Astrologer::where('user_id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new Astrologer();
            } else {
                $astrologer->user_id = $userID;
            }

            // Update status based on call type
            $statusField = 'status_' . $request->type;

            $astrologer->$statusField = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();
            if ($request->status = '1') {
                AstrologerNextOnlineTime::where('astrologer_id', $userID)
                    ->where('type', 'video')
                    ->update([
                        'video_n_o_date' => null,
                        'video_n_o_time' => null,
                    ]);
            }
            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        } elseif ($request->type == 'emergency_call') {
            $astrologer = Astrologer::where('user_id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new Astrologer();
            } else {
                $astrologer->user_id = $userID;
            }

            // Update status based on call type
            $statusField = 'status_' . $request->type;

            $astrologer->$statusField = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        } else {
            $astrologer = Astrologer::where('user_id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new Astrologer();
            } else {
                $astrologer->user_id = $userID;
            }

            // Update status based on call type
            $statusField = 'status_' . $request->type;

            $astrologer->$statusField = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        }
    }

    // public function astrologerOnlineNextTime(Request $request)
    // {
    //     $astrologer_id = $request->input('astrologer_id');
    //     $userID = $request->input('id');
    //     if(($request->type != 'chat') && ($request->type != 'call') && ($request->type != 'video')  ){
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid next online time '
    //         ]);
    //     }
    //     $rules = [
    //         'next_online_time' => 'required_if:type,==,chat',
    //         'next_online_time' => 'required_if:type,==,call',
    //         'next_online_time' => 'required_if:type,==,video',
    //         'next_online_date' => 'required_if:type,==,chat',
    //         'next_online_date' => 'required_if:type,==,call',
    //         'next_online_date' => 'required_if:type,==,video',
    //             ];

    //     $validation = Validator::make($request->all(), $rules);

    //     if ($validation->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'errors' => $validation->errors()
    //         ]);
    //     }

    //     if ($request->type == 'chat') {
    //         $data = [];
    //             $astrologers = AstrologerNextOnlineTime::where('id', $userID)->where('type', $request->type)->first();
    //                 if( !$userID){
    //                     foreach ($request->next_online_date as $key => $astrologer1) {
    //                         $astrologer = new AstrologerNextOnlineTime(); // Create a new astrologer object for each iteration
    //                         $astrologer->type = $request->type;
    //                         $astrologer->astrologer_id = $astrologer_id; // Assuming $astrologer_id is defined somewhere
    //                         $astrologer->chat_n_o_time = $request->next_online_time[$key];
    //                         $astrologer->chat_n_o_date = $request->next_online_date[$key];
    //                         $astrologer->save();
    //                         $chat = AstrologerNextOnlineTime::where('id', $astrologer->id)->first();
    //                         $data[] = $chat;
    //                     }

    //                     return response()->json([
    //                         'status' => true,
    //                         'data' => $data,
    //                         'message' => 'Status  successfully'
    //                     ]);
    //                 }else{
    //                     if($userID && $astrologer){
    //                         foreach ($request->next_online_date as $key => $astrologer1) {
    //                         $astrologer->chat_n_o_time = $request->next_online_time[$key];
    //                         $astrologer->chat_n_o_date = $request->next_online_date[$key];
    //                         $astrologer->save();
    //                         }
    //                     return response()->json([
    //                         'status' => true,
    //                         'data' => $astrologer,
    //                         'message' => 'Status  successfully'
    //                     ]);
    //                     }
    //                     else{
    //                         return response()->json([
    //                             'status' => true,
    //                             'data' => $astrologer,
    //                             'message' => 'Status  Unsuccessfully'
    //                         ]);
    //                     }

    //                 }

    //                 }
    //     elseif($request->type =='call'){
    //         $data = [];
    //         $astrologer = AstrologerNextOnlineTime::where('id', $userID)->where('type', $request->type)->first();

    //         if( !$userID){
    //             foreach ($request->next_online_date as $key => $astrologer3) {
    //                 $astrologer = new AstrologerNextOnlineTime(); // Create a new astrologer object for each iteration
    //                 $astrologer->type =$request->type;
    //                 $astrologer->astrologer_id =$astrologer_id;
    //                 $astrologer->call_n_o_time =$request->next_online_time[$key];
    //                 $astrologer->call_n_o_date =$request->next_online_date[$key];
    //                 $astrologer->save();
    //                 $call = AstrologerNextOnlineTime::where('id', $astrologer->id)->first();
    //                 $data[] = $call;
    //             }
    //             return response()->json([
    //                 'status' => true,
    //                 'data' => $data,
    //                 'message' => 'Status  successfully'
    //             ]);
    //         }else{
    //             if($userID && $astrologer){
    //                 foreach ($request->next_online_date as $key => $astrologer3) {
    //                 // $astrologer->id = $userID;
    //                 // $astrologer->type =$request->type;
    //                 // $astrologer->astrologer_id =$astrologer_id;
    //                 $astrologer->call_n_o_time =$request->next_online_time[$key];
    //                 $astrologer->call_n_o_date =$request->next_online_date[$key];

    //                 $astrologer->save();
    //                 }
    //             return response()->json([
    //                 'status' => true,
    //                 'data' => $astrologer,
    //                 'message' => 'Status  successfully'
    //             ]);
    //             }
    //             else{
    //                 return response()->json([
    //                     'status' => true,
    //                     'data' => $astrologer,
    //                     'message' => 'Status  Unsuccessfully'
    //                 ]);
    //             }

    //         }

    //     }

    //     else{
    //         $data = [];
    //         $astrologer = AstrologerNextOnlineTime::where('id', $userID)->where('type', $request->type)->first();

    //         if(!$userID){
    //             foreach ($request->next_online_date as $key => $astrologer2) {
    //                 $astrologer = new AstrologerNextOnlineTime(); // Create a new astrologer object for each iteration
    //                 $astrologer->type =$request->type;
    //                 $astrologer->astrologer_id =$astrologer_id;
    //                 $astrologer->video_n_o_time =$request->next_online_time[$key];
    //                 $astrologer->video_n_o_date =$request->next_online_date[$key];
    //                 $astrologer->save();
    //                 $vc = AstrologerNextOnlineTime::where('id', $astrologer->id)->first();
    //                 $data[] = $vc;
    //             }
    //             return response()->json([
    //                 'status' => true,
    //                 'data' => $data,
    //                 'message' => 'Status  successfully'
    //             ]);
    //         }else{
    //             if($userID && $astrologer){
    //                 foreach ($request->next_online_date as $key => $astrologer2) {
    //                 // $astrologer->id = $userID;
    //                 // $astrologer->type =$request->type;
    //                 // $astrologer->astrologer_id =$astrologer_id;
    //                 $astrologer->video_n_o_time =$request->next_online_time[$key];
    //                 $astrologer->video_n_o_date =$request->next_online_date[$key];

    //                 $astrologer->save();
    //                 }
    //             return response()->json([
    //                 'status' => true,
    //                 'data' => $astrologer,
    //                 'message' => 'Status  successfully'
    //             ]);
    //             }
    //             else{
    //                 return response()->json([
    //                     'status' => true,
    //                     'data' => $astrologer,
    //                     'message' => 'Status  Unsuccessfully'
    //                 ]);
    //             }

    //         }

    //     }

    // }

    public function astrologerOnlineNextTime(Request $request)
    {
        $astrologer_id = $request->input('astrologer_id');
        $type = $request->input('type');
        if (!in_array($request->type, ['chat', 'call', 'video'])) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid next online time',
            ]);
        }

        $rules = [
            'next_online_time' => 'required',
            'next_online_date' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $data = [];
        $astrologer = AstrologerNextOnlineTime::where('astrologer_id', $astrologer_id)
            ->where('type', $type)
            ->first();

        if (!$astrologer) {
            $astrologer = new AstrologerNextOnlineTime();
            $astrologer->type = $request->type;
            $astrologer->astrologer_id = $astrologer_id;
        }
        $astrologer->chat_n_o_time = $request->type == 'chat' ? $request->next_online_time : null;
        $astrologer->chat_n_o_date = $request->type == 'chat' ? $request->next_online_date : null;
        $astrologer->call_n_o_time = $request->type == 'call' ? $request->next_online_time : null;
        $astrologer->call_n_o_date = $request->type == 'call' ? $request->next_online_date : null;
        $astrologer->video_n_o_time = $request->type == 'video' ? $request->next_online_time : null;
        $astrologer->video_n_o_date = $request->type == 'video' ? $request->next_online_date : null;

        $astrologer->save();

        return response()->json([
            'status' => true,
            'data' => $astrologer,
            'message' => 'Status updated successfully',
        ]);
    }

    public function astrologerImage(Request $request)
    {
        $userID = $request->input('astrologer_id');

        // Check for valid types
        if ($request->type != 'gallery' && $request->type != 'dp' && $request->type != 'reel') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid items type',
            ]);
        }

        // Validation rules
        $rules = [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image' => 'required_if:type,reel',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        // Handling different types
        if ($request->type == 'gallery' || $request->type == 'dp') {
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $random_no = mt_rand(100, 999); // Using mt_rand for random number generation
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/astrologer_gallery/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);

                // Create a new AstrologerGallery instance
                $astrologerGallery = new AstrologerGallery();
                $astrologerGallery->image = $final_image_name;
                $astrologerGallery->type = $request->type;
                $astrologerGallery->astrologer_id = $request->astrologer_id;
                $astrologerGallery->save();

                return response()->json([
                    'status' => true,
                    'data' => $astrologerGallery,
                    'message' => 'Data inserted successfully',
                ]);
            }
        } elseif ($request->type == 'reel') {
            $astrologerGallery = new AstrologerGallery();
            $astrologerGallery->astrologer_id = $request->astrologer_id;
            $astrologerGallery->image = $request->image;
            $astrologerGallery->type = $request->type;
            $astrologerGallery->save();
            return response()->json([
                'status' => true,
                'data' => $astrologerGallery,
                'message' => 'Data inserted successfully',
            ]);
        }
    }

    public function astrologerImageStatus(Request $request)
    {
        $userID = $request->input('id');
        if ($request->type != 'gallery' && $request->type != 'dp' && $request->type != 'reel') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid call type',
            ]);
        }
        $rules = [
            'status' => 'required_if:type,==,gallery',
            'status' => 'required_if:type,==,dp',
            'status' => 'required_if:type,==,reel',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }
        if ($request->type == 'gallery') {
            $astrologer = AstrologerGallery::where('id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new AstrologerGallery();
            } else {
                $astrologer->id = $userID;
            }
            $astrologer->status = (int) $request->status;
            // Save or update astrologer
            $astrologer->save();

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        } elseif ($request->tpye == 'dp') {
            $astrologer = AstrologerGallery::where('id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new AstrologerGallery();
            } else {
                $astrologer->id = $userID;
            }
            $astrologer->status = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        } else {
            $astrologer = AstrologerGallery::where('id', $userID)->first();

            // If no astrologer found, create a new one
            if ($astrologer == null) {
                $astrologer = new AstrologerGallery();
            } else {
                $astrologer->id = $userID;
            }
            $astrologer->status = (int) $request->status;

            // Save or update astrologer
            $astrologer->save();

            return response()->json([
                'status' => true,
                'data' => $astrologer,
                'message' => 'Status updated successfully',
            ]);
        }
    }

    public function astrologerGalleryDelete(Request $request)
    {
        $userID = $request->input('id');

        $astrologerGalleryDelete = AstrologerGallery::where('id', $userID)->delete();
        return response()->json([
            'status' => true,
            // 'data' => $astrologerGalleryDelete,
            'message' => 'Delete Successfully',
        ]);
    }

    public function astrologerGallery(Request $request)
    {
        $userID = $request->input('user_id');
        $type = $request->input('type');
        if ($request->type != 'gallery' && $request->type != 'dp' && $request->type != 'reel') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid call type',
            ]);
        }
        $rules = [
            'status' => 'required_if:type,==,gallery',
            'status' => 'required_if:type,==,dp',
            'status' => 'required_if:type,==,reel',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }
        if ($request->type == 'gallery') {
            $astrologerGallery = AstrologerGallery::where('astrologer_id', $userID)
                ->where('type', $type)
                ->get();
            return response()->json([
                'status' => true,
                'data' => $astrologerGallery,
            ]);
        } elseif ($request->tpye == 'dp') {
            $astrologerGallery = AstrologerGallery::where('astrologer_id', $userID)
                ->where('type', $type)
                ->get();

            return response()->json([
                'status' => true,
                'data' => $astrologerGallery,
            ]);
        } else {
            $astrologerGallery = AstrologerGallery::where('astrologer_id', $userID)
                ->where('type', $type)
                ->get();

            return response()->json([
                'status' => true,
                'data' => $astrologerGallery,
            ]);
        }
    }

    public function waitListUser(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $userId = $request->input('astrologer_id');
                $communicationIds = Communication::where('astrologer_id', $userId)
                    ->where('order_count', '!=', 1)
                    ->orderBy('id', 'ASC')
                    ->pluck('user_id');

                // Convert the collection to an array for use in FIELD function
                $communicationIdsArray = $communicationIds->toArray();

                // Fetch users (astrologers) based on communication IDs
                $usersQuery = User::whereIn('id', $communicationIdsArray)
                    ->where('status', 1)
                    ->where('user_type', 2)
                    // ->where('is_online', 1)
                    ->select('id', 'name', 'avatar', 'user_type', 'display_name')
                    ->with([
                        'customer' => function ($query) {
                            $query->select('id', 'user_id', 'gender', 'dob', 'dob_place', 'dob_time', 'current_address', 'address', 'pincode');
                        },
                    ]);

                if (!empty($communicationIdsArray)) {
                    // If there are communication IDs, order by them
                    $usersQuery->orderByRaw('FIELD(id, ' . implode(',', $communicationIdsArray) . ')');
                } else {
                    // If communicationIdsArray is empty, return empty users array
                    return response()->json(['status' => false, 'users' => []]);
                }

                // Execute the query and get the results
                $users = $usersQuery->get();

                foreach ($users as $user) {
                    $chatRequest = Communication::where('user_id', $user->id)
                        ->where('order_count', '!=', 1)
                        ->orderBy('id', 'DESC')
                        ->first();
                    if ($chatRequest) {
                        $customer = $user->customer;
                        if ($customer) {
                            $customer->duration_time = $chatRequest->duration_time;
                            $customer->update_start_time = $chatRequest->update_start_time ?? "";
                            $customer->wait_time = $chatRequest->wait_time;
                            $customer->is_freechat = $chatRequest->is_freechat;
                            $customer->OrderId = $chatRequest->order_id;
                            $customer->type = $chatRequest->type;
                            $customer->start_time = $chatRequest->start_time ?? "";
                            $customer->created_at = $chatRequest->created_at;
                            $customer->token_no = $chatRequest->id;
                            $customer->status = $chatRequest->order_count;
                            $customer->info_id = $chatRequest->info_id;
                        }
                    }
                }

                if ($users->isNotEmpty()) {
                    return response()->json(['status' => true, 'users' => $users]);
                } else {
                    return response()->json(['status' => false, 'users' => []]);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Operation failed. Please try again later.',
                    'cause' => $e->getMessage(),
                ]);
            }
        }
    }

    // public function waitListUserNew(Request $request) {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $userId = $request->input('astrologer_id');
    //             $communicationIds = Communication::where('astrologer_id', $userId)
    //             ->where('order_count','!=' ,1)
    //             ->orderBy('id', 'ASC')
    //             ->pluck('user_id');

    //             // Convert the collection to an array for use in FIELD function
    //             $communicationIdsArray = $communicationIds->toArray();

    //             // Fetch users (astrologers) based on communication IDs
    //             $usersQuery  = User::whereIn('id', $communicationIdsArray)
    //                 ->where('status', 1)
    //                 ->where('user_type', 2)
    //                 // ->where('is_online', 1)
    //                 ->select('id', 'name', 'avatar', 'user_type' ,'display_name')
    //                 ->with([
    //                     'customer' => function ($query) {
    //                         $query->select('id', 'user_id');
    //                     }
    //                 ]);

    //                 if (!empty($communicationIdsArray)) {
    //                     // If there are communication IDs, order by them
    //                     $usersQuery->orderByRaw('FIELD(id, ' . implode(',', $communicationIdsArray) . ')');
    //                 } else {
    //                     // If communicationIdsArray is empty, return empty users array
    //                     return response()->json(['status' => false, 'users' => [] ]);
    //                 }

    //                 // Execute the query and get the results
    //                 $users = $usersQuery->get();

    //                 foreach ($users as $user) {
    //                     // Perform the join query to get the latest chat request for the user
    //                     $chatRequest = Communication::join('user_infos', 'user_infos.id', '=', 'communications.info_id')
    //                     ->where('communications.user_id', $user->id) // Specify the table name for user_id
    //                     ->where('order_count', '!=', 1)
    //                     ->select('communications.*', 'user_infos.dob', 'user_infos.dob_place', 'user_infos.dob_time', 'user_infos.rashi',
    //                              'user_infos.gender', 'user_infos.last_name', 'user_infos.not_exact_dob_time', 'user_infos.lat', 'user_infos.lon',
    //                              'user_infos.first_name') // Specify only the needed columns from user_infos
    //                     ->orderBy('communications.id', 'DESC')
    //                     ->first();

    //                     $user->name =$chatRequest->first_name.' '. $chatRequest->last_name;
    //                     // If a chat request is found, update the customer details
    //                     if ($chatRequest) {
    //                         $customer = $user->customer;
    //                         if ($customer) {
    //                             // Update customer properties with chat request details
    //                             $customer->customer_name =$chatRequest->first_name.' '. $chatRequest->last_name;
    //                             $customer->gender = $chatRequest->gender;
    //                             $customer->dob = $chatRequest->dob ?? "";
    //                             $customer->dob_place = $chatRequest->dob_place;
    //                             $customer->dob_time = $chatRequest->dob_time;
    //                             $customer->not_exact_dob_time =(string) $chatRequest->not_exact_dob_time;
    //                             $customer->lat = (string)$chatRequest->lat;
    //                             $customer->lon = (string)$chatRequest->lon;
    //                             $customer->rashi = $chatRequest->rashi ?? "";
    //                             $customer->token_no =(string) $chatRequest->id;
    //                             $customer->info_id = $chatRequest->info_id;
    //                             $customer->status = (string)$chatRequest->order_count;
    //                             $customer->OrderId = $chatRequest->order_id;
    //                             $customer->duration_time = $chatRequest->duration_time;
    //                             $customer->start_time = $chatRequest->start_time ?? "";
    //                             $customer->update_start_time = $chatRequest->update_start_time ?? "";
    //                             $customer->wait_time = $chatRequest->wait_time;
    //                             $customer->is_freechat = (string)$chatRequest->is_freechat;
    //                             $customer->type = $chatRequest->type;
    //                             $customer->created_at = $chatRequest->created_at;

    //                         }
    //                     }
    //                 }

    //             if ($users->isNotEmpty()) {
    //                 return response()->json(['status' => true, 'users' => $users]);
    //             } else {
    //                 return response()->json(['status' => false, 'users' => [] ]);
    //             }

    //         } catch (\Exception $e) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Operation failed. Please try again later.',
    //                 'cause' => $e->getMessage(),
    //             ]);
    //         }
    //     }
    // }

    public function waitListUserNew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $userId = $request->input('astrologer_id');
                $communicationIds = Communication::where('astrologer_id', $userId)
                    ->where('order_count', '!=', 1)
                    ->orderBy('id', 'ASC')
                    ->pluck('user_id');

                $communicationIdsArray = $communicationIds->toArray();

                $usersQuery = DB::table('users')
                    ->whereIn('id', $communicationIdsArray)
                    ->where('status', 1)
                    ->where('user_type', 2)
                    ->select('id', 'name', 'avatar', 'user_type', 'display_name');
               
                if (!empty($communicationIdsArray)) {
                    $usersQuery->orderByRaw('FIELD(id, ' . implode(',', $communicationIdsArray) . ')');
                } else {
                    return response()->json(['status' => false, 'users' => []]);
                }

                $users = $usersQuery->get();

                foreach ($users as $user) {
                    $chatRequest = Communication::join('user_infos', 'user_infos.id', '=', 'communications.info_id')
                        ->where('communications.user_id', $user->id)
                        ->where('communications.order_count', '!=', 1)
                        ->select(
                            'communications.*',
                            'user_infos.dob',
                            'user_infos.user_id',
                            'user_infos.id as u_id',
                            'user_infos.dob_place',
                            'user_infos.dob_time',
                            'user_infos.rashi',
                            'user_infos.gender',
                            'user_infos.last_name',
                            'user_infos.not_exact_dob_time',
                            'user_infos.lat',
                            'user_infos.lon',
                            'user_infos.first_name'
                        )
                        ->orderBy('communications.id', 'ASC')
                        ->first();

                    if ($chatRequest != null) {
                        $live = DB::table('connect_lists')
                            ->where('communication_id', $chatRequest->id) // Adjusted to match the specific chat request
                            ->first();

                        $user->name = $chatRequest->first_name . ' ' . $chatRequest->last_name;
                        $user->avatar = url('uploads/customer/' . $user->avatar);

                        $customer = new \stdClass();

                        $customer->user_id = $chatRequest->user_id ?? "";
                        $customer->id = (int) $chatRequest->u_id ?? "";
                        $customer->customer_name = $chatRequest->first_name . ' ' . $chatRequest->last_name;
                        $customer->gender = $chatRequest->gender;
                        $customer->dob = $chatRequest->dob ?? "";
                        $customer->dob_place = $chatRequest->dob_place;
                        $customer->dob_time = $chatRequest->dob_time;
                        $customer->lat = (string) $chatRequest->lat;
                        $customer->lon = (string) $chatRequest->lon;
                        $customer->rashi = $chatRequest->rashi ?? "";
                        $customer->not_exact_dob_time = (string) $chatRequest->not_exact_dob_time;
                        $customer->token_no = (string) $chatRequest->id;
                        $customer->info_id = $chatRequest->info_id;
                        $customer->status = (string) $chatRequest->order_count;
                        $customer->OrderId = $chatRequest->order_id;
                        $customer->duration_time = $chatRequest->duration_time;
                        $customer->start_time = $chatRequest->start_time ?? "";
                        $customer->update_start_time = $chatRequest->update_start_time ?? "";
                        $customer->wait_time = $chatRequest->wait_time;
                        $customer->is_freechat = (string) $chatRequest->is_freechat;
                        $customer->type = $chatRequest->type;
                        $customer->created_at = $chatRequest->created_at;
                        $customer->token = $live && $chatRequest->order_count == '2' && in_array($chatRequest->type, ['call', 'video']) ? $live->connect_token : "";
                        $customer->channel = $live && $chatRequest->order_count == '2' && in_array($chatRequest->type, ['call', 'video']) ? $live->channel_name : "";

                        $user->customer = $customer;
                    }
                }
                // dd($users);

                if ($users->isNotEmpty()) {
                    return response()->json(['status' => true, 'users' => $users]);
                } else {
                    return response()->json(['status' => false, 'users' => []]);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Operation failed. Please try again later.',
                    'cause' => $e->getMessage(),
                ]);
            }
        }
    }

    public function callChatList(Request $request)
    {
        if ($request->isMethod('post')) {
            if ($request->type != 'chat' && $request->type != 'call' && $request->type != 'video') {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid type',
                ]);
            }
            $rules = [
                'type' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            try {
                $userId = $request->input('astrologer_id');
                $type = $request->input('type');

                if (in_array($type, ['chat', 'call', 'video'])) {
                    // Step 1: Fetch communication IDs associated with the product
                    $communicationIds = Communication::join('users', 'communications.user_id', '=', 'users.id')
                        ->join('customers', 'users.id', '=', 'customers.user_id')
                        ->where('communications.astrologer_id', $userId)
                        ->where('communications.order_count', '!=', 2)
                        ->where('communications.type', $type)
                        ->where('users.status', 1)

                        ->where('users.user_type', 2) // Filter by type
                        ->orderBy('communications.created_at', 'DESC')
                        ->select(
                            'customers.*',
                            'users.id as user_id',
                            'users.name',
                            'users.avatar',
                            'users.user_type',
                            'communications.id as communication_id',
                            'communications.duration_time',
                            'communications.type as communication_type',
                            'communications.created_at as communication_created_at',
                            'communications.start_time',
                            'communications.end_time',
                            'communications.total_price',
                            'communications.order_id',
                            'communications.order_count as communication_order_count'
                        )
                        ->get();

                    $formattedUsers = $communicationIds->map(function ($user) use ($type) {
                        // Calculate the rate based on the type
                        $rate = 0;
                        if ($type == 'chat') {
                            $rate = $user->total_price / 5;
                        } else {
                            $rate = number_format($user->total_price / $user->duration_time, 2);
                        }

                        $customer = [
                            'id' => $user->communication_id,
                            'user_id' => (string) $user->user_id,
                            'gender' => $user->gender,
                            'dob' => $user->dob,
                            'dob_place' => $user->dob_place,
                            'dob_time' => $user->dob_time,
                            'current_address' => $user->current_address,
                            'address' => $user->address,
                            'pincode' => $user->pincode,
                            'duration_time' => $user->duration_time,
                            'type' => $user->communication_type,
                            'created_at' => $user->communication_created_at,
                            'token_no' => $user->communication_id,
                            'status' => $user->communication_order_count,
                            'wait_time' => $user->wait_time,
                            'start_time' => $user->start_time ?? "",
                            'update_start_time' => date('Y-m-d H:i:s', strtotime($user->start_time)),
                            'duration' => date('Y-m-d H:i', strtotime($user->start_time)) . ' - ' . date('H:i', strtotime($user->end_time)),
                            'total_price' => $user->total_price,
                            'rate' => (int) $rate,
                            'order_id' => $user->order_id,
                        ];

                        return [
                            'id' => $user->user_id,
                            'name' => $user->name,
                            'avatar' => $user->avatar,
                            'user_type' => $user->user_type,
                            'customer' => $customer,
                        ];
                    });

                    if ($formattedUsers->isNotEmpty()) {
                        return response()->json(['status' => true, 'users' => $formattedUsers]);
                    } else {
                        return response()->json(['status' => false, 'users' => []]);
                    }
                }
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Operation failed. Please try again later.',
                    'cause' => $e->getMessage(),
                ]);
            }
        }
    }

    // public function callChatListNew(Request $request) {
    //     if ($request->isMethod('post')) {
    //         // Validate the request type
    //         if (!in_array($request->type, ['chat', 'call', 'video'])) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Invalid type'
    //             ]);
    //         }

    //         $rules = [
    //             'type' => 'required',
    //         ];

    //         $validation = Validator::make($request->all(), $rules);

    //         if ($validation->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validation->errors()
    //             ]);
    //         }

    //         try {
    //             $userId = $request->input('astrologer_id');
    //             $type = $request->input('type');

    //             // Step 1: Fetch communication details associated with the astrologer
    //             $communicationIds = Communication::join('users', 'communications.user_id', '=', 'users.id')
    //                 ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
    //                 ->where('communications.astrologer_id', $userId)
    //                 ->where('communications.type', $type)
    //                 ->where('users.status', 1)
    //                 ->where('users.user_type', 2) // Filter by user type
    //                 ->orderBy('communications.created_at', 'DESC')
    //                 ->select(
    //                     'user_infos.*',
    //                     'users.id as user_id',
    //                     'users.name',
    //                     'users.avatar',
    //                     'users.user_type',
    //                     'communications.id as communication_id',
    //                     'communications.duration_time',
    //                     'communications.type as communication_type',
    //                     'communications.created_at as communication_created_at',
    //                     'communications.start_time',
    //                     'communications.end_time',
    //                     'communications.total_price',
    //                     'communications.info_id',
    //                     'communications.is_freechat',
    //                     'communications.order_id',
    //                     'communications.order_count as communication_order_count'
    //                 )
    //                 ->get();

    //             $communicationIdsArray = $communicationIds->pluck('communication_id')->toArray();

    //             // Fetch live communication details
    //             $live = DB::table('connect_lists')->whereIn('communication_id', $communicationIdsArray)->first();

    //             $formattedUsers = $communicationIds->map(function ($user) use ($type, $live) {
    //                 // Calculate the rate based on the total price and duration time
    //                 $rate = number_format($user->total_price / $user->duration_time, 2);

    //                 $customer = [
    //                     'id' => $user->communication_id,
    //                     'user_id' => (string) $user->user_id,
    //                     'gender' => $user->gender,
    //                     'dob' => $user->dob,
    //                     'customer_name' => $user->first_name . ' ' . $user->last_name,
    //                     'rashi' => $user->rashi ?? "",
    //                     'dob_place' => $user->dob_place,
    //                     'dob_time' => $user->dob_time,
    //                     'lat' => (string)$user->lat,
    //                     'lon' => (string)$user->lon,
    //                     'info_id' => $user->info_id,
    //                     'is_freechat' => $user->is_freechat,
    //                     'duration_time' => $user->duration_time,
    //                     'type' => $user->communication_type,
    //                     'token' => ($user->communication_order_count == '2' && in_array($user->communication_type, ['call', 'video'])) ? $live->connect_token : "",
    //                     'channel' => ($user->communication_order_count == '2' && in_array($user->communication_type, ['call', 'video'])) ? $live->channel_name : "",
    //                     // 'token' => $user->communication_order_count == '2' ? $live->connect_token : "",
    //                     // 'channel' => $user->communication_order_count == '2' ? $live->channel_name : "",
    //                     'created_at' => $user->communication_created_at,
    //                     'token_no' => $user->communication_id,
    //                     'start_time' => $user->start_time ?? "",
    //                     'status' => $user->communication_order_count,
    //                     'wait_time' => $user->wait_time ?? "",
    //                     'update_start_time' => date('Y-m-d H:i:s', strtotime($user->start_time)),
    //                     'duration' => date('Y-m-d H:i', strtotime($user->start_time)) . ' - ' . date('H:i', strtotime($user->end_time)),
    //                     'total_price' => $user->total_price,
    //                     'rate' => (int)$rate,
    //                     'order_id' => $user->order_id
    //                 ];

    //                 return [
    //                     'id' => $user->user_id,
    //                     'name' => $user->first_name . ' ' . $user->last_name,
    //                     'avatar' =>  url('uploads/customer/' . $user->avatar) ,
    //                     'user_type' => $user->user_type,
    //                     'customer' => $customer
    //                 ];
    //             });

    //             if ($formattedUsers->isNotEmpty()) {
    //                 return response()->json(['status' => true, 'users' => $formattedUsers]);
    //             } else {
    //                 return response()->json(['status' => false, 'users' => []]);
    //             }
    //         } catch (\Exception $e) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Operation failed. Please try again later.',
    //                 'cause' => $e->getMessage(),
    //             ]);
    //         }
    //     }
    // }
    public function callChatListNew(Request $request)
{
    if ($request->isMethod('post')) {
        // Validate the request type
        if (!in_array($request->type, ['chat', 'call', 'video'])) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid type',
            ]);
        }

        $rules = [
            'type' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        try {
            $userId = $request->input('astrologer_id');
            $type = $request->input('type');

            // Step 1: Fetch communication details from the last 3 days
            $communicationIds = Communication::join('users', 'communications.user_id', '=', 'users.id')
                ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
                ->where('communications.astrologer_id', $userId)
                ->where('communications.type', $type)
                ->where('communications.order_count', 1)
                ->where('communications.created_at', '>=', now()->subDays(3)) // Filter for last 3 days
                ->where('users.status', 1)
                ->where('users.user_type', 2)
                ->orderBy('communications.created_at', 'DESC')
                ->select(
                    'user_infos.*',
                    'users.id as user_id',
                    'users.name',
                    'users.avatar',
                    'users.user_type',
                    'communications.id as communication_id',
                    'communications.duration_time',
                    'communications.type as communication_type',
                    'communications.created_at as communication_created_at',
                    'communications.start_time',
                    'communications.end_time',
                    'communications.total_price',
                    'communications.info_id',
                    'communications.is_freechat',
                    'communications.order_id',
                    'communications.order_count as communication_order_count'
                )
                ->get();

            $communicationIdsArray = $communicationIds->pluck('communication_id')->toArray();

            // Fetch live communication details
            $live = DB::table('connect_lists')
                ->whereIn('communication_id', $communicationIdsArray)
                ->first();

            $formattedUsers = $communicationIds->map(function ($user) use ($type, $live, $userId) {
                $check = Astrologer::where('user_id', $userId)->first();
                $commission = $check->commision_percentage ?? 50;

                $total_price = 0;
                $rate = 0;
                if ($commission) {
                    $total_price = number_format(($commission / 100) * $user->total_price, 2) ?? 0;
                    $rate = $user->duration_time > 0 ? number_format($user->total_price / $user->duration_time, 2) : 0;
                }

                $customer = [
                    'id' => $user->communication_id,
                    'user_id' => (string) $user->user_id,
                    'gender' => $user->gender,
                    'dob' => $user->dob,
                    'customer_name' => $user->first_name . ' ' . $user->last_name,
                    'rashi' => $user->rashi ?? "",
                    'dob_place' => $user->dob_place,
                    'dob_time' => $user->dob_time,
                    'lat' => (string) $user->lat,
                    'lon' => (string) $user->lon,
                    'info_id' => $user->info_id,
                    'is_freechat' => $user->is_freechat,
                    'duration_time' => $user->duration_time,
                    'type' => $user->communication_type,
                    'token' => $user->communication_order_count == '2' && in_array($user->communication_type, ['call', 'video']) ? $live->connect_token : "",
                    'channel' => $user->communication_order_count == '2' && in_array($user->communication_type, ['call', 'video']) ? $live->channel_name : "",
                    'created_at' => $user->communication_created_at,
                    'token_no' => $user->communication_id,
                    'end_time' => $user->end_time ?? "",
                    'start_time' => $user->start_time ?? "",
                    'status' => $user->communication_order_count,
                    'wait_time' => $user->wait_time ?? "",
                    'update_start_time' => date('Y-m-d H:i:s', strtotime($user->start_time)),
                    'duration' => date('Y-m-d H:i', strtotime($user->start_time)) . ' - ' . date('H:i', strtotime($user->end_time)),
                    'total_price' => (string) $total_price,
                    'rate' => (int) $rate,
                    'order_id' => $user->order_id,
                ];

                return [
                    'id' => $user->user_id,
                    'name' => $user->first_name . ' ' . $user->last_name,
                    'avatar' => url('uploads/customer/' . $user->avatar),
                    'user_type' => $user->user_type,
                    'customer' => $customer,
                ];
            });

            if ($formattedUsers->isNotEmpty()) {
                return response()->json(['status' => true, 'users' => $formattedUsers]);
            } else {
                return response()->json(['status' => false, 'users' => []]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Operation failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }
}

    // public function callChatListNew(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         // Validate the request type
    //         if (!in_array($request->type, ['chat', 'call', 'video'])) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Invalid type',
    //             ]);
    //         }

    //         $rules = [
    //             'type' => 'required',
    //         ];

    //         $validation = Validator::make($request->all(), $rules);

    //         if ($validation->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validation->errors(),
    //             ]);
    //         }

    //         try {
    //             $userId = $request->input('astrologer_id');
    //             $type = $request->input('type');

    //             // Step 1: Fetch communication details associated with the astrologer
    //             $communicationIds = Communication::join('users', 'communications.user_id', '=', 'users.id')
    //                 ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
    //                 ->where('communications.astrologer_id', $userId)
    //                 ->where('communications.type', $type)
    //                 ->where('communications.order_count', 1)
    //                 ->where('users.status', 1)
    //                 ->where('users.user_type', 2) // Filter by user type
    //                 ->orderBy('communications.created_at', 'DESC')
    //                 ->select(
    //                     'user_infos.*',
    //                     'users.id as user_id',
    //                     'users.name',
    //                     'users.avatar',
    //                     'users.user_type',
    //                     'communications.id as communication_id',
    //                     'communications.duration_time',
    //                     'communications.type as communication_type',
    //                     'communications.created_at as communication_created_at',
    //                     'communications.start_time',
    //                     'communications.end_time',
    //                     'communications.total_price',
    //                     'communications.info_id',
    //                     'communications.is_freechat',
    //                     'communications.order_id',
    //                     'communications.order_count as communication_order_count'
    //                 )
    //                 ->get();

    //             $communicationIdsArray = $communicationIds->pluck('communication_id')->toArray();

    //             // Fetch live communication details
    //             $live = DB::table('connect_lists')
    //                 ->whereIn('communication_id', $communicationIdsArray)
    //                 ->first();
    //             // dd(  $check);

    //             $formattedUsers = $communicationIds->map(function ($user) use ($type, $live, $userId) {
    //                 // Check to avoid division by zero

    //                 $check = Astrologer::where('user_id', $userId)->first();
    //                 $commission = $check->commision_percentage ?? 50;
    //                 if ($commission) {
    //                     $total_price = number_format(($commission / 100) * $user->total_price, 2) ?? 0;
    //                     $rate = $user->duration_time > 0 ? number_format($user->total_price / $user->duration_time, 2) : 0;
    //                 }
    //                 $customer = [
    //                     'id' => $user->communication_id,
    //                     'user_id' => (string) $user->user_id,
    //                     'gender' => $user->gender,
    //                     'dob' => $user->dob,
    //                     'customer_name' => $user->first_name . ' ' . $user->last_name,
    //                     'rashi' => $user->rashi ?? "",
    //                     'dob_place' => $user->dob_place,
    //                     'dob_time' => $user->dob_time,
    //                     'lat' => (string) $user->lat,
    //                     'lon' => (string) $user->lon,
    //                     'info_id' => $user->info_id,
    //                     'is_freechat' => $user->is_freechat,
    //                     'duration_time' => $user->duration_time,
    //                     'type' => $user->communication_type,
    //                     'token' => $user->communication_order_count == '2' && in_array($user->communication_type, ['call', 'video']) ? $live->connect_token : "",
    //                     'channel' => $user->communication_order_count == '2' && in_array($user->communication_type, ['call', 'video']) ? $live->channel_name : "",
    //                     'created_at' => $user->communication_created_at,
    //                     'token_no' => $user->communication_id,
    //                     'end_time' => $user->end_time ?? "",
    //                     'start_time' => $user->start_time ?? "",
    //                     'status' => $user->communication_order_count,
    //                     'wait_time' => $user->wait_time ?? "",
    //                     'update_start_time' => date('Y-m-d H:i:s', strtotime($user->start_time)),
    //                     'duration' => date('Y-m-d H:i', strtotime($user->start_time)) . ' - ' . date('H:i', strtotime($user->end_time)),
    //                     'total_price' => (string) $total_price,
    //                     'rate' => (int) $rate,
    //                     'order_id' => $user->order_id,
    //                 ];

    //                 return [
    //                     'id' => $user->user_id,
    //                     'name' => $user->first_name . ' ' . $user->last_name,
    //                     'avatar' => url('uploads/customer/' . $user->avatar),
    //                     'user_type' => $user->user_type,
    //                     'customer' => $customer,
    //                 ];
    //             });

    //             if ($formattedUsers->isNotEmpty()) {
    //                 return response()->json(['status' => true, 'users' => $formattedUsers]);
    //             } else {
    //                 return response()->json(['status' => false, 'users' => []]);
    //             }
    //         } catch (\Exception $e) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Operation failed. Please try again later.',
    //                 'cause' => $e->getMessage(),
    //             ]);
    //         }
    //     }
    // }

    // public function callChatListNew(Request $request) {
    //     if ($request->isMethod('post')) {
    //         if(($request->type != 'chat') && ($request->type != 'call') && ($request->type != 'video')  ){
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Invalid type'
    //             ]);
    //         }
    //         $rules = [
    //             'type' => 'required',
    //                 ];

    //         $validation = Validator::make($request->all(), $rules);

    //         if ($validation->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validation->errors()
    //             ]);
    //         }

    //         try {
    //             $userId = $request->input('astrologer_id');
    //             $type = $request->input('type');

    //             if (in_array($type, ['chat', 'call', 'video'])) {
    //                 // Step 1: Fetch communication IDs associated with the product
    //                 $communicationIds = Communication::join('users', 'communications.user_id', '=', 'users.id')
    //                     // ->join('customers', 'users.id', '=', 'customers.user_id')
    //                     ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
    //                     ->where('communications.astrologer_id', $userId)
    //                     ->where('communications.type', $type)
    //                     ->where('users.status', 1)
    //                     ->where('users.user_type', 2) // Filter by type
    //                     ->orderBy('communications.created_at', 'DESC')
    //                     ->select('user_infos.*', 'users.id as user_id', 'users.name', 'users.avatar', 'users.user_type', 'communications.id as communication_id', 'communications.duration_time', 'communications.type as communication_type', 'communications.created_at as communication_created_at', 'communications.start_time', 'communications.end_time', 'communications.total_price',  'communications.info_id', 'communications.is_freechat','communications.order_id','communications.order_count as communication_order_count')
    //                     ->get();

    //                 $formattedUsers = $communicationIds->map(function ($user) use ($type) {
    //                     // Calculate the rate based on the type
    //                     $rate = 0;
    //                     // if ($type == 'chat') {
    //                     //     $rate = $user->total_price / 5;
    //                     // } else {
    //                         $rate = number_format($user->total_price / $user->duration_time,2);
    //                     // }

    //                     $customer = [
    //                         'id' => $user->communication_id,
    //                         'user_id' => (string) $user->user_id,
    //                         'gender' => $user->gender,
    //                         'dob' => $user->dob,
    //                         'customer_name' =>$user->first_name.' '. $user->last_name,
    //                         'rashi' => $user->rashi ?? "",
    //                         'dob_place' => $user->dob_place,
    //                         'dob_time' => $user->dob_time,
    //                         'lat' => (string)$user->lat,
    //                         'lon' =>(string) $user->lon,
    //                         'info_id' => $user->info_id,
    //                         'is_freechat' => $user->is_freechat,
    //                         'duration_time' => $user->duration_time,
    //                         'type' => $user->communication_type,
    //                         'created_at' => $user->communication_created_at,
    //                         'token_no' => $user->communication_id,
    //                         'start_time' => $user->start_time ?? "",
    //                         'status' => $user->communication_order_count,
    //                         'wait_time' => $user->wait_time ?? "",
    //                         'update_start_time' => date('Y-m-d H:i:s', strtotime($user->start_time)),
    //                         'duration' => date('Y-m-d H:i', strtotime($user->start_time)) . ' - ' . date('H:i', strtotime($user->end_time)),
    //                         'total_price' => $user->total_price,
    //                         'rate' => (int)$rate,
    //                         'order_id' => $user->order_id
    //                     ];

    //                     return [
    //                         'id' => $user->user_id,
    //                         'name' => $user->first_name.' '. $user->last_name,
    //                         'avatar' => $user->avatar,
    //                         'user_type' => $user->user_type,
    //                         'customer' => $customer
    //                     ];
    //                 });

    //                 if ($formattedUsers->isNotEmpty()) {
    //                     return response()->json(['status' => true, 'users' => $formattedUsers]);
    //                 } else {
    //                     return response()->json(['status' => false, 'users' => []]);
    //                 }
    //             }
    //         } catch (\Exception $e) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Operation failed. Please try again later.',
    //                 'cause' => $e->getMessage(),
    //             ]);
    //         }

    //     }
    // }
    public function mallList(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');

                // Retrieve order_ids from PaymentSuccess model for the given user_id
                $order_ids = PaymentSuccess::where('astrologer_id', $user_id)
                    ->where('product_id', '!=', '')
                    ->pluck('order_id');
                // Retrieve the PaymentSuccess objects for the given user_id
                $order_ids1 = PaymentSuccess::where('astrologer_id', $user_id)
                    ->where('product_id', '!=', '')
                    ->orderBy('id', 'DESC')
                    ->get();

                // Retrieve Wallet objects for the given user_id and conditions
                $wallets = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where('product_id', '!=', '')
                    ->whereNotIn('payment_id', $order_ids)
                    ->orderBy('id', 'DESC')
                    ->get();
                // dd($wallets);
                $productList = [];

                foreach ($wallets as $wallet) {
                    // You can now access properties of each Wallet object
                    $productItem = [
                        'id' => $wallet->id,
                        'user_id' => $wallet->user_id,
                        'astrologer_id' => $wallet->astrologer_id,
                        'payment_id' => $wallet->payment_id,
                        'amount' => $wallet->value,
                        'balance' => $wallet->total_value,
                        'created_at' => $wallet->created_at,
                        'payment_type' => $wallet->payment_type,
                        'remark' => $wallet->remark,
                        'is_success' => $wallet->is_success,
                        'gst_amount' => number_format($wallet->gst_amount, 2, '.', ''),
                        'product_id' => $wallet->product_id,
                        // Other fields you might want to include
                    ];
                    $order_ids1->push($productItem);
                }
                $order_ids1 = $order_ids1->toArray();
                $products = [];
                foreach ($order_ids1 as &$order) {
                    $product = Product::where('status', 1)
                        ->where('id', $order['product_id'])
                        ->first();

                    if ($product) {
                        $product_images = json_decode($product->image, true);
                        $product_image_urls = [];
                        if ($product_images && is_array($product_images)) {
                            foreach ($product_images as $pi) {
                                if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                                    $product_image_urls = url('uploads/product/' . $pi);
                                }
                            }
                        }
                        $order['product_name'] = $product->title;
                        $order['id_product'] = $product->id;
                        $order['quantity'] = 1;
                        $order['product_image'] = $product_image_urls;
                    }

                    $user = User::where('id', $order['user_id'])
                        ->with('customer')
                        ->first();
                    if ($user) {
                        $order['customer_name'] = $user->name;
                        $order['dob'] = $user->customer->dob;
                        $order['tob'] = $user->customer->dob_time;
                        $order['pob'] = $user->customer->dob_place;
                        $order['gender'] = $user->customer->gender;
                    }
                }

                // dd($order_ids1);
                return response()->json([
                    'status' => true,
                    'productList' => $order_ids1,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }
    // public function mallList(Request $request){
    //     if ($request->isMethod('post')) {
    //         try {
    //             $astrologer_id = $request->input('astrologer_id');

    //             // Retrieve order_ids from PaymentSuccess model for the given astrologer_id
    //             $order_ids = PaymentSuccess::where('astrologer_id', $astrologer_id)
    //                                         ->where('product_id','!=',null)
    //                                         ->pluck('order_id');

    //             // Retrieve the PaymentSuccess objects for the given user_id
    //             $order_ids1 = PaymentSuccess::where('astrologer_id', $astrologer_id)
    //                                          ->where('product_id','!=',null)
    //                                            ->orderBy('created_at', 'DESC')
    //                                          ->get();

    //             // Retrieve Wallet objects for the given user_id and conditions
    //             $wallets = Wallet::where('astrologer_id', $astrologer_id)
    //                              ->whereNotNull('customer_d_id')
    //                              ->where('product_id','!=',null)
    //                              ->whereNotIn('payment_id', $order_ids)
    //                              ->orderBy('created_at', 'DESC')
    //                              ->get();

    //             $productList = [];

    //             foreach ($wallets as $wallet) {
    //                 // You can now access properties of each Wallet object
    //                 $productItem = [
    //                     'id' => $wallet->id,
    //                     'user_id' => $wallet->customer_d_id,
    //                     'astrologer_id' => $wallet->astrologer_id,
    //                     'order_id'   => $wallet->payment_id,
    //                     'amount' => $wallet->value,
    //                     'balance' => $wallet->total_value,
    //                     'wallet_deducted' => $wallet->wallet_deducted !== null ? (string)$wallet->wallet_deducted : "0.00",
    //                     'created_at' => $wallet->created_at,
    //                     'payment_type' => $wallet->payment_type,
    //                     'remark' => $wallet->remark,
    //                     'is_success' => $wallet->is_success,
    //                     'gst_amount' => number_format($wallet->gst_amount, 2, '.', ''),
    //                     'product_id' => $wallet->product_id,
    //                     'label' =>"wallet",
    //                 ];
    //                 $order_ids1->push($productItem);
    //             }
    //             $order_ids1 = $order_ids1->toArray();
    //             $products = [];
    //             foreach ($order_ids1 as &$order) {
    //                 $product = Product::where('status', 1)
    //                                   ->where('id', $order['product_id'])
    //                                   ->first();
    //                 if ($product) {
    //                     // $product->title = $product->title;
    //                     if ($product->image != null && file_exists(public_path() . '/uploads/product/' . $product->image)) {
    //                         $product->image = url('uploads/product/' . $product->image);
    //                     }
    //                     $order['product_name'] = $product->title;
    //                     $order['product_image'] = $product->image;
    //                     $order['quantity'] = 1;
    //                 }

    //                 $user = User::where('id', $order['user_id'])->with('customer')->first();
    //                 if ($user) {
    //                     $order['customer_name'] = $user->name;
    //                     $order['dob'] = $user->customer->dob;
    //                     $order['tob'] = $user->customer->dob_time;
    //                     $order['pob'] = $user->customer->dob_place;
    //                     $order['gender'] = $user->customer->gender;
    //                 }
    //             }

    //             return response()->json([
    //                 'status' => true,
    //                 'productList' => $order_ids1,
    //             ]);
    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     }
    // }

    // public function mallList(Request $request) {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $userId = $request->input('astrologer_id');

    //             // Step 1: Fetch AstroProduct IDs associated with the product
    //             $astroProductIds = AstroProduct::where('astrologer_id', $userId)
    //                 ->orderBy('created_at', 'DESC')
    //                 ->pluck('user_id');

    //             // Step 2: Fetch users (astrologers) based on AstroProduct IDs
    //             $users = User::whereIn('id', $astroProductIds)
    //                 ->where('status', 1)
    //                 ->where('user_type', 2)
    //                 ->select('id', 'name','avatar','user_type')
    //                 ->with([
    //                     'customer' => function ($query) {
    //                         $query->select('id', 'user_id', 'gender', 'dob', 'dob_place','dob_time', 'current_address', 'address', 'pincode');
    //                     }
    //                 ])
    //                 ->inRandomOrder()
    //                 ->get();

    //                 foreach ($users as $user) {
    //                     $chatRequest = AstroProduct::where('astrologer_id', $user->id)->first();
    //                     if ($chatRequest) {
    //                         $customer = $user->customer;
    //                         if ($customer) {
    //                             $customer->price = $chatRequest->price;
    //                             $customer->discount_price = $chatRequest->discount_price;
    //                             $customer->duration_time = $chatRequest->duration_time;
    //                             $customer->type = $chatRequest->type;
    //                             $customer->created_at = $chatRequest->created_at;
    //                             $customer->token_no = $chatRequest->id;
    //                             $customer->status = $chatRequest->order_count;
    //                             $customer->duration = $chatRequest->start_time .' '. $chatRequest->end_time;
    //                             $customer->total_price = $chatRequest->total_price;
    //                             $total_price = $chatRequest->total_price / 5;
    //                             $customer->rate = $total_price;
    //                             $customer->order_id = $chatRequest->order_id;
    //                         }
    //                         else {
    //                             $customer->price = 0;
    //                             $customer->discount_price = 0;
    //                         }
    //                     }
    //                 }

    //                 if ($users->isNotEmpty()) {
    //                     return response()->json(['status' => true, 'users' => $users]);
    //                 } else {
    //                     return response()->json(['status' => false, 'users' => [] ]);
    //                 }

    //         } catch (\Exception $e) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Operation failed. Please try again later.',
    //                 'cause' => $e->getMessage(),
    //             ]);
    //         }
    //     }
    // }
    public function astrologerProfile(Request $request)
    {
        $astrologer = User::where('id', $request->user_id)->first();
        $astrologer1 = Astrologer::where('user_id', $request->user_id)->first();
        $loggedInUser1 = User::where('id', $request->user_id)
            ->where('user_type', 1)
            ->first();

        // Check if the user exists
        if (!$loggedInUser1) {
            return response()->json(
                [
                    'status' => false,
                    'message' => 'User not found.',
                ],
                404
            );
        }

        // Set basic user information
        $astrologer1->name = $loggedInUser1->name ?? "";
        $astrologer1->image = $loggedInUser1->avatar ?? "";
        $astrologer1->mobile = $loggedInUser1->mobile ?? "";
        $astrologer1->secondary_number = $loggedInUser1->secondary_number ?? 0;
        $astrologer1->email = $loggedInUser1->email ?? "";

        // Fetch qualification name
        $qualification_name = $astrologer1->qualification_id ?? "";
        $qualification = Qualification::where('id', $qualification_name)
            ->pluck('qualification')
            ->first();

        // Fetch degree name
        $degree_name = $astrologer1->degree_id ?? "";
        $degree = Degree::where('id', $degree_name)
            ->pluck('degree')
            ->first();

        // Add qualification and degree to astrologer object
        $astrologer1->qualification = $qualification ?? "";
        $astrologer1->degree = $degree ?? "";
        $astrologer1->faith = $astrologer1->faith ?? "";
        $astrologer1->tob = $astrologer1->tob ?? "";
        $astrologer1->pob = $astrologer1->pob ?? "";
        $astrologer1->current_address = $astrologer1->current_address ?? "";
        $astrologer1->university = $astrologer1->university ?? "";
        $astrologer1->degree_id = $astrologer1->degree_id ?? "";

        return response()->json([
            'status' => true,
            'astrologer' => $astrologer1,
        ]);
    }

    // public function astrologerProfile(Request $request)
    // {
    //     $astrologer = User::where('id', $request->user_id)->first();
    //     $astrologer1 = Astrologer::where('user_id', $request->user_id)->first();
    //     $loggedInUser1 = User::where('id', $request->user_id)->where('user_type', 1)->first();

    //     // Set basic user information
    //     $astrologer1->name = $loggedInUser1->name ??"";
    //     $astrologer1->image = $loggedInUser1->avatar ??"";
    //     $astrologer1->mobile = $loggedInUser1->mobile ??"";
    //     $astrologer1->secondary_number = $loggedInUser1->secondary_number ??0;
    //     $astrologer1->email = $loggedInUser1->email ??"";

    //     // Fetch qualification name
    //     $qualification_name = $astrologer1->qualification_id ??"" ;
    //     $qualification = Qualification::where('id', $qualification_name)->pluck('qualification')->first();

    //     // Fetch degree name
    //     $degree_name = $astrologer1->degree_id ?? "";
    //     $degree = Degree::where('id', $degree_name)->pluck('degree')->first();

    //     // Add qualification and degree to astrologer object
    //     $astrologer1->qualification = $qualification ??"";
    //     $astrologer1->degree = $degree ??"";
    //     $astrologer1->faith = $loggedInUser1->faith ??"";
    //     $astrologer1->tob = $loggedInUser1->tob ??"";
    //     $astrologer1->pob = $loggedInUser1->pob ??"";
    //     $astrologer1->current_address = $loggedInUser1->current_address ??"";
    //     $astrologer1->university = $loggedInUser1->university ??"";
    //     $astrologer1->degree_id = $loggedInUser1->degree_id ?"";
    //     return response()->json([
    //         'status' => true,
    //         'astrologer' =>  $astrologer1
    //     ]);
    // }

    public function updateProfile(Request $request)
    {
        $rules = [
            // 'gender' =>'required',
            'dob' => 'required',
            'tob' => 'required',
            'state_id' => 'required',
            'city_id' => 'required',
            'pincode' => 'required',
            'pob' => 'required',
            'qualification_id' => 'required',
            'degree_id' => 'required',
            'learn_astrology' => 'required',
            'current_address' => 'required',
            'university' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        try {
            $astrologer = User::where('id', $request->user_id)->first();
            // dd($astrologer);
            // if ($request->file('image')) {
            //     $image = $request->file('image');
            //     $date = date('YmdHis');
            //     $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
            //     $random_no = substr($no, 0, 2);
            //     $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

            //     $destination_path = public_path('/uploads/astrologer/');
            //     if (!File::exists($destination_path)) {
            //         File::makeDirectory($destination_path, $mode = 0777, true, true);
            //     }
            //     $image->move($destination_path, $final_image_name);
            // }
            // else{
            //     $final_image_name =$astrologer->avatar;
            // }
            $astrologer = Astrologer::where('user_id', $request->user_id)->first();

            if ($astrologer != null) {
                $astrologer = Astrologer::where('user_id', $request->user_id)->update([
                    // 'gender' => $request->gender,
                    'dob' => date('Y-m-d', strtotime($request->dob)),
                    'tob' => $request->tob,
                    'current_address' => $request->current_address,
                    'state_id' => $request->state_id,
                    'city_id' => $request->city_id,
                    'country' => $request->country,
                    'pincode' => $request->pincode,
                    'pob' => $request->pob,
                    'faith' => $request->faith,
                    'qualification_id' => $request->qualification_id,
                    'degree_id' => $request->degree_id,
                    'university' => $request->university,
                    'learn_astrology' => $request->learn_astrology,
                    'instagram_link' => $request->instagram_link,
                    'facebook_link' => $request->facebook_link,
                    'linkedin_link' => $request->linkedin_link,
                    'youtube_link' => $request->youtube_link,
                    'website_link' => $request->website_link,
                    'status' => 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // $user = User::where('id', $request->user_id)->update([
            //     'avatar' => !empty($final_image_name) ? $final_image_name : 'avatar.png',
            // ]);
            $loggedInUser1 = User::where('id', $request->user_id)
                ->where('user_type', 1)
                ->first();

            $astrologer1 = Astrologer::where('user_id', $request->user_id)->first();
            $astrologer1->name = $loggedInUser1->name;
            $astrologer1->image = $loggedInUser1->avatar;
            $astrologer1->mobile = $loggedInUser1->mobile;
            $astrologer1->secondary_number = $loggedInUser1->secondary_number;
            $astrologer1->email = $loggedInUser1->email;
            return response()->json([
                'status' => true,
                'astrologer' => $astrologer1,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Registration failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function UpdateMobile(Request $request)
    {
        if ($request->type != 'primary' && $request->type != 'secondary') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid type',
            ]);
        }

        $rules = [
            'mobile' => 'required|numeric|digits:10',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        try {
            $otpValue = mt_rand(1000, 9999);
            $mobileNumber = '+91' . $request->mobile;
            $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);
            $user = User::where('id', $request->user_id)
                ->where('user_type', 1)
                ->first();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'User not found!',
                ]);
            }

            if ($request->type == 'primary') {
                $user->mobile = $request->mobile;
            } else {
                $user->secondary_number = $request->mobile;
            }

            $user->otp = $otpValue;
            $user->save();

            $loggedInUser1 = User::where('id', $request->user_id)
                ->where('user_type', 1)
                ->first();

            if ($loggedInUser1) {
                $userData = $user->toArray();
                unset($userData['otp']);
                return response()->json([
                    'status' => true,
                    'message' => 'Mobile Number Update Successfully!',
                    'data' => $userData,
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid Mobile Number!',
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid Mobile Number!',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function verifyAstrologerOTP(Request $request)
    {
        $rules = [
            'mobile' => 'required|numeric|digits:10',
            'otp' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }
        $user = User::where(['mobile' => $request->mobile, 'otp' => $request->otp])->first();

        if (!$user) {
            $user = User::where(['secondary_number' => $request->mobile, 'otp' => $request->otp])->first();
        }

        if ($user) {
            $userData = $user->toArray();
            unset($userData['otp']);
            return response()->json([
                'status' => true,
                'message' => 'OTP verified successfully!',
                'data' => $userData,
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP!',
            ]);
        }
    }

    public function verifyOTPUpdate(Request $request)
    {
        $rules = [
            'mobile' => 'required|numeric|digits:10',
            'otp' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }
        $user = User::where(['mobile' => $request->mobile, 'otp' => $request->otp])->first();

        if (!$user) {
            $user = User::where(['secondary_number' => $request->mobile, 'otp' => $request->otp])->first();
        }

        if ($user) {
            $userData = $user->toArray();
            unset($userData['otp']);
            return response()->json([
                'status' => true,
                'message' => 'OTP verified successfully!',
                'data' => $userData,
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP!',
            ]);
        }
    }

    public function reviewShowAsrtologer(Request $request)
    {
        // Retrieve the astrologer's ID based on the passed astrologer_id and status
        $astrologerIds = User::where('status', 1)
            ->where('id', $request->astrologer_id)
            ->pluck('id'); // Ensure the astrologer exists and is active
        // dd(  $astrologerIds);
        // Query the reviews and join the necessary tables
        $reviewsQuery = DB::table('reviews')
            ->join('users as customers', 'reviews.customer_id', '=', 'customers.id') // Join users table for customer info
            // ->join('astrologers', 'reviews.astrologer_id', '=', 'astrologers.user_id') // Join astrologers table for astrologer info
            ->select('reviews.*', 'customers.avatar as customer_image', 'customers.name as customer_name')
            ->whereIn('reviews.astrologer_id', $astrologerIds) // Filter by astrologer ID
            ->where('reviews.status', 1); // Only active reviews
        // If a specific rating filter is passed, apply it
        if (!empty($request->rate)) {
            $reviewsQuery->where('reviews.rate', $request->rate);
        }

        // Get the reviews ordered by ID (latest first)
        $reviews = $reviewsQuery->orderBy('reviews.id', 'DESC')->get();
        // dd( $reviews);
        // Initialize missed_call variable
        $missedCallCount = 0;
        $flagCount = 0;
        // dd( $reviews);

        // Modify each review to include the customer image URL and other fields
        foreach ($reviews as $review) {
            // Ensure image path is valid, adjust if necessary
            $review->customer_image = url('/uploads/customer/' . $review->customer_image);

            // Handle null values for reply and comment_r_delete
            $review->reply = $review->reply ?? "";
            $review->customer_name = $review->customer_name ?? "Customer";
            $review->comment_r_delete = $review->comment_r_delete ?? "";
        }

        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $astrologerStats = DB::table('miss_calls')
            ->where('astrologer_id', $request->astrologer_id)
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->select(
                DB::raw('COUNT(*) as total_entries'), // Count all entries for the astrologer in the month/year
                DB::raw('COUNT(CASE WHEN type = "call" THEN 1 END) as call_count'), // Count 'call' entries
                DB::raw('COUNT(CASE WHEN type = "chat" THEN 1 END) as chat_count'), // Count 'chat' entries
                DB::raw('COUNT(CASE WHEN type = "flag" THEN 1 END) as flag_count') // Count 'call' entries
            )
            ->first();
        $callCount = $astrologerStats->call_count ?? 0;
        $chatCount = $astrologerStats->chat_count ?? 0;
        $flagCount = $astrologerStats->flag_count ?? 0;
        $totalEntries = $chatCount + $callCount;
        // $totalEntries = $astrologerStats->total_entries ?? 0;

        return response()->json([
            'status' => true,
            'missed_call' => $totalEntries ?? 0,
            'flag_count' => $flagCount ?? 0,
            'data' => $reviews->map(function ($review) {
                // Exclude missed_call from the review object
                // unset($review->missed_call);
                // unset($review->flag_count);
                return $review;
            }),
        ]);
    }

    // public function reviewShowAsrtologer(Request $request)
    // {
    //     //   $astrologerIds = User::where('status', 1)
    //     //                        ->where('id', $request->astrologer_id)
    //     //                        ->pluck('id');
    //     $astrologerIds = User::where('users.status', 1)
    //         ->where('users.id', $request->astrologer_id)
    //         ->pluck('users.id');

    //     $reviews = DB::table('reviews')
    //         ->join('users', 'reviews.customer_id', '=', 'users.id')
    //         ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
    //         ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
    //         ->whereIn('astrologer_id', $astrologerIds)
    //         ->where('reviews.status', 1);

    //     if (!empty($request->rate)) {
    //         $reviews->where('rate', $request->rate);
    //     }

    //     $reviews = $reviews->orderBy('reviews.id', 'DESC')->get();

    //     foreach ($reviews as $review) {
    //         $review->customer_image = url('/uploads/customer/' . $review->customer_image);
    //         $review->reply = $review->reply ?? "";
    //         $review->comment_r_delete = $review->comment_r_delete ?? "";
    //     }

    //     if ($reviews->isNotEmpty()) {
    //         return response()->json(['status' => true, 'data' => $reviews]);
    //     } else {
    //         return response()->json(['status' => false, 'data' => []]);
    //     }
    // }

    public function pinned(Request $request)
    {
        $userID = $request->input('id');
        $review = Review::where('id', $userID)->first();
        if (!$review) {
            return response()->json([
                'status' => false,
                'message' => 'Review not found.',
            ]);
        }
        $review->is_pin = $request->is_pin;
        $review->save();

        return response()->json([
            'status' => true,
            'data' => $review,
            'message' => 'Status Updated successfully!.',
        ]);
    }

    public function pinnedList(Request $request)
    {
        $astrologerIds = User::where('status', 1)
            ->where('id', $request->astrologer_id)
            ->pluck('id');

        $reviews = DB::table('reviews')
            ->join('users', 'reviews.customer_id', '=', 'users.id')
            ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
            ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
            ->whereIn('astrologer_id', $astrologerIds)
            ->where('reviews.is_pin', 1)
            ->where('reviews.status', 1);

        //   if (!empty($request->rate)) {
        //       $reviews->where('rate', $request->rate);
        //   }

        $reviews = $reviews->orderBy('reviews.id', 'DESC')->get();

        foreach ($reviews as $review) {
            $review->customer_image = url('/uploads/customer/' . $review->customer_image);
            $review->reply = $review->reply ?? "";
        }
        if ($reviews->isNotEmpty()) {
            return response()->json(['status' => true, 'data' => $reviews]);
        } else {
            return response()->json(['status' => false, 'data' => []]);
        }
    }

    public function chatReply(Request $request)
    {
        $userID = $request->input('id');
        $review = Review::where('id', $userID)->first();

        if (!$review) {
            return response()->json([
                'status' => false,
                'message' => 'Reply user id found.',
            ]);
        }

        $review->reply = $request->reply;
        $review->save();
        return response()->json([
            'status' => true,
            'data' => $review,
            'message' => 'Reply successfully!.',
        ]);
    }

    public function commentRequestDelete(Request $request)
    {
        $userID = $request->input('id');
        $review = Review::where('id', $userID)->first();

        if (!$review) {
            return response()->json([
                'status' => false,
                'message' => 'user id found.',
            ]);
        }

        $review->comment_r_delete = $request->comment_r_delete;
        $review->save();

        return response()->json([
            'status' => true,
            'data' => $review,
            'message' => 'Delete Request successfully!.',
        ]);
    }

    public function availabilityUpdate(Request $request)
    {
        $formattedDate = date('Y-m-d', strtotime($request->date));

        $user_id = $request->input('user_id');
        $userID = $request->input('id');
        $time = $request->input('time_from');
        $day = $request->input('day');
        $availability = Availability::where('user_id', $user_id)
            ->where('time_from', $time)
            ->where('day', $day)
            ->first();
        if (!$availability) {
            $availability = new Availability(); // Create a new availability object for each iteration
            $availability->user_id = $user_id;
            $availability->time_from = isset($request->time_from) ? $request->time_from : null;
            $availability->time_to = isset($request->time_to) ? $request->time_to : null;
            $availability->date = isset($formattedDate) ? $formattedDate : null;
            $availability->day = isset($request->day) ? $request->day : null;
            $availability->save();

            $availability1 = Availability::where('user_id', $user_id)->get();
            if ($availability1->isNotEmpty()) {
                return response()->json(['status' => true, 'data' => $availability1, 'message' => 'Availability created successfully']);
            } else {
                return response()->json(['status' => false, 'data' => []]);
            }
        } else {
            $delete = Availability::where('id', $userID)
                ->where('user_id', $user_id)
                ->where('time_from', $time)
                ->where('day', $day)
                ->delete();
            $availability2 = Availability::where('user_id', $user_id)->get();
            if ($availability2->isNotEmpty()) {
                return response()->json(['status' => true, 'data' => $availability2, 'message' => 'Offline Successfully']);
            } else {
                return response()->json(['status' => true, 'data' => []]);
            }
        }
    }

    public function availabilityList(Request $request)
    {
        $user_id = $request->input('user_id');
        $currentDate = now()->format('Y-m-d');

        $availabilities = Availability::select(DB::raw('date'), DB::raw('day'))
            ->where('user_id', $user_id)
            ->where('date', '>=', $currentDate)
            ->groupBy('date', 'day')
            ->get();

        $filteredAvailabilities = [];

        foreach ($availabilities as $availability) {
            $dayOfWeek = Carbon::parse($availability->date)->format('D');

            $filteredAvailabilities[] = [
                'date' => Carbon::parse($availability->date)->format('d F Y'),
                'day' => $dayOfWeek,
                'interval' => [], // Initialize interval array for each date
            ];

            $availabilities2 = Availability::where('user_id', $user_id)
                ->where('date', $availability->date) // Filter by specific date
                ->get();

            foreach ($availabilities2 as $availability2) {
                $filteredAvailabilities[count($filteredAvailabilities) - 1]['interval'][] = $availability2->time_from . ' - ' . $availability2->time_to;
            }
        }

        Availability::where('user_id', $user_id)
            ->where('date', '<', $currentDate)
            ->delete();

        if (!empty($filteredAvailabilities)) {
            return response()->json(['status' => true, 'data' => $filteredAvailabilities]);
        } else {
            return response()->json(['status' => false, 'data' => []]);
        }
    }

    // public function availabilityList(Request $request)
    // {
    //     $user_id = $request->input('user_id');
    //     $currentDate = now()->format('Y-m-d');
    //     $currentDayOfWeek = now()->format('D');
    // $filteredAvailabilities=[];
    // $interval = [];
    //     $availabilities = Availability::select(DB::raw('date'), DB::raw('day'))
    //         ->where('user_id', $user_id)
    //         ->where('date', '>=', $currentDate)
    //         ->groupBy('date', 'day')
    //         ->get();
    // //    dd($availabilities);
    //     foreach ($availabilities as $availability) {
    //         $dayOfWeek = Carbon::parse($availability->date)->format('D');
    //             $filteredAvailabilities[] = [
    //                 'date' => Carbon::parse($availability->date)->format('d F Y'),
    //                 'day' => $dayOfWeek,
    //             ];

    //         $availabilities2 = Availability::where('user_id', $user_id)
    //         ->where('date', '>=', $currentDate)
    //         ->get();
    //        foreach ($availabilities2 as $availability2) {
    //             $dayOfWeek = Carbon::parse($availability2->date)->format('D');
    //             if ($dayOfWeek == $currentDayOfWeek) {
    //                 $interval[] = $availability2->time_from . ' - ' . $availability2->time_to;
    //             }
    //         }

    //         $filteredAvailabilities['interval'] = $interval;

    //     }
    //     Availability::where('user_id', $user_id)
    //         ->where('date', '<', $currentDate)
    //         ->delete();

    //     if (!empty($filteredAvailabilities)) {
    //         return response()->json(['status' => true, 'data' => $filteredAvailabilities]);
    //     } else {
    //         return response()->json(['status' => false, 'data' => []]);
    //     }
    // }

    public function availabilityOnLeave(Request $request)
    {
        $date = date('Y-m-d', strtotime($request->date));
        $user_id = $request->input('user_id');
        $availability1 = Availability::where('user_id', $user_id)
            ->where('date', $date)
            ->delete();
        $availability2 = Availability::where('user_id', $user_id)->get();
        if ($availability2->isNotEmpty()) {
            return response()->json(['status' => true, 'data' => $availability2]);
        } else {
            return response()->json(['status' => true, 'data' => []]);
        }
    }

    public function scheduleEvent(Request $request)
    {
        $userID = $request->input('user_id');
        $liveEvent = new ScheduleEvent();
        if (!$liveEvent) {
            return response()->json(['status' => false, 'message' => 'User id not found']);
        }
        $liveEvent->user_id = $userID;
        $liveEvent->event_name = $request->event_name;
        $liveEvent->time_date = $request->time_date;
        $liveEvent->save();
        return response()->json([
            'status' => true,
            'data' => $liveEvent,
            'message' => 'Schedule Event successfully!.',
        ]);
    }

    public function scheduleEventList(Request $request)
    {
        $userID = $request->input('user_id');
        $liveEvent = ScheduleEvent::where('user_id', $userID)->get();
        if (!$liveEvent) {
            return response()->json(['status' => false, 'message' => 'User id not found']);
        }
        return response()->json([
            'status' => true,
            'data' => $liveEvent,
        ]);
    }

    // public function goLive(Request $request)
    // {
    //     if ($request->has('user_id') && $request->has('is_online') && !$request->has('id')) {
    //         $checklive = DB::table('astrologer_lives')->where('astrologer_id', $request->user_id)->first();
    //         if ($checklive) {
    //             return response()->json(['status' => false, 'message' => 'already exists for this Astrologer.']);
    //         }
    //         try {
    //             $id = $request->input('user_id');
    //             $is_online_input = $request->input('is_online');

    //             $astrologer = Astrologer::where('user_id', $id)->first();
    //             if (!$astrologer) {
    //                 return response()->json(['status' => false, 'message' => 'Astrologer not found']);
    //             }

    //             $astrologer->update(['is_online' => $is_online_input]);

    //             $ch = curl_init();
    //             #leave:hover,
    //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //             // SSL important
    //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //             // curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    //             $output = curl_exec($ch);
    //             curl_close($ch);
    //             $data = json_decode($output);
    //             // dd($data);
    //             if ($is_online_input != 2) {
    //                 $insert_id = DB::table('astrologer_lives')->insertGetId([
    //                     'astrologer_id' => $id,
    //                     'live_token' => $data->token,
    //                     'channel_name' => $data->channelName,
    //                     'created_at' => date('Y-m-d H:i:s'),
    //                     // 'status' => 1,
    //                 ]);

    //                 $live = DB::table('astrologer_lives')->where('id', $insert_id)->first();

    //                 if ($live) {
    //                     $live->is_online = $request->input('is_online');
    //                 }
    //                 return response()->json(['status' => true, 'is_online' => $live, 'message' => 'Astrologer Go to Live']);
    //                 // Delete previous live data of the astrologer
    //             } else {
    //                 // dd($request->live_id);
    //                 DB::table('astrologer_lives')->where('id', $request->id)->delete();
    //                 DB::table('comment_lives')->where('live_id', $request->live_id)->delete();
    //                 DB::table('astrologer_views_live')->where('live_id', $request->live_id)->delete();
    //                 // DB::table('live_communications')->where('astrologer_id', $id)->where('order_count',0)->delete();
    //                 Astrologer::where('user_id', $id)->update(['is_online' => 0]);
    //                 return response()->json(['status' => true, 'is_online' => $is_online_input, 'message' => 'Astrologer Go to Offline']);
    //             }
    //         } catch (\Exception $e) {
    //             // Log the exception for debugging
    //             // \Log::error('Exception: ' . $e->getMessage());
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     } elseif ($request->has('id') && $request->has('user_id') && $request->has('is_online')) {
    //         try {
    //             $id = $request->input('id');
    //             $user_id = $request->input('user_id');
    //             $is_online_input = $request->input('is_online');

    //             $astrologer = Astrologer::where('user_id', $user_id)->first();
    //             if (!$astrologer) {
    //                 return response()->json(['status' => false, 'message' => 'Astrologer not found']);
    //             }
    //             $astrologer->update(['is_online' => $is_online_input]);
    //             $liveEvent = ScheduleEvent::where('id', $id)->where('user_id', $user_id)->first();
    //             if (!$liveEvent) {
    //                 return response()->json(['status' => false, 'message' => 'Live Event Id Not found']);
    //             }

    //             $liveEvent->update(['status' => $is_online_input]);

    //             // cURL request
    //             $ch = curl_init();
    //             curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //             // SSL important
    //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //             $output = curl_exec($ch);
    //             curl_close($ch);
    //             $data = json_decode($output);
    //             if ($is_online_input != 2) {
    //                 // Inserting data into the database
    //                 $insert_id = DB::table('astrologer_lives')->insertGetId([
    //                     'astrologer_id' => $user_id,
    //                     'live_token' => $data->token,
    //                     'channel_name' => $data->channelName,
    //                     'created_at' => now(), // Use Carbon for timestamps
    //                     // 'status' => 1, // Assuming you want to use the updated status
    //                 ]);
    //                 $live = DB::table('astrologer_lives')->where('id', $insert_id)->first();
    //                 $live->is_online = $is_online_input;
    //                 return response()->json(['status' => true, 'is_online' => $live, 'message' => 'Live Event Started']);
    //             } else {
    //                 // dd($user_id);
    //                 DB::table('astrologer_lives')->where('astrologer_id', $user_id)->delete();
    //                 DB::table('comment_lives')->where('live_id', $request->live_id)->delete();
    //                 Astrologer::where('user_id', $user_id)->update(['is_online' => 0]);
    //                 return response()->json(['status' => true, 'is_online' => $is_online_input, 'message' => 'Live Event Finished']);
    //             }

    //         } catch (\Exception $e) {
    //             // Log the exception for debugging
    //             // \Log::error('Exception: ' . $e->getMessage());
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }

    //     } else {
    //         return response()->json(['status' => false, 'message' => 'Invalid request data']);
    //     }
    // }

    public function goLive(Request $request)
    {
        if ($request->has('user_id') && $request->has('is_online') && !$request->has('id')) {
            if ($request->is_online == 1) {
                $checklive = DB::table('astrologer_lives')
                    ->where('astrologer_id', $request->user_id)
                    ->first();
                if ($checklive) {
                    return response()->json(['status' => false, 'message' => 'already exists for this Astrologer.']);
                }
            }
            try {
                $id = $request->input('user_id');
                $is_online_input = $request->input('is_online');

                $astrologer = Astrologer::where('user_id', $id)->first();
                if (!$astrologer) {
                    return response()->json(['status' => false, 'message' => 'Astrologer not found']);
                }

                $astrologer->update(['is_online' => $is_online_input]);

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
                if ($is_online_input != 2) {
                    $insert_id = DB::table('astrologer_lives')->insertGetId([
                        'astrologer_id' => $id,
                        'live_token' => $data->token,
                        'channel_name' => $data->channelName,
                        'created_at' => date('Y-m-d H:i:s'),
                        // 'status' => 1,
                    ]);

                    $live = DB::table('astrologer_lives')
                        ->where('id', $insert_id)
                        ->first();

                    if ($live) {
                        $live->is_online = $request->input('is_online');
                    }

                    $followers = DB::table('followers')
                        ->where('astrologer_id', $id)
                        ->where('status', 1) // Active followers
                        ->select('followers.*') // Select customer_id from the followers table
                        ->orderBy('id', 'DESC')
                        ->get();

                        $astrologerUser = User::with('astrologer')->find($id);
                        // dd($followers);
                        // 🔥 Dispatch Event
                        event(new AstrologerWentLive($followers, $astrologerUser));
                    // foreach ($followers as $follower) {
                    //     // Get the device token for each customer_id (follower)
                    //     $user = DB::table('users')
                    //         ->where('id', $follower->customer_id)
                    //         ->where('user_type', 2)
                    //         ->first();
                    //     $astrologer = User::with('astrologer')->find($follower->astrologer_id);
                    //     // Check if the user exists and has a device token
                    //     if (!$user || empty($user->device_token)) {
                    //         // If no user or no device token, skip to the next iteration
                    //         continue;
                    //     }
                    //     $name = $astrologer->astrologer->display_name ?? $astrologer->name;
                    //     $image = $astrologer->avatar;
                    //     // dd($image );
                    //     // Prepare the message data
                    //     $messageData = [
                    //         'message' => [
                    //             'token' => $user->device_token ?? "",
                    //             'notification' => [
                    //                 'image' => $image,
                    //                 'title' => "🌟" . $name . " is Streaming Live! Don’t Miss Out! 🌙",
                    //                 'body' => "Join " . $name . " live right now for a special astrology session. Watch and get answers!",
                    //             ],
                    //         ],
                    //     ];
                    //     // dd($messageData);
                    //     // Send the notification to the user's device
                    //     $customerFCMService = new CustomerFCMService();

                    //     if (isset($status) && $status === true) {
                    //         // Send the message when $status is true
                    //         $customerFCMService->sendMessage($messageData);
                    //     } else {
                    //         // Handle the case where $status is false or not set
                    //         // Log or handle the exception appropriately
                    //         error_log(json_encode(["status" => false, "message" => "Invalid status or status is false."]));
                    //         continue; // Assuming this is inside a loop and you want to skip to the next iteration
                    //     }

                    //     // dd($customerFCMService);
                    // }
                    return response()->json(['status' => true, 'is_online' => $live, 'message' => 'Astrologer Go to Live']);
                    // Delete previous live data of the astrologer
                } else {
                    // dd($request->live_id);
                    DB::table('astrologer_lives')
                        ->where('astrologer_id', $id)
                        ->delete();
                    DB::table('comment_lives')
                        ->where('live_id', $request->live_id)
                        ->delete();
                    DB::table('astrologer_views_live')
                        ->where('live_id', $request->live_id)
                        ->delete();
                    DB::table('live_communications')->where('astrologer_id', $id)->where('order_count',0)->delete();
                    Astrologer::where('user_id', $id)->update(['is_online' => 0]);
                    return response()->json(['status' => true, 'is_online' => $is_online_input, 'message' => 'Astrologer Go to Offline']);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } elseif ($request->has('id') && $request->has('user_id') && $request->has('is_online')) {
            try {
                $id = $request->input('id');
                $user_id = $request->input('user_id');
                $is_online_input = $request->input('is_online');

                $astrologer = Astrologer::where('user_id', $user_id)->first();
                if (!$astrologer) {
                    return response()->json(['status' => false, 'message' => 'Astrologer not found']);
                }
                $astrologer->update(['is_online' => $is_online_input]);
                $liveEvent = ScheduleEvent::where('id', $id)
                    ->where('user_id', $user_id)
                    ->first();
                if (!$liveEvent) {
                    return response()->json(['status' => false, 'message' => 'Live Event Id Not found']);
                }

                $liveEvent->update(['status' => $is_online_input]);

                // cURL request
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
                // SSL important
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                $output = curl_exec($ch);
                curl_close($ch);
                $data = json_decode($output);
                if ($is_online_input != 2) {
                    // Inserting data into the database
                    $insert_id = DB::table('astrologer_lives')->insertGetId([
                        'astrologer_id' => $user_id,
                        'live_token' => $data->token,
                        'channel_name' => $data->channelName,
                        'created_at' => now(), // Use Carbon for timestamps
                        // 'status' => 1, // Assuming you want to use the updated status
                    ]);
                    $live = DB::table('astrologer_lives')
                        ->where('id', $insert_id)
                        ->first();
                    $live->is_online = $is_online_input;
                    return response()->json(['status' => true, 'is_online' => $live, 'message' => 'Live Event Started']);
                } else {
                    // dd($user_id);
                    DB::table('astrologer_lives')
                        ->where('astrologer_id', $user_id)
                        ->delete();
                    DB::table('comment_lives')
                        ->where('live_id', $request->live_id)
                        ->delete();
                  DB::table('live_communications')->where('astrologer_id', $user_id)->where('order_count',0)->delete();
                    Astrologer::where('user_id', $user_id)->update(['is_online' => 0]);
                    return response()->json(['status' => true, 'is_online' => $is_online_input, 'message' => 'Live Event Finished']);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request data']);
        }
    }

    public function SlideAstrologer(Request $request)
    {
        if ($request->isMethod('get')) {
            $astrologers = Astrologer::where('is_online', 'like', "%1%")
                ->pluck('user_id')
                ->toArray();
            $users = User::join('astrologer_lives', 'users.id', '=', 'astrologer_lives.astrologer_id')
                ->where('users.status', 1)
                ->where('users.user_type', 1)
                ->where('users.interview_status', 4)
                ->select('users.id', 'users.name', 'users.label', 'users.avatar', 'astrologer_lives.id as  live_id', 'astrologer_lives.live_token', 'astrologer_lives.channel_name')
                ->inRandomOrder()
                ->get();
            return response()->json(['status' => true, 'is_online' => $users]);
        }
    }

    public function goLiveAstrologer(Request $request)
    {
        $fetched_ids = $request->input('fetched_ids', []);
        $astrologers = Astrologer::where('is_online', 'like', "%1%")
            ->pluck('user_id')
            ->toArray();
        $users = User::join('astrologer_lives', 'users.id', '=', 'astrologer_lives.astrologer_id')
            ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->whereIn('users.id', $astrologers)
            ->where('users.status', 1)
            ->where('users.user_type', 1)
            ->where('users.interview_status', 4)
            ->select('users.id', 'users.name', 'astrologers.display_name', 'users.label', 'users.avatar', 'astrologer_lives.id as live_id', 'astrologer_lives.live_token', 'astrologer_lives.channel_name')
            ->inRandomOrder()
            ->paginate(5);
        $newFetchedIds = array_unique(array_merge($fetched_ids, $users->pluck('id')->toArray()));
        return response()->json([
            'status' => true,
            // 'fetched_ids' => $newFetchedIds,
            'is_online' => $users,
        ]);
    }

    public function liveCount(Request $request)
    {
        if ($request->isMethod('post')) {
            $live_id = $request->input('live_id');
            $live_count = $request->input('live_count');
            $astrologers = DB::table('astrologer_lives')
                ->where('id', $live_id)
                ->update([
                    'live_count' => $live_count,
                ]);

            if ($astrologers) {
                return response()->json(['status' => true]);
            } else {
                return response()->json(['status' => false]);
            }
        }
    }
    public function callerTune(Request $request)
    {
        $tune = url('call_ring.mp3');
        return response()->json(['status' => true, 'tune' => $tune]);
    }

    // public function availabilityUpdate(Request $request)
    // {
    //     $user_id = $request->input('user_id');
    //     $userID = $request->input('id');
    //     $data = [];

    //     // Check if the availability with given ID exists
    //     $availability = Availability::find($userID);

    //     if (!$availability) {
    //         foreach ($request->from_time as $key => $availability1) {
    //             $availability = new Availability(); // Create a new availability object for each iteration
    //             $availability->user_id = $user_id;
    //             $availability->time_from = isset($request->from_time[$key]) ? $request->from_time[$key] : null;
    //             $availability->time_to = isset($request->to_time[$key]) ? $request->to_time[$key] : null;
    //             $availability->date = isset($request->date[$key]) ? $request->date[$key] : null;
    //             $availability->day = isset($request->day[$key]) ? $request->day[$key] : null;
    //             $availability->save();
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'data' => $availability,
    //             'message' => 'Availability created successfully'
    //         ]);
    //     } else {
    //         foreach ($request->from_time as $key => $availability1) {
    //             $availability->time_from = isset($request->from_time[$key]) ? $request->from_time[$key] : null;
    //             $availability->time_to = isset($request->to_time[$key]) ? $request->to_time[$key] : null;
    //             $availability->date = isset($request->date[$key]) ? $request->date[$key] : null;
    //             $availability->day = isset($request->day[$key]) ? $request->day[$key] : null;
    //             $availability->save();
    //         }
    //         return response()->json([
    //             'status' => true,
    //             'data' => $availability,
    //             'message' => 'Availability updated successfully'
    //         ]);
    //     }
    // }

    // public function availabilityUpdate(Request $request)
    // {
    //     $user_id = $request->user_id;
    //     $day['sun'] = [];
    //     $day['mon'] = [];
    //     $day['tue'] = [];
    //     $day['wed'] = [];
    //     $day['thu'] = [];
    //     $day['fri'] = [];
    //     $day['sat'] = [];

    //     $arr_set = [];
    //     $upt_dat = Carbon::now();

    //     $user    = User::where('id',$user_id)->first();
    //     $tz      = DB::table('time_zones')->where('id',$user->timezone ?? 195)->first();
    //     $tz      = $tz->timezone;
    //     // $tz_f   = 195;
    //     // $tz     = 'Asia/Kolkata';
    //     // $tz1    = '1.00';

    //     if($request->has('f1') && $request->has('t1') && (count($request->get('f1'))==count($request->get('t1'))))
    //     {
    //         for($i=0;$i<=count($request->get('f1'))-1;$i++)
    //         {
    //             // $day['sun'][] = $request->get('f1')[$i].'-'.$request->get('t1')[$i];
    //             // if($request->get('f1')[$i] == '11:00 PM' && $request->get('t1')[$i] == '12:00 AM'){
    //                 // $updatedDateTimeString  = date('Y-m-d').' '.$request->get('f1')[$i];
    //                 // $dateTime = Carbon::parse($updatedDateTimeString)->addMinute();
    //                 // $time_from = $dateTime->format('Y-m-d h:i A');

    //                 // $updatedDateTimeStringt1  = date('Y-m-d').' '.$request->get('t1')[$i];
    //                 // $dateTime1 = Carbon::parse($updatedDateTimeStringt1)->addMinute();
    //                 // $time_to = $dateTime1->format('Y-m-d h:i A');
    //             // }else{
    //                 $time_from  = date('Y-m-d').' '.$request->get('f1')[$i];
    //                 $time_to    = date('Y-m-d').' '.$request->get('t1')[$i];
    //                 $date    = date('Y-m-d', strtotime($request->get('date1')[$i]));
    //             // }

    //             $time_from_t1   = new \DateTime($time_from, new \DateTimeZone($tz));
    //             $time_to_t1     = new \DateTime($time_to, new \DateTimeZone($tz));

    //             // $time_from_t1->setTimezone(new \DateTimeZone("UTC"));
    //             // $time_to_t1->setTimezone(new \DateTimeZone("UTC"));

    //             $tf_time    = $time_from_t1->format("h:i A");
    //             $tt_time    = $time_to_t1->format("h:i A");

    //             // echo $given->format("Y-m-d h:i:s A").'<br>';
    //             // $given->setTimezone(new \DateTimeZone("UTC"));
    //             // echo $given->format("Y-m-d h:i:s A").'<br>';
    //             // dd($request->get('f1')[$i].'-'.$request->get('t1')[$i]);
    //             // 'time_from'=>$request->get('f1')[$i],'time_to'=>$request->get('t1')[$i]

    //             $arr_set[]  = array('user_id'=>$user_id,'day'=>'sun','date'=>$date,'time_from'=>$tf_time,'time_to'=>$tt_time,'updated_at'=>$upt_dat);
    //         }
    //     }
    //     if($request->has('f2') && $request->has('t2') && (count($request->get('f2'))==count($request->get('t2'))))
    //     {
    //         for($i=0;$i<=count($request->get('f2'))-1;$i++)
    //         {
    //             // $day['mon'][] = $request->get('f2')[$i].'-'.$request->get('t2')[$i];
    //             // if($request->get('f2')[$i] == '11:00 PM' && $request->get('t2')[$i] == '12:00 AM'){
    //                 // $updatedDateTimeString  = date('Y-m-d').' '.$request->get('f2')[$i];
    //                 // $dateTime = Carbon::parse($updatedDateTimeString)->addMinute();
    //                 // $time_from = $dateTime->format('Y-m-d h:i A');

    //                 // $updatedDateTimeStringt1  = date('Y-m-d').' '.$request->get('t2')[$i];
    //                 // $dateTime1 = Carbon::parse($updatedDateTimeStringt1)->addMinute();
    //                 // $time_to = $dateTime1->format('Y-m-d h:i A');
    //             // }else{
    //                 $time_from  = date('Y-m-d').' '.$request->get('f2')[$i];
    //                 $time_to    = date('Y-m-d').' '.$request->get('t2')[$i];
    //                 $date    = date('Y-m-d', strtotime($request->get('date2')[$i]));
    //             // }
    //             $time_from_t1   = new \DateTime($time_from, new \DateTimeZone($tz));
    //             $time_to_t1     = new \DateTime($time_to, new \DateTimeZone($tz));

    //             // $time_from_t1->setTimezone(new \DateTimeZone("UTC"));
    //             // $time_to_t1->setTimezone(new \DateTimeZone("UTC"));

    //             $tf_time    = $time_from_t1->format("h:i A");
    //             $tt_time    = $time_to_t1->format("h:i A");
    //             $arr_set[] = array('user_id'=>$user_id,'day'=>'mon','date'=>$date,'time_from'=>$tf_time,'time_to'=>$tt_time,'updated_at'=>$upt_dat);
    //         }
    //     }
    //     if($request->has('f3') && $request->has('t3') && (count($request->get('f3'))==count($request->get('t3'))))
    //     {
    //         for($i=0;$i<=count($request->get('f3'))-1;$i++)
    //         {
    //             // $day['tue'][] = $request->get('f3')[$i].'-'.$request->get('t3')[$i];
    //             // if($request->get('f3')[$i] == '11:00 PM' && $request->get('t3')[$i] == '12:00 AM'){
    //                 // $updatedDateTimeString  = date('Y-m-d').' '.$request->get('f3')[$i];
    //                 // $dateTime = Carbon::parse($updatedDateTimeString)->addMinute();
    //                 // $time_from = $dateTime->format('Y-m-d h:i A');

    //                 // $updatedDateTimeStringt1  = date('Y-m-d').' '.$request->get('t3')[$i];
    //                 // $dateTime1 = Carbon::parse($updatedDateTimeStringt1)->addMinute();
    //                 // $time_to = $dateTime1->format('Y-m-d h:i A');
    //             // }else{
    //                 $time_from  = date('Y-m-d').' '.$request->get('f3')[$i];
    //                 $time_to    = date('Y-m-d').' '.$request->get('t3')[$i];
    //                 $date    =date('Y-m-d', strtotime($request->get('date3')[$i]));
    //             // }
    //             $time_from_t1   = new \DateTime($time_from, new \DateTimeZone($tz));
    //             $time_to_t1     = new \DateTime($time_to, new \DateTimeZone($tz));

    //             // $time_from_t1->setTimezone(new \DateTimeZone("UTC"));
    //             // $time_to_t1->setTimezone(new \DateTimeZone("UTC"));

    //             $tf_time    = $time_from_t1->format("h:i A");
    //             $tt_time    = $time_to_t1->format("h:i A");
    //             $arr_set[] = array('user_id'=>$user_id,'day'=>'tue','date'=>$date,'time_from'=>$tf_time,'time_to'=>$tt_time,'updated_at'=>$upt_dat);
    //         }
    //     }
    //     if($request->has('f4') && $request->has('t4') && (count($request->get('f4'))==count($request->get('t4'))))
    //     {
    //         for($i=0;$i<=count($request->get('f4'))-1;$i++)
    //         {
    //             // $day['wed'][] = $request->get('f4')[$i].'-'.$request->get('t4')[$i];
    //             // if($request->get('f4')[$i] == '11:00 PM' && $request->get('t4')[$i] == '12:00 AM'){
    //                 // $updatedDateTimeString  = date('Y-m-d').' '.$request->get('f4')[$i];
    //                 // $dateTime = Carbon::parse($updatedDateTimeString)->addMinute();
    //                 // $time_from = $dateTime->format('Y-m-d h:i A');

    //                 // $updatedDateTimeStringt1  = date('Y-m-d').' '.$request->get('t4')[$i];
    //                 // $dateTime1 = Carbon::parse($updatedDateTimeStringt1)->addMinute();
    //                 // $time_to = $dateTime1->format('Y-m-d h:i A');
    //             // }else{
    //                 $time_from  = date('Y-m-d').' '.$request->get('f4')[$i];
    //                 $time_to    = date('Y-m-d').' '.$request->get('t4')[$i];
    //                 $date    = date('Y-m-d', strtotime($request->get('date4')[$i]));
    //             // }
    //             $time_from_t1   = new \DateTime($time_from, new \DateTimeZone($tz));
    //             $time_to_t1     = new \DateTime($time_to, new \DateTimeZone($tz));

    //             // $time_from_t1->setTimezone(new \DateTimeZone("UTC"));
    //             // $time_to_t1->setTimezone(new \DateTimeZone("UTC"));

    //             $tf_time    = $time_from_t1->format("h:i A");
    //             $tt_time    = $time_to_t1->format("h:i A");
    //             $arr_set[] = array('user_id'=>$user_id,'day'=>'wed','date'=>$date,'time_from'=>$tf_time,'time_to'=>$tt_time,'updated_at'=>$upt_dat);
    //         }
    //     }
    //     if($request->has('f5') && $request->has('t5') && (count($request->get('f5'))==count($request->get('t5'))))
    //     {
    //         for($i=0;$i<=count($request->get('f5'))-1;$i++)
    //         {
    //             // $day['thu'][] = $request->get('f5')[$i].'-'.$request->get('t5')[$i];
    //             // if($request->get('f5')[$i] == '11:00 PM' && $request->get('t5')[$i] == '12:00 AM'){
    //                 // $updatedDateTimeString  = date('Y-m-d').' '.$request->get('f5')[$i];
    //                 // $dateTime = Carbon::parse($updatedDateTimeString)->addMinute();
    //                 // $time_from = $dateTime->format('Y-m-d h:i A');

    //                 // $updatedDateTimeStringt1  = date('Y-m-d').' '.$request->get('t5')[$i];
    //                 // $dateTime1 = Carbon::parse($updatedDateTimeStringt1)->addMinute();
    //                 // $time_to = $dateTime1->format('Y-m-d h:i A');
    //             // }else{
    //                 $time_from  = date('Y-m-d').' '.$request->get('f5')[$i];
    //                 $time_to    = date('Y-m-d').' '.$request->get('t5')[$i];
    //                 $date    = date('Y-m-d', strtotime($request->get('date5')[$i]));
    //             // }
    //             $time_from_t1   = new \DateTime($time_from, new \DateTimeZone($tz));
    //             $time_to_t1     = new \DateTime($time_to, new \DateTimeZone($tz));

    //             // $time_from_t1->setTimezone(new \DateTimeZone("UTC"));
    //             // $time_to_t1->setTimezone(new \DateTimeZone("UTC"));

    //             $tf_time    = $time_from_t1->format("h:i A");
    //             $tt_time    = $time_to_t1->format("h:i A");
    //             $arr_set[] = array('user_id'=>$user_id,'day'=>'thu','date'=>$date,'time_from'=>$tf_time,'time_to'=>$tt_time,'updated_at'=>$upt_dat);
    //         }
    //     }
    //     if($request->has('f6') && $request->has('t6') && (count($request->get('f6'))==count($request->get('t6'))))
    //     {
    //         for($i=0;$i<=count($request->get('f6'))-1;$i++)
    //         {
    //             // $day['fri'][] = $request->get('f6')[$i].'-'.$request->get('t6')[$i];
    //             // if($request->get('f6')[$i] == '11:00 PM' && $request->get('t6')[$i] == '12:00 AM'){
    //                 // $updatedDateTimeString  = date('Y-m-d').' '.$request->get('f6')[$i];
    //                 // $dateTime = Carbon::parse($updatedDateTimeString)->addMinute();
    //                 // $time_from = $dateTime->format('Y-m-d h:i A');

    //                 // $updatedDateTimeStringt1  = date('Y-m-d').' '.$request->get('t6')[$i];
    //                 // $dateTime1 = Carbon::parse($updatedDateTimeStringt1)->addMinute();
    //                 // $time_to = $dateTime1->format('Y-m-d h:i A');
    //             // }else{
    //                 $time_from  = date('Y-m-d').' '.$request->get('f6')[$i];
    //                 $time_to    = date('Y-m-d').' '.$request->get('t6')[$i];
    //                 $date    =date('Y-m-d', strtotime($request->get('date6')[$i]));
    //             // }
    //             $time_from_t1   = new \DateTime($time_from, new \DateTimeZone($tz));
    //             $time_to_t1     = new \DateTime($time_to, new \DateTimeZone($tz));

    //             // $time_from_t1->setTimezone(new \DateTimeZone("UTC"));
    //             // $time_to_t1->setTimezone(new \DateTimeZone("UTC"));

    //             $tf_time    = $time_from_t1->format("h:i A");
    //             $tt_time    = $time_to_t1->format("h:i A");
    //             $arr_set[] = array('user_id'=>$user_id,'day'=>'fri','date'=>$date,'time_from'=>$tf_time,'time_to'=>$tt_time,'updated_at'=>$upt_dat);
    //         }
    //     }
    //     if($request->has('f7') && $request->has('t7') && (count($request->get('f7'))==count($request->get('t7'))))
    //     {
    //         for($i=0;$i<=count($request->get('f7'))-1;$i++)
    //         {
    //             // $day['sat'][] = $request->get('f7')[$i].'-'.$request->get('t7')[$i];
    //             // if($request->get('f7')[$i] == '11:00 PM' && $request->get('t7')[$i] == '12:00 AM'){
    //                 // $updatedDateTimeString  = date('Y-m-d').' '.$request->get('f7')[$i];
    //                 // $dateTime = Carbon::parse($updatedDateTimeString)->addMinute();
    //                 // $time_from = $dateTime->format('Y-m-d h:i A');

    //                 // $updatedDateTimeStringt1  = date('Y-m-d').' '.$request->get('t7')[$i];
    //                 // $dateTime1 = Carbon::parse($updatedDateTimeStringt1)->addMinute();
    //                 // $time_to = $dateTime1->format('Y-m-d h:i A');
    //             // }else{
    //                 $time_from  = date('Y-m-d').' '.$request->get('f7')[$i];
    //                 $time_to    = date('Y-m-d').' '.$request->get('t7')[$i];
    //                 $date    = date('Y-m-d', strtotime($request->get('date7')[$i]));
    //             // }
    //             $time_from_t1   = new \DateTime($time_from, new \DateTimeZone($tz));
    //             $time_to_t1     = new \DateTime($time_to, new \DateTimeZone($tz));

    //             // $time_from_t1->setTimezone(new \DateTimeZone("UTC"));
    //             // $time_to_t1->setTimezone(new \DateTimeZone("UTC"));

    //             $tf_time    = $time_from_t1->format("h:i A");
    //             $tt_time    = $time_to_t1->format("h:i A");
    //             $arr_set[] = array('user_id'=>$user_id,'day'=>'sat','date'=>$date,'time_from'=>$tf_time,'time_to'=>$tt_time,'updated_at'=>$upt_dat);
    //         }
    //     }

    //     // $update = Availability::updateOrCreate(['user_id'=>$user_id],['times'=>json_encode($day),'updated_at'=>Carbon::now()]);
    //     // dd($arr_set);
    //     DB::beginTransaction();

    //     try{
    //         $delete = Availability::where('user_id',$user_id)->delete();
    //         $update = Availability::insert($arr_set);

    //         DB::commit();
    //         return response()->json([
    //             'status' => true,
    //             'message' => ' Availability has been updated successfully.'
    //         ]);

    //     }catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Availability Unsuccessfully!.',
    //             'cause' => $e->getMessage(),
    //         ]);
    //     }
    // }
}
