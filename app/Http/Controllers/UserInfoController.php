<?php

namespace App\Http\Controllers;

use Sentry;
use Sentry\State\Scope;
use Sentry\Breadcrumb;
use Sentry\Tracing\TransactionContext;
use Sentry\Tracing\TraceId;
use NumberFormatter;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\Skill;
use App\Models\State;
use App\Models\City;
use App\Models\Language;
use App\Models\Category;
use App\Models\MissCall;
use App\Models\Follower;
use App\Models\AstrologerChoice;
use App\Models\Income;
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
use App\Models\AsrtologerRemedy;
use Carbon\Carbon;
use App\Models\AstrologerFreeChat;
use App\Models\TrainigCategory;
use App\Models\TrainingReel;
use App\Models\Communication;
use App\Models\AstroProduct;
use App\Models\AstrologerBlock;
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
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Dompdf;

class UserInfoController extends Controller
{
    public function userListInfo(Request $request)
    {
        $userListInfo = UserInfo::where('user_id', $request->user_id)
            ->orderBy('id', 'DESC')
            ->get();
        return response()->json(['status' => true, 'userListInfo' => $userListInfo]);
    }

    public function cancelChatRequest(Request $request)
    {
        $id = $request->id;
        $leaveChatRequest = Communication::where('id', $id)
            ->where('accept_by_customer', '!=', 1)
            ->delete();
        if ($leaveChatRequest) {
            return response()->json([
                'status' => true,
                // 'chatCancel' => $leaveChatRequest,
            ]);
        } else {
            return response()->json(['status' => false]);
        }
    }

    public function invoice(Request $request)
    {
        // Fetch payment details
        $order_id = $request->input('order_id');
        $PaymentSuccess = PaymentSuccess::where('order_id', $order_id)
            ->join('users', 'users.id', '=', 'payment_successes.user_id')
            ->join('customers', 'customers.user_id', '=', 'users.id')
            ->select('payment_successes.*', 'users.*', 'customers.*')
            ->first();

        if ($PaymentSuccess) {
            // Convert total_amount to words
            $totalAmountWords = $this->convertNumberToWords($PaymentSuccess->total_amount);

            // GST calculation
            $gst = $PaymentSuccess->gst_amount / 2;

            // Determine padding length based on the ID value
            $paddingLength = $PaymentSuccess->id < 10 ? 11 : 10;

            // Add leading zeros to the ID
            $idWithLeadingZeros = str_pad($PaymentSuccess->id, 1 + $paddingLength, '0', STR_PAD_LEFT);

            // Generate HTML for the invoice using Blade template
            $html = PDF::loadView('admin.invoice', compact('PaymentSuccess', 'gst', 'totalAmountWords', 'idWithLeadingZeros'));
            $html->setPaper('letter', 'landscape');
            return $html->download('invoice.pdf');
        }
    }

    private function convertNumberToWords($total_amount)
    {
        $formatter = new NumberFormatter("en", NumberFormatter::SPELLOUT);
        return $formatter->format($total_amount);
    }

