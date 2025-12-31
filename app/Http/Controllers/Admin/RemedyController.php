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
use App\Models\Product;
use App\Models\AstroProduct;
use Intervention\Image\Facades\Image;

class RemedyController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create remedy', ['only' => ['create']]);
        $this->middleware('permission:edit remedy', ['only' => ['edit']]);
        // $this->middleware('permission:delete remedy');
        $this->middleware('permission:view remedy', ['only' => ['index']]);
    }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('products')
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
            $remedy = $query->get();
            $paginate = false;
        } else {
            $remedy = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.remedy.remedy-list', compact('remedy', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.remedy.index', compact('remedy', 'paginate'));
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $product = DB::table('products')
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //         $datatables = Datatables::of($product)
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

    //             ->addColumn('label', function ($row) {
    //                 $action_1 = '';

    //                 if ($row->product_label == 0) {
    //                     $labelChoices = DB::table('product_label')
    //                         ->where('status', 1)
    //                         ->get();

    //                     $action_1 = '<select id="statusSelect2" class="form-select" aria-label="Default select example">
    //                    ';

    //                     foreach ($labelChoices as $labels) {
    //                         $selected = $labels->value == $row->product_label ? 'selected' : '';
    //                         $dataId = base64_encode($row->id);
    //                         $action_1 .= '<option value="' . $labels->value . '" ' . $selected . ' data-id="' . $dataId . '" >' . $labels->name . '</option>';
    //                     }

    //                     $action_1 .= '</select>';
    //                 } else {
    //                     $labelChoices = DB::table('product_label')
    //                         ->where('status', 1)
    //                         ->get();

    //                     $action_1 = '<select id="statusSelect2" class="form-select" aria-label="Default select example">
    //                     ';

    //                     foreach ($labelChoices as $labels) {
    //                         $selected = $labels->value == $row->product_label ? 'selected' : '';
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
    //                 if (Auth::user()->can('edit remedy')) {
    //                     $edit_url = url('/admin/remedy/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete remedy')) {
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
    //                 $addAstrologer = url('/admin/remedy/add-astrologer', ['id' => base64_encode($row->id)]);
    //                 $action_4 =
    //                     '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Bank Detail" href="' .
    //                     $addAstrologer .
    //                     '">
    //                                     <span class="icon">
    //                                     <span class="feather-icon">
    //                                     <i class="fas fa-user text-primary"></i>
    //                                     </span>
    //                                 </span>
    //                                 </a>';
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
    //                                 ' .
    //                     $action_4 .
    //                     '
    //                             </div>
    //                         </div>';
    //                 return $action;
    //             });

    //         $datatables = $datatables->rawColumns(['check', 'action', 'label'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.remedy.index');
    // }

    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $astrologer = DB::table('users')
                ->where('status', 1)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->orderBy('id', 'DESC')
                ->get();
            $parent_categories = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.remedy.create', compact('parent_categories', 'astrologer'));
        }
        $rules = [
            'title' => 'required',
            // 'astrologer' => 'required',
            'description' => 'required',
            'category' => 'required',
            'short_description' => 'required',
            'youtube_url' => 'required',
            'heading.*' => 'required',
            'description.*' => 'required',
            'price' => 'required|regex:/^[0-9]+$/',
            'image' => 'required',
        ];

        $customMessages = [
            'heading.*.required' => 'The heading field is required for each item.',
            'description.*.required' => 'The description field is required for each item.',
        ];
        $validation = Validator::make($request->all(), $rules, $customMessages);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }
        DB::beginTransaction();
        try {
            // if ($request->file('image')) {
            //     $image = $request->file('image');
            //     $date = date('YmdHis');
            //     $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
            //     $random_no = substr($no, 0, 2);
            //     $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

            //     $destination_path = public_path('/uploads/product');
            //     if (!File::exists($destination_path)) {
            //         File::makeDirectory($destination_path, $mode = 0777, true, true);
            //     }
            //     $image->move($destination_path, $final_image_name);
            // }

            if ($request->hasFile('image')) {
                $destination_path = public_path('/uploads/product/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }

                $chose_point3 = [];

                foreach ($request->file('image') as $file) {
                    $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                    $file->move($destination_path, $imageName);
                    $chose_point3[] = $imageName;
                }

                $json_array2 = json_encode($chose_point3);
            }
            $chose_point = [];
            if ($request->has('heading')) {
                if (count($request->heading) > 0) {
                    foreach ($request->heading as $key => $value) {
                        $chose_point[] = [
                            // $request->heading[$key]=>$request->description[$key],
                            'heading' => $request->heading[$key],
                            'description' => $request->description[$key],
                        ];
                    }
                }
                $json_array = json_encode($chose_point);
            }
            // dd($request->heading);
            $data = [
                'title' => $request->input('title'),
                // 'astrologer_id' => $request->input('astrologer'),
                'category' => $request->input('category'),
                'image' => !empty($json_array2) ? $json_array2 : null,
                'short_description' => $request->input('short_description'),
                'price' => $request->input('price'),
                'youtube_url' => $request->input('youtube_url'),
                'heading' => count($chose_point) > 0 ? json_encode($chose_point) : null,
                'status' => 1,
                'created_at' => now(), // You can use Carbon::now() for Laravel
            ];

            $data2 = DB::table('products')->insertGetId($data);

            // $product = new AstroProduct;
            // // $product->astrologer_id = $request->input('astrologer');
            // $product->category_id = $request->input('category');
            // $product->price = $request->input('price');
            // $product->product_id = $data2;
            // $product->type = 'paid';
            // $product->image = !empty($json_array2) ? $json_array2 : null;
            // $product->status = 1;
            // $product->created_at = now(); // You can use Carbon::now() for Laravel
            // $product->save();

            //    dd($product);
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return $e;
        }
    }

    public function edit(Request $request)
    {
        $product_id = base64_decode($request->id);
        if ($request->isMethod('get')) {
            $astrologer = DB::table('users')
                ->where('status', 1)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->orderBy('id', 'DESC')
                ->get();
            $product = DB::table('products')
                ->where('id', $product_id)
                ->first();
            $user = DB::table('users')
                ->where('id', $product->astrologer_id)
                ->first();
            $parent_categories = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.remedy.edit', compact('product', 'parent_categories', 'astrologer', 'user'));
        }
        $rules = [
            'title' => 'required',
            // 'astrologer' => 'required',
            // 'description' => 'required',
            'category' => 'required',
            'short_description' => 'required',
            'youtube_url' => 'required',
            'heading.*' => 'required',
            'description.*' => 'required',
            'price' => 'required|regex:/^[0-9]+$/',
        ];

        $customMessages = [
            'heading.*.required' => 'The heading field is required for each item.',
            'description.*.required' => 'The description field is required for each item.',
        ];
        $validation = Validator::make($request->all(), $rules, $customMessages);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        DB::beginTransaction();
        try {
            $product = DB::table('products')
                ->where('id', $product_id)
                ->first();

            if ($request->hasFile('image')) {
                $destination_path = public_path('/uploads/product/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }

                $chose_point3 = [];

                foreach ($request->file('image') as $file) {
                    $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                    $file->move($destination_path, $imageName);
                    $chose_point3[] = $imageName;
                }

                $json_array2 = json_encode($chose_point3);
            } else {
                $json_array2 = $product->image;
            }
            //    if ($request->file('image')) {
            //     $image = $request->file('image');
            //     $date = date('YmdHis');
            //     $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
            //     $random_no = substr($no, 0, 2);
            //     $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

            //     $destination_path = public_path('/uploads/product');
            //     if (!File::exists($destination_path)) {
            //         File::makeDirectory($destination_path, $mode = 0777, true, true);
            //     }
            //     $image->move($destination_path, $final_image_name);
            // }
            // else{
            //     $final_image_name = $product->image;
            // }
            $chose_point = [];
            if ($request->has('heading')) {
                if (count($request->heading) > 0) {
                    foreach ($request->heading as $key => $value) {
                        $chose_point[] = [
                            // $request->heading[$key]=>$request->description[$key],
                            'heading' => $request->heading[$key],
                            'description' => $request->description[$key],
                        ];
                    }
                }
                $json_array = json_encode($chose_point);
            }

            $data = [
                'title' => $request->input('title'),
                // 'astrologer_id' => implode(',', $request->input('astrologer')),
                // 'astrologer_id' =>  $request->input('astrologer'),
                'category' => $request->input('category'),
                'image' => !empty($json_array2) ? $json_array2 : null,
                'short_description' => $request->input('short_description'),
                'price' => $request->input('price'),
                'youtube_url' => $request->input('youtube_url'),
                // 'heading' => count($chose_point) > 0 ? json_encode([
                //     'heading' => $chose_point,
                //     'description' =>$chose_point,
                // ]): NULL,
                'heading' => count($chose_point) > 0 ? json_encode($chose_point) : null,
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            // dd($data);
            DB::table('products')
                ->where('id', $product->id)
                ->update($data);
            // $product3 =  DB::table('products')->where('id',$product->id)->first();
            // $data2 = [
            //     'astrologer_id' =>  $request->input('astrologer'),
            //     'category_id' =>  $request->input('category'),
            //     'image' => !empty($json_array2) ? $json_array2 : NULL,
            //     'price' =>  $request->input('price'),
            //     'type' => 'paid',
            //     'status' => 1,
            //     'updated_at' => date('Y-m-d H:i:s')
            // ];
            // DB::table('astro_products')->where('product_id', $product3->id)->update($data2);
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return $e;
        }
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

    public function setEnableAction(Request $request)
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
                    ->update(['is_featured' => 0]);
                DB::commit();
                $data['code'] = 1500;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Disable change successfully.';
            } elseif (stripos($type, 'enable') !== false) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['is_featured' => 1]);

                DB::commit();
                $data['code'] = 200;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Enable change successfully.';
            }
        } else {
            DB::rollback();
            $data['code'] = 401;
            $data['success'] = false;
            $data['message'] = 'Unauthorized request';
        }

        return response()->json($data);
    }

    public function productEdit(Request $request)
    {
        $product_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $product = DB::table('products')
                ->where('id', $product_id)
                ->first();

            $productImage = DB::table('product_image')
                ->where('product_id', $product_id)
                ->get();

            return view('admin.product.product-image', compact('product', 'productImage'));
        }

        $rules = [
            // 'image' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ]);
        }
        $allowedextension = ['jpg', 'jpeg', 'png', 'svg', 'JPG', 'JPEG'];
        if ($request->hasFile('image') && $request->file('image') != "") {
            $filePath = public_path('/uploads/product/');
            $files = $request->file('image');
            foreach ($files as $file) {
                $extension = $file->getClientOriginalExtension();

                $check = in_array($extension, $allowedextension);

                if (!$check) {
                    return response()->json([
                        'success' => false,
                        'errors' => ['image' => 'Only jpg,jpeg,png,svg are allowed !'],
                        'error_type' => 'validation',
                    ]);
                }
            }
            foreach ($files as $file) {
                $image = $file;
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();
                $destination_path = public_path('/uploads/product/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, 0777, true, true);
                }
                $img = Image::make($image->getRealPath());
                $img
                    ->resize('500', '500', function ($constraint) {
                        // $constraint->aspectRatio();
                        // $constraint->upsize();
                    })
                    ->save($destination_path . $final_image_name);

                DB::table('product_image')->insert([
                    'product_id' => $product_id,
                    'image' => $final_image_name,
                    'status' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                // $image->move($destination_path, $final_image_name);
            }

            DB::commit();
        }

        return response()->json([
            'success' => true,
            'custom' => 'yes',
            'errors' => [],
        ]);
    }

    public function productRemove(Request $request)
    {
        $id = base64_decode($request->input('id'));
        DB::beginTransaction();
        try {
            $path = public_path('uploads/product');

            $item = DB::table('product_image')
                ->where('id', $id)
                ->first();

            if ($item != null) {
                if (File::exists($path . $item->image)) {
                    File::delete($path . $item->image);
                }
            }

            DB::table('product_image')
                ->where('id', $id)
                ->delete();

            DB::commit();
            // Do something when it fails
            return response()->json([
                'fail' => false,
                'message' => 'File removed!',
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            // something went wrong
            return $e;
        }
    }

    public function districtAction(Request $request)
    {
        $district = $request->district;

        $ressort2 = DB::table('ressorts')
            ->select('id', 'ressort_name')
            ->where('district_id', $district)
            ->where('status', 1)
            ->get();
        if (count($ressort2) > 0) {
            return response()->json([
                'success' => true,
                'value' => $ressort2,
            ]);
        } else {
            return response()->json([
                'success' => false,
            ]);
        }
    }
    public function productLabel(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);
        $type = $request->type;

        DB::beginTransaction();
        if (!empty($table_name) && !empty($id)) {
            $query = DB::table($table_name)
                ->where('id', $id)
                ->update(['product_label' => $type]);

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
    public function addAstrologer(Request $request)
    {
        $user_id = base64_decode($request->id);
        $rules = [
            'astrologer.*' => 'required',
            'price.*' => 'required',
        ];

        $customMessages = [
            'astrologer.*.required' => 'The astrologer field is required for each item.',
            'price.*.required' => 'The price field is required for each item.',
        ];
        $validation = Validator::make($request->all(), $rules, $customMessages);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        if ($request->isMethod('get')) {

            $astrologer = DB::table('users')
            ->where('status', 1)
            ->where('approved', 1)
            ->where('is_complete', 1)
            ->where('user_type', 1)
            ->where('interview_status', 4)
            ->orderBy('id', 'DESC')
            ->get();

        // Build query with join for search to work
        $query = DB::table('astro_products')
            ->join('users', 'astro_products.astrologer_id', '=', 'users.id')
            ->where('astro_products.product_id', $user_id)
            ->where('astro_products.status', '<>', 2)
            ->orderBy('astro_products.id', 'DESC')
            ->select('astro_products.*', 'users.name as user_name', 'users.display_name');

        // Apply search filter
        // if ($request->filled('search')) {
        //     $search = $request->search;
        //     $query->where(function ($q) use ($search) {
        //         $q->where('users.display_name', 'like', "%{$search}%")
        //           ->orWhere('users.name', 'like', "%{$search}%");
        //     });
        // }

          if ($request->filled('search')) {
    $search = $request->search;

    $query->where(function ($q) use ($search) {
        $q->where(function ($sub) use ($search) {
            $sub->whereNotNull('users.display_name')
                ->where('users.display_name', '!=', '')
                ->where('users.display_name', 'like', "{$search}%");
        })
        ->orWhere(function ($sub) use ($search) {
            $sub->where(function ($inner) {
                $inner->whereNull('users.display_name')
                      ->orWhere('users.display_name', '');
            })
            ->where('users.name', 'like', "{$search}%");
        });
    });
}



        // Pagination logic
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $astroproduct = $query->get();
            $paginate = false;
        } else {
            $astroproduct = $query->paginate((int) $perPage);
        }

        // If AJAX, return HTML view
        if ($request->ajax()) {
            $html = view('admin.remedy.remedy-astrologer-list', compact('astroproduct', 'paginate', 'user_id', 'astrologer'))->render();
            return response()->json(['html' => $html]);
        }

        // For non-AJAX fallback (optional)
        return view('admin.remedy.add-astrologer', compact('astroproduct', 'paginate', 'user_id', 'astrologer'));
    }


        $astrologer1 = Product::where('id', $user_id)->first();

        $chose_point = [];
        if ($request->has('astrologer') && count($request->astrologer) > 0) {
            foreach ($request->astrologer as $key => $value) {
                $chose_point[] = [
                    'astrologer_id' => $value,
                    'price' => $request->input('price')[$key],
                    'discount_price' => $request->input('discount_price')[$key] ?? 0.0,
                    'category_id' => $astrologer1->category, // corrected from $astrologer1->category
                    'product_id' => $astrologer1->id,
                    'type' => 'paid',
                    // 'status' => 1,
                    'image' => $astrologer1->image,
                    'created_at' => now(), // using Laravel helper function for current timestamp
                ];
            }
        }
        DB::table('astro_products')->insert($chose_point);

        return response()->json([
            'success' => true,
        ]);
    }

    // public function addAstrologer(Request $request)
    // {
    //     $user_id = base64_decode($request->id);
    //     $rules = [
    //         'astrologer.*' => 'required',
    //         'price.*' => 'required',
    //     ];

    //     $customMessages = [
    //         'astrologer.*.required' => 'The astrologer field is required for each item.',
    //         'price.*.required' => 'The price field is required for each item.',
    //     ];
    //     $validation = Validator::make($request->all(), $rules, $customMessages);

    //     if ($validation->fails()) {
    //         return response()->json([
    //             'success' => false,
    //             'errors' => $validation->errors(),
    //         ]);
    //     }

    //     if ($request->isMethod('get')) {

    //         $astrologer = DB::table('users')
    //             ->where('status', 1)
    //             ->where('approved', 1)
    //             ->where('is_complete', 1)
    //             ->where('user_type', 1)
    //             ->where('interview_status', 4)
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //         $astroproduct = DB::table('astro_products')
    //             ->where('product_id', $user_id)
    //             ->get();
    //         // $astroproduct = DB::table('astro_products')->get();
    //         return view('admin.remedy.add-astrologer', compact('user_id', 'astrologer', 'astroproduct'));
    //     }

    //     $astrologer1 = Product::where('id', $user_id)->first();

    //     $chose_point = [];
    //     if ($request->has('astrologer') && count($request->astrologer) > 0) {
    //         foreach ($request->astrologer as $key => $value) {
    //             $chose_point[] = [
    //                 'astrologer_id' => $value,
    //                 'price' => $request->input('price')[$key],
    //                 'discount_price' => $request->input('discount_price')[$key] ?? 0.0,
    //                 'category_id' => $astrologer1->category, // corrected from $astrologer1->category
    //                 'product_id' => $astrologer1->id,
    //                 'type' => 'paid',
    //                 // 'status' => 1,
    //                 'image' => $astrologer1->image,
    //                 'created_at' => now(), // using Laravel helper function for current timestamp
    //             ];
    //         }
    //     }
    //     DB::table('astro_products')->insert($chose_point);

    //     return response()->json([
    //         'success' => true,
    //     ]);
    // }

    // public function addDeleteAstrologer(Request $request)
    // {
    //     $user_id = base64_decode($request->id);

    //     $astroproduct = DB::table('astro_products')
    //         ->where('id', $user_id)
    //         ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
    //     DB::commit();
    //     $data['code'] = 200;
    //     $data['result'] = 'success';

    //     $data['message'] = 'Action completed';

    //     return json_encode($data);
    // }

    public function addDeleteAstrologer(Request $request)
{
    try {
        DB::beginTransaction();

        $user_id = base64_decode($request->id);

        // Optional: You can check if the record exists first
        $exists = DB::table('astro_products')->where('id', $user_id)->exists();

        if (!$exists) {
            return response()->json([
                'code' => 404,
                'result' => 'error',
                'message' => 'Astrologer not found.'
            ]);
        }

        // Soft delete logic
        DB::table('astro_products')
            ->where('id', $user_id)
            ->update([
                'status' => 2,
                'deleted_at' => now(),
            ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'result' => 'success',
            'message' => 'Astrologer deleted successfully.'
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'result' => 'error',
            'message' => 'Something went wrong: ' . $e->getMessage()
        ]);
    }
}

    public function addEditAstrologer(Request $request)
    {
        $user_id = base64_decode($request->id);
        $astrologer1 = AstroProduct::where('id', $user_id)->first();
        $price = $astrologer1->price;
        $discountPrice = $astrologer1->discount_price;
        $astrologer = $astrologer1->astrologer_id;
        $astrologer1 = DB::table('users')
            ->where('status', 1)
            ->where('user_type', 1)
            ->where('interview_status', 4)
            ->orderBy('id', 'DESC')
            ->get();
        // dd($astrologer);
        $level = '<option value="">Select Level</option>';

        foreach ($astrologer1 as $option) {
            $selected = $astrologer == $option->id ? 'selected' : '';
            $level .= '<option value="' . $option->id . '" ' . $selected . '>' . $option->name . '</option>';
        }

        return response()->json([
            'success' => true,
            'price' => $price,
            'discountPrice' => $discountPrice,
            'value' => $level,
            'id' => $user_id,
        ]);
    }

    public function addUpdateAstrologer(Request $request)
    {
        $user_id1 = $request->u_id;
        $rules = [
            'astrologer.*' => 'required',
            'price.*' => 'required',
        ];

        $customMessages = [
            'astrologer.*.required' => 'The astrologer field is required for each item.',
            'price.*.required' => 'The price field is required for each item.',
        ];
        $validation = Validator::make($request->all(), $rules, $customMessages);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }
        if ($request->has(['astrologer1', 'price1'])) {
            $chose_point1 = [
                'astrologer_id' => $request->input('astrologer1'),
                'price' => $request->input('price1'),
                'discount_price' => $request->input('discount_price1') ?? 0.0,
                'updated_at' => now(),
            ];
            DB::table('astro_products')
                ->where('id', $user_id1)
                ->update($chose_point1);
            return response()->json([
                'success' => true,
            ]);
        }
    }
}
