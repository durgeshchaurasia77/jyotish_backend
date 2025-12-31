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
use App\Models\TrainingReel;

class TrainingReelController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create reel', ['only' => ['create']]);
        $this->middleware('permission:edit reel', ['only' => ['edit']]);
        $this->middleware('permission:view reel', ['only' => ['index']]);
        // $this->middleware('permission:delete reel');
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $reels = DB::table('training_reels')
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //         // dd(1);
    //         $datatables = Datatables::of($reels)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                         <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                     </span>';
    //             })
    //             ->editColumn('category', function ($row) {
    //                 if (isset($row->category_id)) {
    //                     $user = DB::table('trainig_categories')
    //                         ->where('id', $row->category_id)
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
    //                 if (Auth::user()->can('edit reel')) {
    //                     $edit_url = url('/admin/training-reel/edit', ['id' => base64_encode($row->id)]);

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
    //                 if (Auth::user()->can('delete reel')) {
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

    //     return view('admin.training-reel.index');
    // }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('training_reels')
        ->join('trainig_categories', 'training_reels.category_id', '=', 'trainig_categories.id')
        ->select('training_reels.*', 'trainig_categories.name')
        ->where('training_reels.status', '<>', 2)
        ->orderBy('training_reels.id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('trainig_categories.name', 'like', "{$search}%")
                ->orWhere('training_reels.title', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $reel = $query->get();
            $paginate = false;
        } else {
            $reel = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.training-reel.reel-list', compact('reel', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.training-reel.index', compact('reel', 'paginate'));
    }
    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $parent_reels = DB::table('trainig_categories')
                ->where('status', '<>', 2)
                ->get();
            return view('admin.training-reel.create', compact('parent_reels'));
        }

        $rules = [
            'category' => 'required',
            'title' =>  'required|regex:/^[A-Za-z &\/]+$/',
            'youtube_url' => 'required',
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
                'title' => $request->input('title'),
                'category_id' => $request->input('category'),
                'youtube_url' => $request->input('youtube_url'),
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            DB::table('training_reels')->insert($data);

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
            $reels = DB::table('training_reels')
                ->where('id', $category_id)
                ->first();

            $parent_reels = DB::table('trainig_categories')
                ->where('status', '<>', 2)
                ->get();

            return view('admin.training-reel.edit', compact('reels', 'parent_reels'));
        }

        $rules = [
            'category' => 'required',
            'title' =>  'required|regex:/^[A-Za-z &\/]+$/',
            'youtube_url' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $reels = DB::table('training_reels')
            ->where('id', $category_id)
            ->first();

        DB::beginTransaction();
        try {
            $data = [
                'title' => $request->input('title'),
                'category_id' => $request->input('category'),
                'youtube_url' => $request->input('youtube_url'),
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('training_reels')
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
    // public function slug()
    // {
    //     $category = DB::table('training_reels')->get();

    //     foreach ($category as $cate) {
    //         $slug = ltrim(rtrim(strtolower(str_replace(array(' ', '/', '%', '°F', '---', '--'), '-', str_replace(array('&', '?', "'", '"'), '', str_replace('(', '', str_replace(')', '', str_replace(',', '', str_replace('®', '', trim($cate->name)))))))), '-'), '-');

    //         // check to see if any other slugs exist that are the same & count them

    //         $slug_count = DB::table('training_reels')->whereRaw("slug RLIKE '^{$slug}(-[0-9]+)?$'")->count();

    //         $slug = $slug_count ? "{$slug}-{$slug_count}" : $slug;

    //         DB::table('reels')->where('id', $cate->id)->update([
    //             'slug' => $slug
    //         ]);
    //     }
    // }

    // public function subCategoryList(Request $request)
    // {
    //     $category_id = $request->category;

    //     $sub_category = DB::table('training_reels')->select('id','name')->where('parent',$category_id)->where('status',1)->get();

    //     if (count($sub_category) > 0) {
    //         return response()->json([
    //             'success' => true,
    //             'value' => $sub_category
    //         ]);
    //     } else
    //         return response()->json([
    //             'success' => false,
    //         ]);

    //     }
    // public function subCategoryList1(Request $request)
    // {
    //     $category_id = $request->category;

    //     $sub_category = DB::table('training_reels')->select('id','name')->where('parent',$category_id)->where('status',1)->get();

    //     if (count($sub_category) > 0) {
    //         return response()->json([
    //             'success' => true,
    //             'value' => $sub_category
    //         ]);
    //     } else
    //         return response()->json([
    //             'success' => false,
    //         ]);

    // }
}
