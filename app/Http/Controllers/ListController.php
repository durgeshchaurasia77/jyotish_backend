<?php

namespace App\Http\Controllers;
use App\Models\AstroProduct;
use App\Models\Communication;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\FreeChatPrice;
use App\Models\AstrologerCategory;
use App\Models\AstrologerChoice;
use App\Models\Banner;
use App\Models\Blog;
use App\Models\Category;
use App\Models\Celebrity;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductPooja;
use App\Models\Slider;
use App\Models\Interaction;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\AstrologerNextOnlineTime;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use App\Models\InterviewerAssign;
use App\Models\Interviewer;
use App\Models\AstrologerGallery;
use App\Models\Gift;
use App\Models\Recharge;
use App\Models\PaymentSuccess;
use App\Models\Coupon;
use Helper;
use Log;
use App\Models\Follower;
use App\Models\Wallet;
use App\Models\UserInfo;
use App\Models\Skill;
use App\Models\Language;
use App\Models\RecentList;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
class ListController extends Controller
{
    public function astrologerCategory(Request $request)
    {
        $astrologerCategories = AstrologerCategory::where('status', 1)->get();
        // dd( $astrologerCategories);
        $updatedCategories = [];

        foreach ($astrologerCategories as $astrologerCategory) {
            $updatedCategory = $astrologerCategory;
            if ($astrologerCategory->image != null && file_exists(public_path('/uploads/astrologer_categories/' . $astrologerCategory->image))) {
                $updatedCategory->image = url('/uploads/astrologer_categories/' . $astrologerCategory->image);
            }
            $updatedCategories[] = $updatedCategory;
        }
        return response()->json(['status' => true, 'data' => $updatedCategories]);
    }

