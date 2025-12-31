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

class CategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create category', ['only' => ['create']]);
        $this->middleware('permission:edit category', ['only' => ['edit']]);
        $this->middleware('permission:view category', ['only' => ['index']]);
        // $this->middleware('permission:delete category');
    }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('categories')
        ->where('status', '<>', 2)
        ->orderBy('id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $categories = $query->get();
            $paginate = false;
        } else {
            $categories = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.category.category-list', compact('categories', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.category.index', compact('categories', 'paginate'));
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $categories = DB::table('categories')
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //         // dd(1);
    //         $datatables = Datatables::of($categories)

    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                         <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                     </span>';
    //             })

    //             ->editColumn('image', function ($row) {
    //                 if ($row != null) {
    //                     if ($row->image != null && file_exists(public_path() . '/uploads/categories/' . $row->image)) {
    //                         $cat = url('uploads/categories/' . $row->image);
    //                     }else{
    //                         $cat = "";
    //                     }
    //                 }
    //                 return '<img class="mt-2" src="' . $cat . '" width="45px" height="40px" alt="img">';
    //             })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })

    //             ->addColumn('label', function ($row) {
    //                 $action_1 = '';
    //                 $action_2 = '';
    //                 $action_3 = '';
    //                 if ($row->label_category == 0) {
    //                     $labelChoices = DB::table('jyotish_mall_label')
    //                         ->where('status', 1)
    //                         ->get();

    //                     $action_1 = '<select id="statusSelect2" class="form-select" aria-label="Default select example">
    //                   ';

    //                     foreach ($labelChoices as $labels) {
    //                         $selected = $labels->value == $row->label_category ? 'selected' : '';
    //                         $dataId = base64_encode($row->id);
    //                         $action_1 .= '<option value="' . $labels->value . '" ' . $selected . ' data-id="' . $dataId . '" >' . $labels->name . '</option>';
    //                     }

    //                     $action_1 .= '</select>';
    //                 } else {
    //                     $labelChoices = DB::table('jyotish_mall_label')
    //                         ->where('status', 1)
    //                         ->get();

    //                     $action_1 = '<select id="statusSelect2" class="form-select" aria-label="Default select example">
    //                    ';

    //                     foreach ($labelChoices as $labels) {
    //                         $selected = $labels->value == $row->label_category ? 'selected' : '';
    //                         $dataId = base64_encode($row->id);
    //                         $action_1 .= '<option value="' . $labels->value . '" ' . $selected . ' data-id="' . $dataId . '" >' . $labels->name . '</option>';
    //                     }

    //                     $action_1 .= '</select>';
    //                 }

    //                 $action =
    //                     '<div class="d-flex align-items-center">
    //                                 <div class="d-flex">
    //                                     ' .
    //                     $action_1 .
    //                     '
    //                                 </div>
    //                             </div>';

    //                 return $action;
    //             })
    //             ->addColumn('action', function ($row) {
    //                 $action_1 = '';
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
    //                 if (Auth::user()->can('edit category')) {
    //                     $edit_url = url('/admin/category/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete category')) {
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

    //         $datatables = $datatables->rawColumns(['check', 'action', 'image', 'label'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.category.index');
    // }

    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $parent_categories = DB::table('categories')
                ->where('status', '<>', 2)
                ->get();

            return view('admin.category.create', compact('parent_categories'));
        }

        $rules = [
            'category_name' =>  'required|regex:/^[A-Za-z &]+$/',
            'suggested_type' => 'required',
            'icon' => 'nullable|mimes:jpeg,jpg,bmp,png,gif,svg',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        if ($request->input('parent_category') == null) {
            $rules = [
                'icon' => 'required|mimes:jpeg,jpg,bmp,png,gif,svg',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validation->errors(),
                ]);
            }
        }

        DB::beginTransaction();
        try {
            if ($request->file('icon')) {
                $image = $request->file('icon');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/categories/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }
            $slug = ltrim(
                rtrim(strtolower(str_replace([' ', '%', '°F', '---', '--'], '-', str_replace(['&', '?'], '', str_replace('(', '', str_replace(')', '', str_replace(',', '', str_replace('®', '', trim($request->category_name)))))))), '-'),
                '-'
            );

            // check to see if any other slugs exist that are the same & count them

            $slug_count = DB::table('categories')
                ->whereRaw("slug RLIKE '^{$slug}(-[0-9]+)?$'")
                ->count();

            $slug = $slug_count ? "{$slug}-{$slug_count}" : $slug;

            $data = [
                'name' => $request->input('category_name'),
                'slug' => $slug,
                'suggested_type' => $request->input('suggested_type'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('categories')->insert($data);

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
        $category_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $category = DB::table('categories')
                ->where('id', $category_id)
                ->first();

            $parent_categories = DB::table('categories')
                ->where('status', '<>', 2)
                ->get();

            return view('admin.category.edit', compact('category', 'parent_categories'));
        }

        $rules = [
            'category_name' =>  'required|regex:/^[A-Za-z &]+$/',
            'suggested_type' => 'required',
            'icon' => 'nullable|mimes:jpeg,jpg,bmp,png,gif,svg',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $category = DB::table('categories')
            ->where('id', $category_id)
            ->first();

        if ($category->image == null) {
            $rules = [
                'icon' => 'required|mimes:jpeg,jpg,bmp,png,gif,svg',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validation->errors(),
                ]);
            }
        }

        DB::beginTransaction();
        try {
            if ($request->file('icon')) {
                $image = $request->file('icon');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/categories/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $category->image;
            }

            $data = [
                'name' => $request->input('category_name'),
                'suggested_type' => $request->input('suggested_type'),
                // 'parent' => $request->input('parent_category') != NULL ? $request->input('parent_category') : 0,
                'image' => !empty($final_image_name) ? $final_image_name : null,

                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('categories')
                ->where('id', $category_id)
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
    public function slug()
    {
        $category = DB::table('categories')->get();

        foreach ($category as $cate) {
            $slug = ltrim(
                rtrim(strtolower(str_replace([' ', '/', '%', '°F', '---', '--'], '-', str_replace(['&', '?', "'", '"'], '', str_replace('(', '', str_replace(')', '', str_replace(',', '', str_replace('®', '', trim($cate->name)))))))), '-'),
                '-'
            );

            // check to see if any other slugs exist that are the same & count them

            $slug_count = DB::table('categories')
                ->whereRaw("slug RLIKE '^{$slug}(-[0-9]+)?$'")
                ->count();

            $slug = $slug_count ? "{$slug}-{$slug_count}" : $slug;

            DB::table('categories')
                ->where('id', $cate->id)
                ->update([
                    'slug' => $slug,
                ]);
        }
    }

    public function setStatusActionLabel(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);
        $type = $request->type;

        DB::beginTransaction();
        if (!empty($table_name) && !empty($id)) {
            $query = DB::table($table_name)
                ->where('id', $id)
                ->update(['label_category' => $type]);

            if (isset($query)) {
                DB::commit();
                $data['code'] = 200;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Status changed successfully.';
            } else {
                DB::rollback();
                $data['code'] = 400;
                $data['success'] = false;
                $data['message'] = 'Failed to update status.';
            }
        } else {
            DB::rollback();
            $data['code'] = 401;
            $data['success'] = false;
            $data['message'] = 'Unauthorized request';
        }
        return response()->json($data);
    }
    public function subCategoryList(Request $request)
    {
        $category_id = $request->category;

        $sub_category = DB::table('categories')
            ->select('id', 'name')
            ->where('parent', $category_id)
            ->where('status', 1)
            ->get();

        if (count($sub_category) > 0) {
            return response()->json([
                'success' => true,
                'value' => $sub_category,
            ]);
        } else {
            return response()->json([
                'success' => false,
            ]);
        }
    }
    public function subCategoryList1(Request $request)
    {
        $category_id = $request->category;

        $sub_category = DB::table('categories')
            ->select('id', 'name')
            ->where('parent', $category_id)
            ->where('status', 1)
            ->get();

        if (count($sub_category) > 0) {
            return response()->json([
                'success' => true,
                'value' => $sub_category,
            ]);
        } else {
            return response()->json([
                'success' => false,
            ]);
        }
    }
}
