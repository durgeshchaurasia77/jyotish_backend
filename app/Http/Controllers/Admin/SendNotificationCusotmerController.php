<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\SendNotificationCusotmer;
use App\Models\SendNotification;
use App\Models\City;
use Log;
use App\Models\Skill;
use App\Models\State;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Income;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
use App\Jobs\SendCustomerNotificationJob;

class SendNotificationCusotmerController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create customer notification', ['only' => ['create']]);
        $this->middleware('permission:edit customer notification', ['only' => ['edit']]);
        $this->middleware('permission:view customer notification', ['only' => ['index']]);
        // $this->middleware('permission:delete customer notification');
    }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('send_notification_cusotmers')
            ->where('status', '<>', 2)
            ->orderBy('id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $send_notification_cusotmers = $query->get();
            $paginate = false;
        } else {
            $send_notification_cusotmers = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.send-notification-customer.customer-list', compact('send_notification_cusotmers', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.send-notification-customer.index', compact('send_notification_cusotmers', 'paginate'));
    }


    public function create(Request $request)
    {
        ini_set('max_execution_time', '0');

        if ($request->isMethod('get')) {
            $customer = DB::table('users')
                ->where('status', 1)
                ->where('is_complete', 1)
                ->where('user_type', 2)
                ->whereNotNull('name')
                ->orderBy('id', 'DESC')
                ->get();

            return view('admin.send-notification-customer.create', compact('customer'));
        }

        $rules = [
            'title' => 'required',
            'description' => 'required',
            'customer' => 'required|min:1',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        DB::beginTransaction();
        try {
            $final_image_name = null;
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $final_image_name = date('YmdHis') . substr(str_shuffle('1234567890'), 0, 2) . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/notification');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }

            $selectedCustomers = explode(',', $request->customer);
            if (count($selectedCustomers) > 100) {
                $customerIdsToSave = "all";
            } else {
                $customerIdsToSave = $selectedCustomers;
            }
            $data = [
                'title' => $request->input('title'),
                'description' => $request->input('description'),
                'customer_id' => $customerIdsToSave == 'all' ? $customerIdsToSave : implode(',', $customerIdsToSave), // ✅ Fix: convert array to string
                'image' => $final_image_name,
                'status' => 1,
                'created_at' => now(),
            ];
            $data2 = SendNotificationCusotmer::insert($data);

            if ($data2) {
                $jobData = [
                    'title' => $request->input('title'),
                    'description' => $request->input('description'),
                    'customerIds' => $customerIdsToSave,
                    'image' => $final_image_name,
                ];
                // dd($jobData);
                dispatch(new SendCustomerNotificationJob($jobData));
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Notification created and sent successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollback();

            // Log the error with full details
            \Log::error('Notification Creation Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create notification. Please try again.',
            ]);
        }
    }
}
