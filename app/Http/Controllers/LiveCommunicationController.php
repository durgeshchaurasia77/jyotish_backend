<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Astrologer;
use App\Models\Skill;
use App\Models\State;
use App\Models\City;
use App\Models\Language;
use App\Models\Category;
use App\Models\Qualification;
use App\Models\Follower;
use App\Models\Income;
use App\Models\Review;
use App\Models\AstrologerPrice;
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
use App\Models\AsrtologerRemedy;
use Carbon\Carbon;
use App\Models\TrainigCategory;
use App\Models\TrainingReel;
use App\Models\Communication;
use App\Models\LiveCommunication;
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
class LiveCommunicationController extends Controller
{
    public function UserInfoLive(Request $request)
    {
        try {
            return $this->handleCommunication($request);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Operation failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    private function handleCommunication($request)
    {
        try {
            $rules = [
                'user_id' => 'required',
                'astrologer_id' => 'required',
                'first_name' => 'required',
                'gender' => 'required',
                'dob' => 'required',
                'dob_place' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            // Handle user information
            $not_exact_dob_time = $request->not_exact_dob_time;
            $dob_time = $request->dob_time;

            if ($not_exact_dob_time == 1) {
                $dob_time = $dob_time ?? '12:00 PM';
            }

            $relationship_status = Helper::mapRelationshipStatus([$request->relationship_status]);
            $topicConcern = Helper::mapTopicConcern([$request->topic_concern]);

            $otherText = $topicConcern[0] == 'Others' ? $request->other_text : "";

            $userInfoData = [
                'user_id' => $request->input('user_id'),
                'astrologer_id' => $request->input('astrologer_id'),
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'gender' => $request->gender,
                'dob' => date('Y-m-d', strtotime($request->dob)),
                'not_exact_dob_time' => $not_exact_dob_time,
                'dob_time' => $dob_time,
                'dob_place' => $request->dob_place,
                'relationship_status' => $relationship_status[0],
                'occupation' => $request->occupation,
                'topic_concern' => $topicConcern[0],
                'other_text' => $otherText,
                'created_at' => now(),
            ];
            $user_id = $request->input('user_id');
            $astrologer_id = $request->input('astrologer_id');
            $type = $request->input('type');

            $existingCommunication3 = LiveCommunication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
            if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
                return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
            }

            $astrologer = Astrologer::where('user_id', $astrologer_id)->first();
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
            $existingCommunication = LiveCommunication::where('user_id', $user_id)
                ->orderBy('id', 'DESC')
                ->first();

            if ($existingCommunication) {
                if (($existingCommunication->order_count == 0 && $existingCommunication->wait_time > 0) || ($existingCommunication->order_count == 1 && $existingCommunication->end_time > $currentTime)) {
                    return response()->json(['status' => false, 'message' => 'You Cannot join multiple offers at the same time']);
                }
                if ($existingCommunication->order_count == 0) {
                    return response()->json(['status' => false, 'message' => 'You already have an entry']);
                }
            }

            $wallet = null;
            $callduration = 0; // Set a default value
            if ($price > 0) {
                $wallet = Wallet::where('user_id', $user_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();
                $commUserBalance = $wallet->total_value ?? 0;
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

                if (!$wallet || $wallet->total_value < $price) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = LiveCommunication::where('astrologer_id', $astrologer_id)
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->where('order_count', 0);
                        });
                })
                ->orderBy('start_time', 'DESC')
                ->get();

            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            }
            // Insert user info and get the ID

            if ($request->has('id')) {
                $id = $request->id;
                $customer = $request->user_id;
                $astrologer = $request->astrologer_id;
                $userInfo = UserInfo::where('id', $id)->update($userInfoData);

                // $userInfo = UserInfo::where('id', $id)->update($userInfoData);
                $userInfoId = $id;
                if (!$userInfo) {
                    return response()->json([
                        'status' => false,
                        'message' => 'UserInfo not found',
                    ]);
                }
            } else {
                $userInfo = new UserInfo();
                $userInfo->user_id = $request->user_id;

                $userInfoId = UserInfo::insertGetId($userInfoData);
            }

            // Check for existing free communication records
            $checkfree = LiveCommunication::where('user_id', $user_id)
                // ->where('total_price', 0)
                ->where('is_freechat', 1)
                ->orderBy('id', 'DESC')
                ->first();

            // Determine if the communication is chat, call, or video
            // $isChat = $type == 'chat';
            $isCallOrVideo = $type == 'private-call-live' || $type == 'audio-call-live' || $type == 'anonymous-call-live' || $type == 'video-call-live';

            // if ($isChat && $request->free_chat != 1 && isset($checkfree)) {
            //     $comData = [
            //         'user_id' => $user_id,
            //         'astrologer_id' => $astrologer_id,
            //         'type' => $type,
            //         'total_price' => $price,
            //         // 'start_time' => "", // Assuming this is set later
            //         // 'end_time' => "", // Assuming this is set later
            //         'duration_time' => $callduration, // Assuming this is set later
            //         'wait_time' => $waitingTime3,
            //         'info_id' => $userInfoId,
            //         'created_at' => now(),
            //     ];
            // }
            if ($isCallOrVideo && $request->free_chat != 1) {
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => $price,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    'duration_time' => (int) $callduration, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }
            // else {
            //     $comData = [
            //         'user_id' => $user_id,
            //         'astrologer_id' => $astrologer_id,
            //         'type' => $type,
            //         'total_price' => 0,
            //         // 'start_time' => "", // Assuming this is set later
            //         // 'end_time' => "", // Assuming this is set later
            //         'duration_time' => 3, // Assuming this is set later
            //         'wait_time' => $waitingTime3,
            //         'is_freechat' => $request->free_chat,
            //         'info_id' => $userInfoId,
            //         'created_at' => now(),
            //     ];
            // }

            $common = LiveCommunication::insertGetId($comData);

            $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

            $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
            $paddingLength = $common < 10 ? 11 : 10;
            LiveCommunication::where('id', $common)->update([
                'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
            ]);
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
                    //     $messageData = [
                    //         'message' => [
                    //         'token' => $user->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],

                    //         'data' => [
                    //             'type' => "Request",
                    //             'communicationId' =>(string) $common
                    //         ]
                    //     ]
                    // ];
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                } else {
                }
            }
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => $UserInfo1,
                'common' => $common2,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => true,
                'message' => 'Operation failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function waitListUserLive(Request $request)
    {
        if ($request->isMethod('post')) {
            // try {
            $userId = $request->input('astrologer_id');

            $communicationIds = LiveCommunication::where('astrologer_id', $userId)
                    ->whereIn('order_count', [0, 2])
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
                $chatRequest = LiveCommunication::where('user_id', $user->id)
                        ->whereIn('order_count', [0, 2])
                    ->orderBy('id', 'DESC')
                    ->first();
                $info = UserInfo::where('id', $chatRequest->info_id)
                    ->orderBy('id', 'DESC')
                    ->first();
                if ($chatRequest && $info) {
                    $customer = $user->customer;
                    if ($customer) {
                        $customer->user_name = $info->first_name . ' ' . $info->last_name;
                        $customer->user_image = url('uploads/customer/avatar.png');
                        $customer->wait_time = $chatRequest->wait_time;
                        $customer->duration_time = $chatRequest->duration_time;
                        $customer->type = $chatRequest->type;
                        $customer->start_time = $chatRequest->start_time;
                        $customer->is_online = $chatRequest->is_online_customer;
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

            // } catch (\Exception $e) {
            //     return response()->json([
            //         'status' => false,
            //         'message' => 'Operation failed. Please try again later.',
            //         'cause' => $e->lineMessage(),
            //     ]);
            // }
        }
    }


    
    public function waitListUserLiveFirst(Request $request)
{
    if ($request->isMethod('post')) {
        $astrologerId = $request->input('astrologer_id');

        $firstCommunication = LiveCommunication::where('astrologer_id', $astrologerId)
            ->whereIn('order_count', [0,2])
            ->orderBy('id', 'desc')
            ->first();

        if (!$firstCommunication) {
            return response()->json(['status' => false, 'users' => []]);
        }

        // Fetch the user
        $user = User::where('id', $firstCommunication->user_id)
            ->where('status', 1)
            ->where('user_type', 2)
            ->select('id', 'name','display_name' ,'avatar', 'user_type', 'display_name')
            ->with([
                'customer' => function ($query) {
                    $query->select('id', 'user_id', 'gender', 'dob', 'dob_place', 'dob_time', 'current_address', 'address', 'pincode');
                },
            ])
            ->first();

        if (!$user) {
            return response()->json(['status' => false, 'users' => []]);
        }

        // Fetch related UserInfo
        $info = UserInfo::where('id', $firstCommunication->info_id)->first();

        if ($user->customer && $info) {
            $customer = $user->customer;
            $customer->user_name     = $info->first_name . ' ' . $info->last_name;
            $customer->user_image    = url('uploads/customer/avatar.png');
            $customer->wait_time     = $firstCommunication->wait_time;
            $customer->duration_time = $firstCommunication->duration_time;
            $customer->type          = $firstCommunication->type;
            $customer->start_time    = $firstCommunication->start_time;
            $customer->is_online     = $firstCommunication->is_online_customer;
            $customer->created_at    = $firstCommunication->created_at;
            $customer->token_no      = $firstCommunication->id;
            $customer->status        = $firstCommunication->order_count;
            $customer->info_id       = $firstCommunication->info_id;
        }

        return response()->json(['status' => true, 'users' => [$user]]);
    }

    return response()->json(['status' => false, 'users' => []]);
}

    

    public function onlineAndOfflineCustomer(Request $request)
    {
        // Validation rules
        $rules = [
            'status' => 'required',
        ];
        $validation = Validator::make($request->all(), $rules);

        // If validation fails, return errors
        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        // Extract input values
        $id = $request->input('customer_id');
        $device_token = $request->input('device_token');
        $astrologerId = $request->input('astrologer_id');
        $liveId = $request->input('live_id');
        $status = $request->input('status');

        // Prepare user data for insertion
        $userData = [
            'astrologer_id' => $astrologerId,
            'live_id' => $liveId,
        ];

        // Handle customer updates if customer_id exists
        if ($id) {
            // Update Communication table
            DB::table('live_communications')
                ->where('user_id', $id)
                ->where('order_count', 0)
                ->orderBy('id', 'DESC')
                ->update(['is_online_customer' => $status]);

            // Update User table
            DB::table('users')
                ->where('id', $id)
                ->update(['is_online' => $status]);

            // Check if the record exists in astrologer_views_live
            $existingRecord = DB::table('astrologer_views_live')
                ->where('user_id', $id)
                ->where('astrologer_id', $astrologerId)
                ->where('live_id', $liveId)
                ->first();

            // If the record exists, return status false
            if ($existingRecord) {
                return response()->json([
                    'status' => false,
                    'message' => 'Record already exists',
                ]);
            }

            // Insert new record into astrologer_views_live
            DB::table('astrologer_views_live')->insert([
                'user_id' => $id,
                'astrologer_id' => $astrologerId,
                'view' => 1,
                'live_id' => $liveId,
            ]);
        }

        // Check if a record with the same astrologer_id, live_id, and device_token exists in astrologer_views_customer_live
        $existingRecord = DB::table('astrologer_views_customer_live')
            ->where('device_token', $device_token)
            ->first();

        // Prepare the data for update or insert
        $userData['device_token'] = $device_token;
        $userData['is_online_customer'] = $status;

        if ($existingRecord) {
            // Update the existing record
            $updated = DB::table('astrologer_views_customer_live')
                ->where('id', $existingRecord->id)
                ->update($userData);

            if ($updated) {
                return response()->json([
                    'status' => true,
                    'message' => 'Record updated successfully.',
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'All Ready Exist',
                ]);
            }
        } else {
            // Insert new record if it does not exist
            $inserted = DB::table('astrologer_views_customer_live')->insert($userData);

            if ($inserted) {
                $view = DB::table('astrologer_views_customer_live')
                    ->where('device_token', $device_token)
                    ->first();
                return response()->json([
                    'status' => true,
                    'data' => $view,
                    'message' => 'Record inserted successfully.',
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Insertion failed.',
                ]);
            }
        }
    }

    public function liveViewDelete(Request $request)
    {
        $id = $request->id;
        DB::table('astrologer_views_customer_live')
            ->where('id', $id)
            ->delete();
        return response()->json([
            'status' => true,
        ]);
    }

    public function SlideAstrologerNew(Request $request)
    {
        if ($request->isMethod('post')) {
            $user_id = $request->input('astrologer_id');
            $customer_id = $request->input('customer_id');

            // Fetch online astrologers
            $astrologers = Astrologer::where('is_online', 'like', "%1%")
                ->pluck('id')
                ->toArray();

            // Fetch eligible users (astrologers)
            $users = User::join('astrologer_lives', 'users.id', '=', 'astrologer_lives.astrologer_id')
                ->where('users.status', 1)
                ->where('users.user_type', 1)
                ->where('users.interview_status', 4)
                ->select('users.id', 'users.name', 'users.label', 'users.avatar', 'astrologer_lives.id as live_id', 'astrologer_lives.live_token', 'astrologer_lives.channel_name')
                ->inRandomOrder()
                ->get();

            // Fetch customer details
            $customer = User::select('name', 'avatar')
                ->where('id', $customer_id)
                ->first();

            // Process each user
            $users->each(function ($user) use ($customer_id, $customer) {
                // Check if customer follows this astrologer
                $following_user = Follower::where('astrologer_id', $user->id)
                    ->where('customer_id', $customer_id)
                    ->where('status', 1)
                    ->exists();

                // Calculate total views on live sessions
                $viewSum = DB::table('astrologer_views_live')
                    ->where('astrologer_id', $user->id)
                    ->sum('view');

                // Fetch latest comment by the customer on this astrologer's live session
                $latestComment = DB::table('astrologer_views_live')
                    ->where('user_id', $customer_id)
                    ->where('astrologer_id', $user->id)
                    ->first(); // Get the entire row

                // Fetch astrologer details
                $astrologerList = Astrologer::where('user_id', $user->id)->first();

                // Process customer details based on latest comment
                if ($latestComment && isset($latestComment->user_id) && $latestComment->user_id != '-1') {
                    $user->customer_avatar = $customer->avatar;
                    $user->customer_name = $customer->name;
                } else {
                    $user->customer_name = 'Guest User';
                    $user->customer_avatar = url('uploads/customer/avatar.png');
                }

                // Assign calculated values to user object
                $user->live_count = (int) $viewSum;
                $user->comment = $latestComment ? $latestComment->comment : ""; // Use empty string if $latestComment is null
                $user->following_user = $following_user;
                $user->astrologerList = new \stdClass(); // Create an empty object to hold the properties
                $user->astrologerList->call_price = $astrologerList->call_price ?? null;
                $user->astrologerList->call_discount_price = $astrologerList->call_discount_price ?? null;
                $user->astrologerList->video_price = $astrologerList->video_price ?? null;
                $user->astrologerList->video_discount_price = $astrologerList->video_discount_price ?? null;
            });

            // Return JSON response with status and online users
            return response()->json(['status' => true, 'is_online' => $users]);
        }
    }

 public function SlideAstrologerNew2(Request $request)
{
    if ($request->isMethod('post')) {
        $user_id = $request->input('astrologer_id');
        $customer_id = $request->input('customer_id');
        $astrologer_seen_list = $request->input('astrologer_seen_list', []);

        if (!is_array($astrologer_seen_list)) {
            $astrologer_seen_list = [];
        }

        $query = User::join('astrologer_lives', 'users.id', '=', 'astrologer_lives.astrologer_id')
            ->where('users.status', 1)
            ->where('users.user_type', 1)
            ->where('users.interview_status', 4)
            ->when(!empty($astrologer_seen_list), function ($query) use ($astrologer_seen_list) {
                if (count($astrologer_seen_list) == 0) {
                    return $query; // If no seen list, don't filter
                }
                $query->whereNotIn('users.id', $astrologer_seen_list);
            })
            ->select(
                'users.id',
                'users.name',
                'users.display_name',
                'users.label',
                'users.avatar',
                'astrologer_lives.id as live_id',
                'astrologer_lives.live_token',
                'astrologer_lives.channel_name'
            )
            ->inRandomOrder();

        $customer = User::select('name', 'avatar')
            ->where('id', $customer_id)
            ->first();

        if (empty($astrologer_seen_list)) {
            $users = $query->limit(2)->get();

            // If no users found, return error
            if ($users->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'No more astrologers available',
                    'data' => null
                ]);
            }

            // Process each user in the collection
            $users->transform(function ($user) use ($customer_id, $customer) {
                $following_user = Follower::where('astrologer_id', $user->id)
                    ->where('customer_id', $customer_id)
                    ->where('status', 1)
                    ->exists();

                $viewSum = DB::table('astrologer_views_live')
                    ->where('astrologer_id', $user->id)
                    ->sum('view');

                $latestComment = DB::table('astrologer_views_live')
                    ->where('user_id', $customer_id)
                    ->where('astrologer_id', $user->id)
                    ->first();

                $astrologerList = Astrologer::where('user_id', $user->id)->first();

                if ($latestComment && isset($latestComment->user_id) && $latestComment->user_id != '-1') {
                    $user->customer_avatar = $customer->avatar;
                    $user->customer_name = $customer->name;
                } else {
                    $user->customer_name = 'Guest User';
                    $user->customer_avatar = url('uploads/customer/avatar.png');
                }

                $user->name = $user->display_name ?: $user->name; // Use display_name if available
                $user->live_count = (int) $viewSum;
                $user->comment = $latestComment ? $latestComment->comment : "";
                $user->following_user = $following_user;
                $user->astrologerList = (object) [
                    'call_price' => $astrologerList->call_price ?? null,
                    'call_discount_price' => $astrologerList->call_discount_price ?? null,
                    'video_price' => $astrologerList->video_price ?? null,
                    'video_discount_price' => $astrologerList->video_discount_price ?? null,
                ];

                return $user;
            });

            return response()->json([
                'status' => true,
                'data' => $users,
            ]);
        } else {
            $user = $query->first();
            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'No more astrologers available',
                    'data' => null
                ]);
            }

            $following_user = Follower::where('astrologer_id', $user->id)
                ->where('customer_id', $customer_id)
                ->where('status', 1)
                ->exists();

            $viewSum = DB::table('astrologer_views_live')
                ->where('astrologer_id', $user->id)
                ->sum('view');

            $latestComment = DB::table('astrologer_views_live')
                ->where('user_id', $customer_id)
                ->where('astrologer_id', $user->id)
                ->first();

            $astrologerList = Astrologer::where('user_id', $user->id)->first();

            if ($latestComment && isset($latestComment->user_id) && $latestComment->user_id != '-1') {
                $user->customer_avatar = $customer->avatar;
                $user->customer_name = $customer->name;
            } else {
                $user->customer_name = 'Guest User';
                $user->customer_avatar = url('uploads/customer/avatar.png');
            }

            $user->live_count = (int) $viewSum;
            $user->comment = $latestComment ? $latestComment->comment : "";
            $user->following_user = $following_user;
            $user->astrologerList = (object) [
                'call_price' => $astrologerList->call_price ?? null,
                'call_discount_price' => $astrologerList->call_discount_price ?? null,
                'video_price' => $astrologerList->video_price ?? null,
                'video_discount_price' => $astrologerList->video_discount_price ?? null,
            ];

            return response()->json([
                'status' => true,
                'data' => $user,
            ]);
        }
    }
}

    public function acceptByAstrologerCallLive(Request $request)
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
            $updatedCommunication = LiveCommunication::where('id', $id)->update([
                'accept_by_astrologer' => $accept_by_astrologer,
                'start_time' => now(),
                'order_count' => 2, //completed
            ]);
            $communication = LiveCommunication::where('id', $id)->first();
            $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();

            // if ($astrologer) {
            //     $pricePerMinute = ($astrologer->call_discount_price != 0) ? $astrologer->call_discount_price : $astrologer->call_price;
            // }

            if ($astrologer) {
                if ($communication->type == 'audio-call-live') {
                    $pricePerMinute = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
                } elseif ($communication->type == 'private-call-live') {
                    $pricePerMinute = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
                } elseif ($communication->type == 'anonymous-call-live') {
                    $pricePerMinute = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
                } elseif ($communication->type == 'video-call-live') {
                    $pricePerMinute = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
                }
            }
            // Check if the update was successful
            if ($updatedCommunication) {
                // Fetch the communication details
                $communication = LiveCommunication::find($id);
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
                    'type' => $communication->type,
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
                    $user2 = User::where('id', $common1->astrologer_id)->first();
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
                            'type' => $communication->type,
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'astrologerId' => (string) $communication->astrologer_id,
                            'customerId' => (string) $communication->user_id,
                            'image' => $customer->avatar,
                            'orderId' => $communication->order_id,
                            'start_time' => $communication->start_time,
                            'name' => $customer->name,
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

                $allNotification = DB::table('astrologer_views_customer_live')
                    ->where('live_id', $request->live_id)
                    ->where('device_token', '!=', $user->device_token) // Exclude the specific device_token
                    ->get();

                // Assuming $userListInfo contains a list of customers, loop through them to send notifications
                foreach ($userListInfo as $allcustomer) {
                    if (isset($allcustomer->device_token)) {
                        // Prepare the message data
                        $messageData2 = [
                            'message' => [
                                'token' => $allcustomer->device_token, // Ensure the device_token exists
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => "time-start",
                                    'user_type' => "customer",
                                ],
                            ],
                        ];

                        // Initialize the FCM service and send the message
                        $customerFCMService = new CustomerFCMService();
                        $response = $customerFCMService->sendMessage($messageData2);
                    }
                }
                return response()->json([
                    'status' => true,
                    'accept_by_astrologer' => $updatedCommunication,
                    'data' => $live, // Changed to reflect the updated communication record
                ]);
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            // \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function AddCustomerLiveViewData(Request $request)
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
            $updatedCommunication = LiveCommunication::where('id', $id)->update([
                'accept_by_astrologer' => $accept_by_astrologer,
                'start_time' => now(),
                'order_count' => 1, //completed
            ]);
            $communication = LiveCommunication::where('id', $id)->first();
            $astrologer = Astrologer::where('user_id', $communication->astrologer_id)->first();

            // if ($astrologer) {
            //     $pricePerMinute = ($astrologer->call_discount_price != 0) ? $astrologer->call_discount_price : $astrologer->call_price;
            // }

            if ($astrologer) {
                if ($communication->type == 'audio-call-live') {
                    $pricePerMinute = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
                } elseif ($communication->type == 'private-call-live') {
                    $pricePerMinute = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
                } elseif ($communication->type == 'anonymous-call-live') {
                    $pricePerMinute = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
                } elseif ($communication->type == 'video-call-live') {
                    $pricePerMinute = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
                }
            }
            // Check if the update was successful
            if ($updatedCommunication) {
                // Fetch the communication details
                $communication = LiveCommunication::find($id);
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
                    'type' => $communication->type,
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
                    $user2 = User::where('id', $common1->astrologer_id)->first();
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
                            'type' => $communication->type,
                            'communicationId' => $id,
                            'info_id' => (string) $communication->info_id,
                            'astrologerId' => (string) $communication->astrologer_id,
                            'customerId' => (string) $communication->user_id,
                            'image' => $customer->avatar,
                            'orderId' => $communication->order_id,
                            'start_time' => $communication->start_time,
                            'name' => $customer->name,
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
            // \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function astrlogerPriceList(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $userId = $request->input('astrologer_id');

                $astrlogerPriceList = User::join('astrologer_prices', 'users.id', '=', 'astrologer_prices.astrologer_id')
                    ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $userId)
                    ->where('user_type', 1)
                    ->select('users.id as user_id', 'users.name', 'users.avatar', 'users.is_online as is_online_astrologer', 'astrologers.display_name', 'astrologer_prices.*')
                    ->first();

                if ($astrlogerPriceList) {
                    // Remove the 'id' from astrologer_prices and rename astrologer_id to user_id
                    $astrlogerPriceListArray = $astrlogerPriceList->toArray();
                    // unset($astrlogerPriceListArray['id']);
                    $astrlogerPriceListArray['user_id'] = $astrlogerPriceListArray['astrologer_id'];
                    unset($astrlogerPriceListArray['astrologer_id']);
                    unset($astrlogerPriceListArray['created_at']);
                    unset($astrlogerPriceListArray['updated_at']);
                    $astrlogerPriceListArray['name'] = $astrlogerPriceListArray['display_name'] ?? $astrlogerPriceListArray['name'];
                    unset($astrlogerPriceListArray['display_name']);
                    return response()->json(['status' => true, 'astrlogerPriceList' => $astrlogerPriceListArray]);
                } else {
                    return response()->json(['status' => false, 'astrlogerPriceList' => []]);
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


    
    public function endByCallLive(Request $request)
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
                $communication2 = LiveCommunication::where("id", $id)
                    ->where("total_price", "!=", 0)
                    ->first();
                if ($communication2->end_time) {
                    return response()->json([
                        "status" => false,
                        "message" => "Already call complete",
                    ]);
                }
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

                        $co = LiveCommunication::where(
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
                            LiveCommunication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => $newWaitTime]);
                        }
                        if ($key == 1) {
                            LiveCommunication::where(
                                "astrologer_id",
                                $communication2->astrologer_id
                            )
                                ->where("order_count", 0)
                                ->where("id", $comm->id)
                                ->update(["wait_time" => 0]);
                            $newWaitTime = $comm->id;
                        }

                        if ($key > 1) {
                            $co1 = LiveCommunication::where("id", $newWaitTime)
                                ->orderBy("id", "DESC")
                                ->first();
                            $wait_t = $co1->wait_time + $co1->duration_time;

                            LiveCommunication::where(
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
                    LiveCommunication::where("id", $id)->update([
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
                    $communication = LiveCommunication::where("id", $id)->first();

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
                        "Latest  Communication ID: " .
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
                               ucwords(str_replace('-', ' ', $communication->type)). " with " . $astrologer->display_name ??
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
                              ucwords(str_replace('-', ' ', $communication->type)). " with " .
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
                    "type" => "call-end-live",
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

    // public function endByCallNotification(Request $request)
    // {
    //     if ($request->isMethod("post")) {
    //         try {
    //             $rules = ["communication_id" => "required"];
    //             $validation = Validator::make($request->all(), $rules);

    //             if ($validation->fails()) {
    //                 return response()->json([
    //                     "status" => false,
    //                     "errors" => $validation->errors(),
    //                 ]);
    //             }
    //             $id = $request->input("communication_id");

    //             $communication = LiveCommunication::where("id", $id)->first();
    //             $astrologer = User::join(
    //                 "astrologers",
    //                 "users.id",
    //                 "=",
    //                 "astrologers.user_id"
    //             )
    //                 ->where("users.id", $communication->astrologer_id)
    //                 ->select(
    //                     "users.*",
    //                     "astrologers.display_name",
    //                     "astrologers.commision_percentage"
    //                 )
    //                 ->first();
    //             $customer = User::where("id", $communication->user_id)->first();

    //             $userListInfo = UserInfo::where(
    //                 "id",
    //                 $communication->info_id
    //             )->first();
    //             if ($request->user_type == "astrologer") {
    //                 $messageData = [
    //                     "message" => [
    //                         "token" => $customer->device_token,
    //                         "notification" => [
    //                             "title" => "Jyotish",
    //                             "body" => "You have a new message",
    //                         ],
    //                         "data" => [
    //                             "type" => "call-end",
    //                             "user_type" => "customer",
    //                             "communicationId" => $id,
    //                             "info_id" => (string) $communication->info_id,
    //                             "astrologerId" =>
    //                                 (string) $communication->astrologer_id,
    //                             "customerId" =>
    //                                 (string) $communication->user_id,
    //                             "image" => $customer->avatar,
    //                             "orderId" => $communication->order_id,
    //                             "name" =>
    //                                 $astrologer->display_name ??
    //                                 $astrologer->name,
    //                             "duration" => $communication->duration_time,
    //                             "name" =>
    //                                 $userListInfo->first_name .
    //                                 " " .
    //                                 $userListInfo->last_name,
    //                             "dob" => $userListInfo->dob,
    //                             "dob_place" => $userListInfo->dob_place,
    //                             "gender" => $userListInfo->gender,
    //                             "dob_time" => $userListInfo->dob_time,
    //                             "lon" => $userListInfo->lon,
    //                             "lat" => $userListInfo->lat,
    //                             "rashi" => $userListInfo->rashi ?? "",
    //                         ],
    //                         "android" => ["priority" => "high"],
    //                         "apns" => [
    //                             "payload" => [
    //                                 "aps" => [
    //                                     "alert" => [
    //                                         "type" => "call-end",
    //                                         "user_type" => "customer",
    //                                         "communicationId" => $id,
    //                                         "info_id" =>
    //                                             (string) $communication->info_id,
    //                                         "astrologerId" =>
    //                                             (string) $communication->astrologer_id,
    //                                         "customerId" =>
    //                                             (string) $communication->user_id,
    //                                         "image" => $customer->avatar,
    //                                         "orderId" =>
    //                                             $communication->order_id,
    //                                         "name" =>
    //                                             $astrologer->display_name ??
    //                                             $astrologer->name,
    //                                         "duration" =>
    //                                             $communication->duration_time,
    //                                         "name" =>
    //                                             $userListInfo->first_name .
    //                                             " " .
    //                                             $userListInfo->last_name,
    //                                         "dob" => $userListInfo->dob,
    //                                         "dob_place" =>
    //                                             $userListInfo->dob_place,
    //                                         "gender" => $userListInfo->gender,
    //                                         "dob_time" =>
    //                                             $userListInfo->dob_time,
    //                                         "lon" => $userListInfo->lon,
    //                                         "lat" => $userListInfo->lat,
    //                                         "rashi" =>
    //                                             $userListInfo->rashi ?? "",
    //                                     ],
    //                                     "content-available" => 1,
    //                                 ],
    //                             ],
    //                         ],
    //                     ],
    //                 ];

    //                 $customerFCMService2 = new CustomerFCMService();
    //                 $customerFCMService2->sendMessage($messageData);
    //                 // sleep(10);
    //                 $communicationWait = LiveCommunication::where(
    //                     "astrologer_id",
    //                     $communication->astrologer_id
    //                 )
    //                     ->orderBy("id", "asc")
    //                     ->whereNull("end_time")
    //                     ->first();
    //                 if ($communicationWait) {
    //                     $astrologer = User::where(
    //                         "id",
    //                         $communicationWait->astrologer_id
    //                     )->first();
    //                     $customer = User::where(
    //                         "id",
    //                         $communicationWait->user_id
    //                     )->first();
    //                     $UserInfo = UserInfo::where(
    //                         "id",
    //                         $communicationWait->info_id
    //                     )->first();
    //                     if ($astrologer && !empty($astrologer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt(
    //                             $ch,
    //                             CURLOPT_URL,
    //                             "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
    //                         );
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             "message" => [
    //                                 "token" => $astrologer->device_token,
    //                                 "notification" => [
    //                                     "title" => "Jyotish",
    //                                     "body" => "You have a new message",
    //                                 ],
    //                                 "data" => [
    //                                     "type" =>
    //                                         "accept" .
    //                                         "-" .
    //                                         $communicationWait->type,
    //                                     "communicationId" =>
    //                                         (string) $communicationWait->id,
    //                                     "info_id" =>
    //                                         (string) $communicationWait->info_id,
    //                                     "astrologerId" =>
    //                                         (string) $communicationWait->astrologer_id,
    //                                     "customerId" =>
    //                                         (string) $communicationWait->user_id,
    //                                     "duration" =>
    //                                         $communicationWait->duration_time,
    //                                     "lon" => $UserInfo->lon ?? "",
    //                                     "lat" => $UserInfo->lat ?? "",
    //                                     "rashi" => $UserInfo->rashi ?? "",
    //                                     "OrderId" =>
    //                                         (string) $communicationWait->order_id,
    //                                     "DOB" => $UserInfo->dob,
    //                                     "POB" => $UserInfo->dob_place,
    //                                     "TOB" => $UserInfo->dob_time,
    //                                     "gender" => $UserInfo->gender,
    //                                     "customerName" =>
    //                                         $UserInfo->first_name .
    //                                         " " .
    //                                         $UserInfo->last_name,
    //                                     "is_freechat" =>
    //                                         (string) $communicationWait->is_freechat,
    //                                     "customerImage" => $customer->avatar,
    //                                 ],
    //                                 "android" => ["priority" => "high"],
    //                                 "apns" => [
    //                                     "payload" => [
    //                                         "aps" => [
    //                                             "alert" => [
    //                                                 "type" =>
    //                                                     "accept" .
    //                                                     "-" .
    //                                                     $communicationWait->type,
    //                                                 "communicationId" =>
    //                                                     (string) $communicationWait->id,
    //                                                 "info_id" =>
    //                                                     (string) $communicationWait->info_id,
    //                                                 "astrologerId" =>
    //                                                     (string) $communicationWait->astrologer_id,
    //                                                 "customerId" =>
    //                                                     (string) $communicationWait->user_id,
    //                                                 "duration" =>
    //                                                     $communicationWait->duration_time,
    //                                                 "lon" =>
    //                                                     $UserInfo->lon ?? "",
    //                                                 "lat" =>
    //                                                     $UserInfo->lat ?? "",
    //                                                 "rashi" =>
    //                                                     $UserInfo->rashi ?? "",
    //                                                 "OrderId" =>
    //                                                     (string) $communicationWait->order_id,
    //                                                 "DOB" => $UserInfo->dob,
    //                                                 "POB" =>
    //                                                     $UserInfo->dob_place,
    //                                                 "TOB" =>
    //                                                     $UserInfo->dob_time,
    //                                                 "gender" =>
    //                                                     $UserInfo->gender,
    //                                                 "customerName" =>
    //                                                     $UserInfo->first_name .
    //                                                     " " .
    //                                                     $UserInfo->last_name,
    //                                                 "is_freechat" =>
    //                                                     (string) $communicationWait->is_freechat,
    //                                                 "customerImage" =>
    //                                                     $customer->avatar,
    //                                             ],
    //                                             "content-available" => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];

    //                         $astrologerFCMService = new AstrologerFCMService();
    //                         $astrologerFCMService->sendMessage($messageData);
    //                     }
    //                     if ($customer && !empty($customer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt(
    //                             $ch,
    //                             CURLOPT_URL,
    //                             "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
    //                         );
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             "message" => [
    //                                 "token" => $customer->device_token,
    //                                 "notification" => [
    //                                     "title" => "Jyotish",
    //                                     "body" => "You have a new message",
    //                                 ],
    //                                 "data" => [
    //                                     "type" =>
    //                                         "accept" .
    //                                         "-" .
    //                                         $communicationWait->type,
    //                                     "communicationId" =>
    //                                         (string) $communicationWait->id,
    //                                     "info_id" =>
    //                                         (string) $communicationWait->info_id,
    //                                     "astrologerId" =>
    //                                         (string) $communicationWait->astrologer_id,
    //                                     "customerId" =>
    //                                         (string) $communicationWait->user_id,
    //                                     "duration" =>
    //                                         $communicationWait->duration_time,
    //                                     "lon" => $UserInfo->lon ?? "",
    //                                     "lat" => $UserInfo->lat ?? "",
    //                                     "rashi" => $UserInfo->rashi ?? "",
    //                                     "OrderId" =>
    //                                         (string) $communicationWait->order_id,
    //                                     "DOB" => $UserInfo->dob,
    //                                     "POB" => $UserInfo->dob_place,
    //                                     "TOB" => $UserInfo->dob_time,
    //                                     "gender" => $UserInfo->gender,
    //                                     "customerName" =>
    //                                         $UserInfo->first_name .
    //                                         " " .
    //                                         $UserInfo->last_name,
    //                                     "is_freechat" =>
    //                                         (string) $communicationWait->is_freechat,
    //                                     "customerImage" => $customer->avatar,
    //                                 ],
    //                                 "android" => ["priority" => "high"],
    //                                 "apns" => [
    //                                     "payload" => [
    //                                         "aps" => [
    //                                             "alert" => [
    //                                                 "type" =>
    //                                                     "accept" .
    //                                                     "-" .
    //                                                     $communicationWait->type,
    //                                                 "communicationId" =>
    //                                                     (string) $communicationWait->id,
    //                                                 "info_id" =>
    //                                                     (string) $communicationWait->info_id,
    //                                                 "astrologerId" =>
    //                                                     (string) $communicationWait->astrologer_id,
    //                                                 "customerId" =>
    //                                                     (string) $communicationWait->user_id,
    //                                                 "duration" =>
    //                                                     $communicationWait->duration_time,
    //                                                 "lon" =>
    //                                                     $UserInfo->lon ?? "",
    //                                                 "lat" =>
    //                                                     $UserInfo->lat ?? "",
    //                                                 "rashi" =>
    //                                                     $UserInfo->rashi ?? "",
    //                                                 "OrderId" =>
    //                                                     (string) $communicationWait->order_id,
    //                                                 "DOB" => $UserInfo->dob,
    //                                                 "POB" =>
    //                                                     $UserInfo->dob_place,
    //                                                 "TOB" =>
    //                                                     $UserInfo->dob_time,
    //                                                 "gender" =>
    //                                                     $UserInfo->gender,
    //                                                 "customerName" =>
    //                                                     $UserInfo->first_name .
    //                                                     " " .
    //                                                     $UserInfo->last_name,
    //                                                 "is_freechat" =>
    //                                                     (string) $communicationWait->is_freechat,
    //                                                 "customerImage" =>
    //                                                     $customer->avatar,
    //                                             ],
    //                                             "content-available" => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];

    //                         $customerFCMService2 = new CustomerFCMService();
    //                         $customerFCMService2->sendMessage($messageData);
    //                     }
    //                 }
    //             } elseif ($request->user_type == "customer") {
    //                 $messageData = [
    //                     "message" => [
    //                         "token" => $astrologer->device_token,
    //                         "notification" => [
    //                             "title" => "Jyotish",
    //                             "body" => "You have a new message",
    //                         ],
    //                         "data" => [
    //                             "type" => "call-end",
    //                             "communicationId" => $id,
    //                             "user_type" => "astrologer",
    //                             "info_id" => (string) $communication->info_id,
    //                             "astrologerId" =>
    //                                 (string) $communication->astrologer_id,
    //                             "customerId" =>
    //                                 (string) $communication->user_id,
    //                             "image" => $astrologer->avatar,
    //                             "orderId" => $communication->order_id,
    //                             "name" =>
    //                                 $astrologer->display_name ??
    //                                 $astrologer->name,
    //                             "duration" => $communication->duration_time,
    //                             "name" =>
    //                                 $userListInfo->first_name .
    //                                 " " .
    //                                 $userListInfo->last_name,
    //                             "dob" => $userListInfo->dob,
    //                             "dob_place" => $userListInfo->dob_place,
    //                             "gender" => $userListInfo->gender,
    //                             "dob_time" => $userListInfo->dob_time,
    //                             "lon" => $userListInfo->lon,
    //                             "lat" => $userListInfo->lat,
    //                             "rashi" => $userListInfo->rashi ?? "",
    //                         ],
    //                         "android" => ["priority" => "high"],
    //                         "apns" => [
    //                             "payload" => [
    //                                 "aps" => [
    //                                     "alert" => [
    //                                         "type" => "call-end",
    //                                         "communicationId" => $id,
    //                                         "user_type" => "astrologer",
    //                                         "info_id" =>
    //                                             (string) $communication->info_id,
    //                                         "astrologerId" =>
    //                                             (string) $communication->astrologer_id,
    //                                         "customerId" =>
    //                                             (string) $communication->user_id,
    //                                         "image" => $astrologer->avatar,
    //                                         "orderId" =>
    //                                             $communication->order_id,
    //                                         "name" =>
    //                                             $astrologer->display_name ??
    //                                             $astrologer->name,
    //                                         "duration" =>
    //                                             $communication->duration_time,
    //                                         "name" =>
    //                                             $userListInfo->first_name .
    //                                             " " .
    //                                             $userListInfo->last_name,
    //                                         "dob" => $userListInfo->dob,
    //                                         "dob_place" =>
    //                                             $userListInfo->dob_place,
    //                                         "gender" => $userListInfo->gender,
    //                                         "dob_time" =>
    //                                             $userListInfo->dob_time,
    //                                         "lon" => $userListInfo->lon,
    //                                         "lat" => $userListInfo->lat,
    //                                         "rashi" =>
    //                                             $userListInfo->rashi ?? "",
    //                                     ],
    //                                     "content-available" => 1,
    //                                 ],
    //                             ],
    //                         ],
    //                     ],
    //                 ];

    //                 $astrologerFCMService = new AstrologerFCMService();
    //                 $astrologerFCMService->sendMessage($messageData);

    //                 // sleep(10);
    //                 $communicationWait = LiveCommunication::where(
    //                     "astrologer_id",
    //                     $communication->astrologer_id
    //                 )
    //                     ->orderBy("id", "asc")
    //                     ->whereNull("end_time")
    //                     ->first();
    //                 if ($communicationWait) {
    //                     $astrologer = User::where(
    //                         "id",
    //                         $communicationWait->astrologer_id
    //                     )->first();
    //                     $customer = User::where(
    //                         "id",
    //                         $communicationWait->user_id
    //                     )->first();
    //                     $UserInfo = UserInfo::where(
    //                         "id",
    //                         $communicationWait->info_id
    //                     )->first();
    //                     if ($astrologer && !empty($astrologer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt(
    //                             $ch,
    //                             CURLOPT_URL,
    //                             "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
    //                         );
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             "message" => [
    //                                 "token" => $astrologer->device_token,
    //                                 "notification" => [
    //                                     "title" => "Jyotish",
    //                                     "body" => "You have a new message",
    //                                 ],
    //                                 "data" => [
    //                                     "type" =>
    //                                         "accept" .
    //                                         "-" .
    //                                         $communicationWait->type,
    //                                     "communicationId" =>
    //                                         (string) $communicationWait->id,
    //                                     "info_id" =>
    //                                         (string) $communicationWait->info_id,
    //                                     "astrologerId" =>
    //                                         (string) $communicationWait->astrologer_id,
    //                                     "customerId" =>
    //                                         (string) $communicationWait->user_id,
    //                                     "duration" =>
    //                                         $communicationWait->duration_time,
    //                                     "lon" => $UserInfo->lon ?? "",
    //                                     "lat" => $UserInfo->lat ?? "",
    //                                     "rashi" => $UserInfo->rashi ?? "",
    //                                     "OrderId" =>
    //                                         (string) $communicationWait->order_id,
    //                                     "DOB" => $UserInfo->dob,
    //                                     "POB" => $UserInfo->dob_place,
    //                                     "TOB" => $UserInfo->dob_time,
    //                                     "gender" => $UserInfo->gender,
    //                                     "customerName" =>
    //                                         $UserInfo->first_name .
    //                                         " " .
    //                                         $UserInfo->last_name,
    //                                     "is_freechat" =>
    //                                         (string) $communicationWait->is_freechat,
    //                                     "customerImage" => $customer->avatar,
    //                                 ],
    //                                 "android" => ["priority" => "high"],
    //                                 "apns" => [
    //                                     "payload" => [
    //                                         "aps" => [
    //                                             "alert" => [
    //                                                 "type" =>
    //                                                     "accept" .
    //                                                     "-" .
    //                                                     $communicationWait->type,
    //                                                 "communicationId" =>
    //                                                     (string) $communicationWait->id,
    //                                                 "info_id" =>
    //                                                     (string) $communicationWait->info_id,
    //                                                 "astrologerId" =>
    //                                                     (string) $communicationWait->astrologer_id,
    //                                                 "customerId" =>
    //                                                     (string) $communicationWait->user_id,
    //                                                 "duration" =>
    //                                                     $communicationWait->duration_time,
    //                                                 "lon" =>
    //                                                     $UserInfo->lon ?? "",
    //                                                 "lat" =>
    //                                                     $UserInfo->lat ?? "",
    //                                                 "rashi" =>
    //                                                     $UserInfo->rashi ?? "",
    //                                                 "OrderId" =>
    //                                                     (string) $communicationWait->order_id,
    //                                                 "DOB" => $UserInfo->dob,
    //                                                 "POB" =>
    //                                                     $UserInfo->dob_place,
    //                                                 "TOB" =>
    //                                                     $UserInfo->dob_time,
    //                                                 "gender" =>
    //                                                     $UserInfo->gender,
    //                                                 "customerName" =>
    //                                                     $UserInfo->first_name .
    //                                                     " " .
    //                                                     $UserInfo->last_name,
    //                                                 "is_freechat" =>
    //                                                     (string) $communicationWait->is_freechat,
    //                                                 "customerImage" =>
    //                                                     $customer->avatar,
    //                                             ],
    //                                             "content-available" => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];

    //                         $astrologerFCMService = new AstrologerFCMService();
    //                         $astrologerFCMService->sendMessage($messageData);
    //                     }
    //                     if ($customer && !empty($customer->device_token)) {
    //                         $ch = curl_init();
    //                         // Set cURL options
    //                         curl_setopt(
    //                             $ch,
    //                             CURLOPT_URL,
    //                             "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php"
    //                         );
    //                         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //                         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //                         // Execute cURL session
    //                         $output = curl_exec($ch);
    //                         // Close cURL session
    //                         curl_close($ch);
    //                         // Decode the JSON response
    //                         $data = json_decode($output);

    //                         $messageData = [
    //                             "message" => [
    //                                 "token" => $customer->device_token,
    //                                 "notification" => [
    //                                     "title" => "Jyotish",
    //                                     "body" => "You have a new message",
    //                                 ],
    //                                 "data" => [
    //                                     "type" =>
    //                                         "accept" .
    //                                         "-" .
    //                                         $communicationWait->type,
    //                                     "communicationId" =>
    //                                         (string) $communicationWait->id,
    //                                     "info_id" =>
    //                                         (string) $communicationWait->info_id,
    //                                     "astrologerId" =>
    //                                         (string) $communicationWait->astrologer_id,
    //                                     "customerId" =>
    //                                         (string) $communicationWait->user_id,
    //                                     "duration" =>
    //                                         $communicationWait->duration_time,
    //                                     "lon" => $UserInfo->lon ?? "",
    //                                     "lat" => $UserInfo->lat ?? "",
    //                                     "rashi" => $UserInfo->rashi ?? "",
    //                                     "OrderId" =>
    //                                         (string) $communicationWait->order_id,
    //                                     "DOB" => $UserInfo->dob,
    //                                     "POB" => $UserInfo->dob_place,
    //                                     "TOB" => $UserInfo->dob_time,
    //                                     "gender" => $UserInfo->gender,
    //                                     "customerName" =>
    //                                         $UserInfo->first_name .
    //                                         " " .
    //                                         $UserInfo->last_name,
    //                                     "is_freechat" =>
    //                                         (string) $communicationWait->is_freechat,
    //                                     "customerImage" => $customer->avatar,
    //                                 ],
    //                                 "android" => ["priority" => "high"],
    //                                 "apns" => [
    //                                     "payload" => [
    //                                         "aps" => [
    //                                             "alert" => [
    //                                                 "type" =>
    //                                                     "accept" .
    //                                                     "-" .
    //                                                     $communicationWait->type,
    //                                                 "communicationId" =>
    //                                                     (string) $communicationWait->id,
    //                                                 "info_id" =>
    //                                                     (string) $communicationWait->info_id,
    //                                                 "astrologerId" =>
    //                                                     (string) $communicationWait->astrologer_id,
    //                                                 "customerId" =>
    //                                                     (string) $communicationWait->user_id,
    //                                                 "duration" =>
    //                                                     $communicationWait->duration_time,
    //                                                 "lon" =>
    //                                                     $UserInfo->lon ?? "",
    //                                                 "lat" =>
    //                                                     $UserInfo->lat ?? "",
    //                                                 "rashi" =>
    //                                                     $UserInfo->rashi ?? "",
    //                                                 "OrderId" =>
    //                                                     (string) $communicationWait->order_id,
    //                                                 "DOB" => $UserInfo->dob,
    //                                                 "POB" =>
    //                                                     $UserInfo->dob_place,
    //                                                 "TOB" =>
    //                                                     $UserInfo->dob_time,
    //                                                 "gender" =>
    //                                                     $UserInfo->gender,
    //                                                 "customerName" =>
    //                                                     $UserInfo->first_name .
    //                                                     " " .
    //                                                     $UserInfo->last_name,
    //                                                 "is_freechat" =>
    //                                                     (string) $communicationWait->is_freechat,
    //                                                 "customerImage" =>
    //                                                     $customer->avatar,
    //                                             ],
    //                                             "content-available" => 1,
    //                                         ],
    //                                     ],
    //                                 ],
    //                             ],
    //                         ];

    //                         $customerFCMService2 = new CustomerFCMService();
    //                         $customerFCMService2->sendMessage($messageData);
    //                     }
    //                 }
    //             }

    //             return response()->json([
    //                 "status" => true,
    //                 "communication" => $communication,
    //             ]);
    //         } catch (\Exception $e) {
    //             \Log::error("Exception: " . $e->getMessage());
    //             return response()->json([
    //                 "status" => false,
    //                 "message" => "Exception: " . $e->getMessage(),
    //             ]);
    //         }
    //     } else {
    //         return response()->json([
    //             "status" => false,
    //             "message" => "Invalid request method",
    //         ]);
    //     }
    // }

    // public function endByCallLive(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $rules = [
    //                 'communication_id' => 'required',
    //                 // 'call_duration' => 'required',
    //             ];
    //             $validation = Validator::make($request->all(), $rules);

    //             if ($validation->fails()) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'errors' => $validation->errors(),
    //                 ]);
    //             }
    //             $id = $request->input('communication_id');
    //             // $call_duration = $request->input('call_duration');
    //             $communication2 = LiveCommunication::where('id', $id)
    //                 ->where('total_price', '!=', 0)
    //                 ->first();
    //             if ($communication2->end_time) {
    //                 return response()->json(['status' => false, 'message' => 'Already call complete']);
    //             }
    //             if ($communication2) {
    //                 $communicationsWithOrderCountZero = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
    //                     ->where('order_count', 0)
    //                     ->get();
    //                 $newWaitTime = '';
    //                 foreach ($communicationsWithOrderCountZero as $key => $comm) {
    //                     $commWallet = Wallet::where('user_id', $comm->user_id)
    //                         ->where('is_success', 1)
    //                         ->orderBy('id', 'DESC')
    //                         ->first();

    //                     $co = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
    //                         ->where('order_count', 1)
    //                         ->where('id', $comm->id)
    //                         ->orderBy('id', 'DESC') // ensure it's not the same communication
    //                         ->first();

    //                     if ($co) {
    //                         $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
    //                         LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => $newWaitTime,
    //                             ]);
    //                     }
    //                     if ($key == 1) {
    //                         LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => 0,
    //                             ]);
    //                         $newWaitTime = $comm->id;
    //                     }

    //                     if ($key > 1) {
    //                         $co1 = LiveCommunication::where('id', $newWaitTime)
    //                             ->orderBy('id', 'DESC')
    //                             ->first();
    //                         $wait_t = $co1->wait_time + $co1->duration_time;

    //                         LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
    //                             ->where('order_count', 0)
    //                             ->where('id', $comm->id)
    //                             ->update([
    //                                 'wait_time' => $wait_t,
    //                             ]);

    //                         $newWaitTime = $comm->id;
    //                     }
    //                 }

    //                 $endTime = now();
    //                 $startTime = $communication2->start_time;

    //                 // Calculate the duration in minutes
    //                 $durationtotal = $endTime->diffInMinutes($startTime);

    //                 if ($durationtotal < 5 && $durationtotal >= 0) {
    //                     $durationtotal = 5; // Set duration to 1 minute
    //                 }
    //                 $commDurationTime = $durationtotal * $communication2->total_price;
    //                 Communication::where('id', $id)->update([
    //                     'end_time' => $endTime,
    //                     'duration_time' => $durationtotal,
    //                     'total_price' => $commDurationTime,
    //                     'call_count' => 0,
    //                 ]);

    //                 // if ($call_duration < 5 && $call_duration >= 0) {
    //                 //     $call_duration = 5; // Set duration to 1 minute
    //                 //     }
    //                 //     // dd($call_duration);
    //                 // $commDurationTime = $call_duration * $communication2->total_price;
    //                 // // dd($commDurationTime);
    //                 // LiveCommunication::where('id', $id)->update([
    //                 //     'start_time' => now()->subMinutes($request->input('call_duration')),
    //                 //     'end_time' => now(),
    //                 //     'duration_time' => $call_duration,
    //                 //     'total_price' => $commDurationTime,
    //                 //     'call_count' => 0,
    //                 // ]);

    //                 LiveCommunication::where('id', $id)->update([
    //                     'order_count' => 2,
    //                 ]);

    //                 Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');
    //                 $communication = LiveCommunication::where('id', $id)->first();

    //                 $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //                     ->where('users.id', $communication->astrologer_id)
    //                     ->select('users.*', 'astrologers.display_name', 'astrologers.commision_percentage')
    //                     ->first();
    //                 $customer = User::where('id', $communication->user_id)->first();
    //                 $wallet = Wallet::where('user_id', $communication->user_id)
    //                     ->orderBy('id', 'DESC')
    //                     ->first();
    //                 // Calculate payment

    //                 // dd($customer->device_token,$astrologer->device_token);
    //                 $price = $communication->total_price;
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
    //                     'payment_id' => $communication->type . '-NEW' . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',
    //                     'remark' => $communication->type . 'with ' . $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
    //                 ]);

    //                 $wallet2 = Wallet::where('astrologer_id', $communication->astrologer_id)
    //                     ->whereNotNull('customer_d_id')
    //                     ->orderBy('id', 'DESC')
    //                     ->first();

    //                 // $price22 = $communication->total_price;
    //                 // $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
    //                 // $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%
    //                 // $totalPercentAstrologer =  $percentAstrologer + $percentSuggestedAstrologer;
    //                 // $price2 = ($price22 * $totalPercentAstrologer) / 100;

    //                 $price22 = $communication->total_price;
    //                 $price2 = ($price22 * $astrologer->commision_percentage ?? 50) / 100;
    //                 $newTotalValue2 = ($wallet2->total_value ?? 0) + $price2;
    //                 $payment2 = Wallet::create([
    //                     'customer_d_id' => $customer->id,
    //                     'astrologer_id' => $communication2->astrologer_id,
    //                     'payment_type' => 'credit',
    //                     'value' => $price2,
    //                     'is_success' => 1,
    //                     'total_value' => $newTotalValue2,
    //                     'payment_id' => $payment->payment_id,
    //                     'remark' => $communication->type . 'with ' . $customer->name . ' for ' . $communication->duration_time . ' minutes',
    //                 ]);
    //             }
    //             $userListInfo = UserInfo::where('id', $communication->info_id)->first();
    //             if ($request->user_type == "astrologer") {
    //                 $messageData = [
    //                     'message' => [
    //                         'token' => $customer->device_token,
    //                         'notification' => [
    //                             'title' => 'Jyotish',
    //                             'body' => 'You have a new message',
    //                         ],
    //                         'data' => [
    //                             'type' => "call-end-live",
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
    //                     ],
    //                 ];
    //                 $customerFCMService2 = new CustomerFCMService();
    //                 $customerFCMService2->sendMessage($messageData);
    //             } elseif ($request->user_type == "customer") {
    //                 $messageData = [
    //                     'message' => [
    //                         'token' => $astrologer->device_token,
    //                         'notification' => [
    //                             'title' => 'Jyotish',
    //                             'body' => 'You have a new message',
    //                         ],
    //                         'data' => [
    //                             'type' => "call-end-live",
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
    //                     ],
    //                 ];

    //                 $astrologerFCMService = new AstrologerFCMService();
    //                 $astrologerFCMService->sendMessage($messageData);

    //                 $allNotification = DB::table('astrologer_views_customer_live')
    //                     ->where('live_id', $request->live_id)
    //                     ->where('device_token', '!=', $customer->device_token) // Exclude the specific device_token
    //                     ->get();

    //                 // Assuming $userListInfo contains a list of customers, loop through them to send notifications
    //                 foreach ($userListInfo as $allcustomer) {
    //                     if (isset($allcustomer->device_token)) {
    //                         // Prepare the message data
    //                         $messageData2 = [
    //                             'message' => [
    //                                 'token' => $allcustomer->device_token, // Ensure the device_token exists
    //                                 'notification' => [
    //                                     'title' => 'Jyotish',
    //                                     'body' => 'You have a new message',
    //                                 ],
    //                                 'data' => [
    //                                     'type' => "call-end-live",
    //                                     'user_type' => "customer",
    //                                 ],
    //                             ],
    //                         ];

    //                         // Initialize the FCM service and send the message
    //                         $customerFCMService = new CustomerFCMService();
    //                         $customerFCMService->sendMessage($messageData2);
    //                     }
    //                 }
    //             }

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

    public function astrologerLiveCallStatus(Request $request)
    {
        $userID = $request->input('astrologer_id');

        if (!in_array($request->type, ['audio_call', 'anonymous_call', 'video_call', 'private_call'])) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid type',
            ]);
        }

        $rules = [
            'status' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $astrologer = AstrologerPrice::firstOrNew(['astrologer_id' => $userID]);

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

    public function acceptByCustomerCallLive(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'accept_by_customer' => 'required',
                    'communication_id' => 'required',
                    'call_duration' => 'required',
                ];
                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }

                $id = $request->input('communication_id');
                $call_duration = $request->input('call_duration');
                $accept_by_customer = $request->input('accept_by_customer');

                $communication2 = LiveCommunication::where('id', $id)
                    ->where('total_price', '!=', 0)
                    ->first();
                if (!$communication2) {
                    return response()->json(['status' => false, 'message' => 'Communication not found']);
                }

                if ($communication2->end_time) {
                    return response()->json(['status' => false, 'message' => 'Call already complete']);
                }

                $communicationsWithOrderCountZero = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                    ->where('order_count', 0)
                    ->get();

                $newWaitTime = '';
                foreach ($communicationsWithOrderCountZero as $key => $comm) {
                    $co = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 1)
                        ->where('id', $comm->id)
                        ->orderBy('id', 'DESC')
                        ->first();

                    if ($co) {
                        $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                        LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update(['wait_time' => $newWaitTime]);
                    }

                    if ($key == 1) {
                        LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update(['wait_time' => 0]);
                        $newWaitTime = $comm->id;
                    }

                    if ($key > 1) {
                        $co1 = LiveCommunication::where('id', $newWaitTime)
                            ->orderBy('id', 'DESC')
                            ->first();
                        $wait_t = $co1->wait_time + $co1->duration_time;

                        LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                            ->where('order_count', 0)
                            ->where('id', $comm->id)
                            ->update(['wait_time' => $wait_t]);

                        $newWaitTime = $comm->id;
                    }
                }

                if ($call_duration < 5 && $call_duration >= 0) {
                    $call_duration = 5; // Set duration to 5 minutes
                }

                $commDurationTime = $call_duration * $communication2->total_price;

                LiveCommunication::where('id', $id)->update([
                    'accept_by_customer' => $accept_by_customer,
                    'start_time' => now()->subMinutes($call_duration),
                    'end_time' => now(),
                    'duration_time' => $call_duration,
                    'total_price' => $commDurationTime,
                    'call_count' => 0,
                    'order_count' => 1, //completed
                ]);

                Astrologer::where('user_id', $communication2->astrologer_id)->increment('order_count');

                $communication = LiveCommunication::where('id', $id)->first();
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
                    'payment_id' => $communication->type . '-NEW' . $randomNumber . '-' . ($wallet->id ?? $user->id),
                    'remark' => $communication->type . ' with ' . $astrologer->name . ' for ' . $communication->duration_time . ' minutes',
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
                    'remark' => $communication->type . ' with ' . $user->name . ' for ' . $communication->duration_time . ' minutes',
                ]);

                return response()->json([
                    'status' => true,
                    'communication' => $communication,
                ]);
            } catch (\Exception $e) {
                // \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getLine()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function acceptByCustomerAstrologerLive(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('communication_id');
                $token = [];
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
                LiveCommunication::where('id', $id)->update([
                    'order_count' => 2,
                    'accept_by_customer' => 1,
                ]);

                $astrologerFCMService = new AstrologerFCMService();
                $astrologerFCMService->sendMessage($messageData);
                return response()->json([
                    'status' => true,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function dismissLive(Request $request)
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
                $communication = LiveCommunication::where('id', $id)->first();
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
                // \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }
    public function callCountLive(Request $request)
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

        $updatedCommunication = LiveCommunication::where('id', $id)->update([
            'accept_by_astrologer' => 0,
        ]);

        $communication2 = LiveCommunication::where('id', $id)
            ->where('call_count', 3)
            ->first();

        if ($communication2) {
            $communicationsWithOrderCountZero = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                ->where('order_count', 0)
                ->get();
            $newWaitTime = '';
            foreach ($communicationsWithOrderCountZero as $key => $comm) {
                $commWallet = Wallet::where('user_id', $comm->user_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();

                $co = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                    ->where('order_count', 1)
                    ->where('id', $comm->id)
                    ->orderBy('id', 'DESC') // ensure it's not the same communication
                    ->first();

                if ($co) {
                    $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => $newWaitTime,
                        ]);
                }
                if ($key == 1) {
                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => 0,
                        ]);
                    $newWaitTime = $comm->id;
                }

                if ($key > 1) {
                    $co1 = LiveCommunication::where('id', $newWaitTime)
                        ->orderBy('id', 'DESC')
                        ->first();
                    if (isset($co1)) {
                        $wait_t = $co1->wait_time + $co1->duration_time;
                    }

                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => $wait_t,
                        ]);

                    $newWaitTime = $comm->id;
                }
            }
        }

        $communication = LiveCommunication::where('id', $id)
            ->where('call_count', 3)
            ->delete();

        DB::table('connect_lists')
            ->where('communication_id', $id)
            ->delete();
        return response()->json(['status' => true]);
    }

    public function rejectCallLive(Request $request)
    {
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

        // Update communication to reject call
        $updatedCommunication = LiveCommunication::where('id', $id)->update([
            'accept_by_astrologer' => 0,
        ]);

        $communication2 = LiveCommunication::where('id', $id)->first();

        if ($communication2) {
            $communicationsWithOrderCountZero = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                ->where('order_count', 0)
                ->get();

            $newWaitTime = '';
            foreach ($communicationsWithOrderCountZero as $key => $comm) {
                $commWallet = Wallet::where('user_id', $comm->user_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();

                $co = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                    ->where('order_count', 1)
                    ->where('id', $comm->id) // ensure it's not the same communication
                    ->orderBy('id', 'DESC')
                    ->first();

                if ($co) {
                    $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => $newWaitTime,
                        ]);
                }

                if ($key == 1) {
                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => 0,
                        ]);
                    $newWaitTime = $comm->id;
                }

                if ($key > 1) {
                    $co1 = LiveCommunication::where('id', $newWaitTime)
                        ->orderBy('id', 'DESC')
                        ->first();

                    if (isset($co1)) {
                        $wait_t = $co1->wait_time + $co1->duration_time;
                    }

                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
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
        $communication = LiveCommunication::where('id', $id)->delete();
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

    public function cancelChatRequestLive(Request $request)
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
        $updatedCommunication = LiveCommunication::where('id', $id)->update([
            'accept_by_astrologer' => 0,
        ]);

        $communication2 = LiveCommunication::where('id', $id)->first();

        if ($communication2) {
            $communicationsWithOrderCountZero = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                ->where('order_count', 0)
                ->get();

            $newWaitTime = '';
            foreach ($communicationsWithOrderCountZero as $key => $comm) {
                $commWallet = Wallet::where('user_id', $comm->user_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();

                $co = LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                    ->where('order_count', 1)
                    ->where('id', $comm->id) // ensure it's not the same communication
                    ->orderBy('id', 'DESC')
                    ->first();

                if ($co) {
                    $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => $newWaitTime,
                        ]);
                }

                if ($key == 1) {
                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
                        ->where('order_count', 0)
                        ->where('id', $comm->id)
                        ->update([
                            'wait_time' => 0,
                        ]);
                    $newWaitTime = $comm->id;
                }

                if ($key > 1) {
                    $co1 = LiveCommunication::where('id', $newWaitTime)
                        ->orderBy('id', 'DESC')
                        ->first();

                    if (isset($co1)) {
                        $wait_t = $co1->wait_time + $co1->duration_time;
                    }

                    LiveCommunication::where('astrologer_id', $communication2->astrologer_id)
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
        $communication = LiveCommunication::where('id', $id)->delete();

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
}
