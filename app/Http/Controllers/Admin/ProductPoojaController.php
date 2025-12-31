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
use App\Models\Astrologer;
use App\Models\User;

use Intervention\Image\Facades\Image;

class ProductPoojaController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create pooja', ['only' => ['create']]);
        $this->middleware('permission:edit pooja', ['only' => ['edit']]);
        // $this->middleware('permission:delete pooja');
        $this->middleware('permission:view pooja', ['only' => ['index']]);
    }


    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('product_poojas')
        ->leftJoin('users as astrologer', 'product_poojas.astrologer_id', '=', 'astrologer.id')
        ->where('product_poojas.status', '<>', 2)
        ->select('product_poojas.*', 'astrologer.display_name', 'astrologer.name as astrologer_name')
        ->orderBy('product_poojas.id', 'DESC');


        // if ($request->filled('search')) {
        //     $search = $request->search;
        //     $query->where(function ($q) use ($search) {
        //         $q->where('product_poojas.title', 'like', "%{$search}%")
        //         ->orWhere('product_poojas.astrologer_id', 'like', "%{$search}%")
        //         ->orWhere('astrologer.display_name', 'like', "%{$search}%")
        //         ->orWhere('astrologer.name', 'like', "%{$search}%");
        //     });
        // }
if ($request->filled('search')) {
    $search = $request->search;

    $query->where(function ($q) use ($search) {
        $q->where('product_poojas.title', 'like', "{$search}%")
          ->orWhere('product_poojas.astrologer_id', 'like', "{$search}%")
          ->orWhere(function ($sub) use ($search) {
              $sub->whereNotNull('astrologer.display_name')
                  ->where('astrologer.display_name', '!=', '')
                  ->where('astrologer.display_name', 'like', "{$search}%");
          })
          ->orWhere(function ($sub) use ($search) {
              $sub->where(function ($inner) {
                  $inner->whereNull('astrologer.display_name')
                        ->orWhere('astrologer.display_name', '');
              })->where('astrologer.name', 'like', "{$search}%");
          });
    });
}


         if ($request->filled('search')) {
    $search = $request->search;

    $query->where(function ($q) use ($search) {
        $q->where(function ($sub) use ($search) {
            $sub->whereNotNull('astrologer.display_name')
                ->where('astrologer.display_name', '!=', '')
                ->where('astrologer.display_name', 'like', "{$search}%");
        })
        ->orWhere(function ($sub) use ($search) {
            $sub->where(function ($inner) {
                $inner->whereNull('astrologer.display_name')
                      ->orWhere('astrologer.display_name', '');
            })
            ->where('astrologer.name', 'like', "{$search}%");
        })
        ->orWhere('product_poojas.title', 'like', "{$search}%")
        ->orWhere('product_poojas.astrologer_id', 'like', "{$search}%");
    });
}

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $pooja = $query->get();
            $paginate = false;
        } else {
            $pooja = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.product-e-pooja.pooja-list', compact('pooja', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.product-e-pooja.index', compact('pooja', 'paginate'));
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $product = DB::table('product_poojas')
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
    //             ->editColumn('name', function ($row) {
    //                 if (isset($row->astrologer_id)) {
    //                     $user = DB::table('users')
    //                         ->where('id', $row->astrologer_id)
    //                         ->first();
    //                     if (isset($user)) {
    //                         return $user->name;
    //                     } else {
    //                         return 'null';
    //                     }
    //                 } else {
    //                     return 'null';
    //                 }
    //             })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })
    //             ->editColumn('time', function ($row) {
    //                 return date('Y-m-d H:i:s A', strtotime($row->time));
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

    //                 if (Auth::user()->can('edit pooja')) {
    //                     $edit_url = url('/admin/product-e-pooja/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete pooja')) {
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

    //         $datatables = $datatables->rawColumns(['check', 'action', 'time'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.product-e-pooja.index');
    // }

    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $as = User::where('status', 1)
                ->where('user_type', 1)
                ->where('approved', 1)
                ->where('interview_status', 4)
                ->where('is_complete', 1)
                ->get();
            $parent_categories = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.product-e-pooja.create', compact('parent_categories', 'as'));
        }
        $rules = [
            'title' => 'required',
            'description' => 'required',
            'category' => 'required',
            'short_description' => 'required',
            'title_price.*' => 'required',
            'price_description.*' => 'required',
            'price.*' => 'required|regex:/^[0-9]+$/',
            'astrologer_id' => 'required',
            'image' => 'required',
            'time' => 'required',
            'discountprice.*' => 'nullable|regex:/^[0-9]+$/',
        ];

        $customMessages = [
            'title_price.*.required' => 'The title field is required for each item.',
            'price_description.*.required' => 'The description field is required for each item.',
            'astrologer_id' => 'The Astrologer field is required for each item.',
            'time' => 'The select the time',
            'price.*.required' => 'The price field is required for each item.',
            'price.*.regex' => 'The price field must be a valid number for each item.',
            'discountprice.*.regex' => 'The price field must be a valid number for each item.',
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
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/product_pooja');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }
            $chose_point = [];

            if ($request->has('price') && count($request->price) > 0) {
                foreach ($request->price as $key => $value) {
                    $chose_point[] = [
                        // $request->price[$key]=>$request->price_description[$key]=>$request->title_price[$key],
                        // 'price' => $request->price[$key],
                        // 'price_description' => $request->price_description[$key],
                        // 'title_price' => $request->title_price[$key],
                        // 'discountprice' => $request->discountprice[$key],
                        'price' => $request->price[$key],
                        'price_description' => $request->price_description[$key],
                        'price_title' => $request->title_price[$key],
                        'price_discount' => $request->discountprice[$key],
                    ];
                }
            }

            $json_array = json_encode($chose_point);
            $data = [
                'title' => $request->input('title'),
                'category' => $request->input('category'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'short_description' => $request->input('short_description'),
                'astrologer_id' => $request->input('astrologer_id'),
                'time' => $request->input('time'),
                'description' => $request->input('description'),
                'price' => count($chose_point) > 0 ? json_encode($chose_point) : null,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            DB::table('product_poojas')->insert($data);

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
            $product = DB::table('product_poojas')
                ->where('id', $product_id)
                ->first();
            $as = User::where('status', 1)
                ->where('approved', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4)
                ->where('is_complete', 1)
                ->get();
            $parent_categories = DB::table('categories')
                ->where('status', 1)
                ->get();
            return view('admin.product-e-pooja.edit', compact('product', 'parent_categories', 'as'));
        }
        $rules = [
            'title' => 'required',
            'description' => 'required',
            'category' => 'required',
            'short_description' => 'required',
            'title_price.*' => 'required',
            'price_description.*' => 'required',
            'price.*' => 'required|regex:/^[0-9]+$/',
            'astrologer_id' => 'required',
            'time' => 'required',
            'discountprice.*' => 'nullable|regex:/^[0-9]+$/',
        ];

        $customMessages = [
            'title_price.*.required' => 'The title field is required for each item.',
            'price_description.*.required' => 'The description field is required for each item.',
          'price.*.required' => 'The price field is required for each item.',
            'price.*.regex' => 'The price field must be a valid number for each item.',
            'discountprice.*.regex' => 'The price field must be a valid number for each item.',
            'astrologer_id' => 'The Astrologer field is required for each item.',
            'time' => 'The select the time',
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
            $product = DB::table('product_poojas')
                ->where('id', $product_id)
                ->first();
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/product_pooja');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $product->image;
            }
            $chose_point = [];

            if ($request->has('price') && count($request->price) > 0) {
                foreach ($request->price as $key => $value) {
                    $chose_point[] = [
                        // $request->price[$key]=>$request->price_description[$key]=>$request->title_price[$key],
                        'price' => $request->price[$key],
                        'price_description' => $request->price_description[$key],
                        'price_title' => $request->title_price[$key],
                        'price_discount' => $request->discountprice[$key],
                    ];
                }
            }
            $data = [
                'title' => $request->input('title'),
                'category' => $request->input('category'),
                'image' => !empty($final_image_name) ? $final_image_name : null,
                'short_description' => $request->input('short_description'),
                'astrologer_id' => $request->input('astrologer_id'),
                'time' => $request->input('time'),
                'description' => $request->input('description'),
                'price' => count($chose_point) > 0 ? json_encode($chose_point) : null,
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            DB::table('product_poojas')
                ->where('id', $product->id)
                ->update($data);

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
            $product = DB::table('product_poojas')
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
}