    public function AstrologerBlock(Request $request)
    {
        try {
            $rules = [
                'user_id' => 'required',
                'astrologer_id' => 'required',
                'status' => 'required',
                // 'report' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            $astrologerBlock = [
                'user_id' => $request->user_id,
                'astrologer_id' => $request->astrologer_id,
                'status_block' => 1,
                'report' => $request->report,
            ];

            $astrologerBlock = AstrologerBlock::create($astrologerBlock);
            $message = 'Astrologer Block successfully!';

            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => $astrologerBlock,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Operation failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function UnblockAstrologer(Request $request)
    {
        $id = $request->input('id');

        // Check if the astrologer block entry exists
        $user = AstrologerBlock::find($id);

        if ($user) {
            // If found, delete the entry
            $user->delete();
            return response()->json([
                'status' => true,
                'message' => 'Unblock Successfuly',
            ]);
        } else {
            // If not found, return status false
            return response()->json([
                'status' => false,
                'message' => 'Id is not exits',
            ]);
        }
    }

    // public function UnblockAstrologer(Request $request)
    // {
    //     $id = $request->input('id');
    //     $user = AstrologerBlock::find($id)->delete();
    //     if($user){
    //         return response()->json(['status' => true]);
    //     }  else{
    //         return response()->json(['status' => false]);
    //     }
    // }
    public function FollowerBlockAstrologer(Request $request)
    {
        $user_id = $request->input('user_id');
        $astrologer_id = $request->input('astrologer_id');

        // Check if the user has blocked the astrologer
        $blocked_user = AstrologerBlock::where('astrologer_id', $astrologer_id)
            ->where('user_id', $user_id)
            ->exists();

        // Check if the user is following the astrologer
        $following_user = Follower::where('astrologer_id', $astrologer_id)
            ->where('customer_id', $user_id)
            ->exists();

        // Determine the final status
        $status = $blocked_user || $following_user;

        return response()->json([
            'status' => $status,
            'blocked_user' => $blocked_user,
            'following_user' => $following_user,
        ]);
    }

    public function AstrologerDetailsNew(Request $request)
    {
        $type = $request->input('type');
        $user_id = $request->input('user_id');
        $astrologer_id = $request->input('astrologer_id');

        // Load static maps
        $skillMap = Skill::pluck('skill', 'id');
        $languageMap = Language::pluck('language', 'id');
        $labelMap = AstrologerChoice::pluck('name', 'value');

        $query = User::where('users.status', 1)
            ->where('users.user_type', 1)
            ->where('users.id', $astrologer_id)
            ->where('users.interview_status', 4)
            ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
            ->whereNotNull('astrologers.status_call')
            ->whereNotNull('astrologers.status_chat')
            ->whereNotNull('astrologers.status_video')
            ->select(
                'users.id',
                'users.name',
                'users.label',
                'users.avatar',
                'users.is_online as is_online_astrologer',
                DB::raw('COALESCE(MAX(CAST(astrologers.order_count AS UNSIGNED)), 0) as total_order_count'),
                DB::raw('COALESCE(MAX(CAST(astrologers.experience_year AS UNSIGNED)), 0) as total_experience_year'),
                DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END) as max_chat_price'),
                DB::raw('MAX(CASE WHEN astrologers.call_discount_price != 0 THEN astrologers.call_discount_price ELSE astrologers.call_price END) as max_call_price'),
                DB::raw('MAX(CASE WHEN astrologers.video_discount_price != 0 THEN astrologers.video_discount_price ELSE astrologers.video_price END) as max_video_price'),
                DB::raw('ROUND(AVG(reviews.rate), 2) as rating')
            )
            ->groupBy('users.id')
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
                'astrologer.gallery' => fn($q) => $q->select('astrologer_id', 'image')->where('status', 1)
            ]);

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
            }
        }

        $users = $query->get();
        $userIds = $users->pluck('id');

        $communications = Communication::whereIn('astrologer_id', $userIds)
            ->select('astrologer_id', 'type', DB::raw('SUM(duration_time) as total_duration'))
            ->groupBy('astrologer_id', 'type')
            ->get();

        $reviews = Review::whereIn('astrologer_id', $userIds)
            ->select('astrologer_id', DB::raw('AVG(rate) as rating'))
            ->groupBy('astrologer_id')
            ->get();

        $communicationIds = Communication::where('user_id', $user_id)
            ->where('type', 'chat')
            ->where('is_freechat', 1)
            ->pluck('user_id')
            ->toArray();

        $customer = User::find($user_id);
        $exists = 1;
        if ($customer && $customer->mobile) {
            $exists = User::withTrashed()
                ->where('mobile', $customer->mobile)
                ->where('is_flag_free', 1)
                ->exists();
        }

        $nextonlines = AstrologerNextOnlineTime::whereIn('astrologer_id', $userIds)->get()->groupBy('astrologer_id');

        $users->transform(function ($user) use ($type, $exists, $communications, $reviews, $user_id, $skillMap, $languageMap, $labelMap, $nextonlines) {
            $astrologer = $user->astrologer ?? (object) [];

            if ($type === 'chat') {
                $user->is_free_enable = (int) $exists;
            } elseif (in_array($type, ['call', 'video'])) {
                $astrologer->free_chat = 0;
            }

            $user->rating = $user->rating ?? 0;
            $astrologer->rating = $user->rating ?? 0;
            $userComm = $communications->where('astrologer_id', $user->id);
            $astrologer->wait_time = Communication::where('astrologer_id', $user->id)
                ->where('order_count', '!=', 1)
                ->sum('duration_time') ?? 0;

            $astrologer->total_duration_chat = $this->formatDuration($userComm->where('type', 'chat')->sum('total_duration'));
            $astrologer->total_duration_call = $this->formatDuration($userComm->where('type', 'call')->sum('total_duration'));

            $astrologer->blocked_user = AstrologerBlock::where('astrologer_id', $user->id)
                ->where('user_id', $user_id)
                ->where('status_block', 1)
                ->exists();

            $astrologer->following_user = Follower::where('astrologer_id', $user->id)
                ->where('customer_id', $user_id)
                ->where('status', 1)
                ->exists();

            $astrologer->go_live = DB::table('astrologer_lives')->where('astrologer_id', $user->id)->exists() ? 1 : 0;

            $user->name = $astrologer->display_name ?? $user->name;
            $astrologer->display_name = $astrologer->display_name ?? '';
            $astrologer->label_text = $labelMap[$user->label] ?? '';

            $astrologer->primary_skill_name = collect(explode(',', $astrologer->primary_skill_id))->map(fn($id) => $skillMap[$id] ?? '')->implode(',');
            $astrologer->all_skill_name = collect(explode(',', $astrologer->all_skill_id))->map(fn($id) => $skillMap[$id] ?? '')->implode(',');
            $astrologer->language_name = collect(explode(',', $astrologer->language_id))->map(fn($id) => $languageMap[$id] ?? '')->implode(',');

            $astrologer->primary_skill_name_new = collect(explode(',', $astrologer->primary_skill_id))->map(fn($id) => $skillMap[$id] ?? '')->toArray();
            $astrologer->all_skill_name_new = collect(explode(',', $astrologer->all_skill_id))->map(fn($id) => $skillMap[$id] ?? '')->toArray();
            $astrologer->language_name_new = collect(explode(',', $astrologer->language_id))->map(fn($id) => $languageMap[$id] ?? '')->toArray();

            // DO NOT set: $astrologer->astrologer = $astrologer;  ❌ removed to prevent recursion

            // Add next online info
            $userNextonlines = [
                'chat_n_o_date' => '',
                'chat_n_o_time' => '',
                'call_n_o_date' => '',
                'call_n_o_time' => '',
                'video_n_o_date' => '',
                'video_n_o_time' => ''
            ];

            collect($nextonlines[$user->id] ?? [])->each(function ($nextonline) use (&$userNextonlines) {
                $type = $nextonline->type;
                $userNextonlines[$type . '_n_o_date'] = $nextonline->{$type . '_n_o_date'} ?? '';
                $userNextonlines[$type . '_n_o_time'] = $nextonline->{$type . '_n_o_time'} ?? '';
            });

            $astrologer->nextonlines = $userNextonlines;
            $user->astrologer = $astrologer;

            return $user;
        });

        $pinnedReviews = DB::table('reviews')
            ->join('users', 'reviews.customer_id', '=', 'users.id')
            ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
            ->whereIn('astrologer_id', $userIds)
            ->where('reviews.status', 1)
            ->where('reviews.is_pin', 1)
            ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
            ->get();

        $users->transform(function ($user) use ($pinnedReviews) {
            $user->astrologer->reviews = $pinnedReviews
                ->where('astrologer_id', $user->id)
                ->values()
                ->map(function ($review) {
                    $review->customer_image = url('/uploads/customer/' . $review->customer_image);
                    $review->reply = $review->reply ?? '';
                    $review->is_like = $review->is_like ?? '';
                    $review->comment_r_delete = $review->comment_r_delete ?? '';
                    return $review;
                })
                ->toArray();

            return $user;
        });

        return response()->json([
            'status' => true,
            'astrologers' => $users,
        ]);
    }


    // public function AstrologerDetailsNew(Request $request)
    // {
    //     // Retrieve inputs from the request
    //     $type = $request->input('type');
    //     $user_id = $request->input('user_id');
    //     $astrologer_id = $request->input('astrologer_id');
    //     // Initialize the base query
    //     $query = User::where('users.status', 1)
    //         ->where('users.user_type', 1)
    //         ->where('users.id', $astrologer_id)
    //         ->where('users.interview_status', 4)
    //         ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
    //         ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
    //         ->whereNotNull('astrologers.status_call')
    //         ->whereNotNull('astrologers.status_chat')
    //         ->whereNotNull('astrologers.status_video')
    //         // if ($type == 'chat') {
    //         //     $query=  $query->Where('astrologers.status_chat',1);
    //         // } else if($type == 'call') {
    //         //     $query=  $query->Where('astrologers.status_call',1);
    //         // }else if($type == 'video') {
    //         //     $query=  $query->Where('astrologers.status_video',1);
    //         // }
    //         // $query=  $query
    //         ->select(
    //             'users.id',
    //             'users.name',
    //             'users.label',
    //             'users.avatar',
    //             'users.is_online as is_online_astrologer',
    //             DB::raw('COALESCE(MAX(CAST(astrologers.order_count AS UNSIGNED)), 0) as total_order_count'),
    //             DB::raw('COALESCE(MAX(CAST(astrologers.experience_year AS UNSIGNED)), 0) as total_experience_year'),
    //             DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END) as max_chat_price'),
    //             DB::raw('MAX(CASE WHEN astrologers.call_discount_price != 0 THEN astrologers.call_discount_price ELSE astrologers.call_price END) as max_call_price'),
    //             DB::raw('MAX(CASE WHEN astrologers.video_discount_price != 0 THEN astrologers.video_discount_price ELSE astrologers.video_price END) as max_video_price'),
    //             DB::raw('ROUND(AVG(reviews.rate), 2) as rating') // Assuming rate is a column in reviews table
    //             // DB::raw('ROUND(AVG(CASE WHEN is_pin = 1 THEN reviews.rate END), 2) as rating')
    //         )
    //         ->groupBy('users.id')
    //         ->with([
    //             'astrologer' => function ($query) {
    //                 $query->select(
    //                     'id',
    //                     'user_id',
    //                     'gender',
    //                     'primary_skill_id',
    //                     'all_skill_id',
    //                     'language_id',
    //                     'experience_year',
    //                     'bio',
    //                     'free_chat',
    //                     'order_count',
    //                     'is_online',
    //                     'chat_price',
    //                     'chat_discount_price',
    //                     'call_price',
    //                     'call_discount_price',
    //                     'video_price',
    //                     'video_discount_price',
    //                     'display_name',
    //                     'status_call',
    //                     'status_chat',
    //                     'status_video'
    //                 );
    //             },
    //             'astrologer.gallery' => function ($query) {
    //                 $query->select('astrologer_id', 'image')->where('status', 1);
    //             },
    //         ]);

    //     // Conditionally order by price based on type
    //     if ($request->has('price')) {
    //         switch ($type) {
    //             case 'chat':
    //                 $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //             case 'call':
    //                 $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.call_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.call_discount_price AS UNSIGNED) ELSE CAST(astrologers.call_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //             case 'video':
    //                 $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.video_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.video_discount_price AS UNSIGNED) ELSE CAST(astrologers.video_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //             default:
    //             // // Default to ordering by max_chat_price if no specific type is provided
    //             // $query->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END)'), 'DESC');
    //         }
    //     }

    //     // Paginate the results
    //     $users = $query->get();

    //     $userIds = $users->pluck('id');

    //     // Fetch all necessary data in a single query
    //     $communications = Communication::whereIn('astrologer_id', $userIds)
    //         ->select('astrologer_id', 'type', DB::raw('SUM(duration_time) as total_duration'))
    //         ->groupBy('astrologer_id', 'type')
    //         ->get();
    //     $reviews = Review::whereIn('astrologer_id', $userIds)
    //         ->select('astrologer_id', DB::raw('AVG(rate) as rating'))
    //         ->groupBy('astrologer_id')
    //         ->get();
    //     // $reviews = Review::whereIn('astrologer_id', $userIds)->where('is_pin',1)
    //     //     ->select('astrologer_id', DB::raw('AVG(rate) as rating'))
    //     //     ->groupBy('astrologer_id')
    //     //     ->get();
    //     $communicationIds = Communication::where('user_id', $user_id)
    //         ->where('type', 'chat')
    //         ->where('is_freechat', 1)
    //         ->pluck('user_id')
    //         ->toArray();
    //     $customer = User::where('id', $user_id)
    //         ->orderBy('id', 'desc')
    //         ->first();
    //     $exists = 1;
    //     if ($customer) {
    //         $mobile = $customer->mobile;

    //         if ($mobile) {
    //             $exists = User::where('mobile', $mobile)
    //                 ->withTrashed()
    //                 ->where('is_flag_free', 1)
    //                 ->exists();
    //             // $exists
    //             // $exists = ($exists==true)?0:1;
    //         }
    //     }

    //     $users->each(function ($user) use ($communications, $reviews, $communicationIds, $user_id, $type, $exists) {
    //         if ($type == 'chat') {
    //             $user->is_free_enable = (int) $exists;
    //             $user->astrologer->free_chat = $user->astrologer->free_chat;

    //             // $user->free_chat3 =  ($user->astrologer->free_chat==1 && (int)$exists == 0)? 0 : 1;
    //         } elseif (in_array($type, ['call', 'video'])) {
    //             $user->astrologer->free_chat = 0;
    //         }
    //         // if ($type == 'chat') {
    //         //     $user->is_online_astrologer = $user->astrologer->status_chat;
    //         // } else if($type == 'call') {
    //         //     $user->is_online_astrologer =  $user->astrologer->status_call;
    //         // }else if($type == 'video') {
    //         //     $user->is_online_astrologer = $user->astrologer->status_video;
    //         // }
    //         // else{
    //         //     $user->is_online_astrologer ="";
    //         // }
    //         $user->rating = $user->rating ?? 0;
    //         $userCommunication = $communications->where('astrologer_id', $user->id);
    //         $wait_time = Communication::where('astrologer_id', $user->id)
    //             ->where('order_count','!=',1)
    //             ->sum('duration_time');

    //         $user->astrologer->wait_time = $wait_time ?? 0;
    //         $total_duration_chat = $userCommunication->where('type', 'chat')->sum('total_duration');
    //         $total_duration_call = $userCommunication->where('type', 'call')->sum('total_duration');
    //         $blocked_user = AstrologerBlock::where('astrologer_id', $user->id)
    //             ->where('user_id', $user_id)
    //             ->where('status_block', 1)
    //             ->exists();

    //         $following_user = Follower::where('astrologer_id', $user->id)
    //             ->where('customer_id', $user_id)
    //             ->where('status', 1)
    //             ->exists();


    //         $go_live = DB::table('astrologer_lives')->where('astrologer_id', $user->id)
    //            ->exists();
    //         $user->astrologer->go_live = $go_live ? 1 : 0;
    //         $user->astrologer->following_user = $following_user;
    //         $user->astrologer->blocked_user = $blocked_user;
    //         $user->astrologer->total_duration_chat = $this->formatDuration($total_duration_chat);
    //         $user->astrologer->total_duration_call = $this->formatDuration($total_duration_call);
    //         $user->astrologer->rating = $reviews->where('astrologer_id', $user->id)->avg('rating') ?? 0;
    //         $user->name = $user->astrologer->display_name ?? $user->name;
    //         $user->astrologer->display_name = $user->astrologer->display_name ?? "";
    //         // Set skill and language names
    //         $user->astrologer->label_text = AstrologerChoice::where('value', $user->label)
    //             ->pluck('name')
    //             ->first();
    //         $user->astrologer->primary_skill_name = Skill::whereIn('id', explode(',', $user->astrologer->primary_skill_id))
    //             ->pluck('skill')
    //             ->implode(',');
    //         $user->astrologer->all_skill_name = Skill::whereIn('id', explode(',', $user->astrologer->all_skill_id))
    //             ->pluck('skill')
    //             ->implode(',');
    //         $user->astrologer->language_name = Language::whereIn('id', explode(',', $user->astrologer->language_id))
    //             ->pluck('language')
    //             ->implode(',');
    //         $user->astrologer->primary_skill_name_new = Skill::whereIn('id', explode(',', $user->astrologer->primary_skill_id))
    //             ->pluck('skill')
    //             ->toArray();
    //         $user->astrologer->all_skill_name_new = Skill::whereIn('id', explode(',', $user->astrologer->all_skill_id))
    //             ->pluck('skill')
    //             ->toArray();
    //         $user->astrologer->language_name_new = Language::whereIn('id', explode(',', $user->astrologer->language_id))
    //             ->pluck('language')
    //             ->toArray();
    //     });

    //     $reviews = DB::table('reviews')
    //         ->join('users', 'reviews.customer_id', '=', 'users.id')
    //         ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
    //         ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
    //         ->whereIn('astrologer_id', $users->pluck('id'))
    //         ->where('reviews.status', 1)
    //         ->where('reviews.is_pin', 1)
    //         ->get();

    //     // Assign reviews to each user
    //     foreach ($users as $user) {
    //         $user->astrologer->reviews = $reviews
    //             ->where('astrologer_id', $user->id)
    //             ->values()
    //             ->map(function ($review) {
    //                 $review->customer_image = url('/uploads/customer/' . $review->customer_image);
    //                 $review->reply = $review->reply ?? "";
    //                 $review->is_like = $review->is_like ?? "";
    //                 $review->comment_r_delete = $review->comment_r_delete ?? "";
    //                 return $review;
    //             })
    //             ->toArray();
    //     }
    //     $nextonlines = AstrologerNextOnlineTime::whereIn('astrologer_id', $users->pluck('id'))->get();

    //     // Loop through users and map next online times to each user
    //     foreach ($users as $user) {
    //         // Initialize default structure for 'nextonlines'
    //         $defaultNextOnline = [
    //             'chat_n_o_date' => '',
    //             'chat_n_o_time' => '',
    //             'call_n_o_date' => '',
    //             'call_n_o_time' => '',
    //             'video_n_o_date' => '',
    //             'video_n_o_time' => '',
    //         ];

    //         // Filter and merge next online times for the user
    //         $userNextonlines =
    //             $nextonlines
    //                 ->where('astrologer_id', $user->id)
    //                 ->groupBy('astrologer_id')
    //                 ->map(function ($nextonlineGroup) use ($defaultNextOnline) {
    //                     $mergedData = $defaultNextOnline;

    //                     foreach ($nextonlineGroup as $nextonline) {
    //                         switch ($nextonline->type) {
    //                             case 'chat':
    //                                 $mergedData['chat_n_o_date'] = $nextonline->chat_n_o_date ?? '';
    //                                 $mergedData['chat_n_o_time'] = $nextonline->chat_n_o_time ?? '';
    //                                 break;
    //                             case 'call':
    //                                 $mergedData['call_n_o_date'] = $nextonline->call_n_o_date ?? '';
    //                                 $mergedData['call_n_o_time'] = $nextonline->call_n_o_time ?? '';
    //                                 break;
    //                             case 'video':
    //                                 $mergedData['video_n_o_date'] = $nextonline->video_n_o_date ?? '';
    //                                 $mergedData['video_n_o_time'] = $nextonline->video_n_o_time ?? '';
    //                                 break;
    //                         }
    //                     }

    //                     return $mergedData;
    //                 })
    //                 ->first() ?? $defaultNextOnline; // Return default structure if no data exists

    //         // Assign the result to the user object
    //         $user->astrologer->nextonlines = $userNextonlines;
    //     }

    //     // $nextonlines = AstrologerNextOnlineTime::whereIn('astrologer_id', $users->pluck('id'))->get();

    //     // // Loop through users and map next online times to each user
    //     // foreach ($users as $user) {
    //     //     $user->astrologer->nextonlines = $nextonlines->where('astrologer_id', $user->id)
    //     //         ->groupBy('astrologer_id')
    //     //         ->map(function ($nextonlineGroup) {
    //     //             $mergedData = [
    //     //                 'chat_n_o_date' => '',
    //     //                 'chat_n_o_time' => '',
    //     //                 'call_n_o_date' => '',
    //     //                 'call_n_o_time' => '',
    //     //                 'video_n_o_date' => '',
    //     //                 'video_n_o_time' => ''
    //     //             ];

    //     //             foreach ($nextonlineGroup as $nextonline) {
    //     //                 switch ($nextonline->type) {
    //     //                     case 'chat':
    //     //                         $mergedData['chat_n_o_date'] = $nextonline->chat_n_o_date ?? '';
    //     //                         $mergedData['chat_n_o_time'] = $nextonline->chat_n_o_time ?? '';
    //     //                         break;
    //     //                     case 'call':
    //     //                         $mergedData['call_n_o_date'] = $nextonline->call_n_o_date ?? '';
    //     //                         $mergedData['call_n_o_time'] = $nextonline->call_n_o_time ?? '';
    //     //                         break;
    //     //                     case 'video':
    //     //                         $mergedData['video_n_o_date'] = $nextonline->video_n_o_date ?? '';
    //     //                         $mergedData['video_n_o_time'] = $nextonline->video_n_o_time ?? '';
    //     //                         break;
    //     //                 }
    //     //             }

    //     //             return $mergedData;
    //     //         })->first(); // This will ensure you return a single merged object for each user.
    //     // }

    //     return response()->json([
    //         'status' => true,
    //         // 'fetched_ids' => $newFetchedIds,
    //         'astrologers' => $users,
    //     ]);
    // }
    private function formatDuration($total_duration)
    {
        $number_of_digits = Helper::count_digit($total_duration);
        $divider = $number_of_digits > 3 ? ($number_of_digits % 2 != 0 ? Helper::divider($number_of_digits - 1) : Helper::divider($number_of_digits)) : 1;
        $fraction = $total_duration / $divider;
        $fraction = number_format($fraction, 1);
        $ext = "";

        if ($number_of_digits == 4 || $number_of_digits == 5) {
            $ext = "k ";
        } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
            $ext = "L ";
        } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
            $ext = "Cr ";
        }

        return $fraction . " " . $ext . 'mins';
    }

    public function allProduct(Request $request)
    {
        $products = Product::where('status', 1)
            // ->where('product_label',1)
            ->get();

        foreach ($products as $product) {
            $product->activity = "Product";
            $product->heading = json_decode($product->heading, true);
            if ($product->image != null && file_exists(public_path() . '/uploads/product/' . $product->image)) {
                $product->image = url('uploads/product/' . $product->image);
            }
            // array_push($filteredPoojas, $product); // Append each product directly to $filteredPoojas
        }

        if (!empty($products)) {
            return response()->json(['status' => true, 'data' => $products]);
        } else {
            return response()->json(['status' => false, 'data' => $products, 'message' => 'No data found']);
        }
    }

    public function misscalldelete(Request $request)
    {
        $rules = [
            'communication_id' => 'required',
            'user_id' => 'required|exists:users,id', // Assuming user_id is passed in the request
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $id = $request->input('communication_id');
        $user_id = $request->input('user_id'); // Get user_id from request

        // Retrieve communication for deletion
        $communication2 = Communication::where('id', $id)
            ->where('accept_by_astrologer', 0)
            ->first();

        if ($communication2) {
            MissCall::create([
                'info_id' => $communication2->info_id,
                'astrologer_id' => $communication2->astrologer_id,
                'user_id' => $communication2->user_id,
                'type' => $communication2->type,
                'created_at' => now(),
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Communication not found or already deleted',
            ]);
        }
        // DD($DATA);
        if ($communication2) {
            $communicationsWithOrderCountZero = Communication::where('astrologer_id', $communication2->astrologer_id)
                ->where('order_count', 0)
                ->get();

            $newWaitTime = null;
            foreach ($communicationsWithOrderCountZero as $key => $comm) {
                // Fetch wallet data for the user
                $commWallet = Wallet::where('user_id', $comm->user_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();

                // Find previous order count 1 communication
                $co = Communication::where('astrologer_id', $communication2->astrologer_id)
                    ->where('order_count', 1)
                    ->where('id', $comm->id)
                    ->orderBy('id', 'DESC')
                    ->first();

                if ($co) {
                    $newWaitTime = max(0, $comm->wait_time - $co->duration_time);
                    $comm->update(['wait_time' => $newWaitTime]);
                }

                if ($key == 0) {
                    // First communication
                    $comm->update(['wait_time' => 0]);
                    $newWaitTime = $comm->id;
                } elseif ($key > 0) {
                    // For remaining communications
                    $co1 = Communication::find($newWaitTime);
                    if ($co1) {
                        $wait_t = $co1->wait_time + $co1->duration_time;
                        $comm->update(['wait_time' => $wait_t]);
                        $newWaitTime = $comm->id;
                    }
                }
            }

            // Deleting the communication and associated data
            Communication::where('id', $id)
                ->where('accept_by_astrologer', 0)
                ->delete();
            DB::table('connect_lists')
                ->where('communication_id', $id)
                ->delete();

            $communicationWait = Communication::where('astrologer_id', $user_id)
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

                    $customerFCMService2 = new CustomerFCMService();
                    $customerFCMService2->sendMessage($messageData);
                }
            }

            $currentMonth = Carbon::now()->month;
            $currentYear = Carbon::now()->year;
            // dd( $request->user_id);
            $astrologer = DB::table('miss_calls')
                ->where('astrologer_id', $request->user_id)
                ->whereMonth('created_at', $currentMonth)
                ->whereYear('created_at', $currentYear)
                ->select(
                    DB::raw('COUNT(*) as total_entries'), // Count all entries for the astrologer in the month/year
                    DB::raw('COUNT(CASE WHEN type = "call" THEN 1 END) as call_count'), // Count 'call' entries
                    DB::raw('COUNT(CASE WHEN type = "chat" THEN 1 END) as chat_count'), // Count 'chat' entries
                    DB::raw('COUNT(CASE WHEN type = "flag" THEN 1 END) as flag_count') // Count 'call' entries
                )
                ->first();

            if (!$astrologer) {
                return response()->json(['status' => false, 'message' => 'User not found']);
            }
            $callCount = $astrologer->call_count ?? 0;
            $chatCount = $astrologer->chat_count ?? 0;
            $flagCount = $astrologer->flag_count ?? 0;
            $total = $chatCount + $callCount + $flagCount;
            if ($total >= 60) {
                $randomNumber = Str::random(10);

                $walletgit = Wallet::where('astrologer_id', $request->user_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();
                if (isset($walletgit)) {
                    $remainingBalance2 = $walletgit->total_value - 1;
                } else {
                    $remainingBalance2 = 1;
                }

                Wallet::create([
                    'customer_d_id' => 1,
                    'astrologer_id' => $request->user_id,
                    'payment_type' => 'debit',
                    'value' => 1,
                    'total_value' => $remainingBalance2,
                    'payment_id' => 'Not Attended -' . $randomNumber,
                    'remark' => 'Not Attended Call/Chat/Video',
                    'is_success' => 1,
                    'is_miss_call' => 1,
                ]);
                return response()->json([
                    'status' => true,
                    'message' => 'Maximum missed calls limit reached (60). Rs 1 deducted, and communication deleted successfully.',
                ]);
            }

            return response()->json([
                'status' => true,
                'message' => 'Missed call recorded and communication deleted successfully',
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'Communication not found or already attended',
        ]);
    }

    public function UserInfo(Request $request)
    {
        // ✅ Start or continue Sentry transaction
        $transactionContext = new TransactionContext();
        $transactionContext->setName('UserInfo');
        $transactionContext->setOp('user-info');
        $transactionContext->setDescription('UserInfo process started');

        // ✅ Wrap trace_id properly if provided\
        if ($request->filled('trace_id')) {
            try {
                  $traceId = new \Sentry\Tracing\TraceId($request->trace_id);
                $transactionContext->setTraceId($traceId);
            } catch (\Throwable $e) {
                dd($e);
                // Agar invalid trace_id aaya toh ignore kar do, new create nahi karenge
                Sentry\captureMessage("Invalid trace_id provided: " . $request->trace_id);
            }
        }

        $transaction = Sentry\startTransaction($transactionContext);
        Sentry\SentrySdk::getCurrentHub()->setSpan($transaction);

        // ✅ Add breadcrumbs
        Sentry\configureScope(function (Sentry\State\Scope $scope) use ($request) {
            $scope->addBreadcrumb(new Sentry\Breadcrumb(
                Sentry\Breadcrumb::LEVEL_INFO,
                Sentry\Breadcrumb::TYPE_DEFAULT,
                'user-info',
                'UserInfo process started',
                [
                    'data'          => $request->all(),
                    'user_id'       => $request->user_id,
                    'astrologer_id' => $request->astrologer_id,
                ]
            ));
        });

        try {
            DB::beginTransaction(); // ✅ Start DB transaction

            $direct = Communication::where('astrologer_id', $request->astrologer_id)
                ->where(function ($query) {
                    $query->where('accept_by_astrologer', 0)
                        ->orWhere('accept_by_astrologer', 1);
                })
                ->whereNull('end_time')
                ->first();

            // ✅ Calculate balance
            $credits = Wallet::where('user_id', $request->user_id)
                ->where('payment_type', 'credit')
                ->where('is_success', 1)
                ->sum('value');

            $debits = Wallet::where('user_id', $request->user_id)
                ->where('payment_type', 'debit')
                ->where('is_success', 1)
                ->sum(DB::raw('wallet_deducted'));

            $checkAmount = $credits - $debits;
            if ($checkAmount < 0) {
                $checkAmount = 0;
            }

            // ✅ Balance check
            if ($request->free_chat != 1 && $checkAmount <= 0) {
                DB::rollBack();
                $transaction->finish();
                return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
            }

            // ✅ Count pending communications
            $count = Communication::where('astrologer_id', $request->astrologer_id)
                ->where('order_count', 0)
                ->orderBy('id', 'DESC')
                ->count();

            if ($direct === null) {
                if ($count <= 2) {
                    DB::commit();
                    $transaction->finish();
                    return $this->handleCommunication1($request);
                } else {
                    DB::rollBack();
                    $transaction->finish();
                    return response()->json([
                        'status'  => false,
                        'message' => 'Waitlist Full.',
                    ]);
                }
            } else {
                if ($count <= 2) {
                    DB::commit();
                    $transaction->finish();
                    return $this->handleCommunication($request);
                } else {
                    DB::rollBack();
                    $transaction->finish();
                    return response()->json([
                        'status'  => false,
                        'message' => 'Waitlist Full.',
                    ]);
                }
            }
        } catch (\Exception $e) {
            DB::rollBack(); // ✅ Rollback on exception
            Sentry\captureException($e);
            $transaction->finish();
            return response()->json([
                'status'  => false,
                'message' => 'Operation failed. Please try again later.',
                'cause'   => $e->getMessage(),
            ]);
        }
    }



    // public function UserInfo(Request $request)
    // {
    //     try {
    //         $direct = Communication::where('astrologer_id', $request->astrologer_id)
    //             ->where(function ($query) {
    //                 $query->where('accept_by_astrologer', 0)->orWhere('accept_by_astrologer', 1);
    //             })
    //             ->whereNull('end_time')
    //             ->first();
    //         if ($direct == null) {
    //             $credits = Wallet::where('user_id', $request->user_id)
    //                 ->where('payment_type', 'credit')
    //                 ->where('is_success', 1)
    //                 ->sum('value');
    //             $debits = Wallet::where('user_id', $request->user_id)
    //                 ->where('payment_type', 'debit')
    //                 ->where('is_success', 1)
    //                 ->sum(DB::raw('wallet_deducted'));

    //             $checkAmount = $credits - $debits;
    //             if ($checkAmount < 0) {
    //                 $checkAmount = 0;
    //             }
    //             if (isset($checkAmount) && $request->free_chat != 1 && $checkAmount <= 0) {
    //                 return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
    //             }

    //             $count = Communication::where('astrologer_id', $request->astrologer_id)
    //                 ->where('order_count', 0)
    //                 ->orderBy('id', 'DESC')
    //                 ->count();
    //             //    dd($count );
    //             if ($count <= 2) {
    //                 return $this->handleCommunication1($request);
    //             } else {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'Waitlist Full.',
    //                 ]);
    //             }
    //         } else {
    //             $credits = Wallet::where('user_id', $request->user_id)
    //                 ->where('payment_type', 'credit')
    //                 ->where('is_success', 1)
    //                 ->sum('value');
    //             $debits = Wallet::where('user_id', $request->user_id)
    //                 ->where('payment_type', 'debit')
    //                 ->where('is_success', 1)
    //                 ->sum(DB::raw('wallet_deducted'));

    //             $checkAmount = $credits - $debits;
    //             if ($checkAmount < 0) {
    //                 $checkAmount = 0;
    //             }
    //             if (isset($checkAmount) && $request->free_chat != 1 && $checkAmount <= 0) {
    //                 return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
    //             }
    //             $count = Communication::where('astrologer_id', $request->astrologer_id)
    //                 ->where('order_count', 0)
    //                 ->orderBy('id', 'DESC')
    //                 ->count();
    //             if ($count <= 2) {
    //                 return $this->handleCommunication($request);
    //             } else {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'Waitlist Full.',
    //                 ]);
    //             }
    //         }
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Operation failed. Please try again later.',
    //             'cause' => $e->getMessage(),
    //         ]);
    //     }
    // }

    private function handleCommunication1($request)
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
                'lon' => $request->lon,
                'lat' => $request->lat,
                'dob' => date('Y-m-d', strtotime($request->dob)),
                'not_exact_dob_time' => $not_exact_dob_time,
                'dob_time' => strtolower($dob_time),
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

            $existingCommunication3 = Communication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
            if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
                return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
            }

            $astrologer = Astrologer::where('user_id', $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == 'chat') {
                $price = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'call') {
                $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'video') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            }
            $currentTime = now();
            $existingCommunication = Communication::where('user_id', $user_id)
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
                $credits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');
                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));

                $commUserBalance = $credits - $debits;
                if ($commUserBalance < 0) {
                    $commUserBalance = 0;
                }
                // $wallet = Wallet::where('user_id', $user_id)->where('is_success', 1)->orderBy('id', 'DESC')->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        // dd('FIRST',$type);

                        if ($type == 'chat') {
                            $callduration = $astrologer->chat_discount_price != 0 ? $commUserBalance / $astrologer->chat_discount_price : $commUserBalance / $astrologer->chat_price;
                            // dd('CHAT',$callduration);
                            // dd($astrologer->chat_discount_price,$commUserBalance,$astrologer->chat_discount_price,$astrologer->chat_price );
                        } elseif ($type == 'call') {
                            $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == 'video') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        }
                        $callduration = intval($callduration / 5) * 5;
                        // dd($callduration );
                    }
                    // dd('NOT',$callduration);
                }

                if ($commUserBalance < $price) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where('astrologer_id', $astrologer_id)
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn('order_count', [0, 2]);
                        });
                })
                ->orderBy('start_time', 'DESC')
                ->get();

            // $waitingTime3 = 0;

            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if ($communication->order_count == 0 || $communication->order_count == 2) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes($communication->end_time);
                }
            }
            // Insert user info and get the ID

            if ($request->has('id')) {
                $id = $request->id;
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
            $checkfree = Communication::where('user_id', $user_id)
                // ->where('total_price', 0)
                ->where('is_freechat', 1)
                ->orderBy('id', 'DESC')
                ->first();
            // dd($callduration);
            // Determine if the communication is chat, call, or video
            $isChat = $type == 'chat';
            $isCallOrVideo = $type == 'call' || $type == 'video';
            if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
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
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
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
            } else {
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    'duration_time' => 3, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'is_freechat' => $request->free_chat,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            $UserInfo1 = User::join('user_infos', 'users.id', '=', 'user_infos.user_id')
                ->where('user_infos.id', $userInfoId)
                ->select('user_infos.*', 'users.avatar')
                ->first();
            // $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

            $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where('id', $common)->update([
                // 'accept_by_astrologer' => 1,
                // 'call_count' => DB::raw('call_count + 1'),
                'call_count' => 1,
                'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
            ]);

            $common2 = Communication::where('id', $common)->first();
            // dd($common2);
            // Communication::where('id', $common)->where('accept_by_astrologer', 0)->delete();
            $token = [];
            if ($common2) {
                $user = User::where('id', $common2->astrologer_id)->first();
                $customer = User::where('id', $common2->user_id)->first();
                $UserInfo = UserInfo::where('id', $common2->info_id)->first();
                if ($user && !empty($user->device_token)) {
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

                    if ($type == 'call' || $type == 'video') {
                        $messageData = [
                            'message' => [
                                'token' => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => 'accept' . '-' . $type,
                                    'communicationId' => (string) $common,
                                    'info_id' => (string) $common2->info_id,
                                    'astrologerId' => (string) $common2->astrologer_id,
                                    'customerId' => (string) $common2->user_id,
                                    'duration' => $common2->duration_time,
                                    'start_time' => $common2->start_time,
                                    'lon' => $UserInfo->lon ?? "",
                                    'lat' => $UserInfo->lat ?? "",
                                    'rashi' => $UserInfo->rashi ?? "",
                                    'OrderId' => (string) $common2->order_id,
                                    'DOB' => $UserInfo->dob,
                                    'POB' => $UserInfo->dob_place,
                                    'TOB' => $UserInfo->dob_time,
                                    'gender' => $UserInfo->gender,
                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                    'is_freechat' => (string) $common2->is_freechat,
                                    'astrologerName' => $user->name,
                                    'customerImage' => $customer->avatar,
                                ],
                                'android' => [
                                    'priority' => 'high',
                                ],
                                'apns' => [
                                    'payload' => [
                                        'aps' => [
                                            'alert' => [
                                                'type' => 'accept' . '-' . $type,
                                                'communicationId' => (string) $common,
                                                'info_id' => (string) $common2->info_id,
                                                'astrologerId' => (string) $common2->astrologer_id,
                                                'customerId' => (string) $common2->user_id,
                                                'duration' => $common2->duration_time,
                                                'start_time' => $common2->start_time,
                                                'lon' => $UserInfo->lon ?? "",
                                                'lat' => $UserInfo->lat ?? "",
                                                'rashi' => $UserInfo->rashi ?? "",
                                                'OrderId' => (string) $common2->order_id,
                                                'DOB' => $UserInfo->dob,
                                                'POB' => $UserInfo->dob_place,
                                                'TOB' => $UserInfo->dob_time,
                                                'gender' => $UserInfo->gender,
                                                'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                'is_freechat' => (string) $common2->is_freechat,
                                                'astrologerName' => $user->name,
                                                'customerImage' => $customer->avatar,
                                            ],
                                            'content-available' => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    } elseif ($type == 'chat') {
                        $messageData = [
                            'message' => [
                                'token' => $user->device_token,
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => 'accept' . '-' . $type,
                                    'communicationId' => (string) $common,
                                    'info_id' => (string) $common2->info_id,
                                    'astrologerId' => (string) $common2->astrologer_id,
                                    'customerId' => (string) $common2->user_id,
                                    'duration' => $common2->duration_time,
                                    'start_time' => $common2->start_time,
                                    'lon' => $UserInfo->lon ?? "",
                                    'lat' => $UserInfo->lat ?? "",
                                    'rashi' => $UserInfo->rashi ?? "",
                                    'OrderId' => (string) $common2->order_id,
                                    'DOB' => $UserInfo->dob,
                                    'POB' => $UserInfo->dob_place,
                                    'TOB' => $UserInfo->dob_time,
                                    'gender' => $UserInfo->gender,
                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                    'is_freechat' => (string) $common2->is_freechat,
                                    'astrologerName' => $user->name,
                                    'customerImage' => $customer->avatar,
                                ],
                                'android' => [
                                    'priority' => 'high',
                                ],
                                'apns' => [
                                    'payload' => [
                                        'aps' => [
                                            'alert' => [
                                                'type' => 'accept' . '-' . $type,
                                                'communicationId' => (string) $common,
                                                'info_id' => (string) $common2->info_id,
                                                'astrologerId' => (string) $common2->astrologer_id,
                                                'customerId' => (string) $common2->user_id,
                                                'duration' => $common2->duration_time,
                                                'start_time' => $common2->start_time,
                                                'lon' => $UserInfo->lon ?? "",
                                                'lat' => $UserInfo->lat ?? "",
                                                'rashi' => $UserInfo->rashi ?? "",
                                                'OrderId' => (string) $common2->order_id,
                                                'DOB' => $UserInfo->dob,
                                                'POB' => $UserInfo->dob_place,
                                                'TOB' => $UserInfo->dob_time,
                                                'gender' => $UserInfo->gender,
                                                'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                'is_freechat' => (string) $common2->is_freechat,
                                                'astrologerName' => $user->name,
                                                'customerImage' => $customer->avatar,
                                            ],
                                            'content-available' => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    }
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                } else {
                }
            }

            return response()->json([
                'status' => true,
                'treace_id' => $request->trace_id ?? '',
                'message' => $message,
                'data' => $UserInfo1,
                'common' => $common2,
                // 'live' => $live
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => true,
                'message' => 'Operation failed. Please try again later1.',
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

            $existingCommunication3 = Communication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
            if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
                return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
            }

            $astrologer = Astrologer::where('user_id', $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == 'chat') {
                $price = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'call') {
                $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'video') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            }

            $currentTime = now();
            $existingCommunication = Communication::where('user_id', $user_id)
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
                $credits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');

                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));

                $commUserBalance = $credits - $debits;
                if ($commUserBalance < 0) {
                    $commUserBalance = 0;
                }
                // $wallet = Wallet::where('user_id', $user_id)->where('is_success', 1)->orderBy('id', 'DESC')->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        if ($type == 'chat') {
                            // $callduration = 5;
                            $callduration = $astrologer->chat_discount_price != 0 ? $commUserBalance / $astrologer->chat_discount_price : $commUserBalance / $astrologer->chat_price;
                        } elseif ($type == 'call') {
                            $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == 'video') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        }
                    }
                }

                if ($commUserBalance < $price) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where('astrologer_id', $astrologer_id)
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn('order_count', [0, 2]);
                        });
                })
                ->orderBy('start_time', 'DESC')
                ->get();

            // $waitingTime3 = 0;

            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }

            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if ($communication->order_count == 0 || $communication->order_count == 2) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes($communication->end_time);
                }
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
            $checkfree = Communication::where('user_id', $user_id)
                // ->where('total_price', 0)
                ->where('is_freechat', 1)
                ->orderBy('id', 'DESC')
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == 'chat';
            $isCallOrVideo = $type == 'call' || $type == 'video';
            // if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
            if ($isChat && $request->free_chat != '1' && isset($checkfree)) {
                // dd('asdfj');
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
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
                // dd('asdfj2');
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
            } else {
                // dd('asdfj3');
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    'duration_time' => 3, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'is_freechat' => $request->free_chat,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }

            $common = Communication::insertGetId($comData);



            $UserInfo1 = User::join('user_infos', 'users.id', '=', 'user_infos.user_id')
                ->where('user_infos.id', $userInfoId)
                ->select('user_infos.*', 'users.avatar')
                ->first();
            // $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

            $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where('id', $common)->update([
                'call_count' => 1,
                'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
            ]);
            $common2 = Communication::where('id', $common)->first();
            // $token = [];
            if ($common2) {
                $user = User::where('id', $common2->astrologer_id)->first();
                if ($user && !empty($user->device_token)) {
                    $messageData = [
                        'message' => [
                            'token' => $user->device_token,
                            // 'contentAvailable' => true,
                            // 'mutableContent' => true,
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
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $user->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],

                    //         'data' => [
                    //             'type' => "Request",
                    //             'communicationId' => (string) $common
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
                'trace_id' => $request->trace_id ?? '',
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


    public function UserInfoNew(Request $request)
    {
        try {
            // Step
            // 1: Ensure a zero entry exists in AstrologerFreeChat
            $freeChatEntry = AstrologerFreeChat::first();

            // Variable to store the newly assigned astrologer_id
            $lastAstrologerId = User::select('astrologers.user_id')
                ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
                ->leftJoin('communications', 'astrologers.user_id', '=', 'communications.astrologer_id')
                // ->join('astrologer_free_chats', 'communications.astrologer_id', '=', 'astrologer_free_chats.astrologer_id')
                ->whereNotIn('communications.order_count', [0, 2])
                //   ->where('users.is_online', 1) // Only online users
                ->where('users.status', 1) // Only online users
                ->whereNotNull('astrologers.status_chat')
                ->Where('users.is_flag_free', 0)
                ->Where('astrologers.status_chat', 1)
                ->where('astrologers.free_chat', 1) // Astrologers eligible for free chat
                ->where('users.is_complete', 1) // Complete profile
                ->where('users.approved', 1) // Approved by admin
                // ->where('astrologers.user_id', 1521)
                ->groupBy('astrologers.user_id') // Group by astrologer ID
                ->orderBy('users.id', 'ASC') // Order by user ID ascending
                ->pluck('astrologers.user_id')
                ->toArray();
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

            AstrologerFreeChat::updateOrCreate(['id' => $freeChatEntry->id], ['astrologer_id' => $assignedAstrologerId]);

            $direct = Communication::where('astrologer_id',  $assignedAstrologerId)
                ->where(function ($query) {
                    $query->where('accept_by_astrologer', 0)->orWhere('accept_by_astrologer', 1);
                })
                ->whereNull('end_time')
                ->first();

            if ($direct == null) {

                $checkAmount = Wallet::where('user_id', $request->user_id)
                    ->orderBy('id', 'DESC')
                    ->first();
                if (isset($checkAmount) && $request->free_chat != 1 && $checkAmount->total_value <= 0) {
                    return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                }


                $count = Communication::where('astrologer_id', $assignedAstrologerId)
                    ->where('order_count', 0)
                    ->orderBy('id', 'DESC')
                    ->count();
                //    dd($count );
                if ($count <= 2) {
                    return $this->handleCommunication3($request, $assignedAstrologerId);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Waitlist Full.',
                    ]);
                }
            } else {

                $checkAmount = Wallet::where('user_id', $request->user_id)
                    ->orderBy('id', 'DESC')
                    ->first();
                if (isset($checkAmount) && $request->free_chat != 1 && $checkAmount->total_value <= 0) {
                    return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                }

                $count = Communication::where('astrologer_id', $assignedAstrologerId)
                    ->where('order_count', 0)
                    ->orderBy('id', 'DESC')
                    ->count();
                //    dd($count );
                if ($count <= 2) {
                    return $this->handleCommunication2($request, $assignedAstrologerId);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Waitlist Full.',
                    ]);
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

    private function handleCommunication3($request, $assignedAstrologerId)
    {
        try {
            $rules = [
                'user_id' => 'required',
                // 'astrologer_id' => 'required',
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
                'astrologer_id' => $assignedAstrologerId,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'gender' => $request->gender,
                'lon' => $request->lon,
                'lat' => $request->lat,
                'dob' => date('Y-m-d', strtotime($request->dob)),
                'not_exact_dob_time' => $not_exact_dob_time,
                'dob_time' => strtolower($dob_time),
                'dob_place' => $request->dob_place,
                'relationship_status' => $relationship_status[0],
                'occupation' => $request->occupation,
                'topic_concern' => $topicConcern[0],
                'other_text' => $otherText,
                'created_at' => now(),
            ];

            $user_id = $request->input('user_id');
            $astrologer_id = $assignedAstrologerId;
            $type = $request->input('type');

            $existingCommunication3 = Communication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
            if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
                return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
            }

            $astrologer = Astrologer::where('user_id', $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == 'chat') {
                $price = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'call') {
                $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'video') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            }
            $currentTime = now();
            $existingCommunication = Communication::where('user_id', $user_id)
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
                        if ($type == 'chat') {
                            $callduration = $astrologer->chat_discount_price != 0 ? $commUserBalance / $astrologer->chat_discount_price : $commUserBalance / $astrologer->chat_price;
                        } elseif ($type == 'call') {
                            $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == 'video') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        }
                        $callduration = intval($callduration / 5) * 5;
                        // dd($callduration );
                    }
                }

                if (!$wallet || $wallet->total_value < $price) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where('astrologer_id', $astrologer_id)
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn('order_count', [0, 2]);
                        });
                })
                ->orderBy('start_time', 'DESC')
                ->get();

            // $waitingTime3 = 0;

            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if ($communication->order_count == 0 || $communication->order_count == 2) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes($communication->end_time);
                }
            }
            // Insert user info and get the ID

            if ($request->has('id')) {
                $id = $request->id;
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

                $customerProfile = [
                    'user_id' => $request->input('user_id'),
                    'gender' => $request->gender,
                    'lon' => $request->lon,
                    'lat' => $request->lat,
                    'dob' => date('Y-m-d', strtotime($request->dob)),
                    'dob_time' => strtolower($dob_time),
                    'dob_place' => $request->dob_place,
                    'created_at' => now(),
                ];
                $Profile = Customer::insertGetId($customerProfile);

                $userCustomter = User::where('id', $request->user_id)->update([
                    'name' => $request->first_name . $request->last_name,
                    'is_complete' => '1',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Check for existing free communication records
            $checkfree = Communication::where('user_id', $user_id)
                // ->where('total_price', 0)
                ->where('is_freechat', 1)
                ->orderBy('id', 'DESC')
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == 'chat';
            $isCallOrVideo = $type == 'call' || $type == 'video';
            if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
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
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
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
            } else {
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    'duration_time' => 3, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'is_freechat' => $request->free_chat,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

            $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where('id', $common)->update([
                // 'accept_by_astrologer' => 1,
                'call_count' => DB::raw('call_count + 1'),
                'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
            ]);

            $common2 = Communication::where('id', $common)->first();
            // dd($common2);
            // Communication::where('id', $common)->where('accept_by_astrologer', 0)->delete();
            $token = [];
            if ($common2) {
                $user = User::where('id', $common2->astrologer_id)->first();
                $customer = User::where('id', $common2->user_id)->first();
                $UserInfo = UserInfo::where('id', $common2->info_id)->first();
                if ($user && !empty($user->device_token)) {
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

                    if ($type == 'call' || $type == 'video') {
                        $messageData = [
                            'message' => [
                                'token' => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => 'accept' . '-' . $type,
                                    'communicationId' => (string) $common,
                                    'info_id' => (string) $common2->info_id,
                                    'astrologerId' => (string) $common2->astrologer_id,
                                    'customerId' => (string) $common2->user_id,
                                    'duration' => $common2->duration_time,
                                    'start_time' => $common2->start_time,
                                    'lon' => $UserInfo->lon ?? "",
                                    'lat' => $UserInfo->lat ?? "",
                                    'rashi' => $UserInfo->rashi ?? "",
                                    'OrderId' => (string) $common2->order_id,
                                    'DOB' => $UserInfo->dob,
                                    'POB' => $UserInfo->dob_place,
                                    'TOB' => $UserInfo->dob_time,
                                    'gender' => $UserInfo->gender,
                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                    'is_freechat' => (string) $common2->is_freechat,
                                    'astrologerName' => $user->name,
                                    'customerImage' => $customer->avatar,
                                ],
                                'android' => [
                                    'priority' => 'high',
                                ],
                                'apns' => [
                                    'payload' => [
                                        'aps' => [
                                            'alert' => [
                                                'type' => 'accept' . '-' . $type,
                                                'communicationId' => (string) $common,
                                                'info_id' => (string) $common2->info_id,
                                                'astrologerId' => (string) $common2->astrologer_id,
                                                'customerId' => (string) $common2->user_id,
                                                'duration' => $common2->duration_time,
                                                'start_time' => $common2->start_time,
                                                'lon' => $UserInfo->lon ?? "",
                                                'lat' => $UserInfo->lat ?? "",
                                                'rashi' => $UserInfo->rashi ?? "",
                                                'OrderId' => (string) $common2->order_id,
                                                'DOB' => $UserInfo->dob,
                                                'POB' => $UserInfo->dob_place,
                                                'TOB' => $UserInfo->dob_time,
                                                'gender' => $UserInfo->gender,
                                                'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                'is_freechat' => (string) $common2->is_freechat,
                                                'astrologerName' => $user->name,
                                                'customerImage' => $customer->avatar,
                                            ],
                                            'content-available' => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    } elseif ($type == 'chat') {
                        $messageData = [
                            'message' => [
                                'token' => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => 'accept' . '-' . $type,
                                    'communicationId' => (string) $common,
                                    'info_id' => (string) $common2->info_id,
                                    'astrologerId' => (string) $common2->astrologer_id,
                                    'customerId' => (string) $common2->user_id,
                                    'duration' => $common2->duration_time,
                                    'start_time' => $common2->start_time,
                                    'lon' => $UserInfo->lon ?? "",
                                    'lat' => $UserInfo->lat ?? "",
                                    'rashi' => $UserInfo->rashi ?? "",
                                    'OrderId' => (string) $common2->order_id,
                                    'DOB' => $UserInfo->dob,
                                    'POB' => $UserInfo->dob_place,
                                    'TOB' => $UserInfo->dob_time,
                                    'gender' => $UserInfo->gender,
                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                    'is_freechat' => (string) $common2->is_freechat,
                                    'astrologerName' => $user->name,
                                    'customerImage' => $customer->avatar,
                                ],
                                'android' => [
                                    'priority' => 'high',
                                ],
                                'apns' => [
                                    'payload' => [
                                        'aps' => [
                                            'alert' => [
                                                'type' => 'accept' . '-' . $type,
                                                'communicationId' => (string) $common,
                                                'info_id' => (string) $common2->info_id,
                                                'astrologerId' => (string) $common2->astrologer_id,
                                                'customerId' => (string) $common2->user_id,
                                                'duration' => $common2->duration_time,
                                                'start_time' => $common2->start_time,
                                                'lon' => $UserInfo->lon ?? "",
                                                'lat' => $UserInfo->lat ?? "",
                                                'rashi' => $UserInfo->rashi ?? "",
                                                'OrderId' => (string) $common2->order_id,
                                                'DOB' => $UserInfo->dob,
                                                'POB' => $UserInfo->dob_place,
                                                'TOB' => $UserInfo->dob_time,
                                                'gender' => $UserInfo->gender,
                                                'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                'is_freechat' => (string) $common2->is_freechat,
                                                'astrologerName' => $user->name,
                                                'customerImage' => $customer->avatar,
                                            ],
                                            'content-available' => 1,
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

            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => $UserInfo1,
                'common' => $common2,
                // 'live' => $live
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => true,
                'message' => 'Operation failed. Please try again later1.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    private function handleCommunication2($request, $assignedAstrologerId)
    {
        try {
            $rules = [
                'user_id' => 'required',
                // 'astrologer_id' => 'required',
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
                'astrologer_id' => $assignedAstrologerId,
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
            $astrologer_id = $assignedAstrologerId;
            $type = $request->input('type');

            $existingCommunication3 = Communication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
            if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
                return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
            }

            $astrologer = Astrologer::where('user_id', $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == 'chat') {
                $price = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'call') {
                $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'video') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            }

            $currentTime = now();
            $existingCommunication = Communication::where('user_id', $user_id)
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
                        if ($type == 'chat') {
                            // $callduration = 5;
                            $callduration = $astrologer->chat_discount_price != 0 ? $commUserBalance / $astrologer->chat_discount_price : $commUserBalance / $astrologer->chat_price;
                        } elseif ($type == 'call') {
                            $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == 'video') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        }
                    }
                }

                if (!$wallet || $wallet->total_value < $price) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where('astrologer_id', $astrologer_id)
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn('order_count', [0, 2]);
                        });
                })
                ->orderBy('start_time', 'DESC')
                ->get();

            // $waitingTime3 = 0;

            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if ($communication->order_count == 0 || $communication->order_count == 2) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes($communication->end_time);
                }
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

                $customerProfile = [
                    'user_id' => $request->input('user_id'),
                    'gender' => $request->gender,
                    'lon' => $request->lon,
                    'lat' => $request->lat,
                    'dob' => date('Y-m-d', strtotime($request->dob)),
                    'dob_time' => strtolower($dob_time),
                    'dob_place' => $request->dob_place,
                    'created_at' => now(),
                ];
                $Profile = Customer::insertGetId($customerProfile);

                $userCustomter = User::where('id', $request->user_id)->update([
                    'name' => $request->first_name . $request->last_name,
                    'is_complete' => '1',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Check for existing free communication records
            $checkfree = Communication::where('user_id', $user_id)
                // ->where('total_price', 0)
                ->where('is_freechat', 1)
                ->orderBy('id', 'DESC')
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == 'chat';
            $isCallOrVideo = $type == 'call' || $type == 'video';
            // if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
            if ($isChat && $request->free_chat != '1' && isset($checkfree)) {
                // dd('asdfj');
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
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
                // dd('asdfj2');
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
            } else {
                // dd('asdfj3');
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    'duration_time' => 3, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'is_freechat' => $request->free_chat,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

            $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where('id', $common)->update([
                'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
            ]);
            $common2 = Communication::where('id', $common)->first();
            // $token = [];
            if ($common2) {
                $user = User::where('id', $common2->astrologer_id)->first();
                if ($user && !empty($user->device_token)) {
                    $messageData = [
                        'message' => [
                            'token' => $user->device_token,
                            'contentAvailable' => true,
                            'mutableContent' => true,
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
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $user->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],

                    //         'data' => [
                    //             'type' => "Request",
                    //             'communicationId' => (string) $common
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


    public function UserInfoNewFree(Request $request)
    {
        try {
            // Step
            // 1: Ensure a zero entry exists in AstrologerFreeChat
            $freeChatEntry = AstrologerFreeChat::first();

            // Variable to store the newly assigned astrologer_id
            $lastAstrologerId = User::select('astrologers.user_id')
                ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
                ->leftJoin('communications', 'astrologers.user_id', '=', 'communications.astrologer_id')
                // ->join('astrologer_free_chats', 'communications.astrologer_id', '=', 'astrologer_free_chats.astrologer_id')
                ->whereNotIn('communications.order_count', [0, 2])
                //   ->where('users.is_online', 1) // Only online users
                ->where('users.status', 1) // Only online users
                ->whereNotNull('astrologers.status_chat')
                ->Where('users.is_flag_free', 0)
                ->Where('astrologers.status_chat', 1)
                ->where('astrologers.free_chat', 1) // Astrologers eligible for free chat
                ->where('users.is_complete', 1) // Complete profile
                ->where('users.approved', 1) // Approved by admin
                // ->where('astrologers.user_id', 2013)
                ->groupBy('astrologers.user_id') // Group by astrologer ID
                ->orderBy('users.id', 'ASC') // Order by user ID ascending
                ->pluck('astrologers.user_id')
                ->toArray();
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

            AstrologerFreeChat::updateOrCreate(['id' => $freeChatEntry->id], ['astrologer_id' => $assignedAstrologerId]);

            $direct = Communication::where('astrologer_id',  $assignedAstrologerId)
                ->where(function ($query) {
                    $query->where('accept_by_astrologer', 0)->orWhere('accept_by_astrologer', 1);
                })
                ->whereNull('end_time')
                ->first();

            if ($direct == null) {
                $credits = Wallet::where('user_id', $request->user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');

                // Sum of debit values (including wallet_deducted)
                $debits = Wallet::where('user_id', $request->user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));

                // Calculate balance
                // $checkAmount = $credits - $debits;

                // // Ensure it's not negative
                // if ($checkAmount < 0) {
                //     $checkAmount = 0;
                // }
                // if ($request->free_chat == 1 && $checkAmount <= $request->free_chat_price && $request->free_chat_price > 0) {
                //     return response()->json(['status' => false, 'message' => 'Insufficient Amount.1']);
                // } elseif ($request->free_chat != 1 && $checkAmount <= 0) {
                //     return response()->json(['status' => false, 'message' => 'Insufficient Amount.2']);
                // }
                $checkAmount = max(0, $credits - $debits); // Ensure it's never negative

                // Check balance for free and paid chat
                if ($request->free_chat == 1) {
                    if ($request->free_chat_price > 0 && $checkAmount < $request->free_chat_price) {
                        return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                    }
                } else {
                    if ($checkAmount <= 0) {
                        return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                    }
                }

                $count = Communication::where('astrologer_id', $assignedAstrologerId)
                    ->where('order_count', 0)
                    ->orderBy('id', 'DESC')
                    ->count();
                //    dd($count );
                if ($count <= 2) {
                    return $this->handleCommunication33($request, $assignedAstrologerId);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Waitlist Full.',
                    ]);
                }
            } else {

                $credits = Wallet::where('user_id', $request->user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');

                // Sum of debit values (including wallet_deducted)
                $debits = Wallet::where('user_id', $request->user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));

                $checkAmount = max(0, $credits - $debits); // Ensure it's never negative

                // Check balance for free and paid chat
                if ($request->free_chat == 1) {
                    if ($request->free_chat_price > 0 && $checkAmount < $request->free_chat_price) {
                        return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                    }
                } else {
                    if ($checkAmount <= 0) {
                        return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                    }
                }
                // Calculate balance
                // $checkAmount = $credits - $debits;

                // // Ensure it's not negative
                // if ($checkAmount < 0) {
                //     $checkAmount = 0;
                // }

                // if ($request->free_chat == 1 && $checkAmount <= $request->free_chat_price && $request->free_chat_price >0) {
                //     return response()->json(['status' => false, 'message' => 'Insufficient Amount.3']);
                // } elseif ($request->free_chat != 1 && $checkAmount <= 0) {
                //     return response()->json(['status' => false, 'message' => 'Insufficient Amount.4']);
                // }
                // dd($checkAmount );

                $count = Communication::where('astrologer_id', $assignedAstrologerId)
                    ->where('order_count', 0)
                    ->orderBy('id', 'DESC')
                    ->count();
                //    dd($count );
                if ($count <= 2) {
                    return $this->handleCommunication22($request, $assignedAstrologerId);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Waitlist Full.',
                    ]);
                }
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Operation failed. Please try again later.',
                'cause' => $e->getLine(),
            ]);
        }
    }

    private function handleCommunication33($request, $assignedAstrologerId)
    {
        try {
            $rules = [
                'user_id' => 'required',
                // 'astrologer_id' => 'required',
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
                'astrologer_id' => $assignedAstrologerId,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'gender' => $request->gender,
                'lon' => $request->lon,
                'lat' => $request->lat,
                'dob' => date('Y-m-d', strtotime($request->dob)),
                'not_exact_dob_time' => $not_exact_dob_time,
                'dob_time' => strtolower($dob_time),
                'dob_place' => $request->dob_place,
                'relationship_status' => $relationship_status[0],
                'occupation' => $request->occupation,
                'topic_concern' => $topicConcern[0],
                'other_text' => $otherText,
                'created_at' => now(),
            ];

            $user_id = $request->input('user_id');
            $astrologer_id = $assignedAstrologerId;
            $type = $request->input('type');

            $existingCommunication3 = Communication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
            if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
                return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
            }

            $astrologer = Astrologer::where('user_id', $astrologer_id)->first();

            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == 'chat') {
                $price = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'call') {
                $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'video') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            }
            $currentTime = now();
            $existingCommunication = Communication::where('user_id', $user_id)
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

                $commUserBalance = 0;
                $credits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');

                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));
                $commUserBalance = max(0, $credits - $debits); // never negative

                // Check if user has enough balance
                if ($commUserBalance < $price) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }

                // $wallet = Wallet::where('user_id', $user_id)
                //     ->where('is_success', 1)
                //     ->orderBy('id', 'DESC')
                //     ->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        if ($type == 'chat') {
                            $callduration = $astrologer->chat_discount_price != 0 ? $commUserBalance / $astrologer->chat_discount_price : $commUserBalance / $astrologer->chat_price;
                        } elseif ($type == 'call') {
                            $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == 'video') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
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
            $latestCommunications = Communication::where('astrologer_id', $astrologer_id)
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn('order_count', [0, 2]);
                        });
                })
                ->orderBy('start_time', 'DESC')
                ->get();

            // $waitingTime3 = 0;

            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if ($communication->order_count == 0 || $communication->order_count == 2) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes($communication->end_time);
                }
            }
            // Insert user info and get the ID

            if ($request->has('id')) {
                $id = $request->id;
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

                $customerProfile = [
                    'user_id' => $request->input('user_id'),
                    'gender' => $request->gender,
                    'lon' => $request->lon,
                    'lat' => $request->lat,
                    'dob' => date('Y-m-d', strtotime($request->dob)),
                    'dob_time' => strtolower($dob_time),
                    'dob_place' => $request->dob_place,
                    'created_at' => now(),
                ];
                $Profile = Customer::insertGetId($customerProfile);

                $userCustomter = User::where('id', $request->user_id)->update([
                    'name' => $request->first_name . $request->last_name,
                    'is_complete' => '1',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Check for existing free communication records
            $checkfree = Communication::where('user_id', $user_id)
                // ->where('total_price', 0)
                ->where('is_freechat', 1)
                ->orderBy('id', 'DESC')
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == 'chat';
            $isCallOrVideo = $type == 'call' || $type == 'video';
            if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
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
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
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
            } else {
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => (int)$request->free_chat_price ?? 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    'duration_time' => 3, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'is_freechat' => $request->free_chat,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

            $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where('id', $common)->update([
                // 'accept_by_astrologer' => 1,
                'call_count' => DB::raw('call_count + 1'),
                'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
            ]);

            $common2 = Communication::where('id', $common)->first();
            // dd($common2);
            // Communication::where('id', $common)->where('accept_by_astrologer', 0)->delete();
            $token = [];
            if ($common2) {
                $user = User::where('id', $common2->astrologer_id)->first();
                $customer = User::where('id', $common2->user_id)->first();
                $UserInfo = UserInfo::where('id', $common2->info_id)->first();
                if ($user && !empty($user->device_token)) {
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

                    if ($type == 'call' || $type == 'video') {
                        $messageData = [
                            'message' => [
                                'token' => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => 'accept' . '-' . $type,
                                    'communicationId' => (string) $common,
                                    'info_id' => (string) $common2->info_id,
                                    'astrologerId' => (string) $common2->astrologer_id,
                                    'customerId' => (string) $common2->user_id,
                                    'duration' => $common2->duration_time,
                                    'start_time' => $common2->start_time,
                                    'lon' => $UserInfo->lon ?? "",
                                    'lat' => $UserInfo->lat ?? "",
                                    'rashi' => $UserInfo->rashi ?? "",
                                    'OrderId' => (string) $common2->order_id,
                                    'DOB' => $UserInfo->dob,
                                    'POB' => $UserInfo->dob_place,
                                    'TOB' => $UserInfo->dob_time,
                                    'gender' => $UserInfo->gender,
                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                    'is_freechat' => (string) $common2->is_freechat,
                                    'astrologerName' => $user->name,
                                    'customerImage' => $customer->avatar,
                                ],
                                'android' => [
                                    'priority' => 'high',
                                ],
                                'apns' => [
                                    'payload' => [
                                        'aps' => [
                                            'alert' => [
                                                'type' => 'accept' . '-' . $type,
                                                'communicationId' => (string) $common,
                                                'info_id' => (string) $common2->info_id,
                                                'astrologerId' => (string) $common2->astrologer_id,
                                                'customerId' => (string) $common2->user_id,
                                                'duration' => $common2->duration_time,
                                                'start_time' => $common2->start_time,
                                                'lon' => $UserInfo->lon ?? "",
                                                'lat' => $UserInfo->lat ?? "",
                                                'rashi' => $UserInfo->rashi ?? "",
                                                'OrderId' => (string) $common2->order_id,
                                                'DOB' => $UserInfo->dob,
                                                'POB' => $UserInfo->dob_place,
                                                'TOB' => $UserInfo->dob_time,
                                                'gender' => $UserInfo->gender,
                                                'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                'is_freechat' => (string) $common2->is_freechat,
                                                'astrologerName' => $user->name,
                                                'customerImage' => $customer->avatar,
                                            ],
                                            'content-available' => 1,
                                        ],
                                    ],
                                ],
                            ],
                        ];
                    } elseif ($type == 'chat') {
                        $messageData = [
                            'message' => [
                                'token' => $user->device_token,
                                // 'contentAvailable' => true,
                                // 'mutableContent' => true,
                                'notification' => [
                                    'title' => 'Jyotish',
                                    'body' => 'You have a new message',
                                ],
                                'data' => [
                                    'type' => 'accept' . '-' . $type,
                                    'communicationId' => (string) $common,
                                    'info_id' => (string) $common2->info_id,
                                    'astrologerId' => (string) $common2->astrologer_id,
                                    'customerId' => (string) $common2->user_id,
                                    'duration' => $common2->duration_time,
                                    'start_time' => $common2->start_time,
                                    'lon' => $UserInfo->lon ?? "",
                                    'lat' => $UserInfo->lat ?? "",
                                    'rashi' => $UserInfo->rashi ?? "",
                                    'OrderId' => (string) $common2->order_id,
                                    'DOB' => $UserInfo->dob,
                                    'POB' => $UserInfo->dob_place,
                                    'TOB' => $UserInfo->dob_time,
                                    'gender' => $UserInfo->gender,
                                    'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                    'is_freechat' => (string) $common2->is_freechat,
                                    'astrologerName' => $user->name,
                                    'customerImage' => $customer->avatar,
                                ],
                                'android' => [
                                    'priority' => 'high',
                                ],
                                'apns' => [
                                    'payload' => [
                                        'aps' => [
                                            'alert' => [
                                                'type' => 'accept' . '-' . $type,
                                                'communicationId' => (string) $common,
                                                'info_id' => (string) $common2->info_id,
                                                'astrologerId' => (string) $common2->astrologer_id,
                                                'customerId' => (string) $common2->user_id,
                                                'duration' => $common2->duration_time,
                                                'start_time' => $common2->start_time,
                                                'lon' => $UserInfo->lon ?? "",
                                                'lat' => $UserInfo->lat ?? "",
                                                'rashi' => $UserInfo->rashi ?? "",
                                                'OrderId' => (string) $common2->order_id,
                                                'DOB' => $UserInfo->dob,
                                                'POB' => $UserInfo->dob_place,
                                                'TOB' => $UserInfo->dob_time,
                                                'gender' => $UserInfo->gender,
                                                'customerName' => $UserInfo->first_name . ' ' . $UserInfo->last_name,
                                                'is_freechat' => (string) $common2->is_freechat,
                                                'astrologerName' => $user->name,
                                                'customerImage' => $customer->avatar,
                                            ],
                                            'content-available' => 1,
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

            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => $UserInfo1,
                'common' => $common2,
                // 'live' => $live
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => true,
                'message' => 'Operation failed. Please try again later1.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    private function handleCommunication22($request, $assignedAstrologerId)
    {
        try {
            $rules = [
                'user_id' => 'required',
                // 'astrologer_id' => 'required',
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
                'astrologer_id' => $assignedAstrologerId,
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
            $astrologer_id = $assignedAstrologerId;
            $type = $request->input('type');

            $existingCommunication3 = Communication::where(['user_id' => $user_id, 'is_freechat' => 1])->first();
            if ($existingCommunication3 != null && $request->free_chat == 1 && ($type = 'chat')) {
                return response()->json(['status' => false, 'message' => 'Already chat Free complete']);
            }

            $astrologer = Astrologer::where('user_id', $astrologer_id)->first();
            $price = 0;
            if ($astrologer && $request->free_chat != 1 && $type == 'chat') {
                $price = $astrologer->chat_discount_price != 0 ? $astrologer->chat_discount_price : $astrologer->chat_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'call') {
                $price = $astrologer->call_discount_price != 0 ? $astrologer->call_discount_price : $astrologer->call_price;
            } elseif ($astrologer && $request->free_chat != 1 && $type == 'video') {
                $price = $astrologer->video_discount_price != 0 ? $astrologer->video_discount_price : $astrologer->video_price;
            }

            $currentTime = now();
            $existingCommunication = Communication::where('user_id', $user_id)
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
                // $wallet = Wallet::where('user_id', $user_id)
                //     ->where('is_success', 1)
                //     ->orderBy('id', 'DESC')
                //     ->first();
                // $commUserBalance = $wallet->total_value ?? 0;
                $commUserBalance = 0;
                $credits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');

                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));
                $commUserBalance = $credits - $debits;
                // dd( $debits2, $credits,  $debits,$totalAval);
                if ($commUserBalance < 0) {
                    $commUserBalance = 0;
                }

                if ($astrologer) {
                    if ($request->free_chat != 1) {
                        if ($type == 'chat') {
                            // $callduration = 5;
                            $callduration = $astrologer->chat_discount_price != 0 ? $commUserBalance / $astrologer->chat_discount_price : $commUserBalance / $astrologer->chat_price;
                        } elseif ($type == 'call') {
                            $callduration = $astrologer->call_discount_price != 0 ? $commUserBalance / $astrologer->call_discount_price : $commUserBalance / $astrologer->call_price;
                            // dd($callduration);
                        } elseif ($type == 'video') {
                            $callduration = $astrologer->video_discount_price != 0 ? $commUserBalance / $astrologer->video_discount_price : $commUserBalance / $astrologer->video_price;
                        }
                    }
                }

                if (!$wallet || $wallet->total_value < $price) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }
            }

            // Proceed with creating the common chat entry
            $latestCommunications = Communication::where('astrologer_id', $astrologer_id)
                ->where(function ($query) use ($currentTime) {
                    $query
                        ->where(function ($query1) use ($currentTime) {
                            $query1->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime);
                        })
                        ->orWhere(function ($query2) {
                            $query2->whereIn('order_count', [0, 2]);
                        });
                })
                ->orderBy('start_time', 'DESC')
                ->get();

            // $waitingTime3 = 0;

            // foreach ($latestCommunications as $communication) {
            //     $waitingTime3 += $communication->order_count == 0 ? $communication->duration_time : $currentTime->diffInMinutes($communication->end_time);
            // }
            $waitingTime3 = 0;

            foreach ($latestCommunications as $communication) {
                if ($communication->order_count == 0 || $communication->order_count == 2) {
                    $waitingTime3 += $communication->duration_time;
                } else {
                    $waitingTime3 += $currentTime->diffInMinutes($communication->end_time);
                }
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

                $customerProfile = [
                    'user_id' => $request->input('user_id'),
                    'gender' => $request->gender,
                    'lon' => $request->lon,
                    'lat' => $request->lat,
                    'dob' => date('Y-m-d', strtotime($request->dob)),
                    'dob_time' => strtolower($dob_time),
                    'dob_place' => $request->dob_place,
                    'created_at' => now(),
                ];
                $Profile = Customer::insertGetId($customerProfile);

                $userCustomter = User::where('id', $request->user_id)->update([
                    'name' => $request->first_name . $request->last_name,
                    'is_complete' => '1',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Check for existing free communication records
            $checkfree = Communication::where('user_id', $user_id)
                // ->where('total_price', 0)
                ->where('is_freechat', 1)
                ->orderBy('id', 'DESC')
                ->first();

            // Determine if the communication is chat, call, or video
            $isChat = $type == 'chat';
            $isCallOrVideo = $type == 'call' || $type == 'video';
            // if (($isChat && $request->free_chat != '1' && isset($checkfree)) || $astrologer->free_chat == 0) {
            if ($isChat && $request->free_chat != '1' && isset($checkfree)) {
                // dd('asdfj');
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
            } elseif ($isCallOrVideo && $request->free_chat != 1) {
                // dd('asdfj2');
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
            } else {
                // dd('asdfj3');
                $comData = [
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'type' => $type,
                    'total_price' => 0,
                    // 'start_time' => "", // Assuming this is set later
                    // 'end_time' => "", // Assuming this is set later
                    'duration_time' => 3, // Assuming this is set later
                    'wait_time' => $waitingTime3,
                    'is_freechat' => $request->free_chat,
                    'info_id' => $userInfoId,
                    'created_at' => now(),
                ];
            }

            $common = Communication::insertGetId($comData);

            $UserInfo1 = UserInfo::where('id', $userInfoId)->first();

            $message = $request->has('id') ? 'UserInfo updated successfully!' : 'UserInfo registered successfully!';
            $paddingLength = $common < 10 ? 11 : 10;
            Communication::where('id', $common)->update([
                'order_id' => str_pad($common, 1 + $paddingLength, '0', STR_PAD_LEFT),
            ]);
            $common2 = Communication::where('id', $common)->first();
            // $token = [];
            if ($common2) {
                $user = User::where('id', $common2->astrologer_id)->first();
                if ($user && !empty($user->device_token)) {
                    $messageData = [
                        'message' => [
                            'token' => $user->device_token,
                            'contentAvailable' => true,
                            'mutableContent' => true,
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
                    // $messageData = [
                    //     'message' => [
                    //         'token' => $user->device_token,
                    //         'notification' => [
                    //             'title' => 'Jyotish',
                    //             'body' => 'You have a new message'
                    //         ],

                    //         'data' => [
                    //             'type' => "Request",
                    //             'communicationId' => (string) $common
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



    public function poojaCallOneToOne11(Request $request)
    {
        try {
            // $pooja_id = $request->input('product_id');
            // $customer_id = $request->input('customer_id');
            // $astrologer_id = $request->input('astrologer_id');
            // $type = $request->input('type');
            // $order_pooja_id = $request->input('order_pooja_id');

            //  // Check if the record is successfully deleted
            //  DB::table('connect_lists')
            //  ->where('order_pooja_id', $order_pooja_id)
            //  ->where('pooja_id', $pooja_id)
            //  ->where('astrologer_id', $astrologer_id)
            //  ->where('user_id', $customer_id)
            //  ->delete();

            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, "wss://jyotish.techsaga.live:8080/app/abqvak4gc8wme3xjjq0a?protocol=7&client=js&version=8.4.0-rc2&flash=false");
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            // Execute cURL session
            $output = curl_exec($ch);
            // Close cURL session
            curl_close($ch);
            // Decode the JSON response
            $data = json_decode($output);
            dd($data);
            //         $insert_id = DB::table('connect_lists')->insertGetId([
            //             'astrologer_id' => $astrologer_id,
            //             'order_pooja_id' => $order_pooja_id,
            //             'pooja_id' => $pooja_id,
            //             'user_id' => $customer_id, // Corrected to use customer's ID
            //             'connect_token' => $data->token,
            //             'channel_name' => $data->channelName,
            //             'type' => 'pooja-' . $type,
            //             'created_at' => now(), // Use Laravel's helper function for current timestamp
            //         ]);
            //         // Fetch the inserted record
            //         $live = DB::table('connect_lists')->where('id', $insert_id)->first();

            //         $common1 = DB::table('connect_lists')->where('pooja_id', $pooja_id)->first();
            //         if ($common1) {
            //             $user = User::where('id', $common1->user_id)->first();
            //             $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
            //             ->where('users.id', $common1->astrologer_id)
            //             ->select('users.*','astrologers.display_name')
            //             ->first();

            //         }

            //         $messageData = [
            //             'message' => [
            //                 'token' => $user->device_token,
            //                 'notification' => [
            //                     'title' => 'Jyotish',
            //                     'body' => 'You have a new message'
            //                 ],
            //                 'data' => [
            //                   'type' => 'pooja-' . $type,
            //                     'order_pooja_id' =>  (string) $order_pooja_id,
            //                     'astrologerId' =>  (string)$astrologer_id,
            //                     'customerId' => (string) $customer_id,
            //                     'image' => $user2->avatar,
            //                     'pooja_id' => $pooja_id,
            //                     'name' => ($user2->display_name ?? $user2->name) ,
            //                     'token' =>$live->connect_token,
            //                     'channel'=>$live->channel_name,
            //                 ]
            //             ]
            //         ];
            // //    dd($messageData);

            //         $customerFCMService2 = new CustomerFCMService();
            //         $customerFCMService2->sendMessage($messageData);
            //         return response()->json([
            //             'status' => true,
            //             'data' => $live // Changed to reflect the updated communication record
            //         ]);
        } catch (\Exception $e) {
            // Log the exception for debugging
            // \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }
}
