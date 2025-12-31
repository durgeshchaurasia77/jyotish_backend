<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use App\Helpers\Helper;
use App\Models\City;
use App\Models\Interviewer;
use App\Models\InterviewerAssign;
use App\Models\User;
use App\Models\Wallet;
use Str;
use Carbon\Carbon;
use App\Models\Review;
use App\Models\MissCall;

class CityController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create city', ['only' => ['create']]);
        $this->middleware('permission:edit city', ['only' => ['edit']]);
        // $this->middleware('permission:delete city');
        $this->middleware('permission:view city', ['only' => ['index']]);
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $cities = DB::table('cities')
    //             ->join('states', 'cities.state_id', '=', 'states.id')
    //             ->select('cities.*', 'states.name as state_name')
    //             ->where('cities.status', '<>', 2)
    //             ->orderBy('cities.id', 'DESC')
    //             ->get();

    //         $datatables = Datatables::of($cities)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                         <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                     </span>';
    //             })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })

    //             // ->editColumn('image', function ($row) {
    //             //     $image = url('/uploads/city/'.$row->image);
    //             //     return '<img class="mt-2" src="'.$image.'" width="45px" height="40px" alt="img">';
    //             // })
    //             ->addColumn('action', function ($row) {
    //                 $action_1 = '';
    //                 $action_2 = '';
    //                 $action_3 = '';
    //                 if ($row->status == 0) {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' .
    //                         base64_encode($row->id) .
    //                         '" data-id="' .
    //                         base64_encode($row->id) .
    //                         '" data-type="' .
    //                         base64_encode('enable') .
    //                         '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:red;"></i>
    //                                     </span>
    //                                 </a>
    //                                 <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn d-none"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Active" href="javascript:void(0)" data-ac="' .
    //                         base64_encode($row->id) .
    //                         '" data-id="' .
    //                         base64_encode($row->id) .
    //                         '" data-type="' .
    //                         base64_encode('disable') .
    //                         '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:green;"></i>
    //                                     </span>
    //                                 </a>';
    //                 } else {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn d-none"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' .
    //                         base64_encode($row->id) .
    //                         '" data-id="' .
    //                         base64_encode($row->id) .
    //                         '" data-type="' .
    //                         base64_encode('enable') .
    //                         '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:red;"></i>
    //                                     </span>
    //                                 </a>
    //                                 <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Active" href="javascript:void(0)" data-ac="' .
    //                         base64_encode($row->id) .
    //                         '" data-id="' .
    //                         base64_encode($row->id) .
    //                         '" data-type="' .
    //                         base64_encode('disable') .
    //                         '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:green;"></i>
    //                                     </span>
    //                                 </a>';
    //                 }
    //                 if (Auth::user()->can('edit city')) {
    //                     $edit_url = url('/admin/city/edit', ['id' => base64_encode($row->id)]);

    //                     $action_2 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                             data-bs-toggle="tooltip" data-placement="top" title=""
    //                             data-bs-original-title="Edit" href="' .
    //                         $edit_url .
    //                         '">
    //                             <span class="icon">
    //                                 <span class="feather-icon">
    //                                 <i class="fas fa-edit text-info"></i>
    //                                 </span>
    //                             </span>
    //                         </a>';
    //                 }
    //                 if (Auth::user()->can('delete city')) {
    //                     $action_3 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover deleteBtn"
    //                             data-bs-toggle="tooltip" data-placement="top" title=""
    //                             data-bs-original-title="Delete" href="javascript:void(0)" data-id="' .
    //                         base64_encode($row->id) .
    //                         '">
    //                             <span class="icon">
    //                                 <span class="feather-icon">
    //                                 <i class="fas fa-trash text-danger"></i>
    //                                 </span>
    //                             </span>
    //                         </a>';
    //                 }
    //                 $action =
    //                     '<div class="d-flex align-items-center">
    //                             <div class="d-flex">
    //                                 ' .
    //                     $action_1 .
    //                     '
    //                                 ' .
    //                     $action_2 .
    //                     '
    //                                 ' .
    //                     $action_3 .
    //                     '
    //                             </div>
    //                         </div>';
    //                 return $action;
    //             });

    //         $datatables = $datatables->rawColumns(['check', 'action'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.city.index');
    // }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('cities')
        ->join('states', 'cities.state_id', '=', 'states.id')
        ->select('cities.*', 'states.name as state_name')
        ->where('cities.status', '<>', 2)
        ->orderBy('cities.id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('states.name', 'like', "{$search}%")
                ->orWhere('cities.city_name', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $cities = $query->get();
            $paginate = false;
        } else {
            $cities = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.city.city-list', compact('cities', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.city.index', compact('cities', 'paginate'));
    }
    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $state1 = DB::table('states')
                ->where('status', 1)
                ->get();
            return view('admin.city.create', compact('state1'));
        }

        $rules = [
            'state' => 'required',
            'city' => 'required|regex:/^[A-Za-z &]+$/|max:255',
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
            // if ($request->file('icon')) {

            //     $image = $request->file('icon');
            //     $date = date('YmdHis');
            //     $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
            //     $random_no = substr($no, 0, 2);
            //     $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

            //     $destination_path = public_path('/uploads/city');
            //     if (!File::exists($destination_path)) {
            //         File::makeDirectory($destination_path, $mode = 0777, true, true);
            //     }
            //     $image->move($destination_path, $final_image_name);
            // } else {
            //     $final_image_name = $category->image;
            // }

            $data = [
                'state_id' => $request->input('state'),
                'city_name' => $request->input('city'),
                // 'image' => !empty($final_image_name) ? $final_image_name : NULL,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('cities')->insert($data);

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
        $city_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $state1 = DB::table('states')
                ->where('status', 1)
                ->get();
            $city = DB::table('cities')
                ->where('id', $city_id)
                ->first();
            return view('admin.city.edit', compact('city', 'state1'));
        }

        $rules = [
            'state' => 'required',
            'city' => 'required|regex:/^[A-Za-z &]+$/|max:255',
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
            $city = DB::table('cities')
                ->where('id', $city_id)
                ->first();
            // if ($request->file('icon')) {

            //     $image = $request->file('icon');
            //     $date = date('YmdHis');
            //     $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
            //     $random_no = substr($no, 0, 2);
            //     $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

            //     $destination_path = public_path('/uploads/city');
            //     if (!File::exists($destination_path)) {
            //         File::makeDirectory($destination_path, $mode = 0777, true, true);
            //     }
            //     $image->move($destination_path, $final_image_name);
            // } else {
            //     $final_image_name = $faq->image;
            // }
            $data = [
                'state_id' => $request->input('state'),
                'city_name' => $request->input('city'),
                // 'image' => !empty($final_image_name) ? $final_image_name : NULL,
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('cities')
                ->where('id', $city_id)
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

    public function setDeleteAction(Request $request)
    {
        $table_name = $request->table_name;

        $id = base64_decode($request->id);
        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            DB::beginTransaction();
            if ($table_name == 'interviewers') {
                $table_data = Interviewer::find($id);
                $data1 = User::where('assign_to', $id)->get();
                foreach ($data1 as $assign) {
                    $userId = $assign->id;
                    User::where('id', $userId)->update(['assign_to' => null, 'interview_time' => null]);
                }
                if ($data1->count() > 0) {
                    $table_data->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                    // $table_data->delete();
                } else {
                    $table_data = DB::table($table_name)
                        ->where('id', $id)
                        ->first();
                    if ($table_data) {
                        $query = DB::table($table_name)
                            ->where('id', $id)
                            ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                        // $query = DB::table($table_name)->where('id', $id)->delete();
                    }
                }
            } elseif ($table_name == 'reviews') {
                $review = Review::where('id', $id)
                    ->whereNotNull('comment_r_delete')
                    ->first();
                if ($review) {
                    MissCall::create([
                        'info_id' => $review->info_id,
                        'astrologer_id' => $review->astrologer_id,
                        'user_id' => $review->customer_id,
                        'type' => 'flag',
                    ]);
                    $query = DB::table($table_name)
                        ->where('id', $id)
                        ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);

                    $currentMonth = Carbon::now()->month;
                    $currentYear = Carbon::now()->year;
                    // dd( $request->user_id);
                    $astrologer = MissCall::where('astrologer_id', $review->astrologer_id)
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

                        $walletgit = Wallet::where('astrologer_id', $review->astrologer_id)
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
                            'astrologer_id' => $review->astrologer_id,
                            'payment_type' => 'debit',
                            'value' => 1,
                            'total_value' => $remainingBalance2,
                            'payment_id' => 'Not Attended -' . $randomNumber,
                            'remark' => 'Review Deleted Flag',
                            'is_success' => 1,
                            'is_miss_call' => 1,
                        ]);
                    }
                } else {
                    $query = DB::table($table_name)
                        ->where('id', $id)
                        ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                }
            } else {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
            }

            DB::commit();
            $data['code'] = 200;
            $data['result'] = 'success';
            $data['message'] = 'Data has been deleted';
        } else {
            $data['code'] = 401;
            $data['result'] = 'failure';
            $data['message'] = 'Unauthorized request';
        }

        return json_encode($data);
    }


       public function Wait(Request $request)
    {
        $table_name = $request->table_name;

        $id = base64_decode($request->id);
        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            DB::beginTransaction();
            if ($table_name == 'interviewers') {
                $table_data = Interviewer::find($id);
                $data1 = User::where('assign_to', $id)->get();
                foreach ($data1 as $assign) {
                    $userId = $assign->id;
                    User::where('id', $userId)->update(['assign_to' => null, 'interview_time' => null]);
                }
                if ($data1->count() > 0) {
                    $table_data->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                    // $table_data->delete();
                } else {
                    $table_data = DB::table($table_name)
                        ->where('id', $id)
                        ->first();
                    if ($table_data) {
                        $query = DB::table($table_name)
                            ->where('id', $id)
                            ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                        // $query = DB::table($table_name)->where('id', $id)->delete();
                    }
                }
            } elseif ($table_name == 'reviews') {
                $review = Review::where('id', $id)
                    ->whereNotNull('comment_r_delete')
                    ->first();
                if ($review) {
                    MissCall::create([
                        'info_id' => $review->info_id,
                        'astrologer_id' => $review->astrologer_id,
                        'user_id' => $review->customer_id,
                        'type' => 'flag',
                    ]);
                    $query = DB::table($table_name)
                        ->where('id', $id)
                        ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);

                    $currentMonth = Carbon::now()->month;
                    $currentYear = Carbon::now()->year;
                    // dd( $request->user_id);
                    $astrologer = MissCall::where('astrologer_id', $review->astrologer_id)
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

                        $walletgit = Wallet::where('astrologer_id', $review->astrologer_id)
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
                            'astrologer_id' => $review->astrologer_id,
                            'payment_type' => 'debit',
                            'value' => 1,
                            'total_value' => $remainingBalance2,
                            'payment_id' => 'Not Attended -' . $randomNumber,
                            'remark' => 'Review Deleted Flag',
                            'is_success' => 1,
                            'is_miss_call' => 1,
                        ]);
                    }
                } else {
                    $query = DB::table($table_name)
                        ->where('id', $id)
                        ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                }
            } else {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
            }

            DB::commit();
            $data['code'] = 200;
            $data['result'] = 'success';
            $data['message'] = 'Data has been deleted';
        } else {
            $data['code'] = 401;
            $data['result'] = 'failure';
            $data['message'] = 'Unauthorized request';
        }

        return json_encode($data);
    }


    public function setSelectedDeleteAction(Request $request)
    {
        $table_name = $request->table_name;
        $ids = $request->ids;
        if (!is_array($ids)) {
            return response()->json(['message' => 'Invalid data format'], 400);
        }

        if ($request->ajax() && !empty($table_name) && !empty($ids)) {
            // dd( $ids);
            DB::beginTransaction();

            try {
                // $query = DB::table($table_name)->where('id', $id)->update(['status' => 9, 'deleted_at' => date('Y-m-d H:i:s')]);

                DB::table($table_name)
                    ->whereIn('id', $ids)
                    ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                DB::commit();

                return response()->json([
                    'code' => 200,
                    'result' => 'success',
                    'message' => 'Data has been deleted',
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'code' => 500,
                    'result' => 'failure',
                    'message' => 'Something went wrong',
                ]);
            }
        }

        return response()->json([
            'code' => 401,
            'result' => 'failure',
            'message' => 'Unauthorized request',
        ]);
    }

    // public function setSelectedDeleteAction(Request $request)
    // {
    //     $table_name = $request->table_name;
    //     $ids = $request->ids; // Expecting an array

    //     if (!is_array($ids) || empty($ids)) {
    //         return response()->json(['code' => 400, 'result' => 'failure', 'message' => 'No items selected']);
    //     }

    //     // Decode each ID safely
    //     $decodedIds = array_map(function ($id) {
    //         return base64_decode($id);
    //     }, $ids);

    //     if ($request->ajax() && !empty($table_name) && !empty($decodedIds)) {
    //         DB::beginTransaction();

    //         try {
    //             // Delete the records
    //             DB::table($table_name)->whereIn('id', $decodedIds)->delete();

    //             DB::commit();
    //             return response()->json([
    //                 'code' => 200,
    //                 'result' => 'success',
    //                 'message' => 'Action completed'
    //             ]);
    //         } catch (\Exception $e) {
    //             DB::rollBack();
    //             return response()->json([
    //                 'code' => 500,
    //                 'result' => 'failure',
    //                 'message' => 'Error: ' . $e->getMessage()
    //             ]);
    //         }
    //     } else {
    //         return response()->json([
    //             'code' => 401,
    //             'result' => 'failure',
    //             'message' => 'Unauthorized request'
    //         ]);
    //     }
    // }

    public function setStatusAction(Request $request)
    {
        $table_name = $request->table_name;

        $id = base64_decode($request->id);
        $type = base64_decode($request->type);

        //dd($request->all());
        DB::beginTransaction();
        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            if (stripos($type, 'disable') !== false) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['status' => 0]);
                DB::commit();
                $data['code'] = 200;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Status change successfully.';
            } elseif (stripos($type, 'enable') !== false) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['status' => 1]);

                DB::commit();
                $data['code'] = 200;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Status change successfully.';
            }
        } else {
            DB::rollback();
            $data['code'] = 401;
            $data['success'] = false;
            $data['message'] = 'Unauthorized request';
        }

        return response()->json($data);
    }

    public function setStatusActionPrimary(Request $request)
    {
        // dd($request->all());
        $table_name = $request->table_name;

        $id = base64_decode($request->id);
        $type = base64_decode($request->type);

        //dd($request->all());
        DB::beginTransaction();
        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            if (stripos($type, 'disable') !== false) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['p_skill' => 'all']);
                DB::commit();
                $data['code'] = 200;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Status change successfully.';
            } elseif (stripos($type, 'enable') !== false) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['p_skill' => 'skill']);

                DB::commit();
                $data['code'] = 200;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Status change successfully.';
            }
        } else {
            DB::rollback();
            $data['code'] = 401;
            $data['success'] = false;
            $data['message'] = 'Unauthorized request';
        }

        return response()->json($data);
    }
}
