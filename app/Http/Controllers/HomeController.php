<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Skill;
use App\Models\City;
use App\Models\State;
use App\Models\Income;
use App\Models\Astrologer;
use App\Models\PaymentSuccess;
use App\Models\Communication;
use App\Models\Recharge;
use App\Models\Coupon;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use NumberFormatter;
use Illuminate\Http\Request;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
use App\Models\Notification;
class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:view dashboard');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $users = User::where('is_complete',1)->count();
        $skills = Skill::count();
        $languages = Language::count();
        $states = State::count();
        $notification  = Notification::where('is_seen',0)->OrderBy('id','desc')->get();
        $call = Communication::where('order_count',1)->where('type','call')->count();
        $chat = Communication::where('order_count',1)->where('type','chat')->count();
        $total = Wallet::where('is_success', 1)
        ->where('payment_type', 'debit')
        ->where('is_miss_call',0)
        ->where('is_penalty',0)
        ->where('is_withdrawal',0)
        ->get()
        ->reduce(function ($carry, $wallet) {
            return $carry + $wallet->value + $wallet->gst_amount ;
        }, 0);
        $total2 = Wallet::where('is_success', 1)
        ->whereNotNUll('pooja_id')
        ->OrwhereNotNUll('product_id')
        ->where('payment_type', 'debit')
        ->get()
        ->reduce(function ($carry, $wallet) {
            return $carry + $wallet->value + $wallet->gst_amount ;
        }, 0);

        return view('admin.dashboard',compact('users','skills','languages','states','call','chat','total','notification', 'total2'));
    }


    public function allNotification(Request $request)
    {
        $notification  = Notification::where('is_seen',0)->OrderBy('id','desc')->get();
        return view('admin.view-all-notification',compact('notification'));

    }
    public function updateSeenNotification(Request $request)
    {
        $id = $request->input('id');
        $notification = Notification::where('is_seen', 0)->where('id', $id)->first();

        if ($notification) {
            $notification->is_seen = 1;
            $notification->save();
            return response()->json(['success' => true, 'redirect_url' => $notification->url, 'message' => 'Notification marked as seen']);
        }

        return response()->json(['success' => false, 'message' => 'Notification not found or already seen']);
    }


    public function invoice(Request $request)
    {
        // $PaymentSuccess = PaymentSuccess::where('user_id', 204)->first();
        $PaymentSuccess = PaymentSuccess::where('users.id', $request->user_id)->where('order_id', $request->order_id)
        ->join('users', 'users.id', '=', 'payment_successes.user_id')
        ->join('customers', 'customers.user_id', '=', 'users.id')
        ->select('payment_successes.*', 'users.*', 'customers.*')
        ->first();
        // Determine padding length based on the ID value
        $paddingLength = ($PaymentSuccess->id < 10) ? 11 : 10;

        // Add leading zeros to the ID
        $idWithLeadingZeros = str_pad($PaymentSuccess->id, 1 + $paddingLength, '0', STR_PAD_LEFT);


        if ($PaymentSuccess) {
            // Convert total_amount to words
            $totalAmountWords = $this->convertNumberToWords($PaymentSuccess->total_amount);

            // GST calculation
            $gst = $PaymentSuccess->gst_amount / 2;

            return view('admin.invoice', compact('PaymentSuccess', 'gst', 'totalAmountWords','idWithLeadingZeros'));
        }
    }

    private function convertNumberToWords($total_amount)
    {
        $formatter = new NumberFormatter("en", NumberFormatter::SPELLOUT);
        return $formatter->format($total_amount);
    }

    public function dashboardRating(Request $request)
    {
        return("dsfkasdf");
        $now = Carbon::now();
        $thirtyDaysAgo = $now->copy()->subDays(30);

        // Fetching astrologer IDs with at least 20 users who have more than 5 minutes of duration within the last 30 days among 100 users
        $astrologerIds = DB::table('communications')
            ->select('astrologer_id')
            ->where('duration', '>', 5 * 60) // assuming duration is in seconds
            ->whereBetween('created_at', [$thirtyDaysAgo, $now]) // assuming 'created_at' is the date field
            ->groupBy('astrologer_id')
            ->having(DB::raw('COUNT(user_id)'), '>=', 20)
            ->whereIn('user_id', function($query) {
                $query->select('user_id')
                    ->from('communications')
                    ->groupBy('user_id')
                    ->limit(100);
            })
            ->pluck('astrologer_id');

            dd($astrologerIds );
        // Fetching user IDs who meet the criteria within the last 30 days
        $userIds = DB::table('communications')
            ->whereIn('astrologer_id', $astrologerIds)
            ->where('duration', '>', 5 * 60) // assuming duration is in seconds
            ->whereBetween('created_at', [$thirtyDaysAgo, $now]) // assuming 'created_at' is the date field
            ->whereIn('user_id', function($query) {
                $query->select('user_id')
                    ->from('communications')
                    ->groupBy('user_id')
                    ->limit(100);
            })
            ->pluck('user_id');

        // If you want to get the complete user records instead of just IDs
        $users = DB::table('communications')
            ->whereIn('astrologer_id', $astrologerIds)
            ->where('duration', '>', 5 * 60) // assuming duration is in seconds
            ->whereBetween('created_at', [$thirtyDaysAgo, $now]) // assuming 'created_at' is the date field
            ->whereIn('user_id', function($query) {
                $query->select('user_id')
                    ->from('communications')
                    ->groupBy('user_id')
                    ->limit(100);
            })
            ->get();


    }

}
