<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Customer;
use App\Models\City;
use App\Models\Skill;
use App\Models\State;
use App\Models\Wallet;
use App\Models\Gift;
use App\Models\PaymentSuccess;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Income;
use App\Models\ChMessage;
use Illuminate\Http\Request;

use Illuminate\Support\Collection;

use App\Models\Follower;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use App\Models\Astrologer;
use Illuminate\Support\Carbon;
use App\Models\Interviewer;
use App\Models\InterviewerAssign;
use App\Models\AstroProduct;
use App\Models\Product;
use Helper;
use App\Exports\CustomerExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Dompdf\Dompdf;
use App\Models\Availability;
use App\Models\AstrologerChoice;
use App\Models\AstrologerBankDetail;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Models\Communication;
class CustomerController extends Controller
{
    public function redirect(Request $request)
    {
        return view('redirect');
    }
    public function __construct()
    {
        $this->middleware('permission:create customer', ['only' => ['create']]);
        $this->middleware('permission:edit customer', ['only' => ['edit']]);
        $this->middleware('permission:view customer', ['only' => ['index']]);
        $this->middleware('permission:delete customer');
    }

    // public function index(Request $request)
    // {
    //     ini_set('memory_limit', '-1'); // Increase memory limit if needed

    //     // Start building the query
    //     $customersQuery = DB::table('customers')
    //         ->join('users', 'customers.user_id', '=', 'users.id')
    //         ->select(
    //             'customers.*',
    //             'users.id as u_id',
    //             'users.name',
    //             'users.avatar',
    //             'users.mobile',
    //             'users.status',
    //             'users.created_at as u_created_at'
    //         )
    //         ->where('users.status', '<>', 2)  // Exclude status 2
    //         ->orderBy('users.id', 'DESC');

    //     // Searching customers
    //     if ($request->filled('search')) {
    //         $search = $request->search;
    //         $customersQuery->where(function ($q) use ($search) {
    //             $q->where('users.name', 'like', "%{$search}%")
    //               ->orWhere('users.mobile', 'like', "%{$search}%")
    //               ->orWhere('users.id', 'like', "%{$search}%");
    //         });
    //     }

    //     // Filtering by status
    //     if ($request->has('status') && $request->status !== '') {
    //         if (in_array($request->status, ['0', '1'])) {
    //             $customersQuery->where('users.status', $request->status);
    //         }
    //     }

    //     // Handle the 'per_page' parameter
    //     $perPage = $request->get('per_page', 50); // Default to 50 if not provided
    //     if ($perPage === 'all') {
    //         $customers = $customersQuery->get(); // Fetch all data if 'all' is selected
    //         // Convert to a "fake" pagination object for rendering the pagination links
    //         $customers = new \Illuminate\Pagination\LengthAwarePaginator(
    //             $customers,
    //             $customers->count(),
    //             $customers->count(),
    //             1, // Default to page 1
    //             ['path' => url()->current()] // Set the pagination path
    //         );
    //     } else {
    //         $customers = $customersQuery->paginate($perPage);
    //     }

    //     // If this is an AJAX request, return the HTML for the customer list
    //     if ($request->ajax()) {
    //         $html = view('admin.customer.customer-list', compact('customers'))->render();
    //         return response()->json(['html' => $html]);
    //     }

    //     // Return the full view
    //     return view('admin.customer.index', compact('customers'));
    // }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Allow more memory usage

