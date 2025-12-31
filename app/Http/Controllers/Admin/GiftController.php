<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactInformation;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use App\Helpers\Helper;
use App\Models\Gift;

class GiftController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create gift', ['only' => ['create']]);
        $this->middleware('permission:edit gift', ['only' => ['edit']]);
        // $this->middleware('permission:delete gift');
        $this->middleware('permission:view gift', ['only' => ['index']]);
    }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('gifts')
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
            $gift = $query->get();
            $paginate = false;
        } else {
            $gift = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.gift.gift-list', compact('gift', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.gift.index', compact('gift', 'paginate'));
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
            // $gift = DB::table('gifts')
            //     ->where('status', '<>', 2)
            //     ->orderBy('id', 'DESC')
    //             ->get();

    //         $datatables = Datatables::of($gift)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                         <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                     </span>';
    //             })

    //             // ->editColumn('check', function ($row) {
    //             //     return '<span class="form-check mb-0"><input type="checkbox" class="form-check-input check-select" id="chk_sel_"><label class="form-check-label" for="chk_sel_"></label></span>';
    //             // })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })
    //             ->editColumn('image', function ($row) {

    //                 if ($row->image != null && file_exists(public_path() . '/uploads/gift/' . $row->image)) {
    //                     $image = url('uploads/gift/' . $row->image);
    //                 }else{
    //                     $image = "";
    //                 }
    //                  return '<img class="mt-2" src="' . $image . '" width="45px" height="40px" alt="img">';
    //             })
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
    //                 if (Auth::user()->can('edit gift')) {
    //                     $edit_url = url('/admin/gift/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete gift')) {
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

    //         $datatables = $datatables->rawColumns(['check', 'action', 'image'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.gift.index');
    // }

    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            return view('admin.gift.create');
        }

        $rules = [
            'title' => 'required',
            'image' => 'required',
            'price' => 'required|regex:/^[0-9]+$/',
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
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/gift');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $category->image;
            }

            $data = [
                'title' => $request->input('title'),
                'price' => $request->input('price'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('gifts')->insert($data);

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
        $gift_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $gift = DB::table('gifts')
                ->where('id', $gift_id)
                ->first();
            return view('admin.gift.edit', compact('gift'));
        }

        $rules = [
            'title' => 'required',
            'price' => 'required|regex:/^[0-9]+$/',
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
            $gift = DB::table('gifts')
                ->where('id', $gift_id)
                ->first();
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/gift');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $gift->image;
            }
            $data = [
                'title' => $request->input('title'),
                'price' => $request->input('price'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('gifts')
                ->where('id', $gift_id)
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
