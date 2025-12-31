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
use App\Models\Degree;
use App\Models\Interviewer;
use App\Models\InterviewerAssign;
use App\Models\User;
use App\Models\City;
class DegreeController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create degree', ['only' => ['create']]);
        $this->middleware('permission:edit degree', ['only' => ['edit']]);
        $this->middleware('permission:view degree', ['only' => ['index']]);
        $this->middleware('permission:delete degree');
    }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query =  DB::table('degrees')
        ->join('qualifications', 'degrees.qualification_id', '=', 'qualifications.id')
        ->select('degrees.*', 'qualifications.qualification as qualifications_name')
        ->where('degrees.status', '<>', 2)
        ->orderBy('degrees.id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('degree', 'like', "{$search}%")
                ->orWhere('qualifications.qualification', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $degree = $query->get();
            $paginate = false;
        } else {
            $degree = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.degree.degree-list', compact('degree', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.degree.index', compact('degree', 'paginate'));
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
            // $degrees = DB::table('degrees')
            //     ->join('qualifications', 'degrees.qualification_id', '=', 'qualifications.id')
            //     ->select('degrees.*', 'qualifications.qualification as qualifications_name')
            //     ->where('degrees.status', '<>', 2)
            //     ->orderBy('degrees.id', 'DESC')
            //     ->get();

    //         $datatables = Datatables::of($degrees)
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
    //             //     $image = url('/uploads/degree/'.$row->image);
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
    //                 if (Auth::user()->can('edit degree')) {
    //                     $edit_url = url('/admin/degree/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete degree')) {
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

    //     return view('admin.degree.index');
    // }

    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $qualification1 = DB::table('qualifications')
                ->where('status', 1)
                ->get();
            return view('admin.degree.create', compact('qualification1'));
        }

        $rules = [
            'qualification' => 'required',
            'degree' => 'required|regex:/^[A-Za-z &]+$/|max:255',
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
            $data = [
                'qualification_id' => $request->input('qualification'),
                'degree' => $request->input('degree'),
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('degrees')->insert($data);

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
        $degree_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $qualification1 = DB::table('qualifications')
                ->where('status', 1)
                ->get();
            $degree = DB::table('degrees')
                ->where('id', $degree_id)
                ->first();
            return view('admin.degree.edit', compact('degree', 'qualification1'));
        }

        $rules = [
            'qualification' => 'required',
            'degree' =>'required|regex:/^[A-Za-z &]+$/|max:255',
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
            $degree = DB::table('degrees')
                ->where('id', $degree_id)
                ->first();
            $data = [
                'qualification_id' => $request->input('qualification'),
                'degree' => $request->input('degree'),
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('degrees')
                ->where('id', $degree_id)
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

    // public function setDeleteAction(Request $request)
    // {
    //      $table_name = $request->table_name;
    //      $id = base64_decode($request->id);
    //     if ($request->ajax() && !empty($table_name) && !empty($id)) {

    //         DB::beginTransaction();
    //         if ($table_name == 'interviewers') {
    //             $table_data = Interviewer::find($id);
    //             $data1 = User::where('assign_to', $id)->get();
    //             foreach($data1 as $assign){
    //                 $userId = $assign->id;
    //                 User::where('id', $userId)->update(['assign_to' => null, 'interview_time' => null]);
    //             }
    //             if ($data1->count() > 0) {
    //                 $table_data->delete();
    //             } else {
    //                 $table_data = DB::table($table_name)->where('id', $id)->first();
    //                 if ($table_data) {
    //                     $query = DB::table($table_name)->where('id', $id)->delete();
    //                 }
    //             }
    //         }
    //         else{
    //             $query = DB::table($table_name)->where('id', $id)->delete();

    //         }

    //             DB::commit();
    //             $data['code'] = 200;
    //             $data['result'] = 'success';
    //             $data['message'] = 'Action completed';

    //     }
    //     else {
    //         $data['code'] = 401;
    //         $data['result'] = 'failure';
    //         $data['message'] = 'Unauthorized request';
    //     }

    //     return json_encode($data);
    // }

    // public function setStatusAction(Request $request)
    // {
    //     $table_name = $request->table_name;

    //     $id = base64_decode($request->id);
    //     $type = base64_decode($request->type);

    //     //dd($request->all());
    //     DB::beginTransaction();
    //     if ($request->ajax() && !empty($table_name) && !empty($id)) {

    //         if(stripos($type,'disable')!==false)
    //         {
    //             $query = DB::table($table_name)->where('id', $id)->update(['status' => 0]);
    //             DB::commit();
    //             $data['code'] = 200;
    //             $data['success'] = true;
    //             $data['type'] = $type;
    //             $data['message'] = 'Status change successfully.';
    //         }
    //         elseif(stripos($type,'enable')!==false)
    //         {
    //             $query = DB::table($table_name)->where('id', $id)->update(['status' => 1]);

    //             DB::commit();
    //             $data['code'] = 200;
    //             $data['success'] = true;
    //             $data['type'] = $type;
    //             $data['message'] = 'Status change successfully.';
    //         }
    //     }
    //     else
    //     {
    //         DB::rollback();
    //         $data['code'] = 401;
    //         $data['success'] = false;
    //         $data['message'] = 'Unauthorized request';
    //     }

    //     return response()->json($data);

    // }
}
