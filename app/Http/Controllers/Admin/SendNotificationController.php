<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAstrologerNotificationJob;
use App\Models\User;
use App\Models\SendNotification;
use App\Models\City;
use App\Models\Skill;
use App\Models\State;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Income;
use Log;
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

class SendNotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create astrologer notification', ['only' => ['create']]);
        $this->middleware('permission:edit astrologer notification', ['only' => ['edit']]);
        $this->middleware('permission:view astrologer notification', ['only' => ['index']]);
        // $this->middleware('permission:delete astrologer notification');
    }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('send_notifications')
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
            $send_notifications = $query->get();
            $paginate = false;
        } else {
            $send_notifications = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.send-notification.astrologer-list', compact('send_notifications', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.send-notification.index', compact('send_notifications', 'paginate'));
    }


    public function create(Request $request)
    {
        ini_set('max_execution_time', '0');

        if ($request->isMethod('get')) {
            $astrologer = DB::table('users')
                ->where('status', 1)
                ->where('approved', 1)
                ->where('user_type', 1)
                ->whereNotNull('name')
                ->where('is_complete', 1)
                ->where('interview_status', 4)
                ->orderBy('id', 'DESC')
                ->get();

            return view('admin.send-notification.create', compact('astrologer'));
        }

        $rules = [
            'title' => 'required|string|max:255',
            'astrologer' => 'required|min:1',
            'description' => 'required|string',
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

            $selectedAstrologers =  explode(',', $request->astrologer);
            if (count($selectedAstrologers) > 50) {
                $astrologerIdsToSave = "all";
            } else {
                $astrologerIdsToSave = $selectedAstrologers;
            }
            $data = [
                'title' => $request->input('title'),
                'description' => $request->input('description'),
                'astrologer_id' => $astrologerIdsToSave == 'all' ? $astrologerIdsToSave : implode(',', $astrologerIdsToSave), // ✅ Fix: convert array to string
                'image' => $final_image_name,
                'status' => 1,
                'created_at' => now(),
            ];
            // dd($data);


            
            $data2 = SendNotification::insert($data);

            if ($data2) {
                $data = [
                    'title' => $request->input('title'),
                    'description' => $request->input('description'),
                    'astrologerIds' => $astrologerIdsToSave,
                    'image' => $final_image_name,
                ];
                // dd($data);
                dispatch(new SendAstrologerNotificationJob($data));
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Notification created and sent successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Failed to create notification. Please try again.']);
        }
    }
    public function edit(Request $request)
    {
        $send_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $astrologer = DB::table('users')
                ->where('status', 1)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->orderBy('id', 'DESC')
                ->get();
            $send3 = DB::table('send_notifications')
                ->where('id', $send_id)
                ->first();
            return view('admin.send-notification.edit', compact('send3', 'astrologer'));
        }

        $rules = [
            'title' => 'required',
            'astrologer' => 'required',
            'description' => 'required',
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
            $send = DB::table('send_notifications')
                ->where('id', $send_id)
                ->first();
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/notification');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $send->image;
            }
            $data = [
                'title' => $request->input('title'),

                'description' => $request->input('description'),
                'astrologer_id' => implode(',', $request->input('astrologer')),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('send_notifications')
                ->where('id', $send_id)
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
}