    public function slider(Request $request)
    {
        if (isset($request->astrologer_category)) {
            $astrologerCategoryIds = AstrologerCategory::where('status', 1)
                ->where('id', $request->astrologer_category)
                ->pluck('id');
            $slider = Slider::where('status', 1)
                ->whereIn('astrologer_category', $astrologerCategoryIds)
                ->get();
        } else {
            $astrologerCategoryIds = Category::where('status', 1)
                ->where('id', $request->product_category)
                ->pluck('id');
            $slider = Slider::where('status', 1)
                ->whereIn('product_category', $astrologerCategoryIds)
                ->get();
            // $slider = Slider::where('status', 1)
            // ->whereIn('product_category', $astrologerCategoryIds)
            // ->where('jyotish_status', 1) // Assuming 'jyotish_status' is a column in the Slider table
            // ->get();
        }
        foreach ($slider as $slide) {
            if ($slide->image != null && file_exists(public_path() . '/uploads/slider/' . $slide->image)) {
                $slide->image = url('uploads/slider/' . $slide->image);
            }
        }
        return response()->json(['status' => true, 'data' => $slider]);
    }

  

   

public function userCompleteChatAstrologerNew(Request $request)
{
    $type = $request->input('type');
    $user_id = $request->input('user_id');

    $liveIds = DB::table('astrologer_lives')->pluck('astrologer_id')->toArray();

    $query = User::join('communications', 'users.id', '=', 'communications.astrologer_id')
        ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
        ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
        ->where('communications.user_id', $user_id)
        ->where('users.is_complete', 1)
        ->where('users.status', 1)
        ->where('users.user_type', 1)
        ->where('users.interview_status', 4)
        ->whereNotIn('users.id', $liveIds);

    if ($user_id != 24494 && $user_id != 1007) {
        $query->where('users.id', '!=', 1521);
    }

    $query->select(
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
    )->groupBy('users.id');

    // Order By
    if ($request->has('experience_year')) {
        $query->orderBy('total_experience_year', $request->experience_year === 'high' ? 'DESC' : 'ASC');
    }
    if ($request->has('order')) {
        $query->orderBy('total_order_count', $request->order === 'high' ? 'DESC' : 'ASC');
    }
    if ($request->has('rating')) {
        $query->orderBy('rating', $request->rating === 'high' ? 'DESC' : 'ASC');
    }
    if ($request->has('price')) {
        $field = match ($type) {
            'chat' => 'MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END)',
            'call' => 'MAX(CASE WHEN astrologers.call_discount_price != 0 THEN astrologers.call_discount_price ELSE astrologers.call_price END)',
            'video' => 'MAX(CASE WHEN astrologers.video_discount_price != 0 THEN astrologers.video_discount_price ELSE astrologers.video_price END)',
            default => null
        };
        if ($field) $query->orderBy(DB::raw($field), 'DESC');
    }

    // Filters
    if ($request->has('skill')) {
        $query->whereIn('astrologers.primary_skill_id', $request->skill);
    }
    if ($request->has('language')) {
        $query->whereIn('astrologers.language_id', $request->language);
    }
    if ($request->has('gender') && is_array($request->gender) && $request->gender[0] != '') {
        $query->whereIn('astrologers.gender', $request->gender);
    }
    if ($request->has('country')) {
        $query->whereIn('astrologers.country', $request->country);
    }
    if ($request->has('label')) {
        $query->whereIn('users.label', $request->label);
    }
    if ($request->has('online')) {
        $query->whereIn('users.is_online', $request->online);
    }

    $users = $query->simplePaginate(10);

    // Preload data
    $astroData = DB::table('astrologers')->whereIn('user_id', $users->pluck('id'))->get()->keyBy('user_id');
    $nextOnlines = AstrologerNextOnlineTime::whereIn('astrologer_id', $users->pluck('id'))->get()->groupBy('astrologer_id');
    $waitTimes = Communication::whereIn('astrologer_id', $users->pluck('id'))
        ->where('order_count', '!=', 1)
        ->selectRaw('astrologer_id, SUM(duration_time) as total')
        ->groupBy('astrologer_id')
        ->pluck('total', 'astrologer_id');

    $skillMap = Cache::remember('skill_map', 3600, fn () => Skill::pluck('skill', 'id')->toArray());
    $languageMap = Cache::remember('language_map', 3600, fn () => Language::pluck('language', 'id')->toArray());
    $labelMap = Cache::remember('label_map', 3600, fn () => AstrologerChoice::pluck('name', 'value')->toArray());

    // Check free_chat eligibility
    $customerMobile = User::where('id', $user_id)->value('mobile');
    $isFreeEligible = 1;
    if ($customerMobile) {
        $isFreeEligible = User::withTrashed()
            ->where('mobile', $customerMobile)
            ->where('is_flag_free', 1)
            ->exists() ? 0 : 1;
    }

    $users->getCollection()->transform(function ($user) use (
        $type, $astroData, $nextOnlines, $waitTimes,
        $skillMap, $languageMap, $labelMap, $isFreeEligible
    ) {
        $astro = $astroData[$user->id] ?? (object)[];
        $astro->free_chat = $type === 'chat' ? $isFreeEligible : 0;

        $astro->wait_time = $waitTimes[$user->id] ?? 0;
        $astro->label_text = $labelMap[$user->label] ?? '';
        $astro->primary_skill_name = implode(',', array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->primary_skill_id ?? ''))));
        $astro->all_skill_name = implode(',', array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->all_skill_id ?? ''))));
        $astro->language_name = implode(',', array_filter(array_map(fn($id) => $languageMap[$id] ?? null, explode(',', $astro->language_id ?? ''))));

        $astro->primary_skill_name_new = array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->primary_skill_id ?? '')));
        $astro->all_skill_name_new = array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->all_skill_id ?? '')));
        $astro->language_name_new = array_filter(array_map(fn($id) => $languageMap[$id] ?? null, explode(',', $astro->language_id ?? '')));

        $defaultNext = [
            'chat_n_o_date' => '', 'chat_n_o_time' => '',
            'call_n_o_date' => '', 'call_n_o_time' => '',
            'video_n_o_date' => '', 'video_n_o_time' => ''
        ];
        foreach ($nextOnlines[$user->id] ?? [] as $next) {
            $defaultNext["{$next->type}_n_o_date"] = $next->{"{$next->type}_n_o_date"} ?? '';
            $defaultNext["{$next->type}_n_o_time"] = $next->{"{$next->type}_n_o_time"} ?? '';
        }
        $astro->nextonlines = $defaultNext;

        $user->name = $astro->display_name ?? $user->name;
        $user->rating = $user->rating ?? 0;
        $user->is_online_astrologer = $astro->{'status_' . $type} ?? '';
        $user->astrologer = $astro;

        return $user;
    });

    return response()->json([
        'status' => true,
        'astrologers' => $users,
    ]);
}


    // public function userCompleteChatAstrologerNew(Request $request)
    // {
    //     // Retrieve inputs from the request
    //     $type = $request->input('type');
    //     $user_id = $request->input('user_id');
    //     $fetched_ids = $request->input('fetched_ids', []);

    //      $liveIds = DB::table('astrologer_lives')
    //     ->pluck('astrologer_id')
    //     ->toArray();
    //     $query1 = User::join('communications', 'users.id', '=', 'communications.astrologer_id')
    //         ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
    //         ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
    //         ->where('communications.user_id', $user_id);
    //     if ($user_id != 24494 && $user_id != 1007) {
    //         $query1 = $query1->whereNot('users.id', 1521);
    //     }
    //     $query1 = $query1
    //         ->where('users.is_complete', 1)
    //         ->where('users.status', 1)
    //         ->where('users.user_type', 1)
    //         ->where('users.interview_status', 4)
    //         // ->where('users.is_online' ,1)
    //           ->whereNotIn('users.id', $liveIds) // ✅ Exclude live astrologers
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
    //             DB::raw('AVG(reviews.rate) as rating')
    //         )
    //         ->groupBy('users.id')
    //         ->with([
    //             'astrologer' => function ($query1) {
    //                 $query1->select(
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
               
    //         ]);

    //     // Conditionally order by price based on type
    //     if ($request->has('price')) {
    //         switch ($type) {
    //             case 'chat':
    //                 $query1->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //             case 'call':
    //                 $query1->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.call_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.call_discount_price AS UNSIGNED) ELSE CAST(astrologers.call_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //             case 'video':
    //                 $query1->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.video_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.video_discount_price AS UNSIGNED) ELSE CAST(astrologers.video_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //         }
    //     }

    //     // Filter and order by various criteria
    //     if ($request->has('type')) {
    //         $type = $request->type;

    //         $query1->whereHas('astrologer', function ($q) use ($type) {
    //             if ($type == 'call') {
    //                 // $q->where('status_call', 1);
    //             } elseif ($type == 'chat') {
    //                 // $q->where('status_chat', 1);
    //             } elseif ($type == 'video') {
    //                 // $q->where('status_video', 1);
    //             }
    //         });
    //     }

    //     // Apply other filters
    //     if ($request->has('skill')) {
    //         $skill = $request->skill;
    //         $query1->whereHas('astrologer', function ($q) use ($skill) {
    //             $q->whereIn('primary_skill_id', $skill);
    //         });
    //     }

    //     if ($request->has('language')) {
    //         $language = $request->language;
    //         $query1->whereHas('astrologer', function ($q) use ($language) {
    //             $q->whereIn('language_id', $language);
    //         });
    //     }

    //     if ($request->has('gender')) {
    //         $gender = $request->gender;
    //         if (is_array($gender) && $gender[0] != '') {
    //             $query1->whereHas('astrologer', function ($q) use ($gender) {
    //                 $q->whereIn('gender', $gender);
    //             });
    //         }
    //     }

    //     if ($request->has('country')) {
    //         $country = $request->country;
    //         $query1->whereHas('astrologer', function ($q) use ($country) {
    //             $q->whereIn('country', $country);
    //         });
    //     }

    //     if ($request->has('label')) {
    //         $query1->whereIn('users.label', $request->label);
    //     }

    //     if ($request->has('online')) {
    //         $query1->whereIn('users.is_online', $request->online);
    //     }

    //     if ($request->has('experience_year')) {
    //         $experienceYearOrder = $request->experience_year == 'high' ? 'DESC' : 'ASC';
    //         $query1->orderBy('total_experience_year', $experienceYearOrder);
    //     }

    //     if ($request->has('order')) {
    //         $order = $request->order == 'high' ? 'DESC' : 'ASC';
    //         $query1->orderBy('total_order_count', $order);
    //     }

    //     if ($request->has('rating')) {
    //         $ratingOrder = $request->rating == 'high' ? 'DESC' : 'ASC';
    //         $query1->orderBy('rating', $ratingOrder);
    //     }
    //     // Paginate the results
    //     $users1 = $query1->paginate();
    //     $userIds1 = $users1->pluck('id');
    //     $communicationIds1 = Communication::where('user_id', $user_id)
    //         ->where('type', 'chat')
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
    //             $exists = $exists == true ? 0 : 1;
    //         }
    //     }
    //     // Process users
    //     $users1->each(function ($user1) use ($communicationIds1, $user_id, $type, $exists) {
    //         if ($type == 'chat') {
    //             $user1->astrologer->free_chat = (int) $exists;
    //             // $user1->astrologer->free_chat = in_array($user_id, $communicationIds1) ? 0 : ($user1->astrologer->free_chat == 0 ? 0 : 1);
    //         } elseif (in_array($type, ['call', 'video'])) {
    //             $user1->astrologer->free_chat = 0;
    //         }

    //         if ($type == 'chat') {
    //             $user1->is_online_astrologer = $user1->astrologer->status_call;
    //         } elseif ($type == 'call') {
    //             $user1->is_online_astrologer = $user1->astrologer->status_chat;
    //         } elseif ($type == 'video') {
    //             $user1->is_online_astrologer = $user1->astrologer->status_video;
    //         } else {
    //             $user1->is_online_astrologer = "";
    //         }
    //         $user1->rating = $user1->rating ?? 0;
    //         // $userCommunication = $communications1->where('astrologer_id', $user1->id);
    //         $wait_time = Communication::where('astrologer_id', $user1->id)
    //               ->where('order_count','!=',1)
    //             ->sum('duration_time');
    //         $user1->astrologer->wait_time = $wait_time ?? 0;
    //         $user1->name = $user1->astrologer->display_name ?? $user1->name;
    //         $user1->astrologer->display_name = $user1->astrologer->display_name ?? "";
    //         $user1->astrologer->video_discount_price = $user1->astrologer->video_discount_price ?? "";
    //         $user1->astrologer->chat_discount_price = $user1->astrologer->chat_discount_price ?? "";
    //         $user1->astrologer->call_discount_price = $user1->astrologer->call_discount_price ?? "";
    //         $user1->astrologer->label_text = AstrologerChoice::where('value', $user1->label)
    //             ->pluck('name')
    //             ->first();
    //         $user1->astrologer->primary_skill_name = Skill::whereIn('id', explode(',', $user1->astrologer->primary_skill_id))
    //             ->pluck('skill')
    //             ->implode(',');
    //         $user1->astrologer->all_skill_name = Skill::whereIn('id', explode(',', $user1->astrologer->all_skill_id))
    //             ->pluck('skill')
    //             ->implode(',');
    //         $user1->astrologer->language_name = Language::whereIn('id', explode(',', $user1->astrologer->language_id))
    //             ->pluck('language')
    //             ->implode(',');

    //         $user1->astrologer->primary_skill_name_new = Skill::whereIn('id', explode(',', $user1->astrologer->primary_skill_id))
    //             ->pluck('skill')
    //             ->toArray();
    //         $user1->astrologer->all_skill_name_new = Skill::whereIn('id', explode(',', $user1->astrologer->all_skill_id))
    //             ->pluck('skill')
    //             ->toArray();
    //         $user1->astrologer->language_name_new = Language::whereIn('id', explode(',', $user1->astrologer->language_id))
    //             ->pluck('language')
    //             ->toArray();
    //     });

    //     $nextonlines = AstrologerNextOnlineTime::whereIn('astrologer_id', $users1->pluck('id'))->get();

    //     // Loop through users and map next online times to each user
    //     foreach ($users1 as $user) {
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

    //     // Return the merged collection or pass it to a view
    //     return response()->json([
    //         'status' => true,
    //         // 'data' => $users1,
    //         'astrologers' => $users1,
    //     ]);
    // }

    public function astrologerList2(Request $request)
{
    $type = $request->input('type');
    $user_id = $request->input('user_id');
    $fetched_ids = $request->input('fetched_ids', []);

    $liveIds = DB::table('astrologer_lives')->pluck('astrologer_id')->toArray();

    // Exclude astrologers who have already communicated with this user
    $excludeAstrologerIds = DB::table('communications')
        ->where('user_id', $user_id)
        ->pluck('astrologer_id')
        ->toArray();

    $skillMap = Cache::remember('skill_map', 3600, fn() => Skill::pluck('skill', 'id')->toArray());
    $languageMap = Cache::remember('language_map', 3600, fn() => Language::pluck('language', 'id')->toArray());
    $labelMap = Cache::remember('label_map', 3600, fn() => AstrologerChoice::pluck('name', 'value')->toArray());

    $query = User::where('users.status', 1)
        ->where('users.is_complete', 1)
        ->where('users.user_type', 1)
        ->where('users.interview_status', 4)
        ->whereNotIn('users.id', $liveIds)
        ->whereNotIn('users.id', $excludeAstrologerIds)
        ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
        ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
        ->whereNotNull('astrologers.status_call')
        ->whereNotNull('astrologers.status_chat')
        ->whereNotNull('astrologers.status_video');

    if ($type === 'chat') {
        $query->where('astrologers.status_chat', 1);
    } elseif ($type === 'call') {
        $query->where('astrologers.status_call', 1);
    } elseif ($type === 'video') {
        $query->where('astrologers.status_video', 1);
    }

    if ($request->has('skill')) {
        $query->whereIn('astrologers.primary_skill_id', $request->skill);
    }
    if ($request->has('language')) {
        $query->whereIn('astrologers.language_id', $request->language);
    }
    if ($request->has('gender') && is_array($request->gender) && $request->gender[0] !== '') {
        $query->whereIn('astrologers.gender', $request->gender);
    }
    if ($request->has('country')) {
        $query->whereIn('astrologers.country', $request->country);
    }
    if ($request->has('label')) {
        $query->whereIn('users.label', $request->label);
    }
    if ($request->has('online')) {
        $query->whereIn('users.is_online', $request->online);
    }

    $query->select(
        'users.id',
        'users.name',
        'users.label',
        'users.avatar',
        'users.is_online as is_online_astrologer',
        DB::raw('MAX(COALESCE(astrologers.order_count, 0)) as total_order_count'),
        DB::raw('MAX(COALESCE(astrologers.experience_year, 0)) as total_experience_year'),
        DB::raw('MAX(IF(astrologers.chat_discount_price != 0, astrologers.chat_discount_price, astrologers.chat_price)) as max_chat_price'),
        DB::raw('MAX(IF(astrologers.call_discount_price != 0, astrologers.call_discount_price, astrologers.call_price)) as max_call_price'),
        DB::raw('MAX(IF(astrologers.video_discount_price != 0, astrologers.video_discount_price, astrologers.video_price)) as max_video_price'),
        DB::raw('ROUND(AVG(reviews.rate), 2) as rating')
    )->groupBy('users.id');

    if ($request->has('experience_year')) {
        $query->orderBy('total_experience_year', $request->experience_year === 'high' ? 'DESC' : 'ASC');
    }
    if ($request->has('order')) {
        $query->orderBy('total_order_count', $request->order === 'high' ? 'DESC' : 'ASC');
    }
    if ($request->has('rating')) {
        $query->orderBy('rating', $request->rating === 'high' ? 'DESC' : 'ASC');
    }
    if ($request->has('price')) {
        $query->orderBy(
            $type === 'chat' ? 'max_chat_price' :
            ($type === 'call' ? 'max_call_price' : 'max_video_price'),
            'DESC'
        );
    }

    $users = $query->simplePaginate(10);

    $freeChat = Cache::remember('free_chat_price', 3600, fn() => FreeChatPrice::first());
    $free_chat_price = $freeChat->price ?? 0;

    $nextonlines = AstrologerNextOnlineTime::whereIn('astrologer_id', $users->pluck('id'))->get()->groupBy('astrologer_id');

    $users->getCollection()->transform(function ($user) use ($skillMap, $languageMap, $labelMap, $type, $free_chat_price, $nextonlines) {
        $astro = $user->astrologer ?? (object) [];

        $astro->label_text = $labelMap[$user->label] ?? null;
        $astro->primary_skill_name = implode(',', array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->primary_skill_id ?? ''))));
        $astro->all_skill_name = implode(',', array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->all_skill_id ?? ''))));
        $astro->language_name = implode(',', array_filter(array_map(fn($id) => $languageMap[$id] ?? null, explode(',', $astro->language_id ?? ''))));

        $astro->primary_skill_name_new = array_values(array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->primary_skill_id ?? ''))));
        $astro->all_skill_name_new = array_values(array_filter(array_map(fn($id) => $skillMap[$id] ?? null, explode(',', $astro->all_skill_id ?? ''))));
        $astro->language_name_new = array_values(array_filter(array_map(fn($id) => $languageMap[$id] ?? null, explode(',', $astro->language_id ?? ''))));

        $astro->free_chat_price = $free_chat_price;
        $astro->free_chat = $type === 'chat' ? ($astro->free_chat ?? 0) : 0;

        $user->is_online_astrologer = $astro->{'status_' . $type} ?? '';
        $user->name = $astro->display_name ?? $user->name;
        $user->rating = $user->rating ?? 0;
        $user->astrologer = $astro;

        $userNextonlines = [
            'chat_n_o_date' => '', 'chat_n_o_time' => '',
            'call_n_o_date' => '', 'call_n_o_time' => '',
            'video_n_o_date' => '', 'video_n_o_time' => ''
        ];

        collect($nextonlines[$user->id] ?? [])->each(function ($nextonline) use (&$userNextonlines) {
            $type = $nextonline->type;
            $userNextonlines[$type . '_n_o_date'] = $nextonline->{$type . '_n_o_date'} ?? '';
            $userNextonlines[$type . '_n_o_time'] = $nextonline->{$type . '_n_o_time'} ?? '';
        });

        $astro->nextonlines = $userNextonlines;

        return $user;
    });

    return response()->json([
        'status' => true,
        'astrologers' => $users,
    ]);
}



   
    // public function astrologerList2(Request $request)
    // {
    //     // Retrieve inputs from the request
    //     $type = $request->input('type');
    //     $user_id = $request->input('user_id');
    //     $fetched_ids = $request->input('fetched_ids', []);

    //      $liveIds = DB::table('astrologer_lives')
    //     ->pluck('astrologer_id')
    //     ->toArray();
    //     $query1 = User::join('communications', 'users.id', '=', 'communications.astrologer_id')
    //         ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
    //         ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
    //         ->where('communications.user_id', $user_id);
    //     if ($user_id != 24494 && $user_id != 1007) {
    //         $query1 = $query1->whereNotIn('users.id', [1521, 38442]);
    //     }
    //     $query1 = $query1
    //         ->where('users.status', 1)
    //         ->where('users.is_complete', 1)
    //         ->where('users.user_type', 1)
    //         ->where('users.interview_status', 4)
    //         // ->where('users.is_online' ,1)
    //           ->whereNotIn('users.id', $liveIds) // ✅ Exclude live astrologers
    //         ->whereNotNull('astrologers.status_call')
    //         ->whereNotNull('astrologers.status_chat')
    //         ->whereNotNull('astrologers.status_video');
    //     if ($type == 'chat') {
    //         $query1 = $query1->Where('astrologers.status_chat', 1);
    //     } elseif ($type == 'call') {
    //         $query1 = $query1->Where('astrologers.status_call', 1);
    //     } elseif ($type == 'video') {
    //         $query1 = $query1->Where('astrologers.status_video', 1);
    //     }
    //     $query1 = $query1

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
    //             DB::raw('AVG(reviews.rate) as rating')
    //         )
    //         ->groupBy('users.id')
    //         ->with([
    //             'astrologer' => function ($query1) {
    //                 $query1->select(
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
    //             'astrologer.gallery' => function ($query1) {
    //                 $query1->select('astrologer_id', 'image');
    //             },
    //         ]);

    //     // Conditionally order by price based on type
    //     if ($request->has('price')) {
    //         switch ($type) {
    //             case 'chat':
    //                 $query1->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.chat_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.chat_discount_price AS UNSIGNED) ELSE CAST(astrologers.chat_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //             case 'call':
    //                 $query1->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.call_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.call_discount_price AS UNSIGNED) ELSE CAST(astrologers.call_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //             case 'video':
    //                 $query1->orderBy(DB::raw('MAX(CASE WHEN CAST(astrologers.video_discount_price AS UNSIGNED) != 0 THEN CAST(astrologers.video_discount_price AS UNSIGNED) ELSE CAST(astrologers.video_price AS UNSIGNED) END)'), 'DESC');
    //                 break;
    //         }
    //     }

    //     // Filter and order by various criteria
    //     if ($request->has('type')) {
    //         $type = $request->type;

    //         $query1->whereHas('astrologer', function ($q) use ($type) {
    //             if ($type == 'call') {
    //                 // $q->where('status_call', 1);
    //             } elseif ($type == 'chat') {
    //                 // $q->where('status_chat', 1);
    //             } elseif ($type == 'video') {
    //                 // $q->where('status_video', 1);
    //             }
    //         });
    //     }

    //     // Apply other filters
    //     if ($request->has('skill')) {
    //         $skill = $request->skill;
    //         $query1->whereHas('astrologer', function ($q) use ($skill) {
    //             $q->whereIn('primary_skill_id', $skill);
    //         });
    //     }

    //     if ($request->has('language')) {
    //         $language = $request->language;
    //         $query1->whereHas('astrologer', function ($q) use ($language) {
    //             $q->whereIn('language_id', $language);
    //         });
    //     }

    //     if ($request->has('gender')) {
    //         $gender = $request->gender;
    //         if (is_array($gender) && $gender[0] != '') {
    //             $query1->whereHas('astrologer', function ($q) use ($gender) {
    //                 $q->whereIn('gender', $gender);
    //             });
    //         }
    //     }

    //     if ($request->has('country')) {
    //         $country = $request->country;
    //         $query1->whereHas('astrologer', function ($q) use ($country) {
    //             $q->whereIn('country', $country);
    //         });
    //     }

    //     if ($request->has('label')) {
    //         $query1->whereIn('users.label', $request->label);
    //     }

    //     if ($request->has('online')) {
    //         $query1->whereIn('users.is_online', $request->online);
    //     }

    //     if ($request->has('experience_year')) {
    //         $experienceYearOrder = $request->experience_year == 'high' ? 'DESC' : 'ASC';
    //         $query1->orderBy('total_experience_year', $experienceYearOrder);
    //     }

    //     if ($request->has('order')) {
    //         $order = $request->order == 'high' ? 'DESC' : 'ASC';
    //         $query1->orderBy('total_order_count', $order);
    //     }

    //     if ($request->has('rating')) {
    //         $ratingOrder = $request->rating == 'high' ? 'DESC' : 'ASC';
    //         $query1->orderBy('rating', $ratingOrder);
    //     }

    //     // Paginate the results
    //     $users1 = $query1->get();
    //     // Initialize the base query
    //     $query = User::where('users.status', 1)
    //         ->where('users.user_type', 1)
    //         ->where('users.interview_status', 4);
    //     if ($user_id != 24494 && $user_id != 1007) {
    //         $query = $query->whereNotIn('users.id', [1521, 38442]);
    //     }
    //     $query = $query
    //         ->where('users.is_complete', 1)
    //          ->whereNotIn('users.id', array_merge($users1->pluck('id')->toArray(), $liveIds)) // ✅ Exclude both already fetched + live astrologers
    //         ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
    //         ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
    //         // ->where('users.is_online' ,1)
    //         ->whereNotNull('astrologers.status_call')
    //         ->whereNotNull('astrologers.status_chat')
    //         ->whereNotNull('astrologers.status_video');
    //     if ($type == 'chat') {
    //         $query = $query->Where('astrologers.status_chat', 1);
    //     } elseif ($type == 'call') {
    //         $query = $query->Where('astrologers.status_call', 1);
    //     } elseif ($type == 'video') {
    //         $query = $query->Where('astrologers.status_video', 1);
    //     }
    //     $query = $query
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

    //     // Filter by type (chat, call, video)
    //     if ($request->has('type')) {
    //         $type = $request->type;

    //         $query->whereHas('astrologer', function ($q) use ($type) {
    //             if ($type == 'call') {
    //                 // $q->where('status_call', 1);
    //             } elseif ($type == 'chat') {
    //                 // $q->where('status_chat', 1);
    //             } elseif ($type == 'video') {
    //                 // $q->where('status_video', 1);
    //             }
    //         });
    //     }

    //     // Filter by skills
    //     if ($request->has('skill')) {
    //         $skill = $request->skill;
    //         $query->whereHas('astrologer', function ($q) use ($skill) {
    //             $q->whereIn('primary_skill_id', $skill);
    //         });
    //     }

    //     // Filter by language
    //     if ($request->has('language')) {
    //         $language = $request->language;
    //         $query->whereHas('astrologer', function ($q) use ($language) {
    //             $q->whereIn('language_id', $language);
    //         });
    //     }

    //     // Filter by gender
    //     if ($request->has('gender')) {
    //         $gender = $request->gender;
    //         if (is_array($gender) && $gender[0] != '') {
    //             $query->whereHas('astrologer', function ($q) use ($gender) {
    //                 $q->whereIn('gender', $gender);
    //             });
    //         }
    //     }

    //     // Filter by country
    //     if ($request->has('country')) {
    //         $country = $request->country;
    //         $query->whereHas('astrologer', function ($q) use ($country) {
    //             $q->whereIn('country', $country);
    //         });
    //     }

    //     // Filter by label
    //     if ($request->has('label')) {
    //         $query->whereIn('users.label', $request->label);
    //     }
    //     if ($request->has('online')) {
    //         $query->whereIn('users.is_online', $request->online);
    //     }

    //     // Order by experience year
    //     if ($request->has('experience_year')) {
    //         $experienceYearOrder = $request->experience_year == 'high' ? 'DESC' : 'ASC';
    //         $query->orderBy('total_experience_year', $experienceYearOrder);
    //     }

    //     // Order by order count
    //     if ($request->has('order')) {
    //         $order = $request->order == 'high' ? 'DESC' : 'ASC';
    //         $query->orderBy('total_order_count', $order);
    //     }
    //     // dd('sdakhj');
    //     // Order by ratingdd
    //     if ($request->has('rating')) {
    //         $ratingOrder = $request->rating == 'high' ? 'DESC' : 'ASC';
    //         $query->orderBy('rating', $ratingOrder);
    //     }

    //     // Paginate the results
    //     $users = $query->paginate(10);
    //     if (
    //         $request->has('online') ||
    //         $request->has('rating') ||
    //         $request->has('price') ||
    //         $request->has('skill') ||
    //         $request->has('order') ||
    //         $request->has('label') ||
    //         $request->has('experience_year') ||
    //         $request->has('country') ||
    //         $request->has('gender') ||
    //         $request->has('language')
    //     ) {
    //     } else {
    //         $usersCollection = $users->getCollection()->shuffle();
    //         $users->setCollection($usersCollection);
    //     }

    //     $userIds = $users->pluck('id');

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
               
    //         }
    //     }
    //     // Process users
    //     $users->each(function ($user) use ($communicationIds, $user_id, $type, $exists) {
    //         if ($type == 'chat') {
    //             $user->is_free_enable = (int) $exists;
    //             $user->astrologer->free_chat = $user->astrologer->free_chat;
    //         } elseif (in_array($type, ['call', 'video'])) {
    //             $user->astrologer->free_chat = 0;
    //         }
    //         if ($type == 'chat') {
    //             $user->is_online_astrologer = $user->astrologer->status_chat;
    //         } elseif ($type == 'call') {
    //             $user->is_online_astrologer = $user->astrologer->status_call;
    //         } elseif ($type == 'video') {
    //             $user->is_online_astrologer = $user->astrologer->status_video;
    //         } else {
    //             $user->is_online_astrologer = "";
    //         }

    //         $user->rating = $user->rating ?? 0;
    //             $wait_time = Communication::where('astrologer_id', $user->id)
    //              ->where('order_count','!=',1)
    //             ->sum('duration_time');

    //         $user->astrologer->wait_time = $wait_time ?? 0;
    //         $user->name = $user->astrologer->display_name ?? $user->name;
    //         $user->astrologer->display_name = $user->astrologer->display_name ?? "";
    //         $user->astrologer->video_discount_price = $user->astrologer->video_discount_price ?? "";
    //         $user->astrologer->chat_discount_price = $user->astrologer->chat_discount_price ?? "";
    //         $user->astrologer->call_discount_price = $user->astrologer->call_discount_price ?? "";
    //         // // Set skill and language names
    //          $freeChat = FreeChatPrice::first();
    //         $user->astrologer->free_chat_price = $freeChat->price ?? 0;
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

      

    //     $newFetchedIds = array_unique(array_merge($fetched_ids, $users->pluck('id')->toArray()));

   

    //     return response()->json([
    //         'status' => true,
    //         // 'fetched_ids' => $newFetchedIds,
    //         'astrologers' => $users,
    //     ]);
    // }

    // private function formatDuration($total_duration)
    // {
    //     $number_of_digits = Helper::count_digit($total_duration);
    //     $divider = $number_of_digits > 3 ? ($number_of_digits % 2 != 0 ? Helper::divider($number_of_digits - 1) : Helper::divider($number_of_digits)) : 1;
    //     $fraction = $total_duration / $divider;
    //     $fraction = number_format($fraction, 1);
    //     $ext = "";

    //     if ($number_of_digits == 4 || $number_of_digits == 5) {
    //         $ext = "k ";
    //     } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
    //         $ext = "L ";
    //     } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
    //         $ext = "Cr ";
    //     }

    //     return $fraction . " " . $ext . 'mins';
    // }

    public function Category(Request $request)
    {
        $astrologerCategories = Category::where('status', 1)
            ->where('jyotish_status', 0)
            ->get();

        $updatedCategories = [];

        foreach ($astrologerCategories as $astrologerCategory) {
            $updatedCategory = $astrologerCategory;
            if ($astrologerCategory->image != null && file_exists(public_path('/uploads/categories/' . $astrologerCategory->image))) {
                $updatedCategory->image = url('/uploads/categories/' . $astrologerCategory->image);
            }
            $updatedCategories[] = $updatedCategory;
        }
        return response()->json(['status' => true, 'data' => $updatedCategories]);
    }

    // public function productDetails(Request $request)
    // {
    //     $CategoryIds = Category::where('status', 1)->where('id',$request->category)->pluck('id');

    //     $Products = Product::where('status', 1)
    //                     ->whereIn('category', $CategoryIds)
    //                     ->get();

    //     foreach ($Products as $product) {
    //         $product->heading = json_decode($product->heading, true);
    //         $productimage = json_decode($product->image, true);
    //         foreach($productimage as $pi)
    //         {
    //             if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
    //                 $product->image = url('uploads/product/' . $pi);
    //             }
    //         }

    //     }

    //     return response()->json(['status' => true, 'data' => $Products]);
    // }

    public function productDetailsNew(Request $request)
    {
        $CategoryIds = Category::where('status', 1)
            ->where('id', $request->category)
            ->pluck('id');

        $suggested_type = $request->input('suggested_type');
        $data = [];

        if ($suggested_type == 1) {
            // Show poojas
            $currentMonth = date('m');
            $currentYear = date('Y');
            $poojas = ProductPooja::where('status', 1)
                ->whereIn('category', $CategoryIds)
                ->whereYear('time', '=', $currentYear)
                ->where('type', null)
                ->whereMonth('time', '=', $currentMonth)
                ->where('time', '>=', date('Y-m-d H:i:s'))
                ->groupBy('id')
                ->get();

            foreach ($poojas as $pooja) {
                if ($pooja->image && file_exists(public_path('/uploads/product_pooja/' . $pooja->image))) {
                    $pooja->image = url('/uploads/product_pooja/' . $pooja->image);
                }
                $pooja->astrologer_image = url('/uploads/astrologer/' . $pooja->astrologer_image);
                $data[] = [
                    'id' => $pooja->id,
                    'astrologer_id' => $pooja->astrologer_id ?? "",
                    'title' => $pooja->title,
                    'category' => $pooja->category,
                    'image' => $pooja->image,
                    'price' => $pooja->price,
                    'type' => $pooja->type ?? "",
                    'short_description' => $pooja->short_description,
                ];
            }
        } elseif ($suggested_type == 2) {
            // Show remedies
            $remedys = Product::where('status', 1)
                ->whereIn('category', $CategoryIds)
                ->where('type', null)
                ->get();

            foreach ($remedys as $remedy) {
                $productimage = json_decode($remedy->image, true);
                $remedy->image = "";
                if (is_array($productimage)) {
                    foreach ($productimage as $pi) {
                        if ($pi && file_exists(public_path() . '/uploads/product/' . $pi)) {
                            $remedy->image = url('uploads/product/' . $pi);
                        }
                    }
                }

                $data[] = [
                    'id' => $remedy->id,
                    'astrologer_id' => $remedy->astrologer_id ?? "",
                    'title' => $remedy->title,
                    'category' => $remedy->category,
                    'image' => $remedy->image,
                    'price' => $remedy->price,
                    'type' => $remedy->type ?? "",
                    'short_description' => $remedy->short_description,
                ];
            }
        } elseif ($suggested_type == 3) {
            // Show products
            // $products = Product::where('status', 1)
            //     ->whereIn('category', $CategoryIds)
            // ->where('type',null)
            //     ->get();

            // foreach ($products as $product) {
            //     $productimage = json_decode($product->image, true);
            //     $product->image = [];
            //     if (is_array($productimage)) {
            //         foreach ($productimage as $pi) {
            //             if ($pi && file_exists(public_path() . '/uploads/product/' . $pi)) {
            //                 $product->image = url('uploads/product/' . $pi);
            //             }
            //         }
            //     }

            //     $data[] = [
            //         'id' => $product->id,
            //         'astrologer_id' => $product->astrologer_id,
            //         'title' => $product->title,
            //         'category' => $product->category,
            //         'image' => $product->image,
            //         'price' => $product->price,
            // 'type'=> $pooja->type,
            //         'short_description' => $product->short_description,
            //     ];
            // }
        }

        return response()->json(['status' => true, 'data' => $data]);
    }

    public function productNewlyDetails(Request $request)
    {
        // Fetch products that have IDs in the list of category IDs
        $Products = Product::where('status', 1)
            ->where('id', $request->id)
            ->get();

        foreach ($Products as $product) {
            $product->heading = $product->heading
                ? json_decode($product->heading, true)
                : [
                    [
                        "heading" => "",
                        "description" => "",
                    ],
                ];
            $product->short_description = $product->short_description ?? "";
            $product->youtube_url = $product->youtube_url ?? "";
            $product->astrologer_id = $product->astrologer_id ?? "";
            $product->type = $product->type ?? "";
            $productimage = json_decode($product->image, true);

            foreach ($productimage as $pi) {
                if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                    $product->image = url('uploads/product/' . $pi);
                }
            }
        }

        return response()->json(['status' => true, 'data' => $Products]);
    }

    public function celebrityCustomer(Request $request)
    {
        $Celebrity = Celebrity::Where('status', 1)->get();
        return response()->json(['status' => true, 'data' => $Celebrity]);
    }

    public function blog(Request $request)
    {
        try {
            if ($request->isMethod('get')) {
                $blogs = BLog::where('status', 1)->get();

                foreach ($blogs as $blog) {
                    if ($blog->image != null && file_exists(public_path('/uploads/blogs/' . $blog->image))) {
                        $blog->image = url('/uploads/blogs/' . $blog->image);
                    }
                    $time = date("Y-m-d", strtotime($blog->created_at));
                    $blog->create_time = $time;
                    unset($blog->created_at);
                    $blog->view = (string) $blog->view;
                }
                return response()->json(['status' => true, 'data' => $blogs]);
            }

            if ($request->isMethod('post')) {
                $id = $request->input('id');
                $blog = BLog::where('status', 1)
                    ->where('id', $id)
                    ->first();

                if (!$blog) {
                    return response()->json(['status' => false, 'message' => 'Blog not found']);
                }

                $blog->increment('view');

                return response()->json([
                    'status' => true,
                    'blog' => $blog,
                ]);
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            // \Log::error('Exception: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function banner(Request $request)
    {
        $banners = Banner::Where('status', 1)->get();
        foreach ($banners as $banner) {
            if ($banner->image != null && file_exists(public_path('/uploads/banner/' . $banner->image))) {
                $banner->image = url('/uploads/banner/' . $banner->image);
            }
        }
        return response()->json(['status' => true, 'data' => $banners]);
    }

    public function bookAPoojaOld(Request $request)
    {
        $currentMonth = date('m');
        $currentYear = date('Y');
        $productPoojas = DB::table('product_poojas')
            ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
            ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
            ->select(
                'product_poojas.*',
                'users.avatar as astrologer_image',
                'users.name as astrologer_name',
                'astrologers.bio as astrologer_bio',
                'astrologers.display_name as astrologer_display_name',
                DB::raw('AVG(reviews.rate) as rating')
            )
            ->where('product_poojas.status', 1)
            ->whereYear('product_poojas.time', '=', $currentYear)
            ->whereMonth('product_poojas.time', '=', $currentMonth)
            ->where('product_poojas.time', '>=', date('Y-m-d H:i:s'))
            ->groupBy('product_poojas.id', 'users.avatar', 'users.name', 'astrologers.bio', 'astrologers.display_name')
            ->get();

        $filteredPoojas = [];
        foreach ($productPoojas as $pooja) {
            $pooja->price = json_decode($pooja->price, true);

            if ($pooja->image != null && file_exists(public_path('/uploads/product_pooja/' . $pooja->image))) {
                $pooja->image = url('/uploads/product_pooja/' . $pooja->image);
            }
            $time = $pooja->time;
            // date("Y-m-d H:i A", strtotime($pooja->time));
            $pooja->time = $time;
            $pooja->astrologer_id = "";
            $pooja->rating = $pooja->rating ? (string) round($pooja->rating, 1) : '0.0';
            // dd( $pooja->time );
            // Include astrologer's avatar, bio and name
            $pooja->astrologer_image = url('/uploads/astrologer/' . $pooja->astrologer_image);
            $pooja->astrologer_name = $pooja->astrologer_display_name ?? $pooja->astrologer_name;
            $pooja->astrologer_bio = $pooja->astrologer_bio;

            $filteredPoojas[] = $pooja;
        }
        return response()->json(['status' => true, 'data' => $filteredPoojas]);
    }

    public function bookAPooja(Request $request)
    {
        $currentMonth = date('m');
        $currentYear = date('Y');
        $productPoojas = DB::table('product_poojas')
            ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
            ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
            ->select(
                'product_poojas.id',
                'product_poojas.astrologer_id',
                'product_poojas.short_description',
                'product_poojas.title',
                'product_poojas.image',
                'product_poojas.time',
                'product_poojas.status',
                'product_poojas.type',
                'users.avatar as astrologer_image'
            )
            ->where('product_poojas.status', 1)
            ->whereNull('product_poojas.type')
            ->whereYear('product_poojas.time', '=', $currentYear)
            ->whereMonth('product_poojas.time', '=', $currentMonth)
            ->where('product_poojas.time', '>=', date('Y-m-d H:i:s'))
            ->groupBy('product_poojas.id', 'users.avatar')
            ->get();

        $filteredPoojas = [];
        foreach ($productPoojas as $pooja) {
            if ($pooja->image != null && file_exists(public_path('/uploads/product_pooja/' . $pooja->image))) {
                $pooja->image = url('/uploads/product_pooja/' . $pooja->image);
            }
            $time = $pooja->time;
            $pooja->time = $time;
            $pooja->astrologer_image = url('/uploads/astrologer/' . $pooja->astrologer_image);
            $filteredPoojas[] = $pooja;
        }
        return response()->json(['status' => true, 'data' => $filteredPoojas]);
    }

    public function bookAPoojaDetail(Request $request)
    {
        $customer_id = $request->input('customer_id');
        $pooja_id = $request->input('pooja_id');

        // Check if the pooja is already booked by the customer
        $orderPooja = DB::table('order_poojas')
            ->where('customer_id', $customer_id)
            ->where('poojas_id', $pooja_id)
            ->when(isset($request->id), function ($query) use ($request) {
                return $query->where('id', $request->id);
            })
            ->orderBy('id', 'desc')
            ->first();
        // Use first() instead of exists() to fetch the full record
        // dd($orderPooja);
        // Get the pooja details along with astrologer information
        $productPoojas = DB::table('product_poojas')
            ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
            ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
            ->select(
                'product_poojas.*',
                'users.avatar as astrologer_image',
                'users.name as astrologer_name',
                'users.display_name',
                'astrologers.bio as astrologer_bio',
                'astrologers.display_name as astrologer_display_name',
                DB::raw('AVG(reviews.rate) as rating')
            )
            ->where('product_poojas.status', 1)
            ->where('product_poojas.id', $pooja_id)
            ->groupBy('product_poojas.id', 'users.avatar', 'users.name', 'astrologers.bio', 'astrologers.display_name')
            ->first();

        if (!$productPoojas) {
            return response()->json(['status' => false, 'message' => 'No pooja found']);
        }

        $productPoojas->price = json_decode($productPoojas->price, true);

        if ($productPoojas->image != null && file_exists(public_path('/uploads/product_pooja/' . $productPoojas->image))) {
            $productPoojas->image = url('/uploads/product_pooja/' . $productPoojas->image);
        }

        $productPoojas->time = $productPoojas->time;
        $productPoojas->rating = $productPoojas->rating ?? 0;

        // Include astrologer's avatar, bio, and name
        $productPoojas->astrologer_image = url('/uploads/astrologer/' . $productPoojas->astrologer_image);
        $productPoojas->astrologer_name = $productPoojas->astrologer_display_name ?? $productPoojas->astrologer_name;
        $productPoojas->astrologer_display_name = $productPoojas->astrologer_display_name ?? $productPoojas->astrologer_name;
        $productPoojas->astrologer_bio = $productPoojas->astrologer_bio;

        // Add a remark based on whether the pooja has already been booked
        $productPoojas->is_pooja_booked = $orderPooja ? $orderPooja->status : 0;

        // Check if orderPooja is not null before accessing suggested_astro_id and order_id
        if ($orderPooja) {
            $productPoojas->suggested_astro_id = $orderPooja->suggested_astro_id ?? "";
            $productPoojas->astro_pooja_id = $orderPooja->id ?? 0;
            $productPoojas->pooja_order_id = $orderPooja->order_id ?? ""; // Fix here: provide default value if null
        } else {
            $productPoojas->suggested_astro_id = "";
            $productPoojas->astro_pooja_id = 0;
            $productPoojas->pooja_order_id = "";
        }
        if (!empty($productPoojas->price) && is_array($productPoojas->price)) {
            foreach ($productPoojas->price as &$priceEntry) {
                $originalPrice = (float) $priceEntry['price'];
                $discountValue = (float) $priceEntry['price_discount'];
                $priceEntry['price_discount'] = $priceEntry['price_discount'] > 0 ? (string) $priceEntry['price_discount'] : (string) $originalPrice;
            }
        }
        return response()->json(['status' => true, 'data' => $productPoojas]);
    }

    //     public function newLaunch(Request $request)
    // {
    //     $productPooja = DB::table('product_poojas')
    //     ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
    //     ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
    //     ->select('product_poojas.*', 'users.avatar as astrologer_image', 'users.name as astrologer_name', 'astrologers.bio as astrologer_bio')
    //     ->where('product_poojas.status', 1)
    //     ->get();
    //     $currentMonth = date('m'); // Get the current month

    //     $filteredPoojas = [];
    //     foreach ($productPooja as $pooja) {
    //         $pooja->price = json_decode($pooja->price, true);
    //         $pooja->activity = "E-Pooja";
    //         $pooja->astrologer_image = url('/uploads/astrologer/' . $pooja->astrologer_image);
    //         if ($pooja->image != null && file_exists(public_path('/uploads/product_pooja/' . $pooja->image))) {
    //             $pooja->image = url('/uploads/product_pooja/' . $pooja->image);
    //         }
    //         // Convert $pooja->time to the desired format
    //         $time = $pooja->time;
    //         $pooja->time = $time; // Assign the formatted time back to the object

    //         // Check if the month of the pooja is the same as the current month
    //         if (date('m', strtotime($pooja->time)) == $currentMonth) {
    //             $filteredPoojas[] = $pooja;
    //         }
    //     }

    //     $products = Product::where('status', 1)
    //                 ->where('product_label',1)
    //                 ->get();

    //     foreach ($products as $product) {
    //         $product->activity = "Product";
    //         $product->heading = json_decode($product->heading, true);
    //         $productimage = json_decode($product->image, true);
    //         foreach($productimage as $pi)
    //         {
    //             if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
    //                 $product->image = url('uploads/product/' . $pi);
    //             }
    //         }
    //         array_push($filteredPoojas, $product); // Append each product directly to $filteredPoojas
    //     }

    //     if (!empty($filteredPoojas)) {
    //         return response()->json(['status' => true, 'data' => $filteredPoojas]);
    //     } else {
    //         return response()->json(['status' => false, 'data' => $filteredPoojas,'message' => 'No data found']);
    //     }
    // }

    public function newLaunch(Request $request)
    {
        $currentMonth = date('m');
        $currentYear = date('Y');

        $productPooja = DB::table('product_poojas')
            ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
            ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
            ->select(
                'product_poojas.id',
                'product_poojas.title',
                'product_poojas.image',
                'product_poojas.time'
                //  'users.avatar as astrologer_image',
                //  'users.name as astrologer_name',
                //  'astrologers.display_name as astrologer_display_name',
                //  'astrologers.bio as astrologer_bio',
                //  DB::raw('AVG(reviews.rate) as rating')
            )
            ->where('product_poojas.status', 1)
            ->whereYear('product_poojas.time', '=', $currentYear)
            ->whereMonth('product_poojas.time', '=', $currentMonth)
            ->where('product_poojas.time', '>=', date('Y-m-d H:i:s'))
            ->groupBy('product_poojas.id', 'users.avatar', 'users.name', 'astrologers.display_name', 'astrologers.bio')
            ->get();

        $filteredPoojas = [];
        foreach ($productPooja as $pooja) {
            // $pooja->price = json_decode($pooja->price, true);
            $pooja->activity = "E-Pooja";
            // $pooja->astrologer_image = url('/uploads/astrologer/' . $pooja->astrologer_image);

            if ($pooja->image != null && file_exists(public_path('/uploads/product_pooja/' . $pooja->image))) {
                $pooja->image = url('/uploads/product_pooja/' . $pooja->image);
            }
            $pooja->product_label = 0;
            $pooja->product_lable_text = "";
            // Convert $pooja->time to the desired format
            $pooja->time = date('Y-m-d H:i:s', strtotime($pooja->time));
            // $pooja->rating = $pooja->rating ? (string) round($pooja->rating, 1) : '0.0';
            // $pooja->astrologer_name = $pooja->astrologer_display_name ?? $pooja->astrologer_name;

            // Check if the month of the pooja is the same as the current month
            if (date('m', strtotime($pooja->time)) == $currentMonth) {
                $filteredPoojas[] = $pooja;
            }
        }

        $products = Product::leftJoin('product_label', 'products.product_label', '=', 'product_label.value')
            ->where('products.status', 1)
            ->where('products.product_label', 1)
            ->select('products.id', 'products.title', 'products.image', 'products.product_label', 'product_label.name as product_lable_text')
            ->get();

        foreach ($products as $product) {
            $product->activity = "Product";
            // $product->heading = json_decode($product->heading, true);
            $productImages = json_decode($product->image, true);
            $product->time = "";
            $product->product_label = (int) $product->product_label ?? 0;
            $product->product_lable_text = $product->product_lable_text ?? "";
            // $product->price = json_decode($product->price, true);
            // Create a new array to hold the images

            foreach ($productImages as $pi) {
                if ($pi != null && file_exists(public_path('/uploads/product/' . $pi))) {
                    $processedImages = url('uploads/product/' . $pi); // Store all valid images in an array
                }
            }

            // Assign the processed images array to the image property
            $product->image = $processedImages;

            // Append each product directly to $filteredPoojas
            array_push($filteredPoojas, $product);
        }

        // $products = Product::where('status', 1)
        //             ->where('product_label', 1)
        //             ->get();

        // foreach ($products as $product) {
        //     $product->activity = "Product";
        //     $product->heading = json_decode($product->heading, true);
        //     $productImages = json_decode($product->image, true);

        //     // Reset the image before processing new ones
        //     $product->image = [];

        //     foreach ($productImages as $pi) {
        //         if ($pi != null && file_exists(public_path('/uploads/product/' . $pi))) {
        //             $product->image[] = url('uploads/product/' . $pi); // Store all images in an array
        //         }
        //     }

        //     array_push($filteredPoojas, $product); // Append each product directly to $filteredPoojas
        // }

        if (!empty($filteredPoojas)) {
            return response()->json(['status' => true, 'data' => $filteredPoojas]);
        } else {
            return response()->json(['status' => false, 'data' => $filteredPoojas, 'message' => 'No data found']);
        }
    }

    public function gift(Request $request)
    {
        if ($request->isMethod('get')) {
            $gifts = Gift::Where('status', 1)->get();
            foreach ($gifts as $gift) {
                if ($gift->image != null && file_exists(public_path() . '/uploads/gift/' . $gift->image)) {
                    $gift->image = url('uploads/gift/' . $gift->image);
                }
            }
            $user_id = $request->input('user_id');

            $wallets = Wallet::where('user_id', $user_id)
                ->where('is_success', 1)
                ->orderBy('id', 'desc')
                ->first();
            // $wallets = Wallet::where('user_id', $user_id)->orderBy('id','DESC')->first();
            return response()->json(['status' => true, 'balance' => $wallets->total_value ?? 0, 'data' => $gifts]);
        }
        // if ($request->isMethod('post')) {
        //     try {
        //         $user_id = $request->input('user_id');
        //         $wallets = Wallet::where('user_id', $user_id)->orderBy('id','DESC')->first();
        //         return response()->json(['status' => true, 'balance' => $wallets->total_value]);
        //     } catch (\Exception $e) {
        //         return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        //     }
        // }
    }

    public function review(Request $request)
    {
        $astrologerIds = User::where('status', 1)
            ->where('id', $request->astrologer_id)
            ->pluck('id');

        $reviews = DB::table('reviews')
            ->join('users', 'reviews.customer_id', '=', 'users.id')
            ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
            ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
            ->whereIn('astrologer_id', $astrologerIds)
            ->where('reviews.status', 1)
            ->orderBy('reviews.id', 'Desc')
            ->get();

        foreach ($reviews as $review) {
            $review->customer_image = url('/uploads/customer/' . $review->customer_image);
            $review->reply = $review->reply ?? "";
        }

        return response()->json([
            'status' => true,
            'data' => $reviews,
        ]);
    }

    public function initiateChat(Request $request)
    {
        $astrologerId = $request->input('astrologer_id');
        $customerId = $request->input('customer_id');

        // if (!$this->hasPreviousInteraction($astrologerId, $customerId)) {
        $this->performAddOneAction($astrologerId);
        Interaction::create([
            'astrologer_id' => $astrologerId,
            'customer_id' => $customerId,
        ]);
        // } else {
        // }

        return response()->json(['status' => true]);
    }

    private function hasPreviousInteraction($astrologerId, $customerId)
    {
        return Interaction::where('astrologer_id', $astrologerId)
            ->where('customer_id', $customerId)
            ->exists();
    }
    private function performAddOneAction($astrologerId)
    {
        $astrologer = Astrologer::where('user_id', $astrologerId)->first();
        // // \Log::info($astrologer);
        if ($astrologer) {
            $lastOrderCount = $astrologer->order_count ?? 0;
            $newOrderCount = $lastOrderCount + 1;
            $astrologer->update(['order_count' => $newOrderCount]);
        }
    }
    public function sendReviewChat(Request $request)
    {
        $rules = [
            'customer_id' => 'required',
            'astrologer_id' => 'required',
            'description' => 'required',
            'rate' => 'required',
            // 'is_like' => 'required',
            'type' => 'required',
            'info_id' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        try {
            $existingAstrologer = Review::where('astrologer_id', $request->astrologer_id)->first();
            $id = $request->id;
            if ($id) {
                // If $id exists, fetch the existing review
                $review = Review::where('info_id', $request->info_id)
                    ->where('id', $id)
                    ->first();
                // Update the review attributes
                $review->update([
                    'info_id' => $request->info_id,
                    'order_id' => $request->order_id,
                    'rate' => $request->rate,
                    'description' => $request->description,
                    'customer_id' => $request->customer_id,
                    'astrologer_id' => $request->astrologer_id,
                    'is_like' => $request->is_like ?? "",
                    'type' => $request->type,
                    'is_hide' => $request->has('is_hide') ? 1 : 0,
                    'status' => 1,
                    'updated_at' => now(), // Use Carbon instance for current time
                ]);
            } else {
                // Create a new review
                $review = Review::create([
                    'info_id' => $request->info_id,
                    'order_id' => $request->order_id,
                    'rate' => $request->rate,
                    'description' => $request->description,
                    'customer_id' => $request->customer_id,
                    'astrologer_id' => $request->astrologer_id,
                    'is_like' => $request->is_like ?? "",
                    'type' => $request->type,
                    'is_hide' => $request->has('is_hide') ? 1 : 0,
                    'status' => 1,
                    'created_at' => now(), // Use Carbon instance for current time
                ]);
            }
            $user = User::where('id', $request->astrologer_id)->first();
            // 'info_id' => $request->info_id,
            $message = $request->has('id') ? 'Review updated successfully!' : 'Review successfully!';
            if ($user != null) {
                if ($user->avatar != null && file_exists(public_path() . '/uploads/astrologer/' . $user->avatar)) {
                    $user->avatar = url('uploads/astrologer/' . $user->avatar);
                } else {
                    $user->avatar = url('uploads/customer/avatar.png');
                }
            }

            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => $review,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,

                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function sendReviewCall(Request $request)
    {
        $rules = [
            'customer_id' => 'required',
            'astrologer_id' => 'required',
            'description' => 'required',
            'rate' => 'required',
            // 'is_like' => 'required',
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
            $existingAstrologer = Review::where('astrologer_id', $request->astrologer_id)->first();

            // $review =  Review::create([
            // 'rate' => $request->input('rate'),
            // 'description' =>  $request->input('description'),
            // 'customer_id' => $request->input('customer_id'),
            // 'astrologer_id' => $request->input('astrologer_id'),
            // 'is_like' => $request->input('is_like'),
            // 'is_hide' => isset($request->is_hide) ? 1 : 0,
            // 'status' => 1,
            // 'created_at' => date('Y-m-d H:i:s')
            // ]);

            $id = $request->id;
            if ($id) {
                // If $id exists, fetch the existing review
                $review = Review::findOrFail($id);
                // Update the review attributes
                $review->update([
                    'order_id' => $request->order_id,
                    'rate' => $request->rate,
                    'description' => $request->description,
                    'customer_id' => $request->customer_id,
                    'astrologer_id' => $request->astrologer_id,
                    'is_like' => $request->is_like ?? "",
                    'type' => $request->type,
                    'is_hide' => $request->has('is_hide') ? 1 : 0,
                    'status' => 1,
                    'updated_at' => now(), // Use Carbon instance for current time
                ]);
            } else {
                // Create a new review
                $review = Review::create([
                    'order_id' => $request->order_id,
                    'rate' => $request->rate,
                    'description' => $request->description,
                    'customer_id' => $request->customer_id,
                    'astrologer_id' => $request->astrologer_id,
                    'is_like' => $request->is_like ?? "",
                    'type' => $request->type,
                    'is_hide' => $request->has('is_hide') ? 1 : 0,
                    'status' => 1,
                    'created_at' => now(), // Use Carbon instance for current time
                ]);
            }

            // // Fetch astrologer details
            // $user = User::find($request->astrologer_id);
            // if ($user) {
            //     $user->avatar = $user->avatar ? url('uploads/astrologer/'.$user->avatar) : url('uploads/customer/avatar.png');
            // }
            $user = User::where('id', $request->astrologer_id)->first();
            if ($user != null) {
                if ($user->avatar != null && file_exists(public_path() . '/uploads/astrologer/' . $user->avatar)) {
                    $user->avatar = url('uploads/astrologer/' . $user->avatar);
                } else {
                    $user->avatar = url('uploads/customer/avatar.png');
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Review  successfully !',
                'data' => $review,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,

                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function recharge(Request $request)
    {
        if ($request->isMethod('get')) {
            $recharge = Recharge::where('status', 1)->get();
            return response()->json(['status' => true, 'recharge' => $recharge]);
        }
        //     if ($request->isMethod('post')) {
        //         try {
        //             $id = $request->input('id');
        //             $recharge = Recharge::where('status', 1)
        //                                 ->where('id', $id)
        //                                 ->first();
        //         if ($recharge) {
        //                 $cashback =  ($recharge->price * ($recharge->discount_percentage / 100));
        //                 $gstAmount =  18; // Calculate GST (18%)
        //                 $gstAmount2 =$recharge->price *$gstAmount/100; // Calculate GST (18%)
        //                 $totalPriceWithGST = $recharge->price + $gstAmount2;
        //                 $payment = PaymentSuccess::create([
        //                     'user_id'           => $request->user_id,
        //                     'recharge_id'       => $recharge->id, // Assuming you want to store the coupon ID
        //                     'transaction_id'    => $request->transaction_id,
        //                     'gst_amount'      => $gstAmount,
        //                     'total_amount'      => $totalPriceWithGST, // Store total amount including GST
        //                     'recharge_amount'   => $request->recharge_amount, // Store recharge amount without GST
        //                     'current_date_time' => date('Y-m-d H:i:s') // Use proper date function or Carbon
        //                 ]);

        //                 return response()->json([
        //                     'status' => true,
        //                     'data' => $payment,
        //                     'recharge' => [
        //                         'id'=> $recharge->id,
        //                         'price' => $recharge->price,
        //                         'discount_percentage' => $recharge->discount_percentage,
        //                         'cashback' => $cashback,
        //                         'gst_amount' => $gstAmount,
        //                         'total_price_with_gst' => $totalPriceWithGST,
        //                     ]
        //                 ]);
        //             }
        //         else {
        //             return response()->json(['status' => false, 'message' => 'Recharge not found for the given id' ]);
        //         }

        //         } catch (\Exception $e) {
        //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        //         }
        // }
    }

    public function coupon(Request $request)
    {
        if ($request->isMethod('get')) {
            $coupon = Coupon::where('status', 1)->get();
            return response()->json(['status' => true, 'coupon' => $coupon]);
        }
    }

    // public function deleteAccount(Request $request)
    // {
    //     $id = $request->input('id');
    //     $user = User::find($id);

    //     if ($user) {
    //         Customer::where('user_id', $id)->delete();
    //         $user->delete();
    //     }

    //     return response()->json(['status' => true]);
    // }

    public function followerList(Request $request)
    {
        $customer_id = $request->input('customer_id');
        $followers = Follower::where('customer_id', $customer_id)
            ->where('status', 1)
            ->orderBy('id', 'DESC')
            ->get();

        $followerDetails = [];
        foreach ($followers as $follower) {
            $user = User::where('id', $follower->astrologer_id)
                ->where('status', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer')
                ->with([
                    'astrologer' => function ($query) use ($follower) {
                        $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'order_count', 'is_online', 'display_name');
                    },
                ])
                ->first();
            if ($user) {
                $user->name = $user->astrologer->display_name ?? $user->name;
                $user->astrologer->display_name = $user->astrologer->display_name ?? "";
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

                $user->astrologer->primary_skill_name_new = Skill::whereIn('id', explode(',', $user->astrologer->primary_skill_id))
                    ->pluck('skill')
                    ->toArray();
                $user->astrologer->all_skill_name_new = Skill::whereIn('id', explode(',', $user->astrologer->all_skill_id))
                    ->pluck('skill')
                    ->toArray();
                $user->astrologer->language_name_new = Language::whereIn('id', explode(',', $user->astrologer->language_id))
                    ->pluck('language')
                    ->toArray();
                $rating = Review::where('astrologer_id', $follower->astrologer_id)->avg('rate');
                $user->astrologer->rating = $rating ?? 0;
                $followerDetails[] = $user;
            }
        }
        return response()->json([
            'status' => true,
            'followerDetails' => $followerDetails,
        ]);
    }

public function followerListId(Request $request)
{
    $customer_id = $request->input('customer_id');

    $astrologerIds = Follower::where('customer_id', $customer_id)
        ->where('status', 1)
        ->orderBy('id', 'DESC')
        ->pluck('astrologer_id')
        ->toArray();

    $followerDetails = User::whereIn('id', $astrologerIds)
        ->where('status', 1)
        ->where('user_type', 1)
        ->where('interview_status', 4)
        ->where('approved', 1)
        ->where('is_complete', 1)
        ->pluck('id')
        ->map(fn($id) => (string) $id) // cast each id to string
        ->values()
        ->toArray();

    return response()->json([
        'status' => true,
        'followerDetails' => $followerDetails,
    ]);
}


    //  public function followerListId(Request $request)
    // {
    //     $customer_id = $request->input('customer_id');
    //     $followers = Follower::where('customer_id', $customer_id)
    //         ->where('status', 1)
    //         ->orderBy('id', 'DESC')
    //         ->get();

    //     $followerDetails = [];
    //     foreach ($followers as $follower) {
    //         $user = User::where('id', $follower->astrologer_id)
    //             ->where('status', 1)
    //             ->where('user_type', 1)
    //             ->where('interview_status', 4)
    //             ->where('approved', 1)
    //             ->where('is_complete', 1)
    //             ->select('id')
    //             ->first();
    //         if ($user) {
    //             $followerDetails[] = $user;
    //         }
    //     }
    //     return response()->json([
    //         'status' => true,
    //         'followerDetails' => $followerDetails,
    //     ]);
    // }
    public function follower(Request $request)
    {
        // Search for an existing follower
        $rules = [
            'customer_id' => 'required',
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
        $customer = User::find($request->customer_id);
        if ($customer->name != '' || $customer->display_name != '') {
            $existingFollower = Follower::where('customer_id', $request->customer_id)
                ->where('astrologer_id', $request->astrologer_id)
                ->first();
            // Check if the follower already exists
            if ($existingFollower) {
                $existingFollower->update([
                    'status' => $request->status,
                ]);
                $follower = $existingFollower; // Set the updated follower
            } else {
                // If no follower exists, create a new one
                $follower = Follower::create([
                    'customer_id' => $request->customer_id,
                    'astrologer_id' => $request->astrologer_id,
                    'status' => $request->status,
                ]);
            }

            // Check if the follower's status is active (1) and send a notification if so
            if ($follower->status == 1) {
                // Retrieve the astrologer's details
                $user = DB::table('users')
                    ->where('id', $follower->astrologer_id)
                    ->where('user_type', 1)
                    ->first();
                $customer = User::find($follower->customer_id);
                // Check if the astrologer exists and has a device token
                if ($user && !empty($user->device_token)) {
                    $name = $customer->name ?? "";
                    $image = $customer->avatar;
                    // Prepare message data with modified title and body
                    $messageData = [
                        'message' => [
                            'token' => $user->device_token,
                            'notification' => [
                                'image' => $image,
                                'title' => "🌟 " . $name . " is now following you ! 🌙",
                                'body' => "Good news! You have a new follower " . $name,
                            ],
                        ],
                    ];

                    // Send the notification
                    $astrologerFCMService = new AstrologerFCMService();
                    $astrologerFCMService->sendMessage($messageData);
                }
            }

            // Return the follower data in the response
            return response()->json(['status' => true, 'follower' => $follower]);
        } else {
            return response()->json(['status' => false, 'message' => 'Complete your profile to follow.']);
        }
    }

    // public function follower(Request $request)
    // {
    //     // Search for an existing follower
    //     $rules = [
    //         'customer_id' => 'required',
    //         'astrologer_id' => 'required',
    //         'status' => 'required',
    //     ];

    //     $validation = Validator::make($request->all(), $rules);

    //     if ($validation->fails()) {

    //         return response()->json([
    //             'status' => false,
    //             'errors' => $validation->errors()
    //         ]);
    //     }

    //     $existingFollower = Follower::where('customer_id', $request->customer_id)
    //         ->where('astrologer_id', $request->astrologer_id)
    //         ->first();

    //     // Check if the follower already exists
    //     if ($existingFollower) {
    //         $existingFollower->update([
    //             'status' => $request->status,
    //         ]);
    //         return response()->json(['status' => true, 'follower' => $existingFollower]);

    //     } else {
    //         // If no follower exists, create a new one
    //         $follower = Follower::create([
    //             'customer_id' => $request->customer_id,
    //             'astrologer_id' => $request->astrologer_id,
    //             'status' => $request->status,
    //         ]);

    //         return response()->json(['status' => true, 'follower' => $follower]);
    //     }

    // }

    public function searchAstrologerJyotishMall(Request $request)
    {
        $name = $request->input('name');

        $astrologerQuery = User::where('status', 1)
            ->where('user_type', 1)
            ->where('interview_status', 4)
            ->where('approved', 1)
            ->where('is_complete', 1)
            ->select('id', 'name', 'label', 'avatar')
            ->with([
                'astrologer' => function ($query) {
                    $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'price', 'discount_price', 'bio', 'is_online', 'order_count');
                },
                'astrologer.gallery' => function ($query) {
                    $query->select('astrologer_id', 'image');
                },
            ]);

        if (!empty($name)) {
            $astrologerQuery->where('name', 'like', "%$name%");
        }

        $astrologers = $astrologerQuery->inRandomOrder()->get();

        $astrologers->each(function ($user) {
            // Format total duration for calls
            $total_duration = Communication::where('astrologer_id', $user->id)
                ->where('type', 'chat')
                ->sum('duration_time');
            $total_duration2 = Communication::where('astrologer_id', $user->id)
                ->where('type', 'call')
                ->sum('duration_time');
            $user->astrologer->total_duration_chat = $total_duration;
            $user->astrologer->total_duration_call = $total_duration2;
            $rating = Review::where('astrologer_id', $user->id)->avg('rate');
            $user->astrologer->rating = $rating ?? 0;

            $ext = "";
            // Calculate modified total

            $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
            if ($number_of_digits > 3) {
                if ($number_of_digits % 2 != 0) {
                    $divider = Helper::divider($number_of_digits - 1);
                } else {
                    $divider = Helper::divider($number_of_digits);
                }
            } else {
                $divider = 1;
            }
            // $number_of_digits = strlen((string) $total_duration2);
            // if ($number_of_digits > 3) {
            //     $divider = 10 ** ((int) ($number_of_digits / 2) * 2); // Calculate divider based on number of digits
            // } else {
            //     $divider = 1; // Set divider to 1 for numbers less than 1000
            // }

            $fraction = $total_duration2 / $divider; // Calculate fraction
            $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits == 4 || $number_of_digits == 5) {
                $ext = "k ";
            } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
                $ext = "L ";
            } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
                $ext = "Cr ";
            }
            // // Check if the fraction is exactly 0.1
            // if ($fraction == 0.1) {
            //     $fraction = 1.0; // Change the fraction to 1.0
            // }

            $formattedTotal = $fraction . " " . $ext . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
            // dd($formattedTotal);

            $ext1 = "";
            // Calculate modified total

            $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
            if ($number_of_digits1 > 3) {
                if ($number_of_digits1 % 2 != 0) {
                    $divider1 = Helper::divider($number_of_digits1 - 1);
                } else {
                    $divider1 = Helper::divider($number_of_digits1);
                }
            } else {
                $divider1 = 1;
            }
            // $number_of_digits1 = strlen((string) $total_duration);
            // if ($number_of_digits1 > 3) {
            //     $divider1 = 10 ** ((int) ($number_of_digits1 / 2) * 2); // Calculate divider based on number of digits
            // } else {
            //     $divider1 = 1; // Set divider to 1 for numbers less than 1000
            // }

            $fraction1 = $total_duration / $divider1; // Calculate fraction
            $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
                $ext1 = "k ";
            } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
                $ext1 = "L ";
            } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
                $ext1 = "Cr ";
            }
            // Check if the fraction is exactly 0.1
            // if ($fraction1 == 0.1) {
            //     $fraction1 = 1.0; // Change the fraction to 1.0
            // }

            $formattedTotal1 = $fraction1 . " " . $ext1 . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_chat = $formattedTotal1;
        });

        $productPoojaQuery = DB::table('product_poojas')
            ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
            ->select('product_poojas.*', 'users.avatar as astrologer_image', 'users.name as astrologer_name', 'astrologers.bio as astrologer_bio')
            ->where('product_poojas.status', 1);

        if (!empty($name)) {
            $productPoojaQuery->where('title', 'like', "%$name%");
        }

        $productPoojas = $productPoojaQuery->get();

        $productsQuery = Product::where('status', 1);

        if (!empty($name)) {
            $productsQuery->where('title', 'like', "%$name%");
        }

        $products = $productsQuery->get();
        // Fix: Change $users to $astrologers
        foreach ($astrologers as $astrologer) {
            $astrologer->astrologer->primary_skill_name = Skill::whereIn('id', explode(',', $astrologer->astrologer->primary_skill_id))
                ->pluck('skill')
                ->implode(',');
            $astrologer->astrologer->all_skill_name = Skill::whereIn('id', explode(',', $astrologer->astrologer->all_skill_id))
                ->pluck('skill')
                ->implode(',');
            $astrologer->astrologer->language_name = Language::whereIn('id', explode(',', $astrologer->astrologer->language_id))
                ->pluck('language')
                ->implode(',');

            $astrologer->astrologer->primary_skill_name_new = Skill::whereIn('id', explode(',', $astrologer->astrologer->primary_skill_id))
                ->pluck('skill')
                ->toArray();
            $astrologer->astrologer->all_skill_name_new = Skill::whereIn('id', explode(',', $astrologer->astrologer->all_skill_id))
                ->pluck('skill')
                ->toArray();
            $astrologer->astrologer->language_name_new = Language::whereIn('id', explode(',', $astrologer->astrologer->language_id))
                ->pluck('language')
                ->toArray();
        }

        $appendedData = [];
        // foreach ($products as $product) {
        //     array_push($appendedData, $product);
        // }

        foreach ($products as $product) {
            $product->activity = "Product";
            $product->heading = json_decode($product->heading, true);
            $productimage = json_decode($product->image, true);
            foreach ($productimage as $pi) {
                if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                    $product->image = url('uploads/product/' . $pi);
                }
            }
            // if ($product->image != null && file_exists(public_path() . '/uploads/product/' . $product->image)) {
            //     $product->image = url('uploads/product/' . $product->image);
            // }
            array_push($appendedData, $product); // Append each product directly to $filteredPoojas
        }

        return response()->json([
            'status' => true,
            'filter' => [
                'astrologers' => $astrologers,
                'products' => $appendedData,
            ],
        ]);
    }

    public function searchAstrologerJyotishMallNew(Request $request)
    {
        $name = $request->input('name');
        // dd($name);
        $astrologerQuery = User::where('status', 1)
            ->where('user_type', 1)
            ->where('interview_status', 4)
            ->where('approved', 1)
            ->where('is_complete', 1)
            ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer', 'display_name')
            ->with([
                'astrologer' => function ($query) {
                    $query
                        ->select(
                            'id',
                            'user_id',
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
                        )
                        ->whereNotNull('astrologers.status_call')
                        ->whereNotNull('astrologers.status_chat')
                        ->whereNotNull('astrologers.status_video');
                },
                'astrologer.gallery' => function ($query) {
                    $query->select('astrologer_id', 'image');
                },
            ]);
        // dd($astrologerQuery);
        if (!empty($name)) {
            $astrologerQuery->where(function ($query) use ($name) {
                $query->where('display_name', 'like', "$name%")->orWhere(function ($subQuery) use ($name) {
                    $subQuery->whereNull('display_name')->where('name', 'like', "$name%");
                });
            });
        }

        $astrologers = $astrologerQuery->inRandomOrder()->get();
        // dd($astrologers);
        $astrologers->each(function ($user) {
            $user->name = $user->astrologer->display_name ?? $user->name;
            $total_duration = Communication::where('astrologer_id', $user->id)
                ->where('type', 'chat')
                ->sum('duration_time');
            $total_duration2 = Communication::where('astrologer_id', $user->id)
                ->where('type', 'call')
                ->sum('duration_time');
            $user->astrologer->total_duration_chat = $total_duration;
            $user->astrologer->total_duration_call = $total_duration2;
            $rating = Review::where('astrologer_id', $user->id)->avg('rate');
            $user->astrologer->rating = $rating ?? 0;
            $user->astrologer->label_text = AstrologerChoice::where('value', $user->label)
                ->pluck('name')
                ->first();
            // dd($user);

            $ext = "";
            // Calculate modified total

            $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
            if ($number_of_digits > 3) {
                if ($number_of_digits % 2 != 0) {
                    $divider = Helper::divider($number_of_digits - 1);
                } else {
                    $divider = Helper::divider($number_of_digits);
                }
            } else {
                $divider = 1;
            }
            // $number_of_digits = strlen((string) $total_duration2);
            // if ($number_of_digits > 3) {
            //     $divider = 10 ** ((int) ($number_of_digits / 2) * 2); // Calculate divider based on number of digits
            // } else {
            //     $divider = 1; // Set divider to 1 for numbers less than 1000
            // }

            $fraction = $total_duration2 / $divider; // Calculate fraction
            $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits == 4 || $number_of_digits == 5) {
                $ext = "k ";
            } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
                $ext = "L ";
            } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
                $ext = "Cr ";
            }
            // // Check if the fraction is exactly 0.1
            // if ($fraction == 0.1) {
            //     $fraction = 1.0; // Change the fraction to 1.0
            // }

            $formattedTotal = $fraction . " " . $ext . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
            // dd($formattedTotal);

            $ext1 = "";
            // Calculate modified total

            $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
            if ($number_of_digits1 > 3) {
                if ($number_of_digits1 % 2 != 0) {
                    $divider1 = Helper::divider($number_of_digits1 - 1);
                } else {
                    $divider1 = Helper::divider($number_of_digits1);
                }
            } else {
                $divider1 = 1;
            }
            // $number_of_digits1 = strlen((string) $total_duration);
            // if ($number_of_digits1 > 3) {
            //     $divider1 = 10 ** ((int) ($number_of_digits1 / 2) * 2); // Calculate divider based on number of digits
            // } else {
            //     $divider1 = 1; // Set divider to 1 for numbers less than 1000
            // }

            $fraction1 = $total_duration / $divider1; // Calculate fraction
            $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
                $ext1 = "k ";
            } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
                $ext1 = "L ";
            } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
                $ext1 = "Cr ";
            }
            // Check if the fraction is exactly 0.1
            // if ($fraction1 == 0.1) {
            //     $fraction1 = 1.0; // Change the fraction to 1.0
            // }

            $formattedTotal1 = $fraction1 . " " . $ext1 . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_chat = $formattedTotal1;
        });

        $productPoojaQuery = DB::table('product_poojas')
            ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
            ->select('product_poojas.*', 'users.avatar as astrologer_image', 'users.name as astrologer_name', 'astrologers.bio as astrologer_bio')
            ->where('product_poojas.status', 1);

        if (!empty($name)) {
            $productPoojaQuery->where('title', 'like', "%$name%");
        }

        $productPoojas = $productPoojaQuery->get();

        $productsQuery = Product::where('status', 1);

        if (!empty($name)) {
            $productsQuery->where('title', 'like', "%$name%");
        }

        $products = $productsQuery->get();
        // Fix: Change $users to $astrologers
        foreach ($astrologers as $astrologer) {
            $astrologer->astrologer->primary_skill_name = Skill::whereIn('id', explode(',', $astrologer->astrologer->primary_skill_id))
                ->pluck('skill')
                ->implode(',');
            $astrologer->astrologer->all_skill_name = Skill::whereIn('id', explode(',', $astrologer->astrologer->all_skill_id))
                ->pluck('skill')
                ->implode(',');
            $astrologer->astrologer->language_name = Language::whereIn('id', explode(',', $astrologer->astrologer->language_id))
                ->pluck('language')
                ->implode(',');

            $astrologer->astrologer->primary_skill_name_new = Skill::whereIn('id', explode(',', $astrologer->astrologer->primary_skill_id))
                ->pluck('skill')
                ->toArray();
            $astrologer->astrologer->all_skill_name_new = Skill::whereIn('id', explode(',', $astrologer->astrologer->all_skill_id))
                ->pluck('skill')
                ->toArray();
            $astrologer->astrologer->language_name_new = Language::whereIn('id', explode(',', $astrologer->astrologer->language_id))
                ->pluck('language')
                ->toArray();
        }

        $appendedData = [];
        // foreach ($products as $product) {
        //     array_push($appendedData, $product);
        // }

        foreach ($products as $product) {
            $product->activity = "Product";
            $product->heading = json_decode($product->heading, true);
            $productimage = $product->image == null ? [] : json_decode($product->image, true);
            foreach ($productimage as $pi) {
                if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                    $product->image = url('uploads/product/' . $pi);
                }
            }
            // if ($product->image != null && file_exists(public_path() . '/uploads/product/' . $product->image)) {
            //     $product->image = url('uploads/product/' . $product->image);
            // }
            array_push($appendedData, $product); // Append each product directly to $filteredPoojas
        }

        return response()->json([
            'status' => true,
            'filter' => [
                'astrologers' => $astrologers,
                'products' => $appendedData,
            ],
        ]);
    }
    public function filterAstrologer(Request $request)
    {
        $query = User::leftjoin('astrologers as ast', 'users.id', '=', 'ast.user_id')
            ->where('users.status', 1)
            ->where('users.user_type', 1)
            ->where('users.interview_status', 4)
            ->select('users.id', 'users.name', 'users.label', 'users.avatar')
            ->with([
                'astrologer' => function ($query) {
                    $query->select('id', 'user_id', 'gender', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'price', 'discount_price', 'bio', 'country', 'gender', 'is_online', 'order_count');
                },
                'astrologer.gallery' => function ($query) {
                    $query->select('astrologer_id', 'image');
                },
            ]);

        // Applying filters
        if ($request->has('skill')) {
            $skill = $request->skill;
            $query->whereHas('astrologer', function ($q) use ($skill) {
                $q->whereIn('all_skill_id', $skill);
            });
        }
        if ($request->has('language')) {
            $language = $request->language;
            $query->whereHas('astrologer', function ($q) use ($language) {
                $q->whereIn('language_id', $language);
            });
        }

        if ($request->has('gender')) {
            $gender = $request->gender;
            if (is_array($gender) && $gender[0] != '') {
                // If the gender parameter is an array, filter by multiple genders
                $query->whereHas('astrologer', function ($q) use ($gender) {
                    $q->whereIn('gender', $gender);
                });
            }
        }

        if ($request->has('country')) {
            $country = $request->country;
            $query->whereHas('astrologer', function ($q) use ($country) {
                $q->whereIn('country', $country);
            });
        }

        if ($request->has('label')) {
            $query->whereIn('label', $request->label);
        }

        if ($request->has('price')) {
            $priceOrder = $request->price == 'high' ? 'DESC' : 'ASC';
            $query->orderBy('ast.price', $priceOrder);
        }

        if ($request->has('experience_year')) {
            $experienceYearOrder = $request->experience_year == 'high' ? 'DESC' : 'ASC';
            // dd($experienceYearOrder);
            $query->orderBy('ast.experience_year', $experienceYearOrder);
        }

        if ($request->has('order')) {
            $order = $request->order == 'high' ? 'DESC' : 'ASC';
            $query->orderBy('ast.order_count', $order);
        }

        if ($request->has('rating')) {
            $rating = $request->rating == 'high' ? 'DESC' : 'ASC';
            $query->orderBy('ast.rating', $rating);
        }

        $users = $query->get();
        $users->each(function ($user) {
            // Format total duration for calls
            $total_duration = Communication::where('astrologer_id', $user->id)
                ->where('type', 'chat')
                ->sum('duration_time');
            $total_duration2 = Communication::where('astrologer_id', $user->id)
                ->where('type', 'call')
                ->sum('duration_time');
            $user->astrologer->total_duration_chat = $total_duration;
            $user->astrologer->total_duration_call = $total_duration2;
            $rating = Review::where('astrologer_id', $user->id)->avg('rate');
            $user->astrologer->rating = $rating ?? 0;
            $ext = "";
            // Calculate modified total

            $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
            if ($number_of_digits > 3) {
                if ($number_of_digits % 2 != 0) {
                    $divider = Helper::divider($number_of_digits - 1);
                } else {
                    $divider = Helper::divider($number_of_digits);
                }
            } else {
                $divider = 1;
            }
            // $number_of_digits = strlen((string) $total_duration2);
            // if ($number_of_digits > 3) {
            //     $divider = 10 ** ((int) ($number_of_digits / 2) * 2); // Calculate divider based on number of digits
            // } else {
            //     $divider = 1; // Set divider to 1 for numbers less than 1000
            // }

            $fraction = $total_duration2 / $divider; // Calculate fraction
            $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits == 4 || $number_of_digits == 5) {
                $ext = "k ";
            } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
                $ext = "L ";
            } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
                $ext = "Cr ";
            }
            // // Check if the fraction is exactly 0.1
            // if ($fraction == 0.1) {
            //     $fraction = 1.0; // Change the fraction to 1.0
            // }

            $formattedTotal = $fraction . " " . $ext . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
            // dd($formattedTotal);

            $ext1 = "";
            // Calculate modified total

            $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
            if ($number_of_digits1 > 3) {
                if ($number_of_digits1 % 2 != 0) {
                    $divider1 = Helper::divider($number_of_digits1 - 1);
                } else {
                    $divider1 = Helper::divider($number_of_digits1);
                }
            } else {
                $divider1 = 1;
            }
            // $number_of_digits1 = strlen((string) $total_duration);
            // if ($number_of_digits1 > 3) {
            //     $divider1 = 10 ** ((int) ($number_of_digits1 / 2) * 2); // Calculate divider based on number of digits
            // } else {
            //     $divider1 = 1; // Set divider to 1 for numbers less than 1000
            // }

            $fraction1 = $total_duration / $divider1; // Calculate fraction
            $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
                $ext1 = "k ";
            } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
                $ext1 = "L ";
            } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
                $ext1 = "Cr ";
            }
            // Check if the fraction is exactly 0.1
            // if ($fraction1 == 0.1) {
            //     $fraction1 = 1.0; // Change the fraction to 1.0
            // }

            $formattedTotal1 = $fraction1 . " " . $ext1 . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_chat = $formattedTotal1;
        });
        foreach ($users as $user) {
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

            $user->astrologer->primary_skill_name_new = Skill::whereIn('id', explode(',', $user->astrologer->primary_skill_id))
                ->pluck('skill')
                ->toArray();
            $user->astrologer->all_skill_name_new = Skill::whereIn('id', explode(',', $user->astrologer->all_skill_id))
                ->pluck('skill')
                ->toArray();
            $user->astrologer->language_name_new = Language::whereIn('id', explode(',', $user->astrologer->language_id))
                ->pluck('language')
                ->toArray();
        }
        // $users = $query->toSql();
        return response()->json([
            'status' => true,
            'astrologers' => $users,
        ]);
    }

    public function astrologerLive(Request $request)
{
    $customer_id = $request->input('customer_id');

    if ($request->isMethod('get')) {
        $astrologerIds = Astrologer::where('is_online', 'like', "%1%")
            ->pluck('id')
            ->toArray();

        $users = User::join('astrologer_lives', 'users.id', '=', 'astrologer_lives.astrologer_id')
            ->where('users.status', 1)
            ->where('users.user_type', 1)
            ->where('users.interview_status', 4)
            ->select(
                'users.id',
                'users.display_name',
                'users.name',
                'users.label',
                'users.avatar',
                'astrologer_lives.id as live_id',
                'astrologer_lives.live_token',
                'astrologer_lives.channel_name'
            )
            ->whereHas('astrologer', function ($query) use ($astrologerIds) {
                $query->whereIn('id', $astrologerIds);
            })
            ->inRandomOrder()
            ->get()
            ->map(function ($user) use ($customer_id) {
                // Merge display_name into name
                $user->name = $user->display_name ?? $user->name;

                // Check if customer is following this astrologer
                $user->following_user = Follower::where('astrologer_id', $user->id)
                    ->where('customer_id', $customer_id)
                    ->where('status', 1)
                    ->exists();

                // Get astrologer price details
                $astrologer = Astrologer::where('user_id', $user->id)->first();

                $user->astrologerList = (object) [
                    'call_price' => $astrologer->call_price ?? null,
                    'call_discount_price' => $astrologer->call_discount_price ?? null,
                    'video_price' => $astrologer->video_price ?? null,
                    'video_discount_price' => $astrologer->video_discount_price ?? null,
                ];

                return $user;
            });

        return response()->json(['status' => true, 'is_online' => $users]);
    }
}

    // public function astrologerLive(Request $request)
    // {
    //     if ($request->isMethod('get')) {
    //         $astrologers = Astrologer::where('is_online', 'like', "%1%")
    //             ->pluck('id')
    //             ->toArray();
    //         $users = User::join('astrologer_lives', 'users.id', '=', 'astrologer_lives.astrologer_id')
    //             ->where('users.status', 1)
    //             ->where('users.user_type', 1)
    //             ->where('users.interview_status', 4)
    //             ->select('users.id', 'users.display_name', 'users.name', 'users.label', 'users.avatar', 'astrologer_lives.id as  live_id', 'astrologer_lives.live_token', 'astrologer_lives.channel_name')
    //             ->whereHas('astrologer', function ($query) use ($astrologers) {
    //                 $query->whereIn('id', $astrologers);
    //             })
    //             ->with([
    //                 'astrologer' => function ($query) {
    //                     $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'price', 'discount_price', 'bio', 'is_online', 'order_count');
    //                 },
    //                 'astrologer.gallery' => function ($query) {
    //                     $query->select('astrologer_id', 'image');
    //                 },
    //             ])
    //             ->inRandomOrder()
    //             ->get();

    //         foreach ($users as $user) {
    //             $user->name = $user->display_name ?? $user->name;
    //         }

    //         return response()->json(['status' => true, 'is_online' => $users]);
    //     }
    //     // if ($request->isMethod('get')) {

    //     //     $astrologers = Astrologer::where('is_online', 'like', "%1%")->pluck('id')->toArray();

    //     //     $users = User::join('astrologer_lives')->where('users', 'astrologer_lives.astrologer_id','=', 'users.id')->where('status', 1)
    //     //     ->where('users.user_type', 1)
    //     //     ->where('users.interview_status', 4)
    //     //     ->select('users.id', 'users.name', 'users.label', 'users.avatar','astrologer_lives.interview_token','astrologer_lives.channelName')
    //     //     ->whereHas('astrologer', function ($query) use ($astrologers) {
    //     //         $query->whereIn('id', $astrologers);
    //     //     })
    //     //     ->with([
    //     //         'astrologer' => function ($query) {
    //     //             $query->select('id','user_id','primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'price', 'discount_price', 'bio','is_online','order_count');
    //     //         },
    //     //         'astrologer.gallery' => function ($query) {
    //     //             $query->select('astrologer_id', 'image');
    //     //         }
    //     //     ])
    //     //     ->inRandomOrder()
    //     //     ->get();
    //     //     return response()->json(['status' => true, 'is_online' => $users]);
    //     // }

    //     // if ($request->isMethod('post')) {
    //     //     try {
    //     //         $id = $request->input('user_id');
    //     //         $is_online_input = $request->input('is_online');

    //     //         $astrologer = Astrologer::where('user_id', $id)->first();
    //     //         if (!$astrologer) {
    //     //             return response()->json(['status' => false, 'message' => 'Astrologer not found']);
    //     //         }

    //     //         $astrologer->update(['is_online' => $is_online_input]);

    //     //         return response()->json([
    //     //             'status' => true,
    //     //             'is_online' => $is_online_input,
    //     //         ]);
    //     //     } catch (\Exception $e) {
    //     //         // Log the exception for debugging
    //     //         // \Log::error('Exception: ' . $e->getMessage());
    //     //         return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //     //     }
    //     // } else {
    //     //     return response()->json(['status' => false, 'message' => 'Invalid request method']);
    //     // }
    // }

    // public function astrologerSimilarList(Request $request) {
    //     if ($request->isMethod('get')) {
    //         $primary_skill_id = $request->input('primary_skill_id');
    //         $primary_skill_id1 = explode(',', $primary_skill_id);

    //         $astrologers = Astrologer::select('id', 'primary_skill_id')->get();

    //         $primary_skill_ids = [];

    //         foreach($astrologers as $astrologer) {
    //             $ids = explode(',', $astrologer->primary_skill_id);
    //             foreach($primary_skill_id1 as $list){
    //                 if (in_array($list, $ids)) {
    //                     $primary_skill_ids[] = $astrologer->id;
    //                 }
    //             }
    //         }

    //         // $astrologers11 = Astrologer::whereIn('id',$primary_skill_ids)->select('id', 'primary_skill_id')->get();

    //         $users = User::where('status', 1)
    //         ->where('user_type', 1)
    //         ->where('interview_status', 4)
    //         ->select('id', 'name', 'label', 'avatar')
    //         ->whereHas('astrologer', function ($query) use ($primary_skill_ids) {
    //             $query->whereIn('id', $primary_skill_ids);
    //         })
    //         ->with([
    //             'astrologer' => function ($query) {
    //                 $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'price', 'discount_price', 'bio', 'is_online','order_count');
    //             },
    //             'astrologer.gallery' => function ($query) {
    //                 $query->select('astrologer_id', 'image');
    //             }
    //         ])
    //         ->inRandomOrder()
    //         ->take(3)
    //         ->get();
    //         $users->each(function ($user) {
    //             // Format total duration for calls
    //             $total_duration = Communication::where('astrologer_id', $user->id)->where('type', 'chat')->sum('duration_time');
    //             $total_duration2 = Communication::where('astrologer_id', $user->id)->where('type', 'call')->sum('duration_time');
    //             $user->astrologer->total_duration_chat = $total_duration;
    //             $user->astrologer->total_duration_call = $total_duration2;
    //             $rating = Review::where('astrologer_id', $user->id)->avg('rate');
    //             $user->astrologer->rating = $rating ?? 0;

    //             $ext="";
    //             // Calculate modified total

    //             $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
    //             if($number_of_digits>3)
    //             {
    //                 if($number_of_digits%2!=0)
    //                     $divider=Helper::divider($number_of_digits-1);
    //                 else
    //                     $divider=Helper::divider($number_of_digits);
    //             }
    //             else
    //             {
    //                 $divider=1;
    //             }
    //             $fraction = $total_duration2 / $divider; // Calculate fraction
    //             $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
    //             // Determine extension based on number of digits
    //             if ($number_of_digits == 4 || $number_of_digits == 5) {
    //                 $ext = "k ";
    //             } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
    //                 $ext = "L ";
    //             } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
    //                 $ext = "Cr ";
    //             }

    //             $formattedTotal = $fraction . " " . $ext .'mins'; // Combine fraction and extension
    //             $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
    //             // dd($formattedTotal);

    //             $ext1="";
    //             // Calculate modified total

    //             $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
    //             if($number_of_digits1>3)
    //             {
    //                 if($number_of_digits1%2!=0)
    //                     $divider1=Helper::divider($number_of_digits1-1);
    //                 else
    //                     $divider1=Helper::divider($number_of_digits1);
    //             }
    //             else
    //             {
    //                 $divider1=1;
    //             }

    //             $fraction1 = $total_duration / $divider1; // Calculate fraction
    //             $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
    //             // Determine extension based on number of digits
    //             if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
    //                 $ext1 = "k ";
    //             } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
    //                 $ext1 = "L ";
    //             } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
    //                 $ext1 = "Cr ";
    //             }

    //             $formattedTotal1 = $fraction1 . " " . $ext1 .'mins'; // Combine fraction and extension
    //             $user->astrologer->total_duration_chat = $formattedTotal1;
    //         });
    //         foreach ($users as $user) {
    //             $primary_skill_name = $user->astrologer->primary_skill_id;
    //             $skills = Skill::whereIn('id', explode(',', $primary_skill_name))->pluck('skill')->toArray();
    //             if (!empty($skills)) {
    //                 $user->astrologer->primary_skill_name = implode(',',$skills);
    //                 }
    //         }
    //         foreach ($users as $user) {
    //             $all_skill_name = $user->astrologer->all_skill_id;
    //             $skills = Skill::whereIn('id', explode(',', $all_skill_name))->pluck('skill')->toArray();
    //             if (!empty($skills)) {
    //                 $user->astrologer->all_skill_name = implode(',',$skills);
    //                 }
    //         }

    //         foreach ($users as $user) {
    //             $language_name = $user->astrologer->language_id;
    //             $languages = Language::whereIn('id', explode(',', $language_name))->pluck('language')->toArray();
    //             if (!empty($languages)) {
    //                 $user->astrologer->language_name = implode(',',$languages);
    //                 }
    //         }
    //     // Check if the count of $users is less than 3
    //     if ($users->count() < 3) {
    //         // Fetch additional data
    //         $additionalUsers = User::where('status', 1)
    //             ->where('user_type', 1)
    //             ->where('interview_status', 4)
    //             ->select('id', 'name', 'label', 'avatar')
    //             ->with([
    //                 'astrologer' => function ($query) {
    //                     $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'price', 'discount_price', 'bio', 'is_online','order_count');
    //                 },
    //                 'astrologer.gallery' => function ($query) {
    //                     $query->select('astrologer_id', 'image');
    //                 }
    //             ])
    //             ->inRandomOrder()
    //             ->take(3 - $users->count())
    //             ->get();
    //     // dd($users);
    //         $users = $users->merge($additionalUsers);
    //             $users->each(function ($user) {
    //                 // Format total duration for calls
    //                 $total_duration = Communication::where('astrologer_id', $user->id)->where('type', 'chat')->sum('duration_time');
    //                 $total_duration2 = Communication::where('astrologer_id', $user->id)->where('type', 'call')->sum('duration_time');
    //                 $user->astrologer->total_duration_chat = $total_duration;
    //                 $user->astrologer->total_duration_call = $total_duration2;
    //                 $rating = Review::where('astrologer_id', $user->id)->avg('rate');
    //                 $user->astrologer->rating = $rating ?? 0;

    //                 $ext="";
    //             // Calculate modified total

    //             $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
    //             if($number_of_digits>3)
    //             {
    //                 if($number_of_digits%2!=0)
    //                     $divider=Helper::divider($number_of_digits-1);
    //                 else
    //                     $divider=Helper::divider($number_of_digits);
    //             }
    //             else
    //             {
    //                 $divider=1;
    //             }
    //             $fraction = $total_duration2 / $divider; // Calculate fraction
    //             $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
    //             // Determine extension based on number of digits
    //             if ($number_of_digits == 4 || $number_of_digits == 5) {
    //                 $ext = "k ";
    //             } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
    //                 $ext = "L ";
    //             } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
    //                 $ext = "Cr ";
    //             }

    //             $formattedTotal = $fraction . " " . $ext .'mins'; // Combine fraction and extension
    //             $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
    //             // dd($formattedTotal);

    //             $ext1="";
    //             // Calculate modified total

    //             $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
    //             if($number_of_digits1>3)
    //             {
    //                 if($number_of_digits1%2!=0)
    //                     $divider1=Helper::divider($number_of_digits1-1);
    //                 else
    //                     $divider1=Helper::divider($number_of_digits1);
    //             }
    //             else
    //             {
    //                 $divider1=1;
    //             }

    //             $fraction1 = $total_duration / $divider1; // Calculate fraction
    //             $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
    //             // Determine extension based on number of digits
    //             if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
    //                 $ext1 = "k ";
    //             } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
    //                 $ext1 = "L ";
    //             } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
    //                 $ext1 = "Cr ";
    //             }

    //             $formattedTotal1 = $fraction1 . " " . $ext1 .'mins'; // Combine fraction and extension
    //             $user->astrologer->total_duration_chat = $formattedTotal1;
    //             }
    //         );

    //             // dd($users);
    //                   foreach ($users as $user) {
    //             $primary_skill_name = $user->astrologer->primary_skill_id;
    //             $skills = Skill::whereIn('id', explode(',', $primary_skill_name))->pluck('skill')->toArray();
    //             if (!empty($skills)) {
    //                 $user->astrologer->primary_skill_name = implode(',',$skills);
    //                 }
    //         }
    //         foreach ($users as $user) {
    //             $all_skill_name = $user->astrologer->all_skill_id;
    //             $skills = Skill::whereIn('id', explode(',', $all_skill_name))->pluck('skill')->toArray();
    //             if (!empty($skills)) {
    //                 $user->astrologer->all_skill_name = implode(',',$skills);
    //                 }
    //         }

    //         foreach ($users as $user) {
    //             $language_name = $user->astrologer->language_id;
    //             $languages = Language::whereIn('id', explode(',', $language_name))->pluck('language')->toArray();
    //             if (!empty($languages)) {
    //                 $user->astrologer->language_name = implode(',',$languages);
    //                 }
    //         }

    //         // Merge additionalUsers with $users

    //     }
    //     // dd($additionalUsers);

    //         return response()->json(['status' => true, 'users' => $users]);
    //     }
    // }

    public function astrologerSimilarList(Request $request)
    {
        if ($request->isMethod('get')) {
            $primary_skill_id = $request->input('primary_skill_id');
            $primary_skill_id1 = explode(',', $primary_skill_id);

            $astrologers = Astrologer::select('id', 'primary_skill_id')->get();

            $primary_skill_ids = [];

            foreach ($astrologers as $astrologer) {
                $ids = explode(',', $astrologer->primary_skill_id);
                foreach ($primary_skill_id1 as $list) {
                    if (in_array($list, $ids)) {
                        $primary_skill_ids[] = $astrologer->id;
                    }
                }
            }

            // $astrologers11 = Astrologer::whereIn('id',$primary_skill_ids)->select('id', 'primary_skill_id')->get();

            $users = User::where('status', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer')
                ->whereHas('astrologer', function ($query) use ($primary_skill_ids) {
                    $query->whereIn('id', $primary_skill_ids);
                })
                ->with([
                    'astrologer' => function ($query) {
                        $query->select(
                            'id',
                            'user_id',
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
                            'display_name'
                        );
                    },
                    'astrologer.gallery' => function ($query) {
                        $query->select('astrologer_id', 'image');
                    },
                ])
                ->inRandomOrder()
                ->take(3)
                ->get();

            $users->each(function ($user) {
                // Format total duration for calls
                $total_duration = Communication::where('astrologer_id', $user->id)
                    ->where('type', 'chat')
                    ->sum('duration_time');
                $total_duration2 = Communication::where('astrologer_id', $user->id)
                    ->where('type', 'call')
                    ->sum('duration_time');
                $user->astrologer->total_duration_chat = $total_duration;
                $user->astrologer->total_duration_call = $total_duration2;
                $rating = Review::where('astrologer_id', $user->id)->avg('rate');
                $user->astrologer->rating = $rating ?? 0;
                $user->astrologer->display_name = $display_name ?? "";

                $ext = "";
                // Calculate modified total

                $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
                if ($number_of_digits > 3) {
                    if ($number_of_digits % 2 != 0) {
                        $divider = Helper::divider($number_of_digits - 1);
                    } else {
                        $divider = Helper::divider($number_of_digits);
                    }
                } else {
                    $divider = 1;
                }
                $fraction = $total_duration2 / $divider; // Calculate fraction
                $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
                // Determine extension based on number of digits
                if ($number_of_digits == 4 || $number_of_digits == 5) {
                    $ext = "k ";
                } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
                    $ext = "L ";
                } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
                    $ext = "Cr ";
                }

                $formattedTotal = $fraction . " " . $ext . 'mins'; // Combine fraction and extension
                $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
                // dd($formattedTotal);

                $ext1 = "";
                // Calculate modified total

                $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
                if ($number_of_digits1 > 3) {
                    if ($number_of_digits1 % 2 != 0) {
                        $divider1 = Helper::divider($number_of_digits1 - 1);
                    } else {
                        $divider1 = Helper::divider($number_of_digits1);
                    }
                } else {
                    $divider1 = 1;
                }

                $fraction1 = $total_duration / $divider1; // Calculate fraction
                $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
                // Determine extension based on number of digits
                if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
                    $ext1 = "k ";
                } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
                    $ext1 = "L ";
                } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
                    $ext1 = "Cr ";
                }

                $formattedTotal1 = $fraction1 . " " . $ext1 . 'mins'; // Combine fraction and extension
                $user->astrologer->total_duration_chat = $formattedTotal1;
            });
            foreach ($users as $user) {
                $primary_skill_name = $user->astrologer->primary_skill_id;
                $skills = Skill::whereIn('id', explode(',', $primary_skill_name))
                    ->pluck('skill')
                    ->toArray();
                if (!empty($skills)) {
                    $user->astrologer->primary_skill_name = implode(',', $skills);
                }
            }
            foreach ($users as $user) {
                $all_skill_name = $user->astrologer->all_skill_id;
                $skills = Skill::whereIn('id', explode(',', $all_skill_name))
                    ->pluck('skill')
                    ->toArray();
                if (!empty($skills)) {
                    $user->astrologer->all_skill_name = implode(',', $skills);
                }
            }

            foreach ($users as $user) {
                $language_name = $user->astrologer->language_id;
                $languages = Language::whereIn('id', explode(',', $language_name))
                    ->pluck('language')
                    ->toArray();
                if (!empty($languages)) {
                    $user->astrologer->language_name = implode(',', $languages);
                }
            }
            // Check if the count of $users is less than 3
            if ($users->count() < 3) {
                // Fetch additional data
                $additionalUsers = User::where('status', 1)
                    ->where('user_type', 1)
                    ->where('interview_status', 4)
                    ->where('approved', 1)
                    ->where('is_complete', 1)
                    ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer')
                    ->with([
                        'astrologer' => function ($query) {
                            $query->select(
                                'id',
                                'user_id',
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
                                'display_name'
                            );
                        },
                        'astrologer.gallery' => function ($query) {
                            $query->select('astrologer_id', 'image');
                        },
                    ])
                    ->inRandomOrder()
                    ->take(3 - $users->count())
                    ->get();
                // dd($users);
                $users = $users->merge($additionalUsers);
                $users->each(function ($user) {
                    // Format total duration for calls
                    $total_duration = Communication::where('astrologer_id', $user->id)
                        ->where('type', 'chat')
                        ->sum('duration_time');
                    $total_duration2 = Communication::where('astrologer_id', $user->id)
                        ->where('type', 'call')
                        ->sum('duration_time');
                    $user->astrologer->total_duration_chat = $total_duration;
                    $user->astrologer->total_duration_call = $total_duration2;
                    $rating = Review::where('astrologer_id', $user->id)->avg('rate');
                    $user->astrologer->rating = $rating ?? 0;

                    $ext = "";
                    // Calculate modified total

                    $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
                    if ($number_of_digits > 3) {
                        if ($number_of_digits % 2 != 0) {
                            $divider = Helper::divider($number_of_digits - 1);
                        } else {
                            $divider = Helper::divider($number_of_digits);
                        }
                    } else {
                        $divider = 1;
                    }
                    $fraction = $total_duration2 / $divider; // Calculate fraction
                    $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
                    // Determine extension based on number of digits
                    if ($number_of_digits == 4 || $number_of_digits == 5) {
                        $ext = "k ";
                    } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
                        $ext = "L ";
                    } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
                        $ext = "Cr ";
                    }

                    $formattedTotal = $fraction . " " . $ext . 'mins'; // Combine fraction and extension
                    $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
                    // dd($formattedTotal);

                    $ext1 = "";
                    // Calculate modified total

                    $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
                    if ($number_of_digits1 > 3) {
                        if ($number_of_digits1 % 2 != 0) {
                            $divider1 = Helper::divider($number_of_digits1 - 1);
                        } else {
                            $divider1 = Helper::divider($number_of_digits1);
                        }
                    } else {
                        $divider1 = 1;
                    }

                    $fraction1 = $total_duration / $divider1; // Calculate fraction
                    $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
                    // Determine extension based on number of digits
                    if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
                        $ext1 = "k ";
                    } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
                        $ext1 = "L ";
                    } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
                        $ext1 = "Cr ";
                    }

                    $formattedTotal1 = $fraction1 . " " . $ext1 . 'mins'; // Combine fraction and extension
                    $user->astrologer->total_duration_chat = $formattedTotal1;
                });

                // dd($users);
                foreach ($users as $user) {
                    $primary_skill_name = $user->astrologer->primary_skill_id;
                    $skills = Skill::whereIn('id', explode(',', $primary_skill_name))
                        ->pluck('skill')
                        ->toArray();
                    if (!empty($skills)) {
                        $user->astrologer->primary_skill_name = implode(',', $skills);
                    }
                }
                foreach ($users as $user) {
                    $all_skill_name = $user->astrologer->all_skill_id;
                    $skills = Skill::whereIn('id', explode(',', $all_skill_name))
                        ->pluck('skill')
                        ->toArray();
                    if (!empty($skills)) {
                        $user->astrologer->all_skill_name = implode(',', $skills);
                    }
                }

                foreach ($users as $user) {
                    $language_name = $user->astrologer->language_id;
                    $languages = Language::whereIn('id', explode(',', $language_name))
                        ->pluck('language')
                        ->toArray();
                    if (!empty($languages)) {
                        $user->astrologer->language_name = implode(',', $languages);
                    }
                }

                // Merge additionalUsers with $users
            }
            // dd($additionalUsers);

            return response()->json(['status' => true, 'users' => $users]);
        }
    }
    // public function astrologerSimilarListNew(Request $request)
    // {
    //     if ($request->isMethod('get')) {
    //         $primary_skill_id = $request->input('primary_skill_id');
    //         $primary_skill_id1 = explode(',', $primary_skill_id);

    //         $astrologers = Astrologer::select('id', 'primary_skill_id')->get();

    //         $primary_skill_ids = [];

    //         foreach ($astrologers as $astrologer) {
    //             $ids = explode(',', $astrologer->primary_skill_id);
    //             foreach ($primary_skill_id1 as $list) {
    //                 if (in_array($list, $ids)) {
    //                     $primary_skill_ids[] = $astrologer->id;
    //                 }
    //             }
    //         }

    //         // $astrologers11 = Astrologer::whereIn('id',$primary_skill_ids)->select('id', 'primary_skill_id')->get();

    //         $users = User::where('status', 1)
    //             ->where('user_type', 1)
    //             ->where('interview_status', 4)
    //             ->where('approved', 1)
    //             ->where('is_complete', 1)
    //             ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer','display_name')
    //             ->whereHas('astrologer', function ($query) use ($primary_skill_ids) {
    //                 $query->whereIn('id', $primary_skill_ids);
    //             })
    //             ->with([
    //                 'astrologer' => function ($query) {
    //                 $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'bio', 'free_chat', 'order_count', 'is_online', 'chat_price', 'chat_discount_price', 'call_price', 'call_discount_price', 'video_price', 'video_discount_price', 'display_name', 'status_call', 'status_chat', 'status_video')
    //                 ->whereNotNull('astrologers.status_call')
    //                 ->whereNotNull('astrologers.status_chat')
    //                 ->whereNotNull('astrologers.status_video')
    //                 ->Where('astrologers.status_chat',1);
    //                 },

    //             ])
    //             ->inRandomOrder()
    //             ->take(3)
    //             ->get();

    //         // Check if the count of $users is less than 3
    //         if ($users->count() < 3) {
    //             // Fetch additional data
    //             $additionalUsers = User::where('status', 1)
    //                 ->where('user_type', 1)
    //                 ->where('interview_status', 4)
    //                 ->where('approved', 1)
    //                 ->where('is_complete', 1)
    //                 ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer','display_name')
    //                 ->with([
    //                     'astrologer' => function ($query) {
    //                         $query->select('id', 'user_id', 'is_online', 'chat_price', 'chat_discount_price', 'call_price', 'call_discount_price', 'video_price', 'video_discount_price', 'display_name','status_chat')
    //                         ->whereNotNull('astrologers.status_call')
    //                         ->whereNotNull('astrologers.status_chat')
    //                         ->whereNotNull('astrologers.status_video')
    //                         ->Where('astrologers.status_chat',1);
    //                     },

    //                 ])
    //                 ->inRandomOrder()
    //                 ->take(3 - $users->count())
    //                 ->get();
    //             $users = $users->merge($additionalUsers);

    //         }
    //         $users = $users->map(function ($user) {
    //             $user->is_online_astrologer = $user->astrologer->status_chat ?? "";
    //             $user->name = $user->display_name ?? $user->name;
    //             $user->astrologer->display_name = $user->astrologer->display_name ?? "";

    //             $user->astrologer->label_text = AstrologerChoice::where('value', $user->label)->pluck('name')->first();
    //             return $user;
    //         });

    //         return response()->json(['status' => true, 'users' => $users]);
    //     }
    // }
    public function astrologerSimilarListNew(Request $request)
    {
        if ($request->isMethod('get')) {
            $primary_skill_id = $request->input('primary_skill_id');
            $primary_skill_id1 = explode(',', $primary_skill_id);

            $astrologers = Astrologer::select('id', 'primary_skill_id')->get();

            $primary_skill_ids = [];

            foreach ($astrologers as $astrologer) {
                $ids = explode(',', $astrologer->primary_skill_id);
                foreach ($primary_skill_id1 as $list) {
                    if (in_array($list, $ids)) {
                        $primary_skill_ids[] = $astrologer->id;
                    }
                }
            }

            $users = User::where('status', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer', 'display_name')
                ->whereHas('astrologer', function ($query) use ($primary_skill_ids) {
                    $query->whereIn('id', $primary_skill_ids);
                })
                ->with([
                    'astrologer' => function ($query) {
                        $query
                            ->select(
                                'id',
                                'user_id',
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
                            )
                            ->whereNotNull('astrologers.status_call')
                            ->whereNotNull('astrologers.status_chat')
                            ->whereNotNull('astrologers.status_video');
                        // ->Where('astrologers.status_chat', 1)
                        // ->orWhere('astrologers.status_call', 1)
                        // ->orWhere('astrologers.status_video', 1);
                    },
                ])
                ->inRandomOrder()
                ->take(3)
                ->get();

            // Check if the count of $users is less than 3
            if ($users->count() < 3) {
                // Fetch additional data
                $additionalUsers = User::where('status', 1)
                    ->where('user_type', 1)
                    ->where('interview_status', 4)
                    ->where('approved', 1)
                    ->where('is_complete', 1)
                    ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer', 'display_name')
                    ->with([
                        'astrologer' => function ($query) {
                            $query->select('id', 'user_id', 'is_online', 'chat_price', 'chat_discount_price', 'call_price', 'call_discount_price', 'video_price', 'video_discount_price', 'display_name', 'status_chat');
                        },
                    ])
                    ->inRandomOrder()
                    ->take(3 - $users->count())
                    ->get();
                $users = $users->merge($additionalUsers);
            }

            $users = $users->map(function ($user) {
                if ($user->astrologer) {
                    // $user->is_online_astrologer = $user->astrologer->status_chat ?? "";
                    $user->name = $user->display_name ?? $user->name;
                    $user->astrologer->display_name = $user->astrologer->display_name ?? "";
                    // $user->astrologer->chat_price = $user->astrologer->chat_price ?? $user->astrologer->chat_discount_price;
                    // $user->astrologer->call_price = $user->astrologer->call_price ?? $user->astrologer->call_discount_price;
                    // $user->astrologer->video_price = $user->astrologer->video_price ?? $user->astrologer->video_discount_price;
                    $user->astrologer->label_text = AstrologerChoice::where('value', $user->label)
                        ->pluck('name')
                        ->first();
                }
                return $user;
            });

            return response()->json(['status' => true, 'users' => $users]);
        }
    }

    public function astrologerProductList(Request $request)
    {
        try {
            $product_id = $request->input('product_id');

            // Step 1: Fetch communication IDs associated with the product
            $astrologerProductList = AstroProduct::where('product_id', $product_id)->pluck('astrologer_id');

            // Step 2: Fetch users (astrologers) based on communication IDs
            $users = User::whereIn('id', $astrologerProductList)
                ->where('status', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer')
                ->with([
                    'astrologer' => function ($query) {
                        $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'bio', 'free_chat', 'order_count', 'is_online', 'display_name');
                    },
                    'astrologer.gallery' => function ($query) {
                        $query->select('astrologer_id', 'image');
                    },
                ])
                ->inRandomOrder()
                ->get();

            // Step 3: Associate product details with each astrologer
            foreach ($users as $user) {
                $user->name = $user->astrologer->display_name ?? $user->name;
                $user->astrologer->display_name = $user->astrologer->display_name ?? $user->name;
                $astrologer = $user->astrologer;
                $astrologer->product_id = $product_id;
                $rating = Review::where('astrologer_id', $user->id)->avg('rate');
                $user->astrologer->rating = (float) number_format($rating, 2) ?? 0;
                $astrologer->label_text = AstrologerChoice::where('value', $user->label)
                    ->pluck('name')
                    ->first(); // Fetch price and discount_price for each astrologer
                $astroProduct = AstroProduct::where('astrologer_id', $astrologer->user_id)
                    ->where('product_id', $product_id)
                    ->first();
                if ($astroProduct) {
                    $astrologer->price = $astroProduct->price;
                    $astrologer->discount_price = $astroProduct->discount_price;
                } else {
                    $astrologer->price = 0;
                    $astrologer->discount_price = 0;
                }
            }

            foreach ($users as $user) {
                $primary_skill_name = $user->astrologer->primary_skill_id;
                $skills = Skill::whereIn('id', explode(',', $primary_skill_name))
                    ->pluck('skill')
                    ->toArray();
                if (!empty($skills)) {
                    $user->astrologer->primary_skill_name = implode(',', $skills);
                }
            }
            foreach ($users as $user) {
                $all_skill_name = $user->astrologer->all_skill_id;
                $skills = Skill::whereIn('id', explode(',', $all_skill_name))
                    ->pluck('skill')
                    ->toArray();
                if (!empty($skills)) {
                    $user->astrologer->all_skill_name = implode(',', $skills);
                }
            }

            foreach ($users as $user) {
                $language_name = $user->astrologer->language_id;
                $languages = Language::whereIn('id', explode(',', $language_name))
                    ->pluck('language')
                    ->toArray();
                if (!empty($languages)) {
                    $user->astrologer->language_name = implode(',', $languages);
                }
            }

            return response()->json([
                'status' => true,
                'astrologers' => $users,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Operation failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function recentSearch(Request $request)
    {
        $userId = $request->input('customer_id');
        $astrologerId = $request->input('astrologer_id');
        $productId = $request->input('product_id');
        $productPoojaId = $request->input('product_pooja_id');

        // Initialize the query to select recent list entries
        $existingRecentList = RecentList::select('recent_lists.*')->where('customer_id', $userId);

        // Check if any of the parameters are provided in the request
        if ($request->has('product_pooja_id') && !empty($request->get('product_pooja_id'))) {
            $existingRecentList->where('product_pooja_id', $productPoojaId);
        }
        if ($request->has('product_id') && !empty($request->get('product_id'))) {
            $existingRecentList->where('product_id', $productId);
        }
        if ($request->has('astrologer_id') && !empty($request->get('astrologer_id'))) {
            $existingRecentList->where('astrologer_id', $astrologerId);
        }

        // Retrieve the first matching recent list entry
        $existingRecentList = $existingRecentList->first();

        if ($existingRecentList) {
            // If the entry already exists, return a response indicating that it already exists
            return response()->json([
                'status' => false,
                'message' => 'Recent list entry already exists for this.',
            ]);
        } else {
            // If the entry doesn't exist, create a new one
            $recentList = RecentList::create([
                'customer_id' => $userId,
                'astrologer_id' => $astrologerId,
                'product_id' => $productId,
                'product_pooja_id' => $productPoojaId,
            ]);

            return response()->json(['status' => true, 'RecentList' => $recentList]);
        }
    }

    public function deleteRecentSearch(Request $request)
    {
        $userId = $request->input('customer_id');
        $astrologerId = $request->input('astrologer_id');
        $productId = $request->input('product_id');
        $productPoojaId = $request->input('product_pooja_id');
        // if($request->is_all == 1){
        //      // Delete recent searches where customer_id matches and at least one condition is met
        //      $deletedWithConditions = RecentList::where('customer_id', $userId)
        //      ->where(function ($query) use ($astrologerId, $productId, $productPoojaId) {
        //          $query->where('astrologer_id', $astrologerId)
        //                ->orWhere('product_id', $productId)
        //                ->orWhere('product_pooja_id', $productPoojaId);
        //      })
        //      ->where('seen', 1)
        //      ->delete();

        // }else{
        // Initialize the query to select recent list entries
        $existingRecentList = RecentList::where('customer_id', $userId);

        // Check if any of the parameters are provided in the request
        if ($request->has('product_pooja_id') && !empty($request->input('product_pooja_id'))) {
            $existingRecentList->where('product_pooja_id', $productPoojaId);
        }
        if ($request->has('product_id') && !empty($request->input('product_id'))) {
            $existingRecentList->where('product_id', $productId);
        }
        if ($request->has('astrologer_id') && !empty($request->input('astrologer_id'))) {
            $existingRecentList->where('astrologer_id', $astrologerId);
        }

        // Delete recent searches where customer_id matches and the specified conditions
        $existingRecentList->delete();

        // }
        return response()->json(['status' => true]);
    }

    public function astrologerRecentListold(Request $request)
    {
        $user_id = $request->input('user_id');
        $product_id = $request->input('product_id');
        $astrologer_ids = RecentList::where('customer_id', $user_id)
            ->whereNotNull('astrologer_id')
            ->pluck('astrologer_id');

        $users = User::whereIn('id', $astrologer_ids)
            ->where('status', 1)
            ->where('user_type', 1)
            ->where('interview_status', 4)
            ->where('approved', 1)
            ->where('is_complete', 1)
            ->select('id', 'name', 'label', 'avatar', 'is_online as is_online_astrologer')
            ->with([
                'astrologer' => function ($query) {
                    $query->select(
                        'id',
                        'user_id',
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
                        'display_name'
                    );
                },
                'astrologer.gallery' => function ($query) {
                    $query->select('astrologer_id', 'image');
                },
            ])
            ->inRandomOrder()
            ->get();

        $communicationIds = Communication::where('astrologer_id', $user_id)
            ->pluck('astrologer_id')
            ->toArray();

        $users->each(function ($user) use ($communicationIds, $user_id) {
            $user->astrologer->free_chat = in_array($user->id, $communicationIds) ? 0 : 1;
            $total_duration = Communication::where('astrologer_id', $user->id)
                ->where('type', 'chat')
                ->sum('duration_time');
            $total_duration2 = Communication::where('astrologer_id', $user->id)
                ->where('type', 'call')
                ->sum('duration_time');
            $user->astrologer->total_duration_chat = $total_duration;
            $user->astrologer->total_duration_call = $total_duration2;
            $rating = Review::where('astrologer_id', $user->id)->avg('rate');
            $user->astrologer->rating = number_format($rating, 2) ?? 0;
            $user->name = $user->astrologer->display_name ?? $user->name;
            $user->astrologer->display_name = $user->astrologer->display_name ?? "";
            $ext = "";
            // Calculate modified total

            $number_of_digits = Helper::count_digit($total_duration2); //this is call :)
            if ($number_of_digits > 3) {
                if ($number_of_digits % 2 != 0) {
                    $divider = Helper::divider($number_of_digits - 1);
                } else {
                    $divider = Helper::divider($number_of_digits);
                }
            } else {
                $divider = 1;
            }
            // $number_of_digits = strlen((string) $total_duration2);
            // if ($number_of_digits > 3) {
            //     $divider = 10 ** ((int) ($number_of_digits / 2) * 2); // Calculate divider based on number of digits
            // } else {
            //     $divider = 1; // Set divider to 1 for numbers less than 1000
            // }

            $fraction = $total_duration2 / $divider; // Calculate fraction
            $fraction = number_format($fraction, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits == 4 || $number_of_digits == 5) {
                $ext = "k ";
            } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
                $ext = "L ";
            } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
                $ext = "Cr ";
            }

            $formattedTotal = $fraction . " " . $ext . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_call = $formattedTotal; // Assign formatted total to user's astrologer
            // dd($formattedTotal);

            $ext1 = "";
            // Calculate modified total

            $number_of_digits1 = Helper::count_digit($total_duration); //this is call :)
            if ($number_of_digits1 > 3) {
                if ($number_of_digits1 % 2 != 0) {
                    $divider1 = Helper::divider($number_of_digits1 - 1);
                } else {
                    $divider1 = Helper::divider($number_of_digits1);
                }
            } else {
                $divider1 = 1;
            }

            $fraction1 = $total_duration / $divider1; // Calculate fraction
            $fraction1 = number_format($fraction1, 1); // Format fraction to 2 decimal places
            // Determine extension based on number of digits
            if ($number_of_digits1 == 4 || $number_of_digits1 == 5) {
                $ext1 = "k ";
            } elseif ($number_of_digits1 == 6 || $number_of_digits1 == 7) {
                $ext1 = "L ";
            } elseif ($number_of_digits1 == 8 || $number_of_digits1 == 9) {
                $ext1 = "Cr ";
            }

            $formattedTotal1 = $fraction1 . " " . $ext1 . 'mins'; // Combine fraction and extension
            $user->astrologer->total_duration_chat = $formattedTotal1;
        });

        foreach ($users as $user) {
            $user->astrologer->label_text = AstrologerChoice::where('value', $user->label)
                ->pluck('name')
                ->first();
        }

        foreach ($users as $user) {
            $primary_skill_name = $user->astrologer->primary_skill_id;
            $skills = Skill::whereIn('id', explode(',', $primary_skill_name))
                ->pluck('skill')
                ->toArray();
            if (!empty($skills)) {
                $user->astrologer->primary_skill_name = implode(',', $skills);
            }
        }
        foreach ($users as $user) {
            $all_skill_name = $user->astrologer->all_skill_id;
            $skills = Skill::whereIn('id', explode(',', $all_skill_name))
                ->pluck('skill')
                ->toArray();
            if (!empty($skills)) {
                $user->astrologer->all_skill_name = implode(',', $skills);
            }
        }

        foreach ($users as $user) {
            $language_name = $user->astrologer->language_id;
            $languages = Language::whereIn('id', explode(',', $language_name))
                ->pluck('language')
                ->toArray();
            if (!empty($languages)) {
                $user->astrologer->language_name = implode(',', $languages);
            }
        }

        $reviews = DB::table('reviews')
            ->join('users', 'reviews.customer_id', '=', 'users.id')
            ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
            ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
            ->whereIn('astrologer_id', $users->pluck('id'))
            ->where('reviews.status', 1)
            ->get();

        foreach ($users as $user) {
            $user->astrologer->reviews = $reviews->where('astrologer_id', $user->id)->toArray();
        }

        foreach ($users as $user) {
            foreach ($user->astrologer->reviews as $review) {
                $review->customer_image = url('/uploads/customer/' . $review->customer_image);
                $review->reply = $review->reply ?? "";
            }
        }

        $product_ids = RecentList::where('customer_id', $user_id)
            ->whereNotNull('product_pooja_id')
            ->pluck('product_pooja_id');

        $productPooja = DB::table('product_poojas')
            ->join('users', 'product_poojas.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'product_poojas.astrologer_id', '=', 'astrologers.user_id')
            ->select('product_poojas.*', 'users.avatar as astrologer_image', 'users.name as astrologer_name', 'astrologers.bio as astrologer_bio')
            ->where('product_poojas.status', 1)
            ->whereIn('product_poojas.id', $product_ids)
            ->get();
        $currentMonth = date('m'); // Get the current month

        $filteredPoojas = [];
        foreach ($productPooja as $pooja) {
            $pooja->price = json_decode($pooja->price, true);
            $pooja->activity = "E-Pooja";
            $pooja->astrologer_image = url('/uploads/astrologer/' . $pooja->astrologer_image);
            if ($pooja->image != null && file_exists(public_path('/uploads/product_pooja/' . $pooja->image))) {
                $pooja->image = url('/uploads/product_pooja/' . $pooja->image);
            }
            // Convert $pooja->time to the desired format
            $time = date("Y-m-d H:i:s A", strtotime($pooja->time));
            $pooja->time = $time; // Assign the formatted time back to the object

            // Check if the month of the pooja is the same as the current month
            if (date('m', strtotime($pooja->time)) == $currentMonth) {
                $filteredPoojas[] = $pooja;
            }
        }

        $product_ids1 = RecentList::where('customer_id', $user_id)
            ->whereNotNull('product_id')
            ->pluck('product_id');
        $products = Product::where('status', 1)
            // ->where('product_label',1)
            ->whereIn('id', $product_ids1)
            ->get();
        // dd($products);
        foreach ($products as $product) {
            $product->activity = "Product";
            $product->heading = json_decode($product->heading, true);
            $productimage = json_decode($product->image, true);
            foreach ($productimage as $pi) {
                if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                    $product->image = url('uploads/product/' . $pi);
                }
            }
            // if ($product->image != null && file_exists(public_path() . '/uploads/product/' . $product->image)) {
            //     $product->image = url('uploads/product/' . $product->image);
            // }
            // array_push($filteredPoojas, $product); // Append each product directly to $filteredPoojas
        }

        return response()->json([
            'status' => true,
            'astrologers' => $users,
            'poojaProduct' => $filteredPoojas,
            'products' => $products,
        ]);
    }

    public function astrologerRecentList(Request $request)
    {
        $user_id = $request->input('user_id');
        $product_id = $request->input('product_id');

        // Fetch astrologer IDs based on user
        $astrologer_ids = RecentList::where('customer_id', $user_id)
            ->whereNotNull('astrologer_id')
            ->pluck('astrologer_id');

        // Fetch astrologers based on the fetched IDs
        $users = User::whereIn('id', $astrologer_ids)
            ->where('status', 1)
            ->where('user_type', 1)
            ->where('interview_status', 4)
            ->where('approved', 1)
            ->where('is_complete', 1)
            ->select('id', 'name','display_name', 'label', 'avatar', 'is_online as is_online_astrologer')
            ->with([
                'astrologer' => function ($query) {
                    $query->select('user_id', 'display_name');
                },
            ])
            ->get();

        $usersArray = [];

        $users->each(function ($user) use (&$usersArray) {
            $user->name = $user->display_name ?? $user->name;
            $user->display_name = $user->display_name ?? "";
            $user->label_text = AstrologerChoice::where('value', $user->label)
                ->pluck('name')
                ->first();

            // Add this astrologer to the users array
            $usersArray[] = [
                'id' => $user->id ?? "",
                'name' => $user->name ?? "",
                'label' => $user->label ?? "",
                'avatar' => $user->avatar ?? "",
                'is_online_astrologer' => $user->is_online_astrologer ?? "",
                'label_text' => $user->label_text ?? "",
            ];
        });

        // Fetch pooja products
        $product_ids = RecentList::where('customer_id', $user_id)
            ->whereNotNull('product_pooja_id')
            ->pluck('product_pooja_id');

        $productPooja = DB::table('product_poojas')
            ->where('status', 1)
            ->whereIn('id', $product_ids)
            ->select('id', 'title', 'image')
            ->get();

        $filteredPoojas = [];
        foreach ($productPooja as $pooja) {
            $pooja->activity = "E-Pooja";
            $pooja->product_label = "";
            $pooja->product_lable_text = "";
            if ($pooja->image != null && file_exists(public_path('/uploads/product_pooja/' . $pooja->image))) {
                $pooja->image = url('/uploads/product_pooja/' . $pooja->image);
            }
            $filteredPoojas[] = $pooja;
        }

        // Fetch regular products
        $product_ids1 = RecentList::where('customer_id', $user_id)
            ->whereNotNull('product_id')
            ->pluck('product_id');

        $products = Product::leftJoin('product_label', 'products.product_label', '=', 'product_label.value')
            ->whereIn('products.id', $product_ids1)
            ->where('products.status', 1)
            ->select('products.id', 'products.title', 'products.image', 'products.product_label', 'product_label.name as product_lable_text')
            ->get();

        foreach ($products as $product) {
            $product->activity = "Product";
            $productimage = json_decode($product->image, true);
            foreach ($productimage as $pi) {
                if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                    $product->image = url('uploads/product/' . $pi);
                }
            }
        }

        return response()->json([
            'status' => true,
            'astrologers' => $usersArray, // Corrected to return the array of astrologers
            'poojaProduct' => $filteredPoojas,
            'products' => $products,
        ]);
    }
}
