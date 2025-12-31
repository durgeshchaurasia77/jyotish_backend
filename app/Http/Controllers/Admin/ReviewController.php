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
use App\Models\AstrologerCategory;
use Str;
use App\Models\Review;
use App\Models\Wallet;
use App\Models\MissCall;
use App\Models\Astrologer;

class ReviewController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:create review', ['only' => ['create']]);
        $this->middleware('permission:edit review', ['only' => ['edit']]);
        // $this->middleware('permission:delete review');
        $this->middleware('permission:delete review request');
        $this->middleware('permission:view review', ['only' => ['index']]);
    }

    public function index(Request $request)
{
    ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

    $query = DB::table('reviews')
                ->leftJoin('users as customer', 'reviews.customer_id', '=', 'customer.id')
                ->leftJoin('users as astrologer', 'reviews.astrologer_id', '=', 'astrologer.id')
                ->where('reviews.status', '<>', 2)
                ->select('reviews.*', 'astrologer.display_name', 'astrologer.name as astrologer_name','customer.name as customer_name')
                ->orderBy('reviews.id', 'DESC');

//    if ($request->filled('search')) {
//         $search = $request->search;
//         $query->where(function ($q) use ($search) {
//             $q->where('reviews.rate', 'like', "%{$search}%")
//             ->orWhere('reviews.astrologer_id', 'like', "%{$search}%")
//             ->orWhere('reviews.customer_id', 'like', "%{$search}%")
//             ->orWhere('astrologer.display_name', 'like', "%{$search}%")
//             ->orWhere('astrologer.name', 'like', "%{$search}%")
//             ->orWhere('customer.name', 'like', "%{$search}%");
//         });
//     }



if ($request->filled('search')) {
    $search = $request->search;

    $query->where(function ($q) use ($search) {
        $q->where('reviews.rate', 'like', "{$search}%")
          ->orWhere('reviews.astrologer_id', 'like', "{$search}%")
          ->orWhere('reviews.customer_id', 'like', "{$search}%")

          ->orWhere(function ($sub) use ($search) {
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
          ->orWhere('customer.name', 'like', "{$search}%");
    });
}


    // Pagination
    $perPage = $request->get('per_page', 15);
    $paginate = true;

    if ($perPage === 'all') {
        $review = $query->get();
        $paginate = false;
    } else {
        $review = $query->paginate((int) $perPage);
    }
    // dd(  $review);
    if ($request->ajax()) {
        $html = view('admin.review.review-list', compact('review', 'paginate'))->render();
        return response()->json(['html' => $html]);
    }

    // For full page view
    return view('admin.review.index', compact('review', 'paginate'));
}

    // public function index(Request $request)
    // {
    //     ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

    //     $query = DB::table('reviews')
    //     ->where('status', '<>', 2)
    //     ->orderBy('id', 'DESC');

    //     if ($request->filled('search')) {
    //         $search = $request->search;
    //         $query->where(function ($q) use ($search) {
    //             $q->where('name', 'like', "%{$search}%");
    //         });
    //     }

    //     // Pagination
    //     $perPage = $request->get('per_page', 15);
    //     $paginate = true;

    //     if ($perPage === 'all') {
    //         $review = $query->get();
    //         $paginate = false;
    //     } else {
    //         $review = $query->paginate((int) $perPage);
    //     }


    //     if (isset($review->customer_id)) {
    //     $user = DB::table('users')
    //     ->where('id', $review->customer_id)
    //     ->first();
    //     if (isset($user)) {
    //         return $user->name;
    //     } else {
    //         return 'null';
    //     }
    // } else {
    //     return 'null';
    // }
    //     if (isset($row->astrologer_id)) {
    //                             $user = DB::table('users')
    //                                 ->where('id', $row->astrologer_id)
    //                                 ->select('users.*')
    //                                 ->first();

    //                             if (isset($user)) {
    //                                 return $user->display_name ?? $user->name;
    //                             } else {
    //                                 return 'null';
    //                             }
    //                         } else {
    //                             return 'null';
    //                         }
    //     // If AJAX request, return partial view
    //     if ($request->ajax()) {
    //         $html = view('admin.review.review-list', compact('review', 'paginate'))->render();
    //         return response()->json(['html' => $html]);
    //     }

    //     // For full page view
    //     return view('admin.review.index', compact('review', 'paginate'));
    // }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $review = DB::table('reviews')
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //         $datatables = Datatables::of($review)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                         <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                     </span>';
    //             })
    //             ->editColumn('name', function ($row) {
    //                 if (isset($row->customer_id)) {
    //                     $user = DB::table('users')
    //                         ->where('id', $row->customer_id)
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
    //             ->editColumn('as_name', function ($row) {
    //                 if (isset($row->astrologer_id)) {
    //                     $user = DB::table('users')
    //                         ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //                         ->where('users.id', $row->astrologer_id)
    //                         ->select('users.*', 'astrologers.display_name')
    //                         ->first();

    //                     if (isset($user)) {
    //                         return $user->display_name ?? $user->name;
    //                     } else {
    //                         return 'null';
    //                     }
    //                 } else {
    //                     return 'null';
    //                 }
    //             })
    //             // ->editColumn('as_name', function ($row) {
    //             //     if (isset($row->astrologer_id)) {
    //             //         $user = DB::table('users')->where('id', $row->astrologer_id)->first();
    //             //         if (isset($user)) {
    //             //             return $user->name;
    //             //         } else {
    //             //             return 'null';
    //             //         }
    //             //     } else {
    //             //         return 'null';
    //             //     }
    //             // })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })
    //             ->addColumn('action', function ($row) {
    //                 $action_1 = '';
    //                 $action_3 = '';
    //                 if ($row->status == 0) {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-dc="' .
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
    //                                     data-bs-original-title="Active" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-ac="' .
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
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-dc="' .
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
    //                                     data-bs-original-title="Active" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-ac="' .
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

    //                 // $edit_url = url('/admin/review/edit', ['id' => base64_encode($row->id)]);

    //                 // $action_2 = '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                 //             data-bs-toggle="tooltip" data-placement="top" title=""
    //                 //             data-bs-original-title="Edit" href="' . $edit_url . '">
    //                 //             <span class="icon">
    //                 //                 <span class="feather-icon">
    //                 //                 <i class="fas fa-edit text-info"></i>
    //                 //                 </span>
    //                 //             </span>
    //                 //         </a>';
    //                 if (Auth::user()->can('delete review')) {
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
    //                              ' .
    //                     $action_1 .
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

    //     return view('admin.review.index');
    // }


    public function reviewDeleteRequest(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('reviews')
                    ->leftJoin('users as customer', 'reviews.customer_id', '=', 'customer.id')
                    ->leftJoin('users as astrologer', 'reviews.astrologer_id', '=', 'astrologer.id')
                    ->where('reviews.status', '<>', 2)
                    ->whereNotNull('reviews.comment_r_delete')
                    ->select('reviews.*', 'astrologer.display_name', 'astrologer.name as astrologer_name','customer.name as customer_name')
                    ->orderBy('reviews.id', 'DESC');

    //    if ($request->filled('search')) {
    //         $search = $request->search;
    //         $query->where(function ($q) use ($search) {
    //             $q->where('reviews.rate', 'like', "%{$search}%")
    //             ->orWhere('reviews.astrologer_id', 'like', "%{$search}%")
    //             ->orWhere('reviews.customer_id', 'like', "%{$search}%")
    //             ->orWhere('astrologer.display_name', 'like', "%{$search}%")
    //             ->orWhere('astrologer.name', 'like', "%{$search}%")
    //             ->orWhere('customer.name', 'like', "%{$search}%");
    //         });
    //     }

   if ($request->filled('search')) {
    $search = $request->search;

    $query->where(function ($q) use ($search) {
        $q->where('reviews.rate', 'like', "{$search}%")
          ->orWhere('reviews.astrologer_id', 'like', "{$search}%")
          ->orWhere('reviews.customer_id', 'like', "{$search}%")

          // astrologer display_name if exists, else name
          ->orWhere(function ($sub) use ($search) {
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

          ->orWhere('customer.name', 'like', "{$search}%");
    });
}


        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $review = $query->get();
            $paginate = false;
        } else {
            $review = $query->paginate((int) $perPage);
        }
        // dd(  $review);
        if ($request->ajax()) {
            $html = view('admin.review.review-delete-list', compact('review', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.review.review-delete-request', compact('review', 'paginate'));
    }
    // public function reviewDeleteRequest(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $review = DB::table('reviews')
    //             ->whereNotNull('comment_r_delete')
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //         $datatables = Datatables::of($review)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                         <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                     </span>';
    //             })
    //             ->editColumn('name', function ($row) {
    //                 if (isset($row->customer_id)) {
    //                     $user = DB::table('users')
    //                         ->where('id', $row->customer_id)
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
    //             ->editColumn('as_name', function ($row) {
    //                 if (isset($row->astrologer_id)) {
    //                     $user = DB::table('users')
    //                         ->join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //                         ->where('users.id', $row->astrologer_id)
    //                         ->select('users.*', 'astrologers.display_name')
    //                         ->first();

    //                     if (isset($user)) {
    //                         return $user->display_name ?? $user->name;
    //                     } else {
    //                         return 'null';
    //                     }
    //                 } else {
    //                     return 'null';
    //                 }
    //             })
    //             // ->editColumn('as_name', function ($row) {
    //             //     if (isset($row->astrologer_id)) {
    //             //         $user = DB::table('users')->where('id', $row->astrologer_id)->first();
    //             //         if (isset($user)) {
    //             //             return $user->name;
    //             //         } else {
    //             //             return 'null';
    //             //         }
    //             //     } else {
    //             //         return 'null';
    //             //     }
    //             // })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })
    //             ->addColumn('action', function ($row) {
    //                 $action_1 = '';
    //                 if ($row->status == 0) {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-dc="' .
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
    //                                     data-bs-original-title="Active" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-ac="' .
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
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-dc="' .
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
    //                                     data-bs-original-title="Active" href="javascript:void(0)"
    //                                         data-customer-id="' .
    //                         htmlspecialchars($row->customer_id) .
    //                         '"
    //                                         data-astrologer-id="' .
    //                         htmlspecialchars($row->astrologer_id) .
    //                         '" data-ac="' .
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

    //                 // $edit_url = url('/admin/review/edit', ['id' => base64_encode($row->id)]);

    //                 // $action_2 = '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                 //             data-bs-toggle="tooltip" data-placement="top" title=""
    //                 //             data-bs-original-title="Edit" href="' . $edit_url . '">
    //                 //             <span class="icon">
    //                 //                 <span class="feather-icon">
    //                 //                 <i class="fas fa-edit text-info"></i>
    //                 //                 </span>
    //                 //             </span>
    //                 //         </a>';

    //                 if (Auth::user()->can('delete review request')) {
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
    //                     $action_3 .
    //                     '
    //                             </div>
    //                         </div>';
    //                 return $action;
    //             });

    //         $datatables = $datatables->rawColumns(['check', 'action'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.review.review-delete-request');
    // }
    // public function index1(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $review = DB::table('reviews')->where('status', '<>', 2)->orderBy('id','DESC')->get();
    //         $datatables = Datatables::of($review)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0"><input type="checkbox" class="form-check-input check-select" id="chk_sel_"><label class="form-check-label" for="chk_sel_"></label></span>';
    //             })

    //             ->editColumn('name', function ($row) {
    //                 if (isset($row->customer_id)) {
    //                     $user = DB::table('users')->where('id', $row->customer_id)->first();

    //                     if (isset($user)) {
    //                         return $user->name;
    //                     } else {
    //                         return 'null';
    //                     }
    //                 } else {
    //                     return 'null';
    //                 }
    //             })
    //             ->editColumn('as_name', function ($row) {
    //                 if (isset($row->astrologer_id)) {
    //                     $user = DB::table('users')->where('id', $row->astrologer_id)->first();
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
    //                 if ($row->status == 0) {
    //                     $action_1 = '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' . base64_encode($row->id) . '" data-id="' . base64_encode($row->id) . '" data-type="' . base64_encode('enable') . '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:red;"></i>
    //                                     </span>
    //                                 </a>
    //                                 <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn d-none"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Active" href="javascript:void(0)" data-ac="' . base64_encode($row->id) . '" data-id="' . base64_encode($row->id) . '" data-type="' . base64_encode('disable') . '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:green;"></i>
    //                                     </span>
    //                                 </a>';
    //                 } else {
    //                     $action_1 = '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn d-none"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' . base64_encode($row->id) . '" data-id="' . base64_encode($row->id) . '" data-type="' . base64_encode('enable') . '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:red;"></i>
    //                                     </span>
    //                                 </a>
    //                                 <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Active" href="javascript:void(0)" data-ac="' . base64_encode($row->id) . '" data-id="' . base64_encode($row->id) . '" data-type="' . base64_encode('disable') . '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:green;"></i>
    //                                     </span>
    //                                 </a>';
    //                 }

    //                 $edit_url = url('/admin/review/edit', ['id' => base64_encode($row->id)]);

    //                 $action_2 = '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                             data-bs-toggle="tooltip" data-placement="top" title=""
    //                             data-bs-original-title="Edit" href="' . $edit_url . '">
    //                             <span class="icon">
    //                                 <span class="feather-icon">
    //                                 <i class="fas fa-edit text-info"></i>
    //                                 </span>
    //                             </span>
    //                         </a>';

    //                 $action_3 = '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover deleteBtn"
    //                             data-bs-toggle="tooltip" data-placement="top" title=""
    //                             data-bs-original-title="Delete" href="javascript:void(0)" data-id="' . base64_encode($row->id) . '">
    //                             <span class="icon">
    //                                 <span class="feather-icon">
    //                                 <i class="fas fa-trash text-danger"></i>
    //                                 </span>
    //                             </span>
    //                         </a>';

    //                 $action = '<div class="d-flex align-items-center">
    //                             <div class="d-flex">
    //                                 ' . $action_1 . '
    //                                 ' . $action_2 . '
    //                                 ' . $action_3 . '
    //                             </div>
    //                         </div>';
    //                 return $action;
    //             });

    //         $datatables = $datatables->rawColumns(['check', 'action'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.review.index');
    // }
    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $customer = DB::table('users')
                ->where('status', 1)
                ->where('is_complete', 1)
                ->where('user_type', 2)
                ->get();
            $astrologer = DB::table('users')
                ->where('status', 1)
                ->where('is_complete', 1)
                ->where('interview_status', 4)
                ->where('user_type', 1)
                ->get();
            return view('admin.review.create', compact('customer', 'astrologer'));
        }
        $rules = [
            'customer_name' => 'required',
            'astrologer_name' => 'required',
            'description' => 'required',
            'rate' => 'required',
            'is_like' => 'required',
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
                'rate' => $request->input('rate'),
                'description' => $request->input('description'),
                'customer_id' => $request->input('customer_name'),
                'astrologer_id' => $request->input('astrologer_name'),
                'is_like' => $request->input('is_like'),
                'is_hide' => isset($request->is_hide) ? 1 : 0,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            DB::table('reviews')->insert($data);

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
        $review_id = base64_decode($request->id);
        if ($request->isMethod('get')) {
            $review = DB::table('reviews')
                ->where('id', $review_id)
                ->first();
            $cn = DB::table('users')
                ->where('status', 1)
                ->where('is_complete', 1)
                ->where('user_type', 2)
                ->get();
            $an = DB::table('users')
                ->where('status', 1)
                ->where('is_complete', 1)
                ->where('interview_status', 4)
                ->where('user_type', 1)
                ->get();
            return view('admin.review.edit', compact('review', 'cn', 'an'));
        }
        $rules = [
            'customer_name' => 'required',
            'astrologer_name' => 'required',
            'description' => 'required',
            'rate' => 'required',
            'is_like' => 'required',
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
            $review = DB::table('reviews')
                ->where('id', $review_id)
                ->first();

            $data = [
                'rate' => $request->input('rate'),
                'description' => $request->input('description'),
                'customer_id' => $request->input('customer_name'),
                'astrologer_id' => $request->input('astrologer_name'),
                'is_like' => $request->input('is_like'),
                'is_hide' => isset($request->is_hide) ? 1 : 0,
                'status' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            // dd($data);
            DB::table('reviews')
                ->where('id', $review->id)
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

    public function setReviewStatusAction(Request $request)
    {
        $table_name = $request->table_name;

        $id = base64_decode($request->id);
        $type = base64_decode($request->type);
        $astrologer_id = $request->astrologer_id;
        $customer_id = $request->customer_id;
        //dd($request->all());
        DB::beginTransaction();
        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            if (stripos($type, 'disable') !== false) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['status' => 0]);
                Astrologer::where('user_id', $astrologer_id)->increment('flag_count');

                MissCall::create([
                    'info_id' => $id,
                    'astrologer_id' => $astrologer_id,
                    'user_id' => $customer_id,
                    'type' => 'flag',
                    'created_at' => now(),
                ]);

                $as_count = Astrologer::where('user_id', $astrologer_id)->first();

                // dd($as_count);
                $total = $as_count->missed_call + $as_count->flag_count;
                // dd($total);
                if ($total >= 60) {
                    $randomNumber = Str::random(10);

                    $walletgit = Wallet::where('astrologer_id', $astrologer_id)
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
                        'astrologer_id' => $astrologer_id,
                        'payment_type' => 'debit',
                        'value' => 1,
                        'total_value' => $remainingBalance2,
                        'payment_id' => 'Penalty -' . $randomNumber,
                        'remark' => 'Miss Call/Chat/Video and Review Delete',
                        'is_success' => 1,
                        'is_miss_call' => 1, //review k liye bhi ye hai
                    ]);
                }
                DB::commit();
                $data['code'] = 200;
                $data['success'] = true;
                $data['type'] = $type;
                $data['message'] = 'Status change successfully.';
            } elseif (stripos($type, 'enable') !== false) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['status' => 1]);
                // Astrologer::where('user_id', $astrologer_id)->increment('flag_count');
                // MissCall::create([
                //     'info_id'=>  $id,
                //     'astrologer_id' =>  $astrologer_id,
                //     'user_id' =>  $customer_id,
                //     'type' => 'flag',
                //     'created_at' => now(),
                // ]);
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
