<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\slider;
use App\Models\City;
use App\Models\Skill;
use App\Models\State;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Income;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class SliderController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view slider',['only' => ['index']]);

        $this->middleware('permission:view slider astrologer category', ['only' => ['index1']]);
        $this->middleware('permission:create slider astrologer category', ['only' => ['create']]);
        $this->middleware('permission:edit slider astrologer category', ['only' => ['edit']]);

        $this->middleware('permission:view slider astrologer product', ['only' => ['index2']]);
        $this->middleware('permission:create slider astrologer product', ['only' => ['create']]);
        $this->middleware('permission:edit slider astrologer product', ['only' => ['edit']]);
    }
    public function index(Request $request)
    {
        return view('admin.slider.index');
    }

    public function index2(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('sliders')
        ->join('categories', 'sliders.product_category', '=', 'categories.id')
        ->select('sliders.*', 'categories.name')
        ->where('sliders.astrologer_category', null)
        ->where('sliders.status', '<>', 2)
        ->orderBy('sliders.id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('categories.name', 'like', "{$search}%")
                ->orWhere('sliders.title', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $slider = $query->get();
            $paginate = false;
        } else {
            $slider = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.slider.remedy-list', compact('slider', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.slider.index-remedy', compact('slider', 'paginate'));
    }
    // public function index2(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $sliders = DB::table('sliders')
    //             ->where('astrologer_category', null)
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();

    //         $datatables = Datatables::of($sliders)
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

    //             ->editColumn('name', function ($row) {
    //                 $category = DB::table('categories')
    //                     ->where('id', $row->product_category)
    //                     ->first();

    //                 if (isset($category)) {
    //                     return $category->name;
    //                 } else {
    //                     return 'null';
    //                 }
    //             })
    //             ->editColumn('image', function ($row) {
    //                 if ($row != null) {
    //                     if ($row->image != null && file_exists(public_path() . '/uploads/slider/' . $row->image)) {
    //                         $avatar = url('uploads/slider/' . $row->image);
    //                     } else {
    //                         $avatar = url('uploads/slider/avatar.png');
    //                     }
    //                 }
    //                 return '<img class="mt-2" src="' . $avatar . '" width="45px" height="40px" alt="img">';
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
    //                 if (Auth::user()->can('edit slider astrologer product')) {
    //                     $edit_url = url('/admin/slider-product/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete slider astrologer product')) {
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
    //                             ' .
    //                     $action_1 .
    //                     '
    //                             ' .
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

    //     return view('admin.slider.index-product');
    // }

    public function index1(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('sliders')
        ->join('astrologer_categories', 'sliders.astrologer_category', '=', 'astrologer_categories.id')
        ->select('sliders.*', 'astrologer_categories.name')
        ->where('sliders.product_category', null)
        ->where('sliders.status', '<>', 2)
        ->orderBy('sliders.id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('astrologer_categories.name', 'like', "{$search}%")
                ->orWhere('sliders.title', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $slider = $query->get();
            $paginate = false;
        } else {
            $slider = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.slider.category-list', compact('slider', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.slider.index-category', compact('slider', 'paginate'));
    }
    // public function index1(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $sliders = DB::table('sliders')
    //             ->where('product_category', null)
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();

    //         $datatables = Datatables::of($sliders)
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

    //             ->editColumn('name', function ($row) {
    //                 // if (isset($row->astrologer_category)) {
    //                 $category = DB::table('astrologer_categories')
    //                     ->where('id', $row->astrologer_category)
    //                     ->first();

    //                 if (isset($category)) {
    //                     return $category->name;
    //                 } else {
    //                     return 'null';
    //                 }
    //                 // }
    //             })
    //             ->editColumn('image', function ($row) {
    //                 if ($row != null) {
    //                     if ($row->image != null && file_exists(public_path() . '/uploads/slider/' . $row->image)) {
    //                         $avatar = url('uploads/slider/' . $row->image);
    //                     } else {
    //                         $avatar = url('uploads/slider/avatar.png');
    //                     }
    //                 }
    //                 return '<img class="mt-2" src="' . $avatar . '" width="45px" height="40px" alt="img">';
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

    //                 if (Auth::user()->can('edit slider astrologer category')) {
    //                     $edit_url = url('/admin/slider-category/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete slider astrologer category')) {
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
    //                             ' .
    //                     $action_1 .
    //                     '
    //                             ' .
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

    //     return view('admin.slider.index-category');
    // }
    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $as = DB::table('astrologer_categories')
                ->where('status', 1)
                ->get();
            $ps = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.slider.create', compact('as', 'ps'));
        }

        $rules = [
            'title' => 'required',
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

                $destination_path = public_path('/uploads/slider');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }

            $data = [
                'title' => $request->input('title'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'astrologer_category' => $request->input('astrologer_category'),
                'product_category' => $request->input('product_category'),
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('sliders')->insert($data);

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
        $slider_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $slider = DB::table('sliders')
                ->where('id', $slider_id)
                ->first();
            $as = DB::table('astrologer_categories')
                ->where('status', 1)
                ->get();
            $ps = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.slider.edit', compact('slider', 'as', 'ps'));
        }

        $rules = [
            'title' => 'required',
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
            $slider = DB::table('sliders')
                ->where('id', $slider_id)
                ->first();
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();
                $destination_path = public_path('/uploads/slider');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $slider->image;
            }
            $data = [
                'title' => $request->input('title'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'astrologer_category' => $request->input('astrologer_category'),
                'product_category' => $request->input('product_category'),
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('sliders')
                ->where('id', $slider_id)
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

    public function create2(Request $request)
    {
        if ($request->isMethod('get')) {
            $as = DB::table('astrologer_categories')
                ->where('status', 1)
                ->get();
            $ps = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.slider.product-create', compact('as', 'ps'));
        }

        $rules = [
            'title' => 'required|regex:/^[A-Za-z &\/]+$/',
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

                $destination_path = public_path('/uploads/slider');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }

            $data = [
                'title' => $request->input('title'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'astrologer_category' => $request->input('astrologer_category'),
                'product_category' => $request->input('product_category'),
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('sliders')->insert($data);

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

    public function edit2(Request $request)
    {
        $slider_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $slider = DB::table('sliders')
                ->where('id', $slider_id)
                ->first();
            $as = DB::table('astrologer_categories')
                ->where('status', 1)
                ->get();
            $ps = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.slider.product-edit', compact('slider', 'as', 'ps'));
        }

        $rules = [
            'title' => 'required|regex:/^[A-Za-z &\/]+$/',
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
            $slider = DB::table('sliders')
                ->where('id', $slider_id)
                ->first();
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();
                $destination_path = public_path('/uploads/slider');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $slider->image;
            }
            $data = [
                'title' => $request->input('title'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'astrologer_category' => $request->input('astrologer_category'),
                'product_category' => $request->input('product_category'),
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('sliders')
                ->where('id', $slider_id)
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