        // Base query
        $customersQuery = DB::table('customers')
            ->join('users', 'customers.user_id', '=', 'users.id')
            ->select(
                'customers.*',
                'users.id as u_id',
                'users.name',
                'users.avatar',
                'users.mobile',
                'users.status',
                'users.created_at as u_created_at'
            )
            ->where('users.status', '<>', 2)  // Exclude status 2
            ->orderBy('users.id', 'DESC');

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $customersQuery->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "{$search}%")
                  ->orWhere('users.mobile', 'like', "{$search}%")
                  ->orWhere('users.id', 'like', "{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status !== '') {
            if (in_array($request->status, ['0', '1'])) {
                $customersQuery->where('users.status', $request->status);
            }
        }

        $perPage = $request->get('per_page', 50);
        $paginate = true;

        if ($perPage === 'all') {
            // Get all records without pagination
            $customers = $customersQuery->get();
            $paginate = false;
        } else {
            $customers = $customersQuery->paginate($perPage);
        }

        // AJAX partial reload
        if ($request->ajax()) {
            $html = view('admin.customer.customer-list', compact('customers', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // Full page load
        return view('admin.customer.index', compact('customers', 'paginate'));
    }



        // public function index(Request $request)
        // {
        //     ini_set('memory_limit', '-1');

        //     $customersQuery = DB::table('customers')
        //         ->join('users', 'customers.user_id', '=', 'users.id')
        //         ->select(
        //             'customers.*',
        //             'users.id as u_id',
        //             'users.name',
        //             'users.avatar',
        //             'users.mobile',
        //             'users.status',
        //             'users.created_at as u_created_at'
        //         )
        //         ->where('users.status', '<>', 2)
        //         ->orderBy('users.id', 'DESC');

        //     // Apply search filter
        //     if ($request->filled('search')) {
        //         $search = $request->search;
        //         $customersQuery->where(function ($q) use ($search) {
        //             $q->where('users.name', 'like', "%{$search}%")
        //               ->orWhere('users.mobile', 'like', "%{$search}%")
        //               ->orWhere('users.id', 'like', "%{$search}%");
        //         });
        //     }

        //     // Apply status filter
        //     if ($request->has('status') && $request->status !== '') {
        //         if (in_array($request->status, ['0', '1'])) {
        //             $customersQuery->where('users.status', $request->status);
        //         }
        //     }

        //     $perPage = $request->get('per_page', 50);
        //     $page = $request->get('page', 1);

        //     // If "all" is selected, fetch all
        //     if ($perPage === 'all') {
        //         $allCustomers = $customersQuery->get();
        //     } else {
        //         $offset = ($page - 1) * $perPage;
        //         $allCustomers = $customersQuery->offset($offset)->limit($perPage)->get();
        //     }

        //     // Export to Excel
        //     if ($request->get('export') === 'excel') {
        //         return Excel::download(new CustomerExport($allCustomers), 'customers.xlsx');
        //     }

        //     // Export to PDF
        //     if ($request->get('export') === 'pdf') {
        //         $pdf = Pdf::loadView('admin.customer.customer-list', ['customers' => $allCustomers])
        //                   ->setPaper('a4', 'landscape');
        //         return $pdf->download('customers.pdf');
        //     }

        //     // Print
        //     if ($request->get('export') === 'print') {
        //         return view('admin.customer.customer-print', ['customers' => $allCustomers]);
        //     }

        //     // Paginate results for view
        //     if ($perPage === 'all') {
        //         $customers = new \Illuminate\Pagination\LengthAwarePaginator(
        //             $allCustomers,
        //             $allCustomers->count(),
        //             $allCustomers->count(),
        //             1,
        //             ['path' => url()->current()]
        //         );
        //     } else {
        //         $customers = $customersQuery->paginate($perPage);
        //     }

        //     if ($request->ajax()) {
        //         $html = view('admin.customer.customer-list', compact('customers'))->render();
        //         return response()->json(['html' => $html]);
        //     }

        //     return view('admin.customer.index', compact('customers'));
        // }



    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $state1 = DB::table('states')
                ->where('status', 1)
                ->get();

            return view('admin.customer.create', compact('state1'));
        }

        $rules = [
            'gender' => 'required',
            'dob' =>'required|date|before_or_equal:today',
            'dob_place' => 'required',
            'dob_time' => 'required',
            'current_address' => 'required',
            'pincode' =>'required|regex:/^[0-9]+$/',
            'name' => 'required|regex:/^[A-Za-z ]+$/',
            'email' => 'required|email',
            'mobile' =>'required|regex:/^[1-9][0-9]{9}$/|not_regex:/^-/',
            'image' => 'required',
            'address' => 'required',
        ];
        // Custom error messages
        $customMessages = [
            'mobile.required' => 'Mobile number is required.',
            'mobile.regex' => 'Mobile number must be exactly 10 digits.',
            // 'mobile.not_regex' => 'Mobile number cannot start with a negative sign (-).',
        ];

        $validation = Validator::make($request->all(), $rules ,$customMessages);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        DB::beginTransaction();
        try {
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/customer/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }
            $data = [
                'name' => $request->name,
                'avatar' => !empty($final_image_name) ? $final_image_name : null,
                'mobile' => $request->mobile,
                'email' => $request->email,
                'status' => 1,
                'user_type' => 2,
                'is_complete' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $user_id = DB::table('users')->insertGetId($data);

            $data2 = [
                'user_id' => $user_id,
                'gender' => $request->gender,
                'dob' => $request->dob,
                'dob_time' => $request->dob_time,
                'address' => $request->address,
                // 'state_id' => $request->state_id,
                // 'city_id'=> $request->city_id,
                'current_address' => $request->current_address,
                'pincode' => $request->pincode,
                'dob_place' => $request->dob_place,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            DB::table('customers')->insert($data2);
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            // something went wrong
            return $e;
        }
    }

    public function edit(Request $request)
    {
        $user_id = base64_decode($request->id);
        if ($request->isMethod('get')) {
            $user = User::where('id', $user_id)
                ->with('customer')
                ->first();

            return view('admin.customer.edit', compact('user'));
        }

        $rules = [
            'gender' => 'required',
            'dob' => 'required|date|before_or_equal:today',
            'dob_place' => 'required',
            'dob_time' => 'required',
            'current_address' => 'required',
            'name' => 'required|regex:/^[A-Za-z ]+$/',
            'pincode' => 'required|regex:/^[0-9]+$/',
            'mobile' =>'required|regex:/^[1-9][0-9]{9}$/|not_regex:/^-/',
            'address' => 'required',
            'email' => 'required|email',
        ];
        $customMessages = [
            'mobile.required' => 'Mobile number is required.',
            'mobile.regex' => 'Mobile number must be exactly 10 digits.',
            // 'mobile.not_regex' => 'Mobile number cannot start with a negative sign (-).',
        ];

        $validation = Validator::make($request->all(), $rules ,$customMessages);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        DB::beginTransaction();
        try {
            $customer1 = DB::table('users')
                ->where('id', $user_id)
                ->first();
            // dd($customer1);
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/customer/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $customer1->avatar;
            }
            $data1 = [
                'name' => $request->name,
                'avatar' => !empty($final_image_name) ? $final_image_name : null,
                'mobile' => $request->mobile,
                'email' => $request->email,
                'status' => 1,
                'user_type' => 2,
                'is_complete' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $data = [
                'gender' => $request->gender,
                'dob' => $request->dob,
                'dob_time' => $request->dob_time,
                'address' => $request->address,
                'current_address' => $request->current_address,
                'pincode' => $request->pincode,
                'dob_place' => $request->dob_place,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            DB::table('users')
                ->where('id', $user_id)
                ->update($data1);
            DB::table('customers')
                ->where('user_id', $user_id)
                ->update($data);

            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            // something went wrong
            return $e;
        }
    }

    // public function customerDetails(Request $request)
    // {
    //     if ($request->isMethod('get')) {
    //         $state1 = DB::table('states')->where('status', 1)->get();

    //         return view('admin.customer.customer-detail', compact('state1'));
    //     }
    // }

    public function setDeleteAction2(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);

        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            $table_data = User::find($id);
            $query = DB::table('customers')
                ->where('user_id', $id)
                ->delete();
            $table_data->delete();
            if ($query) {
                #commit transaction
                DB::commit();
                $data['code'] = 200;
                $data['result'] = 'success';
                $data['message'] = 'Action completed';
            } else {
                #rollback transaction
                DB::rollback();
                $data['code'] = 401;
                $data['result'] = 'failure';
                $data['message'] = 'Action can not be completed';
            }
        } else {
            $data['code'] = 401;
            $data['result'] = 'failure';
            $data['message'] = 'Unauthorized request';
        }

        return json_encode($data);
    }

    public function customerDetails(Request $request)
    {
        $user_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $user = User::where('id', $user_id)
                ->with('customer')
                ->first();

            $total_follower = Follower::where('customer_id', $user->id)
                ->where('status', 1)
                ->count('customer_id');
            $com = Communication::where('user_id', $user->id)
                ->where('order_count', 1)
                ->first();
            $duration_chat = Communication::where('user_id', $user->id)
                ->where('order_count', 1)
                ->where('type', 'chat')
                ->sum('duration_time');
            $total_duration_chat = $this->formatDuration($duration_chat);

            $duration_call = Communication::where('user_id', $user->id)
                ->where('order_count', 1)
                ->where('type', 'call')
                ->sum('duration_time');

            $total_duration_call = $this->formatDuration($duration_call);

            $availabilities = Availability::where('user_id', $user->id)
                ->select('date', DB::raw('DATE_FORMAT(date, "%a") as day'))
                ->groupBy('date', 'day')
                ->get();

            $filteredAvailabilities = [];

            foreach ($availabilities as $availability) {
                $dayOfWeek = Carbon::parse($availability->date)->format('l'); // Full name of the day

                // Fetch all time intervals for the specific date
                $timeIntervals = Availability::where('user_id', $user_id)
                    ->where('date', $availability->date)
                    ->select('time_from', 'time_to')
                    ->get()
                    ->map(function ($interval) {
                        return $interval->time_from . ' - ' . $interval->time_to;
                    });

                $filteredAvailabilities[$dayOfWeek][] = [
                    'date' => Carbon::parse($availability->date)->format('d F Y'),
                    'intervals' => $timeIntervals,
                ];
            }

            $orderProduct = Wallet::whereNotNull('product_id')
                ->where('is_success', 1)
                ->where('payment_type', 'credit')
                ->where('user_id', $user_id)
                ->count();
            // dd( $orderProduct);

            // $chat = Communication::where('communications.type', 'chat')->join('user_infos', 'user_infos.id', '=', 'communications.info_id')->where('communications.user_id', $user_id) ->select('user_infos.*')->get();
            $chat = Communication::join('users', 'communications.astrologer_id', '=', 'users.id')
                ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
                ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
                ->where('communications.user_id', $user_id)
                ->where('communications.type', 'chat')
                ->where('users.status', 1)
                ->where('users.user_type', 1) // Filter by type
                ->orderBy('communications.created_at', 'DESC')
                ->select(
                    'user_infos.*',
                    'users.id as user_id',
                    'astrologers.display_name',
                    'communications.type',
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

            // dd($chat);
            $call = Communication::join('users', 'communications.astrologer_id', '=', 'users.id')
                ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
                ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
                ->where('communications.user_id', $user_id)
                ->where('communications.type', 'call')
                ->where('users.status', 1)
                ->where('users.user_type', 1) // Filter by type
                ->orderBy('communications.created_at', 'DESC')
                ->select(
                    'user_infos.*',
                    'users.id as user_id',
                    'astrologers.display_name',
                    'users.name',
                    'users.avatar',
                    'users.user_type',
                    'communications.id as communication_id',
                    'communications.type',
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

            $wallets = Wallet::where('user_id', $user_id)
                ->whereNotNull('astrologer_id')
                ->where('payment_type', 'debit')
                ->where('is_success', 1)
                ->orderBy('id', 'DESC')
                ->select('wallets.*')
                ->get();
            // dd(    $wallets);

            //     $cashback = Wallet::where('user_id', $user_id)
            //     ->whereNotNull('parent_id')
            //     ->whereIn('parent_id', Wallet::pluck('id')) // Ensure parent_id exists as an ID in the table
            //     ->select('wallets.*')
            //     ->get();

            // $combinedData = [];

            // foreach ($cashback as $cashbackItem) {
            //     // Fetch related recharge data for the current cashback's parent_id
            //     $recharges = Wallet::where('id', [$cashbackItem->parent_id])
            //         ->select('wallets.*')
            //         ->get();

            //     foreach ($recharges as $recharge) {
            //         // Combine both cashback and recharge data
            //         $combinedData[] = [
            //             $cashback1[] =[
            //                 'cashback_id' => $cashbackItem->id,
            //                 'cashback_created_at' => $cashbackItem->created_at,
            //                 'parent_id' => $cashbackItem->parent_id,
            //                 'value' => $cashbackItem->value ?? 0,
            //                 'gst' => $cashbackItem->gst ?? 0,
            //                 'is_success' => $cashbackItem->is_success,
            //             ],

            //             $recharge1[] =[
            //                 'recharge_id' => $recharge->id,
            //                 'recharge_created_at' => $recharge->created_at,
            //                 'value' => $recharge->value ?? 0,
            //                 'gst' => $recharge->gst ?? 0,
            //                 'is_success' => $recharge->is_success,
            //             ],

            //         ];
            //     }
            // }

            $cashback = Wallet::where('user_id', $user_id)
                ->whereNotNull('parent_id')
                ->whereIn('parent_id', Wallet::pluck('id')) // Ensure parent_id exists as an ID in the table
                ->select('wallets.*')
                ->orderBy('id', 'DESC')
                ->get();

            $combinedData = [];

            foreach ($cashback as $cashbackItem) {
                // Fetch related recharge data for the current cashback's parent_id
                $recharges = Wallet::where('id', $cashbackItem->parent_id)
                    ->select('wallets.*')
                    ->orderBy('id', 'DESC')
                    ->get();

                foreach ($recharges as $recharge) {
                    // Combine both cashback and recharge data in a flat structure
                    $combinedData[] = [
                        'cashback_id' => $cashbackItem->id,
                        'payment_id' => $recharge->payment_id,
                        'cashback_created_at' => $cashbackItem->created_at,
                        'parent_id' => $cashbackItem->parent_id,
                        'cashback_value' => $cashbackItem->value ?? 0,
                        'cashback_gst' => $cashbackItem->gst ?? 0,
                        'cashback_is_success' => $cashbackItem->is_success,
                        'recharge_id' => $recharge->id,
                        'recharge_created_at' => $recharge->created_at,
                        'recharge_value' => $recharge->value ?? 0,
                        'recharge_gst' => $recharge->gst ?? 0,
                        'recharge_is_success' => $recharge->is_success,
                    ];
                }
            }

            $totalAval = 0;
            $credits = Wallet::where('user_id', $user_id)
                ->where('payment_type', 'credit')
                ->where('is_success', 1)
                ->sum('value');
            $debits = Wallet::where('user_id', $user_id)
                ->where('payment_type', 'debit')
                ->where('is_success', 1)
                ->sum(DB::raw('wallet_deducted'));
            // Calculate the total wallet balance
            $totalAval = $credits - $debits;
            // dd(  $credits, $debits, $totalAval);

            if ($totalAval < 0) {
                $totalAval = 0;
            }

            $t_price = round($totalAval, 2);

            // dd($combinedData); // This is for debugging, you can remove it later

            // dd($combinedData);

            // $cashback = Wallet::where('user_id', $user_id)
            //     ->whereNotNull('parent_id')
            //     ->whereIn('parent_id', Wallet::pluck('id')) // Ensure parent_id exists as an ID in the table
            //     ->select('wallets.id', 'wallets.user_id', 'wallets.parent_id', 'wallets.created_at')
            //     ->get();

            // $recharges = Wallet::whereIn('id', $cashback->pluck('parent_id'))
            //     // ->where('is_success', 1)
            //     // ->where('payment_type', 'debit')
            //     ->select('wallets.id', 'wallets.created_at')
            //     ->get();

            // // Combine and display data
            // $combined = $cashback->map(function ($item) {
            //     $item->type = 'Cashback';
            //     return $item;
            // })->merge(
            //     $recharges->map(function ($item) {
            //         $item->type = 'Recharge';
            //         return $item;
            //     })
            // );

            // //
            // // Fetch cashback data where parent_id exists
            // $cashbacks = Wallet::where('user_id', $user_id)
            //     ->whereNotNull('parent_id')
            //     ->whereIn('parent_id', Wallet::pluck('id')) // Ensure parent_id exists as an ID in the table
            //     ->select('wallets.id', 'wallets.user_id', 'wallets.parent_id', 'wallets.created_at')
            //     ->get();

            // // Fetch corresponding recharge data
            // $recharges = Wallet::whereIn('id', $cashbacks->pluck('parent_id'))
            //     ->where('is_success', 1)
            //     ->where('payment_type', 'debit')
            //     ->select('wallets.id', 'wallets.created_at')
            //     ->get();

            // // Group data for structured output
            // $combined = [];
            // foreach ($cashbacks as $cashback) {
            //     $recharge = $recharges->firstWhere('id', $cashback->parent_id);
            //     $combined[] = [
            //         'type' => 'Cashback',
            //         'id' => $cashback->id,
            //         'parent_id' => $cashback->parent_id,
            //         'date' => $cashback->created_at,
            //     ];
            //     if ($recharge) {
            //         $combined[] = [
            //             'type' => 'Recharge',
            //             'id' => $recharge->id,
            //             'parent_id' => null,
            //             'date' => $recharge->created_at,
            //         ];
            //     }
            // }
            // dd( $combined);

            // Display combined data

            // dd($combined);
            $followers = Follower::where('customer_id', $user_id)
                ->where('status', 1)
                ->orderBy('id', 'DESC')
                ->select('astrologer_id', 'created_at') // Include 'customer_id' here
                ->get();

            $followerDetails = [];

            foreach ($followers as $follower) {
                $user2 = User::where('users.id', $follower->astrologer_id)
                    ->where('users.status', 1)
                    ->where('users.user_type', 1)
                    ->select('users.id', 'users.mobile', 'users.avatar', 'users.name')
                    ->first();

                if ($user2) {
                    $followerDetails[] = [
                        'id' => $user2->id,
                        'mobile' => $user2->mobile,
                        'avatar' => $user2->avatar,
                        'name' => $user2->name,
                        'created_at' => $follower->created_at,
                    ];
                }
            }

            $walletGifts = Wallet::join('gifts', 'wallets.gift_id', '=', 'gifts.id')
                ->whereNotNull('wallets.gift_id')
                ->where('wallets.is_success', 1)
                ->where('wallets.payment_type', 'debit')
                ->where('wallets.user_id', $user_id)
                ->select('wallets.*', 'gifts.title as gift_name')
                ->get();

            $orderProduct = Wallet::join('products', 'wallets.product_id', '=', 'products.id')
                ->join('users', 'wallets.user_id', '=', 'users.id')
                ->join('customers', 'users.id', '=', 'customers.user_id')
                ->whereNotNull('wallets.product_id')
                ->where('wallets.is_success', 1)
                ->where('wallets.payment_type', 'debit')
                ->where('wallets.user_id', $user_id)
                ->select('wallets.*', 'products.*', 'users.name', 'customers.*')
                ->get();

            //    dd($orderProduct);

            return view(
                'admin.customer.customer-detail',
                compact('t_price', 'combinedData', 'orderProduct', 'walletGifts', 'followerDetails', 'chat', 'call', 'wallets', 'filteredAvailabilities', 'total_follower', 'com', 'total_duration_call', 'total_duration_chat', 'user')
            );
        }
    }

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
}
