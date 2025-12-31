<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Customer;
use App\Models\City;
use App\Models\Skill;
use App\Models\State;
use App\Models\Gift;
use Str;
use \App\Models\AstrologerOnlineTime;
use App\Models\Wallet;
use App\Models\AstrologerOfferPrice;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\MonthWithdrawal;
use App\Models\ChMessage;
use Illuminate\Http\Request;
use App\Models\Follower;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use App\Models\Astrologer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use App\Models\Interviewer;
use App\Models\InterviewerAssign;
use App\Models\AstroProduct;
use App\Models\Product;
use App\Models\PaymentSuccess;
use App\Models\WalletAstrologer;
use Helper;
use App\Models\Availability;
use App\Models\AstrologerChoice;
use App\Models\AstrologerBankDetail;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
use App\Models\Communication;

class AstrologerController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view astrologer', ['only' => ['index']]);
        $this->middleware('permission:create astrologer', ['only' => ['create']]);
        $this->middleware('permission:edit astrologer', ['only' => ['edit']]);
        $this->middleware('permission:create penalty', ['only' => ['createPenalty']]);
        $this->middleware('permission:view astrologer price offer', ['only' => ['AstrolgoerPriceOfferList']]);
        $this->middleware('permission:view astrologer commission', ['only' => ['AstrolgoerCommisionList']]);
        $this->middleware('permission:view suggested astrologer', ['only' => ['AstrolgoerRemedyList']]);


        $this->middleware('permission:view order pooja', ['only' => ['orderPoojaHistory']]);
        $this->middleware('permission:view order remedy', ['only' => ['orderRemedyHistory']]);
        $this->middleware('permission:view call history', ['only' => ['callHistory']]);
        $this->middleware('permission:view chat history', ['only' => ['chatHistory']]);
        $this->middleware('permission:view report request', ['only' => ['report']]);
        $this->middleware('permission:view wallet history', ['only' => ['WalletHistory']]);

        $this->middleware('permission:view astrologer payment', ['only' => ['AstrolgoerPayment']]);
        $this->middleware('permission:view penalty', ['only' => ['indexPenalty']]);
        $this->middleware('permission:create penalty', ['only' => ['createPenalty']]);
        // $this->middleware('permission:delete penalty',['only' => ['indexPenalty']]);
    }

    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query = DB::table('astrologers')
            ->join('users', 'astrologers.user_id', '=', 'users.id')
            ->select(
                'astrologers.*',
                'users.id as u_id',
                'users.avatar',
                'users.label',
                'users.name',
                'users.created_at as u_created_at',
                'users.display_name',
                'users.email',
                'users.mobile',
                'users.approved',
                'users.interview_status',
                'users.status as u_status',
                'users.token_number',
                'users.is_waitlist'
            )
            ->where('users.status', '<>', 2)
            ->where('astrologers.status', '<>', 2)
            ->orderByDesc('astrologers.user_id');

        // Filters
        if ($request->filled('label')) {
            $query->where('users.label', $request->label);
        }

        if ($request->filled('interview_status')) {
            $query->where('users.interview_status', $request->interview_status);
        }

        if ($request->filled('u_status') && in_array($request->u_status, ['0', '1'])) {
            $query->where('users.status', $request->u_status);
        }

        // // Search filter
        // if ($request->filled('search')) {
        //     $search = $request->search;
        //     $query->where(function ($q) use ($search) {
        //         $q->where('users.name', 'like', "%{$search}%")
        //         ->orWhere('users.display_name', 'like', "%{$search}%")
        //         ->orWhere('users.mobile', 'like', "%{$search}%")
        //           ->orWhere('users.id', 'like', "%{$search}%");
        //     });
        // }
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->whereNotNull('users.display_name')
                        ->where('users.display_name', '!=', '')
                        ->where('users.display_name', 'like', "{$search}%");
                })
                    ->orWhere(function ($subQuery) use ($search) {
                        $subQuery->where(function ($innerQuery) use ($search) {
                            $innerQuery->whereNull('users.display_name')
                                ->orWhere('users.display_name', '=', '');
                        })->where('users.name', 'like', "{$search}%");
                    })
                    ->orWhere('users.mobile', 'like', "{$search}%")
                    ->orWhere('users.id', 'like', "{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 50);
        $paginate = true;

        if ($perPage === 'all') {
            $astrologers = $query->get();
            $paginate = false;
        } else {
            $astrologers = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.astrologer.astrologer-list', compact('astrologers', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.astrologer.index', compact('astrologers', 'paginate'));
    }

    // public function index(Request $request)
    // {
    //     ini_set('memory_limit', '-1');
    //     if ($request->ajax()) {
    //         $astrologers = DB::table('astrologers')
    //             ->join('users', 'astrologers.user_id', '=', 'users.id')
    //             ->select(
    //                 'astrologers.*',
    //                 'users.id as u_id',
    //                 'users.avatar',
    //                 'users.label',
    //                 'users.name',
    //                 'users.created_at as u_created_at',
    //                 'users.display_name',
    //                 'users.email',
    //                 'users.mobile',
    //                 'users.approved',
    //                 'users.interview_status',
    //                 'users.status as u_status',
    //                 'users.token_number',
    //                 'users.is_waitlist'
    //             )
    //             ->where('users.status', '<>', 2)
    //             ->where('astrologers.status', '<>', 2)
    //             ->orderBy('astrologers.user_id', 'DESC');

    //         if ($request->has('label') && $request->label !== null) {
    //             $astrologers->where('users.label', $request->label);
    //         }

    //         if ($request->has('interview_status') && $request->interview_status !== null) {
    //             $astrologers->where('users.interview_status', $request->interview_status);
    //         }

    //         if ($request->has('status') && $request->status !== null) {
    //             $astrologers->where('users.status', $request->status);
    //         }
    //         //  dd($request->status);
    //         $astrologers = $astrologers->get();

    //   $datatables = Datatables::of($astrologers)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                         <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                     </span>';
    //             })
    //             ->editColumn('name', function ($row) {
    //                 return $row->display_name ?? $row->name;
    //             })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->u_created_at));
    //             })

    //             ->editColumn('image', function ($row) {
    //                 if ($row != null) {
    //                     if ($row->avatar != null && file_exists(public_path() . '/uploads/astrologer/' . $row->avatar)) {
    //                         $image = url('uploads/astrologer/' . $row->avatar);
    //                     } else {
    //                         $image = url('uploads/astrologer/avatar.png');
    //                     }
    //                 }
    //                 return '<img class="mt-2" src="' . $image . '" width="45px" height="40px" alt="img">';
    //                 // return '<img class="mt-2" src="/assets/img/testimonial-1.jpg" width="45px" height="40px" alt="img">';
    //             })
    //             ->addColumn('action', function ($row) {
    //                 $action_1 = '';
    //                 $action_2 = '';
    //                 $action_3 = '';
    //                 if ($row->u_status == 0) {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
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
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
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
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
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
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('disable') .
    //                         '">
    //                                     <span class="icon">
    //                                     <i class="fas fa-circle-dot" style="color:green;"></i>
    //                                     </span>
    //                                 </a>';
    //                 }

    //                 if (Auth::user()->can('edit astrologer')) {
    //                     $edit_url = url('/admin/astrologer/edit', ['id' => base64_encode($row->user_id)]);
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
    //                 if (Auth::user()->can('delete astrologer')) {
    //                     $action_3 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover deleteBtn"
    //                             data-bs-toggle="tooltip" data-placement="top" title=""
    //                             // data-bs-original-title="Delete" href="javascript:void(0)" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '">
    //                             <span class="icon">
    //                                 <span class="feather-icon">
    //                                 <i class="fas fa-trash text-danger"></i>
    //                                 </span>
    //                             </span>
    //                         </a>';
    //                 }
    //                 $action_4 =
    //                     '  <a type="button" class="btn" id="interview-assign" data-id="' .
    //                     base64_encode($row->u_id) .
    //                     '">
    //                         <i class="fa fa-user"></i>
    //                     </a>';
    //                 $image_url = url('/admin/astrologer-gallery/edit', ['id' => base64_encode($row->id)]);

    //                 $action_5 =
    //                     '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                         data-bs-toggle="tooltip" data-placement="top" title=""
    //                         data-bs-original-title="astrologer Image" href="' .
    //                     $image_url .
    //                     '">
    //                         <span class="icon">
    //                         <span class="feather-icon">
    //                         <i class="fas fa-image text-primary"></i>
    //                         </span>
    //                     </span>
    //                     </a>';

    //                 $countData = AstrologerBankDetail::where('astrologer_id', $row->user_id)
    //                     ->where('status', 0)
    //                     ->count();

    //                 $bank = url('/admin/astrologers/bank-detail', ['id' => base64_encode($row->user_id)]) . '?id_type=astro_id';
    //                 $action_6 =
    //                     '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Bank Detail" href="' .
    //                     $bank .
    //                     '">
    //                                     <span class="icon">
    //                                         <span class="feather-icon">
    //                                         <i class="fas fa-bank text-info"></i>
    //                                         </span>
    //                                         <span class="badge bg-secondary">' .
    //                     $countData .
    //                     '</span>
    //                                     </span>
    //                                 </a>';
    //                 $information = url('/admin/astrologer/details', ['id' => base64_encode($row->user_id)]);

    //                 $action_7 =
    //                     '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                                 data-bs-toggle="tooltip" data-placement="top" title=""
    //                                 data-bs-original-title="astrologer" href="' .
    //                     $information .
    //                     '">
    //                                 <span class="icon">
    //                                 <span class="feather-icon">
    //                                 <i class="fas fa-eye text-primary"></i>
    //                                 </span>
    //                             </span>
    //                             </a>';

    //                 $action =
    //                     '<div class="d-flex align-items-center">
    //                             <div class="d-flex">
    //                              ' .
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
    //                                 ' .
    //                     $action_5 .
    //                     '
    //                                 ' .
    //                     $action_6 .
    //                     '
    //                                 ' .
    //                     $action_7 .
    //                     '
    //                             </div>
    //                         </div>';
    //                 return $action;
    //             })
    //             ->addColumn('approved', function ($row) {
    //                 $action_1 = '';
    //                 if ($row->approved == '0') {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover approvedBtn"
    //                                         data-bs-toggle="tooltip" data-placement="top" title=""
    //                                         data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('enable') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fas fa-toggle-off" style="color:red;"><br>
    //                                         <p style="font-size:8px;">Rejected</p></i>                                                </span>
    //                                     </a>
    //                                     <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover approvedBtn d-none"
    //                                         data-bs-toggle="tooltip" data-placement="top" title=""
    //                                         data-bs-original-title="Active" href="javascript:void(0)" data-ac="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('disable') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fas fa-toggle-on" style="color:green;"> <br>
    //                                         <p style="font-size:8px;">Approved</p></i>                                       </span>
    //                                     </a>';
    //                     // dd($action_1);s
    //                 } elseif ($row->approved == '1') {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover approvedBtn d-none"
    //                                         data-bs-toggle="tooltip" data-placement="top" title=""
    //                                         data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('enable') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fas fa-toggle-off" style="color:red;">   <br>
    //                                         <p style="font-size:8px;">Rejected</p></i>                                         </span>
    //                                     </a>
    //                                     <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover approvedBtn"
    //                                         data-bs-toggle="tooltip" data-placement="top" title=""
    //                                         data-bs-original-title="Active" href="javascript:void(0)" data-ac="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('disable') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fas fa-toggle-on" style="color:green;">
    //                                         <br>
    //                                         <p style="font-size:8px;">Approved</p></i>
    //                                                                              </span>
    //                                     </a>';
    //                 } else {
    //                     $action_1 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover approvedBtn d-none"
    //                                         data-bs-toggle="tooltip" data-placement="top" title=""
    //                                         data-bs-original-title="Inactive" href="javascript:void(0)" data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('pending') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fas fa-toggle-off" style="color:gray;">
    //                                         <br>
    //                                         <p style="font-size:8px;">Pending</p></i>                                        </span>
    //                                     </a>
    //                                     <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                                         data-bs-toggle="tooltip" data-placement="top" title=""
    //                                         data-bs-original-title="Active" href="javascript:void(0)" data-ac="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('disable') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fas fa-toggle-on" style="color:gray;">
    //                                         <br>
    //                                         <p style="font-size:8px;">Pending</p></i>                                       </span>
    //                                     </a>';
    //                 }

    //                 $action =
    //                     '<div class="d-flex align-items-center">
    //                                 <div class="d-flex">
    //                                 ' .
    //                     $action_1 .
    //                     '
    //                                  </div>
    //                             </div>';
    //                 return $action;
    //             })

    //             ->addColumn('status', function ($row) {
    //                 if ($row->u_status == 0) {
    //                     return 'Inactive';
    //                 } elseif ($row->u_status == 1) {
    //                     return 'Active';
    //                 }
    //             })

    //             ->addColumn('is_waitlist', function ($row) {
    //                 $action_1 = '';
    //                 if ($row->is_waitlist == '0') {
    //                     $action_1 =
    //                         '<p data-bs-original-title="Inactive" href="javascript:void(0)" data-ac="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('disable') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fa-solid fa-bookmark" style="color:gray;"></i>                                        </span>
    //                                     </p>';
    //                     // dd($action_1);
    //                 } else {
    //                     $action_1 =
    //                         '<p data-bs-original-title="Active" href="javascript:void(0)" data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('enable') .
    //                         '">
    //                                         <span class="icon">
    //                                         <i class="fa-solid fa-bookmark" style="color:green;"></i>                                        </span>
    //                                     </p>';
    //                 }

    //                 $action =
    //                     '<div class="d-flex align-items-center">
    //                                 <div class="d-flex">
    //                                 ' .
    //                     $action_1 .
    //                     '
    //                                  </div>
    //                             </div>';
    //                 return $action;
    //             })

    //             ->addColumn('label', function ($row) {
    //                 $action_1 = '';

    //                 if ($row->label == 0) {
    //                     $labelChoices = DB::table('astrologer_choices')
    //                         ->where('status', 1)
    //                         ->get();

    //                     $action_1 = '<select id="statusSelect2" class="form-select" aria-label="Default select example">
    //                    ';

    //                     foreach ($labelChoices as $labels) {
    //                         $selected = $labels->value == $row->label ? 'selected' : '';
    //                         $dataId = base64_encode($row->u_id);
    //                         $action_1 .= '<option value="' . $labels->value . '" ' . $selected . ' data-id="' . $dataId . '" >' . $labels->name . '</option>';
    //                     }

    //                     $action_1 .= '</select>';
    //                 } else {
    //                     $labelChoices = DB::table('astrologer_choices')
    //                         ->where('status', 1)
    //                         ->get();

    //                     $action_1 = '<select id="statusSelect2" class="form-select" aria-label="Default select example">
    //                     ';

    //                     foreach ($labelChoices as $labels) {
    //                         $selected = $labels->value == $row->label ? 'selected' : '';
    //                         $dataId = base64_encode($row->u_id);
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

    //             ->addColumn('interview_status', function ($row) {
    //                 $action_1 = '';
    //                 if ($row->interview_status == '0' && $row->approved != '0') {
    //                     $action_1 =
    //                         '<select id="statusSelect" class="form-select" aria-label="Default select example">
    //                     <option value="0" ' .
    //                         ($row->interview_status == 0 ? 'selected' : '') .
    //                         '>Pending</option>
    //                     <option value="1" ' .
    //                         ($row->interview_status == 1 ? 'selected' : '') .
    //                         'data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('1') .
    //                         '">Shortlist</option>
    //                     <option value="2" ' .
    //                         ($row->interview_status == 2 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('2') .
    //                         '">Round 1</option>
    //                     <option value="3" ' .
    //                         ($row->interview_status == 3 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('3') .
    //                         '">Round 2</option>
    //                     <option value="4" ' .
    //                         ($row->interview_status == 4 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('4') .
    //                         '">Complete</option>
    //                     <option value="5" ' .
    //                         ($row->approved == 0 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('5') .
    //                         '">Rejected</option>
    //                     </select>';
    //                 } elseif ($row->interview_status == '1' && $row->approved != '0') {
    //                     $action_1 =
    //                         '<select id="statusSelect" class="form-select" aria-label="Default select example">
    //                     <option value="1" ' .
    //                         ($row->interview_status == 1 ? 'selected' : '') .
    //                         'data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('1') .
    //                         '">Shortlisted</option>
    //                     <option value="2" ' .
    //                         ($row->interview_status == 2 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('2') .
    //                         '">Round 1</option>
    //                     <option value="3" ' .
    //                         ($row->interview_status == 3 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('3') .
    //                         '">Round 2</option>
    //                     <option value="4" ' .
    //                         ($row->interview_status == 4 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('4') .
    //                         '">Complete</option>
    //                     <option value="5" ' .
    //                         ($row->approved == 0 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('5') .
    //                         '">Rejected</option>
    //                     </select>';
    //                 } elseif ($row->interview_status == '2' && $row->approved != '0') {
    //                     $action_1 =
    //                         '<select id="statusSelect" class="form-select" aria-label="Default select example">
    //                     <option value="2" ' .
    //                         ($row->interview_status == 2 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('2') .
    //                         '">Round 1 Completed</option>
    //                     <option value="3" ' .
    //                         ($row->interview_status == 3 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('3') .
    //                         '">Round 2</option>
    //                     <option value="4" ' .
    //                         ($row->interview_status == 4 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('4') .
    //                         '">Complete</option>
    //                    <option value="5" ' .
    //                         ($row->approved == 0 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('5') .
    //                         '">Rejected</option>
    //                      </select>';
    //                 } elseif ($row->interview_status == '3' && $row->approved != '0') {
    //                     $action_1 =
    //                         '<select id="statusSelect" class="form-select" aria-label="Default select example">
    //                     <option value="3" ' .
    //                         ($row->interview_status == 3 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('3') .
    //                         '">Round 2 Completed</option>
    //                     <option value="4" ' .
    //                         ($row->interview_status == 4 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('4') .
    //                         '">Complete</option>
    //                   <option value="5" ' .
    //                         ($row->approved == 0 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('5') .
    //                         '">Rejected</option>
    //                      </select>';
    //                 } elseif ($row->interview_status == '4' && $row->approved != '0') {
    //                     $action_1 =
    //                         '<select id="statusSelect" class="form-select" aria-label="Default select example">
    //                     <option value="4" ' .
    //                         ($row->interview_status == 4 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('4') .
    //                         '">Completed</option>
    //                   <option value="5" ' .
    //                         ($row->approved == 0 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('5') .
    //                         '">Rejected</option>
    //                     </select>';
    //                 } else {
    //                     $action_1 =
    //                         '<select id="statusSelect" class="form-select" aria-label="Default select example">
    //                   <option value="5" ' .
    //                         ($row->approved == 0 ? 'selected' : '') .
    //                         ' data-dc="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-id="' .
    //                         base64_encode($row->u_id) .
    //                         '" data-type="' .
    //                         base64_encode('5') .
    //                         '">Rejected</option>
    //                     </select>';
    //                 }
    //                 if (($row->interview_status == '1' || $row->interview_status == '2') && $row->approved != '0') {
    //                     $video_url = url('/admin/astrologer/video', ['id' => base64_encode($row->user_id)]);

    //                     $action_2 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover "
    //                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                     data-bs-original-title="Edit" href="' .
    //                         $video_url .
    //                         '">
    //                     <span class="icon">
    //                         <span class="feather-icon">
    //                         <i class="fas fa-video text-info"></i>
    //                         </span>
    //                     </span>
    //                 </a>';
    //                 } else {
    //                     $action_2 = '';
    //                 }
    //                 $chat_url = url('/chatify', ['id' => $row->u_id]);

    //                 $action_3 =
    //                     '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                 data-bs-toggle="tooltip" data-placement="top" title=""
    //                 data-bs-original-title="Edit" href="' .
    //                     $chat_url .
    //                     '">
    //                 <span class="icon">
    //                     <span class="feather-icon">
    //                     <i class="fas fa-message text-info"></i>
    //                     </span>
    //                 </span>
    //             </a>';
    //                 $action =
    //                     '<div class="d-flex align-items-center">
    //                                 <div class="d-flex">
    //                                 ' .
    //                     $action_1 .
    //                     '
    //                                 ' .
    //                     $action_2 .
    //                     '
    //                                 ' .
    //                     $action_3 .
    //                     '
    //                                  </div>
    //                             </div>';
    //                 return $action;
    //             });
    //         $datatables = $datatables->rawColumns(['check', 'action', 'image', 'approved', 'interview_status', 'is_waitlist', 'label', 'status'])->make(true);
    //         return $datatables;
    //     }
    //     // $query2 =  DB::table('astrologers')
    //     // ->join('users', 'astrologers.user_id', '=', 'users.id')
    //     // ->select(
    //     //     'astrologers.*',
    //     //     'users.id as u_id',
    //     //     'users.avatar',
    //     //     'users.label',
    //     //     'users.name',
    //     //     'users.display_name as user_display_name', // ✅ Alias added
    //     //     'users.email',
    //     //     'users.mobile',
    //     //     'users.approved',
    //     //     'users.interview_status',
    //     //     'users.token_number',
    //     //     'users.is_waitlist'
    //     // )
    //     // ->where('users.status', '<>', 2)
    //     // ->where('astrologers.status', '<>', 2)
    //     // ->orderBy('astrologers.id', 'DESC');

    //     // // ✅ Apply filters dynamically
    //     // if ($request->has('label') && !empty($request->label)) {
    //     //     $query2->where('users.label', $request->label);
    //     // }

    //     // if ($request->has('interview_status') && !empty($request->interview_status)) {
    //     //     $query2->where('users.interview_status', $request->interview_status);
    //     // }

    //     // dd( $query2);
    //     // return DataTables::of($query2)->make(true);

    //     return view('admin.astrologer.index');
    // }

    public function getAstrologers(Request $request)
    {
        $query = DB::table('astrologers')
            ->join('users', 'astrologers.user_id', '=', 'users.id')
            ->select(
                'astrologers.*',
                'users.id as u_id',
                'users.avatar',
                'users.label',
                'users.name',
                'users.display_name',
                'users.email',
                'users.mobile',
                'users.approved',
                'users.interview_status',
                'users.status',
                'users.token_number',
                'users.is_waitlist'
            )
            ->where('users.status', '<>', 2)
            ->where('astrologers.status', '<>', 2)
            ->orderBy('astrologers.id', 'DESC');

        // ✅ Apply filters dynamically
        if ($request->has('label') && !empty($request->label)) {
            $query->where('users.label', $request->label);
        }

        if ($request->has('interview_status') && !empty($request->interview_status)) {
            $query->where('users.interview_status', $request->interview_status);
        }

        return DataTables::of($query2)->make(true);
    }

    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $state1 = DB::table('states')
                ->where('status', 1)
                ->get();
            $skill1 = DB::table('skills')
                ->where('status', 1)
                ->get();
            $primaryskill1 = DB::table('skills')
                ->where('status', 1)
                ->where('p_skill', 'skill')
                ->get();
            $language1 = DB::table('languages')
                ->where('status', 1)
                ->get();
            $income1 = DB::table('incomes')
                ->where('status', 1)
                ->get();
            $qualification1 = DB::table('qualifications')
                ->where('status', 1)
                ->get();
            return view('admin.astrologer.create', compact('state1', 'skill1', 'language1', 'income1', 'qualification1', 'primaryskill1'));
        }
        // Validation Rules
        $rules = [
            'gender' => 'required',
            'dob' => 'required|date|before_or_equal:today',
            'marital' => 'required',
            'state_id' => 'required',
            'city_id' => 'required',
            'country' => 'required|regex:/^[A-Za-z &]+$/|max:255',
            'pincode' => 'required|regex:/^[0-9]+$/',
            'primary_skill_id' => 'required',
            'all_skill_id' => 'required',
            'language_id' => 'required',
            'experience_year' => 'required|regex:/^[0-9]+$/',
            'hours' => 'required|regex:/^[0-9]+$/',
            'working_platform' => 'required',
            'onboard' => 'required',
            'source_income_id' => 'required',
            'qualification_id' => 'required',
            'learn_astrology' => 'required',
            'image' => 'nullable',
            'name' => 'required|regex:/^[A-Za-z ]+$/',
            'email' => 'required|email',
            'address' => 'required',
            'mobile' => 'required|regex:/^[1-9][0-9]{9}$/|not_regex:/^-/',
            // 'mobile' => 'required|regex:/^[0-9]{10}$/',
            'refer_jyotish' => 'required',
            'minimum_earning' => 'required|regex:/^[0-9]+$/',
            'bio' => 'required',
            'image' => 'required',
            'travel_countries' => 'required',
            'currently_working_stauts' => 'required',
            'challenges' => 'required',
            'hear_astrotalk' => 'nullable|regex:/^[A-Za-z &]+$/|max:255',

            // Chat
            'chat_price' => 'required|numeric|min:1',
            'chat_discount_price' => 'required|numeric|lt:chat_price',

            // Call
            'call_price' => 'required|numeric|min:1',
            'call_discount_price' => 'required|numeric|lt:call_price',

            // Video
            'video_price' => 'required|numeric|min:1',
            'video_discount_price' => 'required|numeric|lt:video_price',
        ];

        // Custom error messages
        $customMessages = [
            'mobile.required' => 'Mobile number is required.',
            'mobile.regex' => 'Mobile number must be exactly 10 digits.',
            // 'mobile.not_regex' => 'Mobile number cannot start with a negative sign (-).',
        ];

        // Validator
        $validator = Validator::make($request->all(), $rules, $customMessages);

        // Conditional validation for status fields based on price conditions
        if ($request->filled('chat_price') && $request->filled('chat_discount_price') && $request->chat_price >= 1 && $request->chat_discount_price < $request->chat_price) {
            $validator->sometimes('status_chat', 'required', function ($input) {
                return $input->chat_price >= 1 && $input->chat_discount_price < $input->chat_price;
            });
        }

        if ($request->filled('call_price') && $request->filled('call_discount_price') && $request->call_price >= 1 && $request->call_discount_price < $request->call_price) {
            $validator->sometimes('status_call', 'required', function ($input) {
                return $input->call_price >= 1 && $input->call_discount_price < $input->call_price;
            });
        }

        if ($request->filled('video_price') && $request->filled('video_discount_price') && $request->video_price >= 1 && $request->video_discount_price < $request->video_price) {
            $validator->sometimes('status_video', 'required', function ($input) {
                return $input->video_price >= 1 && $input->video_discount_price < $input->video_price;
            });
        }

        // If validation fails
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ]);
        }


        DB::beginTransaction();
        try {
            $data1 = [
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'mobile' => $request->input('mobile'),
                'display_name' => $request->input('display_name'),
                'user_type' => 1,
                'status' => 1,
                'is_complete' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $user_id = DB::table('users')->insertGetId($data1);
            $tokenNumber = '100' . $user_id;
            $update_id = DB::table('users')
                ->where('id', $user_id)
                ->update([
                    'token_number' => $tokenNumber,
                ]);
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/astrologer/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }
            $data = [
                'user_id' => $user_id,
                'image' => !empty($final_image_name) ? $final_image_name : 'avatar.png',
                'gender' => $request->gender,
                'dob' => $request->dob,
                'marital' => $request->marital,
                'address' => $request->address,
                'state_id' => $request->state_id,
                'city_id' => $request->city_id,
                'country' => $request->country,
                'pincode' => $request->pincode,
                'primary_skill_id' => implode(',', $request->primary_skill_id) ?? null,
                'all_skill_id' => implode(',', $request->all_skill_id) ?? null,
                'language_id' => implode(',', $request->language_id) ?? null,
                'experience_year' => $request->experience_year,
                'hours' => $request->hours,
                'hear_astrotalk' => $request->hear_astrotalk,
                'working_platform' => $request->working_platform,
                'onboard' => $request->onboard,
                'source_income_id' => implode(',', $request->source_income_id) ?? null,
                'qualification_id' => $request->qualification_id,
                'learn_astrology' => $request->learn_astrology,
                'instagram_link' => $request->instagram_link,
                'facebook_link' => $request->facebook_link,
                'linkedin_link' => $request->linkedin_link,
                'youtube_link' => $request->youtube_link,
                'website_link' => $request->website_link,
                'refer_jyotish' => $request->refer_jyotish,
                'minimum_earning' => $request->minimum_earning,
                'bio' => $request->bio,
                'travel_countries' => $request->travel_countries,
                'currently_working_stauts' => $request->currently_working_stauts,
                'challenges' => $request->challenges,
                'display_name' => $request->display_name,
                // 'discount_price' => $request->discount_price,
                'free_chat' => $request->free_chat ?? 0,
                'chat_price' => $request->chat_price ?? 0,
                'chat_discount_price' => $request->chat_discount_price ?? 0,
                'status_chat' => $request->status_chat ?? 0,
                'call_price' => $request->call_price ?? 0,
                'call_discount_price' => $request->call_discount_price ?? 0,
                'status_call' => $request->status_call ?? 0,
                'video_price' => $request->video_price ?? 0,
                'video_discount_price' => $request->video_discount_price ?? 0,
                'status_video' => $request->status_video ?? 0,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            $data2 = [
                'avatar' => !empty($final_image_name) ? $final_image_name : 'avatar.png',
                'display_name' => $request->display_name,
            ];

            $data3 = [
                'astrologer_id' => $user_id,
                'chat_price' => $request->chat_price ?? 0,
                'discount_chat_price' => $request->chat_discount_price ?? 0,
                'status_chat_price' => $request->status_chat ?? 0,
                'audio_call' => $request->call_price ?? 0,
                'discount_audio_call' => $request->call_discount_price ?? 0,
                'status_audio_call' => $request->status_call ?? 0,
                'anonymous_call' => $request->video_price ?? 0,
                'discount_anonymous_call' => $request->video_discount_price ?? 0,
                'status_anonymous_call' => $request->status_video ?? 0,
                'video_call' => $request->video_price ?? 0,
                'discount_video_call' => $request->video_discount_price ?? 0,
                'status_video_call' => $request->status_video ?? 0,
                'private_call' => $request->video_price ?? 0,
                'discount_private_call' => $request->video_discount_price ?? 0,
                'status_private_call' => $request->status_video ?? 0,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            DB::table('astrologers')->insert($data);
            DB::table('users')
                ->where('id', $user_id)
                ->update($data2);
            DB::table('astrologer_prices')->insert($data3);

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
        $user_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $user = User::where('id', $user_id)
                ->with('astrologer')
                ->first();
            $state1 = State::where('status', 1)->get();
            $state2 = State::where('status', 1)
                ->where('name', $user->astrologer->state_id)
                ->first();
            if (isset($state2)) {
                $city1 = City::where('state_id', $state2->id)
                    ->where('status', 1)
                    ->get();
            } else {
                $city1 = [];
            }
            $skill1 = DB::table('skills')
                ->where('status', 1)
                ->get();
            $primaryskill1 = DB::table('skills')
                ->where('status', 1)
                ->where('p_skill', 'skill')
                ->get();
            $language1 = DB::table('languages')
                ->where('status', 1)
                ->get();
            $income1 = DB::table('incomes')
                ->where('status', 1)
                ->get();
            $qualification1 = DB::table('qualifications')
                ->where('status', 1)
                ->get();
            return view('admin.astrologer.edit', compact('state1', 'state2', 'user', 'skill1', 'language1', 'income1', 'qualification1', 'primaryskill1', 'city1'));
        }

        // Validation Rules
        $rules = [
            'gender' => 'required',
            'dob' => 'required|date|before_or_equal:today',
            'marital' => 'required',
            'state_id' => 'required',
            'city_id' => 'required',
            'country' => 'required|regex:/^[A-Za-z &]+$/|max:255',
            'pincode' => 'required|regex:/^[0-9]+$/',
            'primary_skill_id' => 'required',
            'all_skill_id' => 'required',
            'language_id' => 'required',
            'experience_year' => 'required|regex:/^[0-9]+$/',
            'hours' => 'required|regex:/^[0-9]+$/',
            'working_platform' => 'required',
            'onboard' => 'required',
            'source_income_id' => 'required',
            'qualification_id' => 'required',
            'learn_astrology' => 'required',
            'image' => 'nullable',
            'name' => 'required|regex:/^[A-Za-z ]+$/',
            'email' => 'required|email',
            'address' => 'required',
            'mobile' => 'required|regex:/^[1-9][0-9]{9}$/|not_regex:/^-/',


            // 'mobile' => 'required|regex:/^[0-9]{10}$/',
            'refer_jyotish' => 'required',
            'minimum_earning' => 'required|regex:/^[0-9]+$/',
            'bio' => 'required',
            'travel_countries' => 'required',
            'currently_working_stauts' => 'required',
            'challenges' => 'required',
            'hear_astrotalk' => 'nullable|regex:/^[A-Za-z &]+$/|max:255',

            // Chat
            'chat_price' => 'required|numeric|min:1',
            'chat_discount_price' => 'required|numeric|lt:chat_price',

            // Call
            'call_price' => 'required|numeric|min:1',
            'call_discount_price' => 'required|numeric|lt:call_price',

            // Video
            'video_price' => 'required|numeric|min:1',
            'video_discount_price' => 'required|numeric|lt:video_price',
        ];

        // Custom error messages
        $customMessages = [
            'mobile.required' => 'Mobile number is required.',
            'mobile.regex' => 'Mobile number must be exactly 10 digits.',
            // 'mobile.not_regex' => 'Mobile number cannot start with a negative sign (-).',
        ];

        // Validator
        $validator = Validator::make($request->all(), $rules, $customMessages);

        // Conditional validation for status fields based on price conditions
        // if ($request->filled('chat_price') && $request->filled('chat_discount_price') && $request->chat_price >= 1 && $request->chat_discount_price < $request->chat_price) {
        //     $validator->sometimes('status_chat', 'required', function ($input) {
        //         return $input->chat_price >= 1 && $input->chat_discount_price < $input->chat_price;
        //     });
        // }

        // if ($request->filled('call_price') && $request->filled('call_discount_price') && $request->call_price >= 1 && $request->call_discount_price < $request->call_price) {
        //     $validator->sometimes('status_call', 'required', function ($input) {
        //         return $input->call_price >= 1 && $input->call_discount_price < $input->call_price;
        //     });
        // }

        // if ($request->filled('video_price') && $request->filled('video_discount_price') && $request->video_price >= 1 && $request->video_discount_price < $request->video_price) {
        //     $validator->sometimes('status_video', 'required', function ($input) {
        //         return $input->video_price >= 1 && $input->video_discount_price < $input->video_price;
        //     });
        // }

        // If validation fails
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ]);
        }


        DB::beginTransaction();
        try {
            $astrologer1 = DB::table('users')
                ->where('id', $user_id)
                ->first();
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/astrologer/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            } else {
                $final_image_name = $astrologer1->avatar;
            }
            $data1 = [
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'mobile' => $request->input('mobile'),
                'display_name' => $request->input('display_name'),
                'user_type' => 1,
                'status' => 1,
                'is_complete' => 1,
                'avatar' => !empty($final_image_name) ? $final_image_name : 'avatar.png',
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $data = [
                // 'user_id'=> $user_id ,
                'gender' => $request->gender,
                'dob' => $request->dob,
                'marital' => $request->marital,
                'address' => $request->address,
                'state_id' => $request->state_id,
                'city_id' => $request->city_id,
                'country' => $request->country,
                'pincode' => $request->pincode,
                'primary_skill_id' => implode(',', $request->primary_skill_id) ?? null,
                'all_skill_id' => implode(',', $request->all_skill_id) ?? null,
                'language_id' => implode(',', $request->language_id) ?? null,
                'experience_year' => $request->experience_year,
                'hours' => $request->hours,
                'hear_astrotalk' => $request->hear_astrotalk,
                'working_platform' => $request->working_platform,
                'onboard' => $request->onboard,
                'source_income_id' => implode(',', $request->source_income_id) ?? null,
                'qualification_id' => $request->qualification_id,
                'learn_astrology' => $request->learn_astrology,
                'instagram_link' => $request->instagram_link,
                'facebook_link' => $request->facebook_link,
                'linkedin_link' => $request->linkedin_link,
                'youtube_link' => $request->youtube_link,
                'website_link' => $request->website_link,
                'refer_jyotish' => $request->refer_jyotish,
                'minimum_earning' => $request->minimum_earning,
                'bio' => $request->bio,
                'travel_countries' => $request->travel_countries,
                'currently_working_stauts' => $request->currently_working_stauts,
                'challenges' => $request->challenges,
                'display_name' => $request->display_name,
                // 'discount_price' => $request->discount_price,
                'free_chat' => $request->free_chat ?? 0,
                'chat_price' => $request->chat_price ?? 0,
                'chat_discount_price' => $request->chat_discount_price ?? 0,
                'status_chat' => $request->status_chat ?? 0,
                'call_price' => $request->call_price ?? 0,
                'call_discount_price' => $request->call_discount_price ?? 0,
                'status_call' => $request->status_call ?? 0,
                'video_price' => $request->video_price ?? 0,
                'video_discount_price' => $request->video_discount_price ?? 0,
                'status_video' => $request->status_video ?? 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            DB::table('users')
                ->where('id', $user_id)
                ->update($data1);
            DB::table('astrologers')
                ->where('user_id', $user_id)
                ->update($data);

            $astrologerPrice = DB::table('astrologer_prices')
                ->where('astrologer_id', $user_id)
                ->first();

            $data3 = [
                'chat_price' => $request->chat_price ?? 0,
                'discount_chat_price' => $request->chat_discount_price ?? 0,
                'status_chat_price' => $request->status_chat ?? 0,
                'audio_call' => $request->call_price ?? 0,
                'discount_audio_call' => $request->call_discount_price ?? 0,
                'status_audio_call' => $request->status_call ?? 0,
                'anonymous_call' => $request->video_price ?? 0,
                'discount_anonymous_call' => $request->video_discount_price ?? 0,
                'status_anonymous_call' => $request->status_video ?? 0,
                'video_call' => $request->video_price ?? 0,
                'discount_video_call' => $request->video_discount_price ?? 0,
                'status_video_call' => $request->status_video ?? 0,
                'private_call' => $request->video_price ?? 0,
                'discount_private_call' => $request->video_discount_price ?? 0,
                'status_private_call' => $request->status_video ?? 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if ($astrologerPrice) {
                // Update the existing record
                DB::table('astrologer_prices')
                    ->where('astrologer_id', $user_id)
                    ->update($data3);
            } else {
                // Add the astrologer_id to the data array before inserting
                $data3['astrologer_id'] = $user_id;
                $data3['created_at'] = date('Y-m-d H:i:s');
                // Insert a new record
                DB::table('astrologer_prices')->insert($data3);
            }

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
    public function cityList(Request $request)
    {
        $stateId = $request->input('state_id');

        $cities = City::where('state_id', $stateId)
            ->where('status', 1)
            ->get();

        if ($cities->count() > 0) {
            return response()->json([
                'success' => true,
                'value' => $cities,
            ]);
        } else {
            return response()->json([
                'success' => false,
            ]);
        }
    }

    // public function setStatusActionApprovednew(Request $request)
    // {
    //     // dd($request->all());

    //     $table_name = $request->table_name;

    //     $id = base64_decode($request->id);
    //     $type = base64_decode($request->type);

    //     // dd($request->all());
    //     DB::beginTransaction();
    //     if ($request->ajax() && !empty($table_name) && !empty($id)) {

    //         $token=[];
    //         $user_id = base64_decode($request->id);
    //         if ($user_id) {
    //             $user = User::where('id', $user_id)->with('astrologer')->first();
    //             $token[] = $user->device_token;
    //         }
    //         // Prepare the payload for the push notification
    //         // dd($type);
    //         if ($type == 'disable') {
    //             $payload = [
    //                 'registration_ids' => $token,
    //                 'mutable_content' => true,
    //                 'notification' => [
    //                     'title' => "Jyotish Rahsaya",
    //                     'body' => "Sorry your are rejected",
    //                     'type' => "Reject",
    //                 ],
    //                 'data' => [
    //                     'title' => "Jyotish Rahsaya",
    //                     'body' => "Sorry your are rejected",
    //                     'type' => "Reject",
    //                 ],
    //             ];
    //            }
    //              if($type == 'enable') {
    //             $payload = [
    //                 'registration_ids' => $token,
    //                 'mutable_content' => true,
    //                 'notification' => [
    //                     'title' => "Jyotish Rahsaya",
    //                     'body' => "Your are approved Successfully",
    //                     'type' => "Approved",
    //                 ],
    //                 'data' => [
    //                     'title' => "Jyotish Rahsaya",
    //                     'body' => "Your are approved Successfully",
    //                     'type' => "Approved",
    //                 ],
    //             ];
    //            }

    //         // Send the push notification using cURL
    //         $url = 'https://fcm.googleapis.com/fcm/send';
    //         $encodedData = json_encode($payload);

    //         $headers = [
    //             'Authorization:key=' . env('API_SERVER_KEY') ,
    //             'Content-Type: application/json',
    //         ];
    //         // dd($headers);
    //         $ch = curl_init();

    //         curl_setopt($ch, CURLOPT_URL, $url);
    //         curl_setopt($ch, CURLOPT_POST, true);
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    //         curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    //         // Disabling SSL Certificate support temporarly
    //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //         curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedData);
    //         // Execute post
    //         $result = curl_exec($ch);
    //         if ($result === FALSE) {
    //             die('Curl failed: ' . curl_error($ch));
    //         }
    //         // Close connection
    //         curl_close($ch);
    //         // FCM response
    //         // dd($result,$payload);

    //         if(stripos($type,'disable')!==false)
    //         {
    //             $query = DB::table($table_name)->where('id', $id)->update(['approved' => 0]);

    //             DB::commit();
    //             $data['code'] = 200;
    //             $data['success'] = true;
    //             $data['type'] = $type;
    //             $data['message'] = 'Status change successfully.';
    //         }
    //         elseif(stripos($type,'enable')!==false)
    //         {
    //             $data1 = DB::table($table_name)->where('id', $id)->first();
    //             // dd($data);
    //             if($data1->interview_status != 4){
    //                 $query =DB::table($table_name)->where('id', $id)->update(['approved' => 2]);
    //             }else{
    //                 $query = DB::table($table_name)->where('id', $id)->update(['approved' => 1]);
    //             }
    //             DB::commit();
    //             $data['code'] = 200;
    //             $data['success'] = true;
    //             $data['type'] = $type;
    //             $data['message'] = 'Status change successfully.';
    //         }
    //         // elseif(stripos($type,'pending')!==false)
    //         // {
    //         //     $query = DB::table($table_name)->where('id', $id)->update(['approved' => 2]);

    //         //     DB::commit();
    //         //     $data['code'] = 200;
    //         //     $data['success'] = true;
    //         //     $data['type'] = $type;
    //         //     $data['message'] = 'Status change successfully.';
    //         // }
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

    public function astrologerDetails(Request $request)
    {
        $user_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $user = User::where('id', $user_id)
                ->with('astrologer')
                ->first();

            $total_follower = Follower::where('astrologer_id', $user->id)
                ->where('status', 1)
                ->count('astrologer_id');
            $com = Communication::where('astrologer_id', $user->id)
                ->where('order_count', 1)
                ->first();
            $duration_chat = Communication::where('astrologer_id', $user->id)
                ->where('order_count', 1)
                ->where('type', 'chat')
                ->sum('duration_time');

            $duration_call = Communication::where('astrologer_id', $user->id)
                ->where('order_count', 1)
                ->where('type', 'call')
                ->sum('duration_time');

            $total_duration_chat = $this->formatDuration($duration_chat);
            $total_duration_call = $this->formatDuration($duration_call);

            $state1 = State::where('status', 1)->get();
            $state2 = State::where('status', 1)
                ->where('name', $user->astrologer->state_id)
                ->first();
            if (isset($state2)) {
                $city1 = City::where('state_id', $state2->id)
                    ->where('status', 1)
                    ->get();
            } else {
                $city1 = [];
            }
            $skill1 = DB::table('skills')
                ->where('status', 1)
                ->get();
            $primaryskill1 = DB::table('skills')
                ->where('status', 1)
                ->where('p_skill', 'skill')
                ->get();
            $language1 = DB::table('languages')
                ->where('status', 1)
                ->get();
            $income1 = DB::table('incomes')
                ->where('status', 1)
                ->get();
            $qualification1 = DB::table('qualifications')
                ->where('status', 1)
                ->get();
            $degree1 = DB::table('degrees')
                ->where('status', 1)
                ->get();

            $availabilities = Availability::where('user_id', $user->id)
                ->select('date', DB::raw('DATE_FORMAT(date, "%a") as day'))
                ->groupBy('date', 'day')
                ->get();

            $filteredAvailabilities = [];

            foreach ($availabilities as $availability) {
                $dayOfWeek = Carbon::parse($availability->date)->format('l'); // Full name of the day

                // Fetch all time intervals for the specific date
                $timeIntervals = Availability::where('user_id', $user_id)
                    ->where('date', $availability->date)
                    ->select('time_from', 'time_to')
                    ->get()
                    ->map(function ($interval) {
                        return $interval->time_from . ' - ' . $interval->time_to;
                    });

                $filteredAvailabilities[$dayOfWeek][] = [
                    'date' => Carbon::parse($availability->date)->format('d F Y'),
                    'intervals' => $timeIntervals,
                ];
            }

            $orderProduct = Wallet::whereNotNull('product_id')
                ->where('is_success', 1)
                ->where('payment_type', 'credit')
                ->where('astrologer_id', $user_id)
                ->count();
            // dd( $orderProduct);
            $chat = Communication::join('users', 'communications.user_id', '=', 'users.id')
                ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
                ->where('communications.astrologer_id', $user_id)
                ->where('communications.type', 'chat')
                ->where('users.status', 1)
                ->where('users.user_type', 2) // Filter by type
                ->orderBy('communications.created_at', 'DESC')
                ->select(
                    'user_infos.*',
                    'users.id as user_id',
                    'users.name',
                    'users.avatar',
                    'users.user_type',
                    'communications.id as communication_id',
                    'communications.duration_time',
                    'communications.type as communication_type',
                    'communications.created_at as communication_created_at',
                    'communications.start_time',
                    'communications.end_time',
                    'communications.total_price',
                    'communications.info_id',
                    'communications.is_freechat',
                    'communications.order_id',
                    'communications.order_count as communication_order_count'
                )
                ->get();

            $call = Communication::join('users', 'communications.user_id', '=', 'users.id')
                ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
                ->where('communications.astrologer_id', $user_id)
                ->where('communications.type', 'call')
                ->where('users.status', 1)
                ->where('users.user_type', 2) // Filter by type
                ->orderBy('communications.created_at', 'DESC')
                ->select(
                    'user_infos.*',
                    'users.id as user_id',
                    'users.name',
                    'users.avatar',
                    'users.user_type',
                    'communications.id as communication_id',
                    'communications.duration_time',
                    'communications.type as communication_type',
                    'communications.created_at as communication_created_at',
                    'communications.start_time',
                    'communications.end_time',
                    'communications.total_price',
                    'communications.info_id',
                    'communications.is_freechat',
                    'communications.order_id',
                    'communications.order_count as communication_order_count'
                )
                ->get();

            $wallets = Wallet::where('astrologer_id', $user_id)
                ->whereNotNull('customer_d_id')
                ->where('is_success', 1)
                ->orderBy('id', 'DESC')
                ->select('wallets.*')
                ->get();

            $earningsByAstrologerLifeTime = DB::table('wallets')
                ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                ->where('astrologer_id', $user_id)
                 ->where('payment_type', 'credit')
                ->whereNotNull('customer_d_id')
                ->groupBy('astrologer_id')
                ->first();




            $earningsByAstrologerAvailable2 = Wallet::where('astrologer_id', $user_id)
                ->where('is_success', 1)
                ->where('payment_type', 'debit')
                ->whereNotNull('customer_d_id')
                ->where(function ($query) {
                    $query
                        ->where('is_penalty', 1)
                        ->orWhere('is_miss_call', 1)
                        ->orWhere('is_withdrawal', 1);
                })
                ->groupBy('astrologer_id')
                ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                ->get();
                // dd( $earningsByAstrologerAvailable2);
            $availableEarnings = $earningsByAstrologerAvailable2->first()->earnings ?? 0; // Default to 0 if no result
            $lifeTimeEarnings = $earningsByAstrologerLifeTime->earnings ?? 0;
            $totalAvailable = (string) ($lifeTimeEarnings - $availableEarnings);
            // dd( $availableEarnings,  $lifeTimeEarnings ,$totalAvailable);
            $t_price = round($lifeTimeEarnings, 2);
            $available_price = round($totalAvailable, 2);
            // dd($t_price);
            $followers = Follower::where('astrologer_id', $user_id)
                ->where('status', 1)
                ->orderBy('id', 'DESC')
                ->select('customer_id', 'created_at') // Include 'customer_id' here
                ->get();

            $followerDetails = [];

            foreach ($followers as $follower) {
                $user2 = User::where('users.id', $follower->customer_id)
                    ->where('users.status', 1)
                    ->where('users.user_type', 2)
                    ->select('users.id', 'users.mobile', 'users.avatar', 'users.name')
                    ->first();

                if ($user2) {
                    // Combine user details with follower's created_at timestamp
                    $followerDetails[] = [
                        'id' => $user2->id,
                        'mobile' => $user2->mobile,
                        'avatar' => $user2->avatar,
                        'name' => $user2->name,
                        'created_at' => $follower->created_at, // Include created_at here
                    ];
                }
            }

            $walletGifts = Wallet::join('gifts', 'wallets.gift_id', '=', 'gifts.id')
                ->whereNotNull('wallets.gift_id')
                ->where('wallets.is_success', 1)
                ->where('wallets.payment_type', 'credit')
                ->where('wallets.astrologer_id', $user_id)
                ->select('wallets.*', 'gifts.title as gift_name')
                ->get();

            return view(
                'admin.astrologer.astrologer-detail',
                compact(
                    'available_price',
                    't_price',
                    'orderProduct',
                    'state1',
                    'walletGifts',
                    'followerDetails',
                    'chat',
                    'call',
                    'wallets',
                    'filteredAvailabilities',
                    'total_follower',
                    'com',
                    'total_duration_call',
                    'total_duration_chat',
                    'degree1',
                    'state2',
                    'user',
                    'skill1',
                    'language1',
                    'income1',
                    'qualification1',
                    'primaryskill1',
                    'city1'
                )
            );
        }
    }

    private function formatDuration($total_duration)
    {
        $number_of_digits = Helper::count_digit($total_duration);
        $divider = $number_of_digits > 3 ? ($number_of_digits % 2 != 0 ? Helper::divider($number_of_digits - 1) : Helper::divider($number_of_digits)) : 1;
        $fraction = $total_duration / $divider;
        $fraction = number_format($fraction, 1);
        $ext = "";

        if ($number_of_digits == 4 || $number_of_digits == 5) {
            $ext = "k ";
        } elseif ($number_of_digits == 6 || $number_of_digits == 7) {
            $ext = "L ";
        } elseif ($number_of_digits == 8 || $number_of_digits == 9) {
            $ext = "Cr ";
        }

        return $fraction . " " . $ext . 'mins';
    }
    // public function setStatusActionApproved(Request $request)
    // {

    //     $table_name = $request->table_name;

    //     $id = base64_decode($request->id);
    //     $type = base64_decode($request->type);

    //     // dd($request->all());
    //     DB::beginTransaction();
    //     if ($request->ajax() && !empty($table_name) && !empty($id)) {

    //         $token = [];
    //         $user_id = base64_decode($request->id);
    //         if ($user_id) {
    //             $user = User::where('id', $user_id)->with('astrologer')->first();
    //             $token[] = $user->hiring_device_token;
    //         }
    //         if ($type == 'disable') {
    //             $messageData = [
    //                 'message' => [
    //                     'token' => $user->hiring_device_token,
    //                     'notification' => [
    //                         'title' => "Jyotish Rahsaya",
    //                         'body' => "Sorry You're rejected"
    //                     ],
    //                     'data' => [
    //                         'title' => "Jyotish Rahsaya",
    //                         'body' => "Sorry You're rejected",
    //                         'type' => "Reject"
    //                     ]
    //                 ]
    //             ];
    //         }
    //         if ($type == 'enable') {
    //             $messageData = [
    //                 'message' => [
    //                     'token' => $user->hiring_device_token,
    //                     'notification' => [
    //                         'title' => "Jyotish Rahsaya",
    //                         'body' => "You're approved Successfully"
    //                     ],
    //                     'data' => [
    //                         'title' => "Jyotish Rahsaya",
    //                         'body' => "You're approved Successfully",
    //                         'type' => "Approved"
    //                     ]
    //                 ]
    //             ];
    //         }

    //         $hiringFCMService = new HiringFCMService();
    //         $hiringFCMService->sendMessage($messageData);

    //         if (stripos($type, 'disable') !== false) {
    //             // dd('sdaf1');
    //             $query = DB::table($table_name)->where('id', $id)->update(['approved' => 0]);
    //             DB::commit();
    //             $data['code'] = 200;
    //             $data['success'] = true;
    //             $data['type'] = $type;
    //             $data['message'] = 'Status change successfully.';
    //         } elseif (stripos($type, 'enable') !== false) {
    //             // dd('sdaf2');
    //             $data1 = DB::table($table_name)->where('id', $id)->first();
    //             // dd($data);
    //             if ($data1->interview_status != 4) {
    //                 // dd('sdaf3');
    //                 $query = DB::table($table_name)->where('id', $id)->update(['approved' => 2]);
    //             } else {
    //                 // dd('sdaf44');
    //                 $query = DB::table($table_name)->where('id', $id)->update(['approved' => 1]);
    //             }
    //             DB::commit();
    //             $data['code'] = 200;
    //             $data['success'] = true;
    //             $data['type'] = $type;
    //             $data['message'] = 'Status change successfully.';
    //         }
    //     } else {
    //         DB::rollback();
    //         $data['code'] = 401;
    //         $data['success'] = false;
    //         $data['message'] = 'Unauthorized request';
    //     }

    //     return response()->json($data);

    // }

    public function setStatusActionApproved(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);
        $type = base64_decode($request->type);

        DB::beginTransaction();

        try {
            if ($request->ajax() && !empty($table_name) && !empty($id)) {
                $user_id = base64_decode($request->id);
                $user = User::where('id', $user_id)
                    ->with('astrologer')
                    ->first();

                if (!$user) {
                    throw new \Exception('User not found.');
                }

                // Send notification only if token exists
                if (!empty($user->hiring_device_token)) {
                    if ($type == 'disable') {
                        $messageData = [
                            'message' => [
                                'token' => $user->hiring_device_token,
                                'notification' => [
                                    'title' => "Jyotish Rahsaya",
                                    'body' => "Sorry You're rejected",
                                ],
                                'data' => [
                                    'title' => "Jyotish Rahsaya",
                                    'body' => "Sorry You're rejected",
                                    'type' => "Reject",
                                ],
                            ],
                        ];
                    } elseif ($type == 'enable') {
                        $messageData = [
                            'message' => [
                                'token' => $user->hiring_device_token,
                                'notification' => [
                                    'title' => "Jyotish Rahsaya",
                                    'body' => "You're approved Successfully",
                                ],
                                'data' => [
                                    'title' => "Jyotish Rahsaya",
                                    'body' => "You're approved Successfully",
                                    'type' => "Approved",
                                ],
                            ],
                        ];
                    }

                    if (isset($messageData)) {
                        $hiringFCMService = new HiringFCMService();
                        $hiringFCMService->sendMessage($messageData);
                    }
                }

                // Update status
                if (stripos($type, 'disable') !== false) {
                    DB::table($table_name)
                        ->where('id', $id)
                        ->update(['approved' => 0]);
                } elseif (stripos($type, 'enable') !== false) {
                    $data1 = DB::table($table_name)
                        ->where('id', $id)
                        ->first();

                    if (!$data1) {
                        throw new \Exception('Record not found.');
                    }

                    if ($data1->interview_status != 4) {
                        DB::table($table_name)
                            ->where('id', $id)
                            ->update(['approved' => 2]);
                    } else {
                        DB::table($table_name)
                            ->where('id', $id)
                            ->update(['approved' => 1]);
                    }
                }

                DB::commit();

                return response()->json([
                    'code' => 200,
                    'success' => true,
                    'type' => $type,
                    'message' => 'Status change successfully.',
                ]);
            } else {
                throw new \Exception('Unauthorized request.');
            }
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'code' => 500,
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    // public function videoCallold(Request $request){
    //     $user_id = base64_decode($request->id);
    //     $user = User::where('id', $user_id)->with('astrologer')->first();

    //     $ch = curl_init();
    //     #leave:hover,
    //     curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
    //     // SSL important
    //     curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //     // curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    //     $output = curl_exec($ch);
    //     curl_close($ch);
    //     $data = json_decode($output);
    //     // dd($data);
    //     $update_id = DB::table('users')->where('id',$user_id)->update([
    //         'interview_expire_time' =>Carbon::now()->addMinutes(20)->toDateTimeString(),
    //         'interview_token' => $data->token,
    //         'channelName' => $data->channelName,
    //     ]);
    //     // dd($update_id);
    //     DB::beginTransaction();
    //     try{
    //         $token=[];
    //         $user_id = base64_decode($request->id);
    //         if ($user_id) {
    //             $user = User::where('id', $user_id)->with('astrologer')->first();
    //             $token[] = $user->device_token;
    //         }
    //         // Prepare the payload for the push notification
    //         $payload = [
    //             'registration_ids' => $token,
    //             'mutable_content' => true,
    //             'notification' => [
    //                 'title' => "Jyotish Rahsaya",
    //                 'body' => "Your interview has started, please join the video call.",
    //                 'type' => "Video",
    //             ],
    //             'body' => [
    //                 'title' => "Jyotish Rahsaya",
    //                 'body' => "Your interview has started, please join the video call.",
    //                 'type' => "Video",
    //             ]
    //         ];

    //         // Send the push notification using cURL
    //         $url = 'https://fcm.googleapis.com/fcm/send';
    //         $encodedData = json_encode($payload);

    //         $headers = [
    //             'Authorization:key=' . env('API_SERVER_KEY') ,
    //             'Content-Type: application/json',
    //         ];
    //         // dd($headers);
    //         $ch = curl_init();

    //         curl_setopt($ch, CURLOPT_URL, $url);
    //         curl_setopt($ch, CURLOPT_POST, true);
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    //         curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    //         // Disabling SSL Certificate support temporarly
    //         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //         curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedData);
    //         // Execute post
    //         $result = curl_exec($ch);
    //         if ($result === FALSE) {
    //             die('Curl failed: ' . curl_error($ch));
    //         }
    //         // Close connection
    //         curl_close($ch);
    //         // FCM response
    //         // dd($result);
    //         DB::commit();
    //         return view('admin.astrologer.interview.video')->with(['success' => true, 'message' => 'Joined room successfully', 'user' => $user,'data' => $data]);
    //     } catch (\Exception $e) {
    //             DB::rollback();
    //             // return $e;
    //         return back()->with(['success' => false, 'message' => 'Something went Wrong', 'error' => $e->getMessage()]);
    //      }
    // }

    public function videoCall(Request $request)
    {
        $user_id = base64_decode($request->id);
        $user = User::where('id', $user_id)
            ->with('astrologer')
            ->first();

        $ch = curl_init();
        #leave:hover,
        curl_setopt($ch, CURLOPT_URL, "https://admin.jyotishrahsya.com/token-api/token/AccessToken2Sample.php");
        // SSL important
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        // curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $output = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($output);
        // dd($data);
        $update_id = DB::table('users')
            ->where('id', $user_id)
            ->update([
                'interview_expire_time' => Carbon::now()
                    ->addMinutes(20)
                    ->toDateTimeString(),
                'interview_token' => $data->token,
                'channelName' => $data->channelName,
            ]);
        // dd($update_id);
        DB::beginTransaction();
        try {
            $token = [];
            $user_id = base64_decode($request->id);
            if ($user_id) {
                $user = User::where('id', $user_id)
                    ->with('astrologer')
                    ->first();
                $token[] = $user->hiring_device_token;
            }
            $messageData = [
                'message' => [
                    'token' => $user->hiring_device_token,
                    'notification' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "Your interview has started, please join the video call.",
                    ],
                    'data' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "Your interview has started, please join the video call.",
                        'type' => "Video",
                    ],
                ],
            ];

            $hiringFCMService = new HiringFCMService();
            $hiringFCMService->sendMessage($messageData);
            DB::commit();
            return view('admin.astrologer.interview.video')->with(['success' => true, 'message' => 'Joined room successfully', 'user' => $user, 'data' => $data]);
        } catch (\Exception $e) {
            DB::rollback();
            // return $e;
            return back()->with(['success' => false, 'message' => 'Something went Wrong', 'error' => $e->getMessage()]);
        }
    }

    public function setStatusActionInterview(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);
        $type = $request->type;

        DB::beginTransaction();
        if (!empty($table_name) && !empty($id)) {
            $token = [];
            $user_id = base64_decode($request->id);
            if ($user_id) {
                $user = User::where('id', $user_id)
                    ->with('astrologer')
                    ->first();
                // dd($user->hiring_device_token);
                $token[] = $user->hiring_device_token;
            }
            // Prepare the payload for the push notification
            $messageData = [
                'message' => [
                    'token' => $user->hiring_device_token,
                    'notification' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "The status of your interview has been changed, please check..",
                    ],
                    'data' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "The status of your interview has been changed, please check..",
                    ],
                ],
            ];
            if ($type == 0) {
                $messageData = [
                    'message' => [
                        'token' => $user->hiring_device_token,
                        'notification' => [
                            'title' => "Jyotish Rahsaya",
                            'body' => "Sorry you're rejected",
                        ],
                        'data' => [
                            'title' => "Jyotish Rahsaya",
                            'body' => "Sorry you're rejected",
                            'type' => "Reject",
                        ],
                    ],
                ];
            }

            $hiringFCMService = new HiringFCMService();
            $hiringFCMService->sendMessage($messageData);
            // $payload = [
            //     'registration_ids' => $token,
            //     'mutable_content' => true,
            //     'notification' => [
            //         'title' => "Jyotish Rahsaya",
            //         'body' => "The status of your interview has been changed, please check..",
            //     ],
            //     'body' => [
            //         'title' => "Jyotish Rahsaya",
            //         'body' => "The status of your interview has been changed, please check..",
            //     ]
            // ];
            //   if ($type == 0) {
            //     $payload = [
            //         'registration_ids' => $token,
            //         'mutable_content' => true,
            //         'notification' => [
            //             'title' => "Jyotish Rahsaya",
            //             'body' => "Sorry your are rejected",
            //             'type' => "Reject",
            //         ],
            //         'data' => [
            //             'title' => "Jyotish Rahsaya",
            //             'body' => "Sorry your are rejected",
            //             'type' => "Reject",
            //         ],
            //     ];
            //    }
            // //    if($type == 1) {
            // //     $payload = [
            // //         'registration_ids' => $token,
            // //         'mutable_content' => true,
            // //         'notification' => [
            // //             'title' => "Jyotish Rahsaya",
            // //             'body' => "Your are approved Successfully",
            // //             'type' => "Approved",
            // //         ],
            // //         'data' => [
            // //             'title' => "Jyotish Rahsaya",
            // //             'body' => "Your are approved Successfully",
            // //             'type' => "Approved",
            // //         ],
            // //     ];
            // //    }
            // // Send the push notification using cURL
            // $url = 'https://fcm.googleapis.com/fcm/send';
            // $encodedData = json_encode($payload);

            // $headers = [
            //     'Authorization:key=' . env('API_SERVER_KEY') ,
            //     'Content-Type: application/json',
            // ];
            // // dd($headers);
            // $ch = curl_init();

            // curl_setopt($ch, CURLOPT_URL, $url);
            // curl_setopt($ch, CURLOPT_POST, true);
            // curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            // curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
            // // Disabling SSL Certificate support temporarly
            // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            // curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedData);
            // // Execute post
            // $result = curl_exec($ch);
            // if ($result === FALSE) {
            //     die('Curl failed: ' . curl_error($ch));
            // }
            // // Close connection
            // curl_close($ch);
            // // dd($payload,$result);
            if ($type == 4) {
                User::where('id', $id)->update(['approved' => 1]);
            }
            if ($type == 0) {
                User::where('id', $id)->update(['approved' => 0]);
                User::where(['id' => $id, 'interview_status' => 0])->update(['interview_status' => 1]);
            } elseif ($type == 5) {
                $user1 = User::where('id', $id)->first();
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['interview_status' => $user1->interview_status]);
                User::where('id', $id)->update(['approved' => 0]);
            } elseif ($type == 2 || $type == 3) {
                $query = User::where('id', $id)->update(['assign_to' => null, 'interview_time' => null, 'interview_status' => $type]);
            } else {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['interview_status' => $type]);
            }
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

    public function deleteToken(Request $request)
    {
        $user_id = base64_decode($request->id);
        User::where('id', $user_id)->update([
            'interview_token' => null,
            'channelName' => null,
            // 'interview_expire_time' => null
        ]);
        return response()->json(['success' => true, 'message' => 'Leave the meeting successfully']);
    }

    public function chats(Request $request)
    {
        DB::beginTransaction();
        try {
            $token = [];
            $user_id = $request->id;
            if ($user_id) {
                $user = User::where('id', $user_id)
                    ->with('astrologer')
                    ->first();
                $token[] = $user->hiring_device_token;
            }
            // Prepare the payload for the push notification
            $messageData = [
                'message' => [
                    'token' => $user->hiring_device_token,
                    'notification' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "You have a new message",
                    ],
                    'data' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "You have a new message",
                        'type' => "Chat",
                    ],
                ],
            ];

            $hiringFCMService = new HiringFCMService();
            $hiringFCMService->sendMessage($messageData);
            //  dd($hiringFCMService);
            DB::commit();
            return response()->json([
                'success' => true,
                //   'message' => 'Chat Start successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            // return $e;
            return response()->json([
                'success' => false,
                'message' => 'Something went Wrong',
                'error' => $e->getMessage(),
            ]);
        }
    }
    public function setDeleteAction1(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);

        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            DB::beginTransaction();
            try {
                $table_data = User::find($id);

                if (!$table_data) {
                    throw new Exception('User not found');
                }

                Astrologer::where('user_id', $id)->delete();
                // Product::where('astrologer_id', $id)->delete();
                AstroProduct::where('astrologer_id', $id)->delete();
                $table_data->delete();

                DB::commit();

                $data['code'] = 200;
                $data['result'] = 'success';
                $data['message'] = 'Action completed';
            } catch (Exception $e) {
                DB::rollback();
                $data['code'] = 401;
                $data['result'] = 'failure';
                $data['message'] = $e->getMessage();
            }
        } else {
            $data['code'] = 401;
            $data['result'] = 'failure';
            $data['message'] = 'Unauthorized request';
        }

        return response()->json($data);
    }

    //   public function setDeleteAction1(Request $request)
    //   {
    //        $table_name = $request->table_name;
    //        $id = base64_decode($request->id);

    //       if ($request->ajax() && !empty($table_name) && !empty($id)) {
    //             $table_data = User::find($id);
    //             $query = Astrologer::where('user_id', $id)->delete();
    //             // $query = Product::where('astrologer_id', $id)->delete();
    //             $query = AstroProduct::where('astrologer_id', $id)->delete();
    //             $table_data->delete();
    //           if ($query) {
    //               #commit transaction
    //               DB::commit();
    //               $data['code'] = 200;
    //               $data['result'] = 'success';
    //               $data['message'] = 'Action completed';
    //           }

    //           else
    //           {
    //               #rollback transaction
    //               DB::rollback();
    //               $data['code'] = 401;
    //               $data['result'] = 'failure';
    //               $data['message'] = 'Action can not be completed';
    //           }

    //       }
    //       else {
    //           $data['code'] = 401;
    //           $data['result'] = 'failure';
    //           $data['message'] = 'Unauthorized request';
    //       }

    //       return json_encode($data);
    //   }

    public function setStatusActionRank(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);
        $type = $request->type;

        DB::beginTransaction();
        if (!empty($table_name) && !empty($id)) {
            $token = [];
            $user_id = base64_decode($request->id);
            if ($user_id) {
                $user = User::where('id', $user_id)
                    ->with('astrologer')
                    ->first();
                $token[] = $user->device_token;
            }
            // Prepare the payload for the push notification
            $messageData = [
                'message' => [
                    'token' => $user->device_token,
                    'notification' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "Change the label",
                    ],
                    'data' => [
                        'title' => "Jyotish Rahsaya",
                        'body' => "Change the label",
                    ],
                ],
            ];
            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
            // $hiringFCMService = new HiringFCMService();
            // $hiringFCMService->sendMessage($messageData);
            //   $payload = [
            //       'registration_ids' => $token,
            //       'mutable_content' => true,
            //       'notification' => [
            //           'title' => "Jyotish Rahsaya",
            //           'body' => "The status of your interview has been changed, please check..",
            //       ],
            //       'body' => [
            //           'title' => "Jyotish Rahsaya",
            //           'body' => "The status of your interview has been changed, please check..",
            //       ]
            //   ];

            //   $url = 'https://fcm.googleapis.com/fcm/send';
            //   $encodedData = json_encode($payload);

            //   $headers = [
            //       'Authorization:key=' . env('API_SERVER_KEY') ,
            //       'Content-Type: application/json',
            //   ];
            //   // dd($headers);
            //   $ch = curl_init();

            //   curl_setopt($ch, CURLOPT_URL, $url);
            //   curl_setopt($ch, CURLOPT_POST, true);
            //   curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            //   curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            //   curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            //   curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
            //   // Disabling SSL Certificate support temporarly
            //   curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            //   curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedData);
            //   // Execute post
            //   $result = curl_exec($ch);
            //   if ($result === FALSE) {
            //       die('Curl failed: ' . curl_error($ch));
            //   }
            //   // Close connection
            //   curl_close($ch);
            //   dd($id);
            $query = DB::table($table_name)
                ->where('id', $id)
                ->update(['label' => $type]);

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

    public function astrologerEdit(Request $request)
    {
        $astrologer_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $astrologer = DB::table('astrologers')
                ->where('id', $astrologer_id)
                ->first();

            $astrologerGallery = DB::table('astrologer_gallery')
                ->where('astrologer_id', $astrologer_id)
                ->get();

            return view('admin.astrologer.astrologer_gallery', compact('astrologer', 'astrologerGallery'));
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
            $filePath = public_path('/uploads/astrologer_gallery/');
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
                $destination_path = public_path('/uploads/astrologer_gallery/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, 0777, true, true);
                }
                //   $img = Image::make($image->getRealPath());
                //   $img->resize('500', '500', function ($constraint) {
                //       // $constraint->aspectRatio();
                //       // $constraint->upsize();
                //   })->save($destination_path . $final_image_name);
                $image->move($destination_path, $final_image_name);

                DB::table('astrologer_gallery')->insert([
                    'astrologer_id' => $astrologer_id,
                    'image' => $final_image_name,
                    'type' => 'gallery',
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

    public function astrologerRemove(Request $request)
    {
        $id = base64_decode($request->input('id'));
        DB::beginTransaction();
        try {
            $path = public_path('uploads/astrologer_gallery');

            $item = DB::table('astrologer_gallery')
                ->where('id', $id)
                ->first();

            if ($item != null) {
                if (File::exists($path . $item->image)) {
                    File::delete($path . $item->image);
                }
            }

            DB::table('astrologer_gallery')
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

    public function bankDetail(Request $request)
    {
        $user_id = base64_decode($request->id);

        // Initialize response variables
        $bankDetail = null;
        $bankDetail2 = null;

        // Check if the request is a POST request to update bank details
        if ($request->isMethod('post')) {
            // Retrieve bank detail based on id_type
            if ($request->id_type == 'astro_id') {
                $bankDetail = AstrologerBankDetail::where('astrologer_id', $user_id)->first();
            } else {
                $bankDetail = AstrologerBankDetail::where('id', $user_id)->first();
                if ($bankDetail) {
                    $user_id = $bankDetail->astrologer_id; // Get astrologer_id for further use
                }
            }

            // Update the bank detail if it exists and status is provided
            if ($bankDetail && $request->input('status')) {
                $bankDetail->update([
                    'status' => $request->input('status'),
                    'reason' => $request->input('reason'),
                ]);
            }

            // Mark bank details as seen if id_type is astro_id
            // AstrologerBankDetail::where('astrologer_id', $user_id)->update(['is_seen' => 1]);

            // Determine status code (1 for approval, 2 for rejection)
            $statusCode = $request->input('status');

            // Prepare a response for POST requests
            return response()->json([
                'success' => true,
                'status' => $statusCode, // Set the status code based on approval or rejection
                'message' => 'Bank details updated successfully.',
                'data' => [
                    'user_id' => $user_id,
                    'bankDetail' => $bankDetail,
                ],
            ]);
        }

        // Handle GET requests
        if ($request->id_type == 'astro_id') {
            $bankDetail2 = AstrologerBankDetail::where('astrologer_id', $user_id)->get();
            $bankDetail = AstrologerBankDetail::where('astrologer_id', $user_id)->first();
            AstrologerBankDetail::where('astrologer_id', $user_id)->update(['is_seen' => 1]);
        } else {
            $bankDetail = AstrologerBankDetail::where('id', $user_id)->first();
            if ($bankDetail) {
                $bankDetail2 = AstrologerBankDetail::where('astrologer_id', $bankDetail->astrologer_id)->get();
            }
        }

        // Return the view for GET requests
        return view('admin.astrologer.bank-detail', compact('user_id', 'bankDetail', 'bankDetail2'));
    }

    public function report(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $today = $request->input('today');
        $yesterday = $request->input('yesterday');

        $query = User::with(['latestCommunication'])
            ->where('status', 1)
            ->where('is_complete', 1)
            ->where('user_type', 1)
            ->where('interview_status', 4)
            ->whereHas('latestCommunication', function ($q) use ($startDate, $endDate, $today, $yesterday) {
                if ($today) {
                    $q->whereDate('created_at', date('Y-m-d'));
                } elseif ($yesterday) {
                    $q->whereDate('created_at', date('Y-m-d', strtotime('-1 day')));
                } else {
                    if ($startDate) {
                        $q->whereDate('created_at', '>=', $startDate);
                    }
                    if ($endDate) {
                        $q->whereDate('created_at', '<=', $endDate);
                    }
                }
            });

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereNotNull('display_name')
                        ->where('display_name', '!=', '')
                        ->where('display_name', 'like', "{$search}%");
                })->orWhere(function ($sub) use ($search) {
                    $sub->where(function ($inner) {
                        $inner->whereNull('display_name')
                            ->orWhere('display_name', '');
                    })
                        ->where('name', 'like', "{$search}%");
                });
            });
        }

        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $report = $query->get();
            $paginate = false;
        } else {
            $report = $query->paginate((int)$perPage);
        }

        // Add counts for chat/call/video
        foreach ($report as $user) {
            $user->callCount = $user->communications()
                ->where('order_count', 1)
                ->where('type', 'call')
                ->groupBy('info_id')
                ->selectRaw('SUM(duration_time) as total_duration_time')
                ->get()
                ->count();

            $user->chatCount = $user->communications()
                ->where('order_count', 1)
                ->where('type', 'chat')
                ->groupBy('info_id')
                ->selectRaw('SUM(duration_time) as total_duration_time')
                ->get()
                ->count();

            $user->videoCount = $user->communications()
                ->where('order_count', 1)
                ->where('type', 'video')
                ->groupBy('info_id')
                ->selectRaw('SUM(duration_time) as total_duration_time')
                ->get()
                ->count();
        }

        if ($request->ajax()) {
            $html = view('admin.astrologer.report-list', compact('paginate', 'report'))->render();
            return response()->json(['html' => $html]);
        }

        return view('admin.astrologer.report', compact('paginate', 'report'));
    }




    //new
    public function informationCalls(Request $request)
    {
        // ini_set('memory_limit', '-1'); // Increase memory limit for large data sets
        $user_id = base64_decode($request->id);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $today = $request->input('today');
        $yesterday = $request->input('yesterday');


        $query = Communication::leftJoin('users', 'communications.user_id', '=', 'users.id')
            ->with('latestMessage')
            ->where('communications.astrologer_id', $user_id)
            ->where('communications.order_count', 1);

        // if ($request->filled('search')) {
        //     $search = $request->search;
        //     $query->where(function ($q) use ($search) {
        //         $q->where('users.name', 'like', "%{$search}%")
        //         ->orWhere('users.display_name', 'like', "%{$search}%");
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

        // Apply date filters (priority: today > yesterday > custom range)
        if ($today) {
            $query->whereDate('communications.created_at', '=', date('Y-m-d'));
        } elseif ($yesterday) {
            $query->whereDate('communications.created_at', '=', date('Y-m-d', strtotime('-1 day')));
        } else {
            if ($startDate) {
                $query->whereDate('communications.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('communications.created_at', '<=', $endDate);
            }
        }
        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;


        $query = $query->orderBy('communications.id', 'DESC');
        if ($perPage === 'all') {
            $information = $query->get();
            $paginate = false;
        } else {
            $information = $query->paginate($perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.astrologer.partial-info-call', compact('information', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.astrologer.information-call', compact('information', 'paginate'));
    }
    //new



    // public function informationCalls(Request $request)
    // {
    //     ini_set('max_execution_time', '0');
    //     $user_id = base64_decode($request->id);
    //     $offset = $request->input('offset', 0); // For load more
    //     $limit = $request->input('limit', 10); // Default limit

    //     // Start building the query
    //     $query = Communication::where('astrologer_id', $user_id)->where('order_count', 1);

    //     // Apply filters if provided
    //     if ($request->filled('start_date')) {
    //         $query->whereDate('created_at', '>=', $request->start_date);
    //     }

    //     if ($request->filled('end_date')) {
    //         $query->whereDate('created_at', '<=', $request->end_date);
    //     }

    //     if ($request->input('filter') === 'today') {
    //         $query->whereDate('created_at', date('Y-m-d'));
    //     }

    //     if ($request->input('filter') === 'yesterday') {
    //         $query->whereDate('created_at', date('Y-m-d', strtotime('-1 day')));
    //     }

    //     // Group and paginate
    //     $grouped = $query
    //         ->groupBy('info_id')
    //         ->orderByRaw('MAX(id) DESC')
    //         ->offset($offset)
    //         ->limit($limit)
    //         ->get(['info_id', \DB::raw('MAX(type) as type'), \DB::raw('SUM(duration_time) as sum'), \DB::raw('MAX(user_id) as user_id')]);

    //     // Handle AJAX request for "Load more"
    //     if ($request->ajax()) {
    //         return view('admin.astrologer.partial-info-call', ['information' => $grouped])->render();
    //     }

    //     // First load only: get counts for top card
    //     $call = Communication::where('astrologer_id', $user_id)
    //         ->where('order_count', 1)
    //         ->where('type', 'call')
    //         ->count();
    //     $video = Communication::where('astrologer_id', $user_id)
    //         ->where('order_count', 1)
    //         ->where('type', 'video')
    //         ->count();
    //     $chat = Communication::where('astrologer_id', $user_id)
    //         ->where('order_count', 1)
    //         ->where('type', 'chat')
    //         ->count();
    //     $total_user = Communication::where('astrologer_id', $user_id)
    //         ->where('order_count', 1)
    //         ->count();

    //     return view('admin.astrologer.information-call', [
    //         'information' => $grouped,
    //         'call' => $call,
    //         'chat' => $chat,
    //         'video' => $video,
    //         'total_user' => $total_user,
    //     ]);
    // }

    // public function showMessage(Request $request)
    // {
    //     $user_id = base64_decode($request->id);
    //     $user = ChMessage::where('chat_info_id', $user_id)->first();
    //     $image_astrologer = User::where('id', $user->from_id)->first();
    //     $image_customer = User::where('id', $user->to_id)->first();

    //     $messages = ChMessage::where('chat_info_id', $user_id)->with(['refMsg'])->orderBy('created_at', 'DESC')->get();

    //     // Process attachments for each message
    //     // foreach ($messages as $message) {
    //     //     if ($message->attachment) {
    //     //         $data = json_decode($message->attachment, true);
    //     //         $message->attachment = $data['new_name'] ?? '';

    //     //         if ($message->attachment && file_exists(public_path('storage/attachments/' . $message->attachment))) {
    //     //             $message->attachment = url('storage/attachments/' . $message->attachment);
    //     //         }
    //     //     }

    //     // }
    //     //using by accessor model use

    //     // Process user avatar if user is found
    //     if ($image_customer && $image_astrologer->avatar) {
    //         if (file_exists(public_path('uploads/astrologer/' . $image_astrologer->avatar))) {
    //             $image_astrologer->avatar = url('uploads/astrologer/' . $image_astrologer->avatar);
    //         } elseif (file_exists(public_path('uploads/customer/' . $image_customer->avatar))) {
    //             $image_customer->avatar = url('uploads/customer/' . $image_customer->avatar);
    //         }
    //     }
    //     return view('admin.astrologer.chat-show', compact('user', 'messages', 'image_customer', 'image_astrologer'));
    // }

    public function showMessage(Request $request)
    {
        $user_id = base64_decode($request->id);

        // Check if $user_id is valid
        if (empty($user_id)) {
            return redirect()
                ->back()
                ->with('error', 'Invalid user ID.');
        }

        // Fetch the user and check existence
        $user = ChMessage::where('chat_info_id', $user_id)->first();
        if (!$user) {
            return redirect()
                ->back()
                ->with('error', 'No chat found for the given remedy order ID.');
        }

        // Fetch astrologer and customer avatars
        $image_astrologer = User::where('id', $user->from_id)->first();
        $image_customer = User::where('id', $user->to_id)->first();

        // Fetch messages
        $messages = ChMessage::where('chat_info_id', $user_id)
            ->with(['refMsg'])
            //     ->where('from_id', $image_astrologer)
            //    ->where('to_id', $image_customer)
            ->orderBy('created_at', 'DESC')
            ->get();
        // dd($messages);
        // Check and update avatar paths
        if ($image_customer && $image_astrologer) {
            if ($image_astrologer->avatar && file_exists(public_path('uploads/astrologer/' . $image_astrologer->avatar))) {
                $image_astrologer->avatar = url('uploads/astrologer/' . $image_astrologer->avatar);
            }
            if ($image_customer->avatar && file_exists(public_path('uploads/customer/' . $image_customer->avatar))) {
                $image_customer->avatar = url('uploads/customer/' . $image_customer->avatar);
            }
        }

        // Return the view with data
        return view('admin.astrologer.chat-show', compact('user', 'messages', 'image_customer', 'image_astrologer'));
    }

    public function chatShowRemedy(Request $request)
    {
        $user_id = base64_decode($request->id);
        // dd( $user_id );
        // Check if $user_id is valid
        if (empty($user_id)) {
            return redirect()
                ->back()
                ->with('error', 'Invalid user ID.');
        }

        // Fetch the user and check existence
        $user = ChMessage::where('remedy_order_id', $user_id)->first();
        if (!$user) {
            return redirect()
                ->back()
                ->with('error', 'No chat available for this remedy order No');
        }

        // Fetch astrologer and customer avatars
        $image_astrologer = User::where('id', $user->from_id)->first();
        $image_customer = User::where('id', $user->to_id)->first();

        // Fetch messages
        $messages = ChMessage::where('remedy_order_id', $user_id)
            ->with(['refMsg'])
            ->orderBy('created_at', 'DESC')
            ->get();

        // Check and update avatar paths
        if ($image_customer && $image_astrologer) {
            if ($image_astrologer->avatar && file_exists(public_path('uploads/astrologer/' . $image_astrologer->avatar))) {
                $image_astrologer->avatar = url('uploads/astrologer/' . $image_astrologer->avatar);
            }
            if ($image_customer->avatar && file_exists(public_path('uploads/customer/' . $image_customer->avatar))) {
                $image_customer->avatar = url('uploads/customer/' . $image_customer->avatar);
            }
        }

        // Return the view with data
        return view('admin.order.chat-show-remedy', compact('user', 'messages', 'image_customer', 'image_astrologer'));
    }

    public function chatShowPooja(Request $request)
    {
        $user_id = base64_decode($request->id);
        // dd($user_id );
        // Check if $user_id is valid
        if (empty($user_id)) {
            return redirect()
                ->back()
                ->with('error', 'Invalid user ID.');
        }

        // Fetch the user and check existence
        $user = ChMessage::where('order_pooja_id', $user_id)->first();
        // dd($user);
        if (!$user) {
            return redirect()
                ->back()
                ->with('error', 'No chat available for this pooja order No');
        }

        // Fetch astrologer and customer avatars
        $image_astrologer = User::where('id', $user->from_id)->first();
        $image_customer = User::where('id', $user->to_id)->first();

        // Fetch messages
        $messages = ChMessage::where('order_pooja_id', $user_id)
            ->with(['refMsg'])
            ->orderBy('created_at', 'DESC')
            ->get();

        // Check and update avatar paths
        if ($image_customer && $image_astrologer) {
            if ($image_astrologer->avatar && file_exists(public_path('uploads/astrologer/' . $image_astrologer->avatar))) {
                $image_astrologer->avatar = url('uploads/astrologer/' . $image_astrologer->avatar);
            }
            if ($image_customer->avatar && file_exists(public_path('uploads/customer/' . $image_customer->avatar))) {
                $image_customer->avatar = url('uploads/customer/' . $image_customer->avatar);
            }
        }
        return view('admin.order.chat-show-pooja', compact('user', 'messages', 'image_customer', 'image_astrologer'));
    }

    // public function AstrolgoerPayment(Request $request)
    // {
    //     $month = $request->input('month');
    //     $year = $request->input('year');

    //     if (!$month && $year) {
    //         $month = null; // No month filter applied
    //     } elseif (!$month) {
    //         $month = date('m'); // Default to current month if no filters are applied
    //     }

    //     // Create the base query
    //     $withdrawalsQuery = DB::table('month_withdrawals')
    //         ->join('users', 'month_withdrawals.astrologer_id', '=', 'users.id')
    //         ->join('astrologers', 'month_withdrawals.astrologer_id', '=', 'astrologers.user_id')
    //         ->select(
    //             'month_withdrawals.id as payment_id',
    //             'month_withdrawals.value',
    //             'month_withdrawals.tds_charge',
    //             'month_withdrawals.pg_charge',
    //             'month_withdrawals.total_value',
    //             'month_withdrawals.percentage',
    //             'month_withdrawals.astrologer_id',
    //             'month_withdrawals.created_at',
    //             'month_withdrawals.is_confrim',
    //             'users.avatar',
    //             'users.name',
    //             'astrologers.display_name'
    //         )
    //         ->orderBy('month_withdrawals.id', 'DESC');
    //     // Apply filter logic for month and year
    //     if ($month && $year) {
    //         $withdrawalsQuery->whereMonth('month_withdrawals.created_at', $month)->whereYear('month_withdrawals.created_at', $year);
    //     } elseif ($year) {
    //         $withdrawalsQuery->whereYear('month_withdrawals.created_at', $year);
    //     } elseif ($month) {
    //         $withdrawalsQuery->whereMonth('month_withdrawals.created_at', $month);
    //     }

    //     // Add order by clause to sort by date in descending order
    //     $withdrawalsQuery->orderBy('month_withdrawals.created_at', 'desc');

    //     // Execute the query and get the results
    //     $withdrawals = $withdrawalsQuery->get();

    //     // Return the view with data
    //     return view('admin.withdrawal.astrolgoer-payment', compact('withdrawals', 'month', 'year'));
    // }

    public function AstrolgoerPayment(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $month = $request->input('month');
        $year = $request->input('year');

        if (!$month && $year) {
            $month = null; // No month filter applied
        } elseif (!$month) {
            $month = date('m'); // Default to current month if no filters are applied
        }


        $query =  DB::table('month_withdrawals')
            ->join('users', 'month_withdrawals.astrologer_id', '=', 'users.id')
            ->join('astrologers', 'month_withdrawals.astrologer_id', '=', 'astrologers.user_id')
            ->select(
                'month_withdrawals.id as payment_id',
                'month_withdrawals.value',
                'month_withdrawals.tds_charge',
                'month_withdrawals.pg_charge',
                'month_withdrawals.total_value',
                'month_withdrawals.percentage',
                'month_withdrawals.astrologer_id',
                'month_withdrawals.created_at',
                'month_withdrawals.is_confrim',
                'users.avatar',
                'users.name',
                'users.display_name'
            )
            ->orderBy('month_withdrawals.id', 'DESC');

        // Apply date filters (priority: today > yesterday > custom range)
        if ($month && $year) {
            $query->whereMonth('month_withdrawals.created_at', $month)->whereYear('month_withdrawals.created_at', $year);
        } elseif ($year) {
            $query->whereYear('month_withdrawals.created_at', $year);
        } elseif ($month) {
            $query->whereMonth('month_withdrawals.created_at', $month);
        }

        $query->orderBy('month_withdrawals.created_at', 'desc');
        // if ($request->filled('search')) {
        //     $search = $request->search;
        //     $query->where(function ($q) use ($search) {
        //         $q->where('astrologers.display_name', 'like', "%{$search}%") // customer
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
                        })->where('users.name', 'like', "{$search}%");
                    });
            });
        }


        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $withdrawals = $query->get();
            $paginate = false;
        } else {
            $withdrawals = $query->paginate((int)$perPage);
        }

        // Return partial view for AJAX
        if ($request->ajax()) {
            $html = view('admin.withdrawal.astrologer-payment-list', compact('paginate', 'withdrawals', 'month', 'year'))->render();
            return response()->json(['html' => $html]);
        }

        // Return full view
        return view('admin.withdrawal.astrologer-payment', compact('paginate', 'withdrawals', 'month', 'year'));
    }
    public function orderRemedyHistory(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $today = $request->input('today');
        $yesterday = $request->input('yesterday');

        $query = WalletAstrologer::leftjoin('wallets', 'wallet_astrologers.payment_id', '=', 'wallets.payment_id')
            ->join('products', 'wallet_astrologers.remedy_id', '=', 'products.id')
            ->join('users', 'wallet_astrologers.customer_d_id', '=', 'users.id')
            ->join('order_remedies', 'wallet_astrologers.astro_remedy_id', '=', 'order_remedies.id')
            ->join('user_infos', 'user_infos.id', '=', 'order_remedies.user_info_id')
            ->join('customers', 'users.id', '=', 'customers.user_id')
            ->whereNotNull('wallet_astrologers.remedy_id')
            ->where('wallet_astrologers.payment_type', 'credit')
            ->where('wallets.is_success', 1)
            ->whereNotNull('wallets.user_id')
            ->select(
                'wallet_astrologers.*',
                'wallets.is_success',
                'wallets.is_wallet',
                'wallets.wallet_deducted as w',
                'wallets.gst_amount as g',
                'wallets.id as did',
                'wallet_astrologers.price as remedy_price',
                'order_remedies.astrologer_id as astrologer_s_id',
                'products.*',
                'user_infos.first_name',
                'user_infos.last_name',
                'order_remedies.id as p_id',
                'order_remedies.status',
                'users.name',
                'customers.*',
                'wallet_astrologers.id as order_id',
                'wallet_astrologers.created_at as order_date'
            )
            ->orderBy('wallet_astrologers.id', 'DESC');

        // Apply date filters (priority: today > yesterday > custom range)
        if ($today) {
            $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d'));
        } elseif ($yesterday) {
            $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d', strtotime('-1 day')));
        } else {
            if ($startDate) {
                $query->whereDate('wallet_astrologers.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('wallet_astrologers.created_at', '<=', $endDate);
            }
        }


        if ($request->filled('search')) {
            $search = $request->search;

            $query->leftJoin('users as astrologer', 'order_remedies.astrologer_id', '=', 'astrologer.id')
                ->leftJoin('users as suggested_astro', 'wallet_astrologers.suggested_astro_id', '=', 'suggested_astro.id');

            $query->where(function ($q) use ($search) {
                // Search in customer name
                $q->where('user_infos.first_name', 'like', "{$search}%")
                    ->orWhere('user_infos.last_name', 'like', "{$search}%")

                    // Search in astrologer (display_name if exists, otherwise name)
                    ->orWhere(function ($sub) use ($search) {
                        $sub->where(function ($q1) use ($search) {
                            $q1->whereNotNull('astrologer.display_name')
                                ->where('astrologer.display_name', '!=', '')
                                ->where('astrologer.display_name', 'like', "{$search}%");
                        })
                            ->orWhere(function ($q2) use ($search) {
                                $q2->where(function ($q3) {
                                    $q3->whereNull('astrologer.display_name')
                                        ->orWhere('astrologer.display_name', '');
                                })
                                    ->where('astrologer.name', 'like', "{$search}%");
                            });
                    })

                    // Search in suggested_astro (display_name if exists, otherwise name)
                    ->orWhere(function ($sub) use ($search) {
                        $sub->where(function ($q1) use ($search) {
                            $q1->whereNotNull('suggested_astro.display_name')
                                ->where('suggested_astro.display_name', '!=', '')
                                ->where('suggested_astro.display_name', 'like', "{$search}%");
                        })
                            ->orWhere(function ($q2) use ($search) {
                                $q2->where(function ($q3) {
                                    $q3->whereNull('suggested_astro.display_name')
                                        ->orWhere('suggested_astro.display_name', '');
                                })
                                    ->where('suggested_astro.name', 'like', "{$search}%");
                            });
                    });
            });
        }


        $allOrders = (clone $query)->get(); // No pagination

        $totalAmount = 0;
        $totalOrders = $allOrders->count();

        foreach ($allOrders as $order) {
            $w = $order->w ?? 0;
            $g = $order->g ?? 0;
            $r = $order->is_wallet == 1 ? 0 : ($order->value ?? 0);
            $final = $w + $r + $g;
            $totalAmount += $final;
        }

        // Handle pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $orderRemedy = $query->get();
            $paginate = false;
        } else {
            $orderRemedy = $query->paginate((int)$perPage);
        }

        // Return partial view for AJAX
        if ($request->ajax()) {
            $html = view('admin.order.order-remedy-history-list', compact('paginate', 'orderRemedy', 'totalAmount', 'totalOrders'))->render();
            return response()->json(['html' => $html]);
        }

        // Return full view
        return view('admin.order.order-remedy-history', compact('paginate', 'orderRemedy', 'totalAmount', 'totalOrders'));
    }

    // public function orderRemedyHistory(Request $request)
    // {
    //     // Parse date filters
    //     $startDate = $request->input('start_date');
    //     $endDate = $request->input('end_date');
    //     $today = $request->input('today'); // Indicates if the 'Today' filter is applied
    //     $yesterday = $request->input('yesterday'); // Indicates if the 'Yesterday' filter is applied

    //     $query = WalletAstrologer::leftjoin('wallets', 'wallet_astrologers.payment_id', '=', 'wallets.payment_id')
    //         ->join('products', 'wallet_astrologers.remedy_id', '=', 'products.id')
    //         ->join('users', 'wallet_astrologers.customer_d_id', '=', 'users.id')
    //         ->join('order_remedies', 'wallet_astrologers.astro_remedy_id', '=', 'order_remedies.id')
    //         ->join('user_infos', 'user_infos.id', '=', 'order_remedies.user_info_id')
    //         ->join('customers', 'users.id', '=', 'customers.user_id')
    //         ->whereNotNull('wallet_astrologers.remedy_id')
    //         ->where('wallet_astrologers.payment_type', 'credit')
    //         ->where('wallets.is_success', 1)
    //         ->whereNotNull('wallets.user_id')
    //         ->select(
    //             'wallet_astrologers.*',
    //             'wallets.is_success',
    //             'wallets.is_wallet',
    //             'wallets.wallet_deducted as w',
    //             'wallets.gst_amount as g',
    //             'wallets.id as did',
    //             'wallet_astrologers.price as remedy_price',
    //             'order_remedies.astrologer_id as astrologer_s_id',
    //             'products.*',
    //             'user_infos.first_name',
    //             'user_infos.last_name',
    //             'order_remedies.id as p_id',
    //             'order_remedies.status',
    //             'users.name',
    //             'customers.*',
    //             'wallet_astrologers.id as order_id',
    //             'wallet_astrologers.created_at as order_date'
    //         )
    //         ->orderBy('wallet_astrologers.id', 'DESC');

    //     // Apply date filters
    //     if ($startDate) {
    //         $query->whereDate('wallet_astrologers.created_at', '>=', $startDate);
    //     }
    //     if ($endDate) {
    //         $query->whereDate('wallet_astrologers.created_at', '<=', $endDate);
    //     }
    //     if ($today) {
    //         $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d'));
    //     }
    //     if ($yesterday) {
    //         $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d', strtotime('-1 day')));
    //     }

    //     $orderProduct = $query->get();


    //     $totalAmount = $query->sum('wallet_astrologers.price');
    //     $totalOrders = $query->count();
    //     return view('admin.order.order-remedy-history', compact('orderProduct', 'totalAmount', 'totalOrders'));
    // }


    // public function orderPoojaHistory(Request $request)
    // {
    //     // Parse date filters
    //     $startDate = $request->input('start_date');
    //     $endDate = $request->input('end_date');
    //     $today = $request->input('today'); // Indicates if the 'Today' filter is applied
    //     $yesterday = $request->input('yesterday'); // Indicates if the 'Yesterday' filter is applied
    //     // $querydebit = Wallet::get();
    //     $query = WalletAstrologer::leftjoin('wallets', 'wallet_astrologers.payment_id', '=', 'wallets.payment_id')
    //         ->join('product_poojas', 'wallet_astrologers.pooja_id', '=', 'product_poojas.id')
    //         ->join('order_poojas', 'wallet_astrologers.order_pooja_id', '=', 'order_poojas.id')
    //         ->join('user_infos', 'user_infos.id', '=', 'order_poojas.user_info_id')
    //         ->join('users', 'wallet_astrologers.customer_d_id', '=', 'users.id')
    //         ->join('customers', 'users.id', '=', 'customers.user_id')
    //         ->whereNotNull('wallet_astrologers.pooja_id')
    //         ->where('wallet_astrologers.payment_type', 'credit')
    //         ->where('wallets.is_success', 1)
    //         ->whereNotNull('wallets.user_id')
    //         ->select(
    //             'wallet_astrologers.*',
    //             'product_poojas.*',
    //             'users.name',
    //             'order_poojas.status',
    //             'order_poojas.astrologer_id as astrologer_s_id',
    //             'customers.*',
    //             'wallets.wallet_deducted as w',
    //             'wallets.gst_amount as g',
    //             'wallets.is_wallet',
    //             'user_infos.first_name',
    //             'user_infos.last_name',
    //             'wallet_astrologers.id as order_id',
    //             'wallet_astrologers.price as pooja_price',
    //             'wallet_astrologers.created_at as order_date'
    //         )
    //         ->orderBy('wallet_astrologers.id', 'DESC');

    //     // Apply date filters
    //     if ($startDate) {
    //         $query->whereDate('wallet_astrologers.created_at', '>=', $startDate);
    //     }
    //     if ($endDate) {
    //         $query->whereDate('wallet_astrologers.created_at', '<=', $endDate);
    //     }
    //     if ($today) {
    //         $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d'));
    //     }
    //     if ($yesterday) {
    //         $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d', strtotime('-1 day')));
    //     }

    //     $orderPooja = $query->get();
    //     // dd(  $orderPooja);
    //     $totalAmount = $query->sum('wallet_astrologers.price');
    //     $totalOrders = $query->count();
    //     // dd( $orderPooja, $totalAmount);
    //     return view('admin.order.order-pooja-history', compact('orderPooja', 'totalAmount', 'totalOrders'));
    // }

    public function orderPoojaHistory(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $today = $request->input('today');
        $yesterday = $request->input('yesterday');

        $query = WalletAstrologer::leftJoin('wallets', 'wallet_astrologers.payment_id', '=', 'wallets.payment_id')
            ->join('product_poojas', 'wallet_astrologers.pooja_id', '=', 'product_poojas.id')
            ->join('order_poojas', 'wallet_astrologers.order_pooja_id', '=', 'order_poojas.id')
            ->join('user_infos', 'user_infos.id', '=', 'order_poojas.user_info_id')
            ->join('users', 'wallet_astrologers.customer_d_id', '=', 'users.id')
            ->join('customers', 'users.id', '=', 'customers.user_id')
            ->whereNotNull('wallet_astrologers.pooja_id')
            ->where('wallet_astrologers.payment_type', 'credit')
            ->where('wallets.is_success', 1)
            ->whereNotNull('wallets.user_id')
            ->select(
                'wallet_astrologers.*',
                'product_poojas.*',
                'users.name',
                'order_poojas.id as order_p_id',
                'order_poojas.status',
                'order_poojas.astrologer_id as astrologer_s_id',
                'customers.*',
                'wallets.wallet_deducted as w',
                'wallets.gst_amount as g',
                'wallets.is_wallet',
                'user_infos.first_name',
                'user_infos.last_name',
                'wallet_astrologers.id as order_id',
                'wallet_astrologers.price as pooja_price',
                'wallet_astrologers.created_at as order_date'
            )
            ->orderBy('wallet_astrologers.id', 'DESC');

        // Apply date filters (priority: today > yesterday > custom range)
        if ($today) {
            $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d'));
        } elseif ($yesterday) {
            $query->whereDate('wallet_astrologers.created_at', '=', date('Y-m-d', strtotime('-1 day')));
        } else {
            if ($startDate) {
                $query->whereDate('wallet_astrologers.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('wallet_astrologers.created_at', '<=', $endDate);
            }
        }

        // Search by customer name
        // if ($request->filled('search')) {
        //     $search = $request->search;
        //     $query->where(function ($q) use ($search) {
        //         $q->where('users.name', 'like', "%{$search}%");
        //     });
        // }

        // if ($request->filled('search')) {
        //     $search = $request->search;

        //     $query->leftJoin('users as astrologer', 'order_poojas.astrologer_id', '=', 'astrologer.id')
        //           ->leftJoin('users as suggested_astro', 'wallet_astrologers.suggested_astro_id', '=', 'suggested_astro.id');

        //     $query->where(function ($q) use ($search) {
        //         $q->where('user_infos.first_name', 'like', "%{$search}%") // customer
        //             ->orWhere('user_infos.last_name', 'like', "%{$search}%")
        //             ->orWhere('users.name', 'like', "%{$search}%")
        //             ->orWhere('astrologer.name', 'like', "%{$search}%")
        //             ->orWhere('astrologer.display_name', 'like', "%{$search}%")
        //             ->orWhere('suggested_astro.name', 'like', "%{$search}%")
        //             ->orWhere('suggested_astro.display_name', 'like', "%{$search}%");
        //     });
        // }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->leftJoin('users as astrologer', 'order_poojas.astrologer_id', '=', 'astrologer.id')
                ->leftJoin('users as suggested_astro', 'wallet_astrologers.suggested_astro_id', '=', 'suggested_astro.id');

            $query->where(function ($q) use ($search) {
                $q->where('user_infos.first_name', 'like', "{$search}%")
                    ->orWhere('user_infos.last_name', 'like', "{$search}%")

                    // Astrologer: prefer display_name if exists, else name
                    ->orWhere(function ($sub) use ($search) {
                        $sub->where(function ($s) use ($search) {
                            $s->whereNotNull('astrologer.display_name')
                                ->where('astrologer.display_name', '!=', '')
                                ->where('astrologer.display_name', 'like', "{$search}%");
                        })->orWhere(function ($s) use ($search) {
                            $s->where(function ($inner) {
                                $inner->whereNull('astrologer.display_name')
                                    ->orWhere('astrologer.display_name', '');
                            })->where('astrologer.name', 'like', "{$search}%");
                        });
                    })

                    // Suggested Astrologer: prefer display_name if exists, else name
                    ->orWhere(function ($sub) use ($search) {
                        $sub->where(function ($s) use ($search) {
                            $s->whereNotNull('suggested_astro.display_name')
                                ->where('suggested_astro.display_name', '!=', '')
                                ->where('suggested_astro.display_name', 'like', "{$search}%");
                        })->orWhere(function ($s) use ($search) {
                            $s->where(function ($inner) {
                                $inner->whereNull('suggested_astro.display_name')
                                    ->orWhere('suggested_astro.display_name', '');
                            })->where('suggested_astro.name', 'like', "{$search}%");
                        });
                    });
            });
        }

        // $totalsQuery = clone $query;
        // $totalAmount = $totalsQuery->sum('wallet_astrologers.price');
        // $totalOrders = $totalsQuery->count();

        $allOrders = (clone $query)->get(); // No pagination

        $totalAmount = 0;
        $totalOrders = $allOrders->count();

        foreach ($allOrders as $order) {
            $w = $order->w ?? 0;
            $g = $order->g ?? 0;
            $r = $order->is_wallet == 1 ? 0 : ($order->value ?? 0);
            $final = $w + $r + $g;
            $totalAmount += $final;
        }

        // Handle pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $orderPooja = $query->get();
            $paginate = false;
        } else {
            $orderPooja = $query->paginate((int)$perPage);
        }

        // Return partial view for AJAX
        if ($request->ajax()) {
            $html = view('admin.order.order-pooja-history-list', compact('paginate', 'orderPooja', 'totalAmount', 'totalOrders'))->render();
            return response()->json(['html' => $html]);
        }

        // Return full view
        return view('admin.order.order-pooja-history', compact('paginate', 'orderPooja', 'totalAmount', 'totalOrders'));
    }
    public function callHistory(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $today = $request->input('today');
        $yesterday = $request->input('yesterday');

        $query = Communication::join('users', 'communications.user_id', '=', 'users.id')
            ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
            ->where('communications.type', 'call')
            ->orderBy('communications.created_at', 'DESC')
            ->select(
                'user_infos.*',
                'users.id as user_id',
                'users.name',
                'users.avatar',
                'communications.id as communication_id',
                'communications.astrologer_id as c_astrologer_id',
                'communications.duration_time',
                'communications.type as communication_type',
                'communications.created_at as communication_created_at',
                'communications.start_time',
                'communications.total_price',
                'communications.info_id',
                'communications.order_count as communication_order_count'
            )
            ->orderBy('communications.id', 'DESC');

        // Apply date filters (priority: today > yesterday > custom range)
        if ($today) {
            $query->whereDate('communications.created_at', '=', date('Y-m-d'));
        } elseif ($yesterday) {
            $query->whereDate('communications.created_at', '=', date('Y-m-d', strtotime('-1 day')));
        } else {
            if ($startDate) {
                $query->whereDate('communications.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('communications.created_at', '<=', $endDate);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;

            // Join astrologer only once
            $query->leftJoin('users as astrologer', 'communications.astrologer_id', '=', 'astrologer.id');

            $query->where(function ($q) use ($search) {
                $q->where('user_infos.first_name', 'like', "{$search}%")
                    ->orWhere('user_infos.last_name', 'like', "{$search}%")

                    // Match if display_name is present
                    ->orWhere('astrologer.display_name', 'like', "{$search}%")

                    // Match fallback name if display_name is null or empty
                    ->orWhere(function ($q2) use ($search) {
                        $q2->where(function ($q3) {
                            $q3->whereNull('astrologer.display_name')
                                ->orWhere('astrologer.display_name', '');
                        })
                            ->where('astrologer.name', 'like', "{$search}%");
                    })

                    ->orWhere('communications.astrologer_id', 'like', "{$search}%")
                    ->orWhere('communications.user_id', 'like', "{$search}%");
            });
        }



        $totalAmount = $query->sum('total_price');
        $totalDuration = $query->sum('duration_time');
        $totalCalls = $query->count();
        // $totalsQuery = clone $query;
        // $totalAmount = $totalsQuery->sum('wallet_astrologers.price');
        // $totalOrders = $totalsQuery->count();

        // $allOrders = (clone $query)->get(); // No pagination

        // $totalAmount = 0;
        // $totalOrders = $allOrders->count();

        // foreach ($allOrders as $order) {
        //     $w = $order->w ?? 0;
        //     $g = $order->g ?? 0;
        //     $r = $order->is_wallet == 1 ? 0 : ($order->value ?? 0);
        //     $final = $w + $r + $g;
        //     $totalAmount += $final;
        // }

        // Handle pagination
        $perPage = $request->get('per_page', 50);
        $paginate = true;

        if ($perPage === 'all') {
            $call = $query->get();
            $paginate = false;
        } else {
            $call = $query->paginate((int)$perPage);
        }

        // Return partial view for AJAX
        if ($request->ajax()) {
            $html = view('admin.order.call-history-list', compact('paginate', 'call', 'totalAmount', 'totalDuration', 'totalCalls'))->render();
            return response()->json(['html' => $html]);
        }

        // Return full view
        return view('admin.order.call-history', compact('paginate', 'call', 'totalAmount', 'totalDuration', 'totalCalls'));
    }

    // public function callHistory(Request $request)
    // {
    //     $query = Communication::join('users', 'communications.user_id', '=', 'users.id')
    //         ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
    //         ->where('communications.type', 'call')
    //         ->orderBy('communications.created_at', 'DESC')
    //         ->select(
    //             'user_infos.*',
    //             'users.id as user_id',
    //             'users.name',
    //             'users.avatar',
    //             'users.user_type',
    //             'communications.id as communication_id',
    //             'communications.duration_time',
    //             'communications.type as communication_type',
    //             'communications.created_at as communication_created_at',
    //             'communications.start_time',
    //             'communications.end_time',
    //             'communications.total_price',
    //             'communications.info_id',
    //             'communications.is_freechat',
    //             'communications.order_id',
    //             'communications.order_count as communication_order_count'
    //         )
    //         ->orderBy('communications.id', 'DESC');
    //     // Apply date filters
    //     if ($request->filled('start_date')) {
    //         $query->whereDate('communications.created_at', '>=', $request->start_date);
    //     }

    //     if ($request->filled('end_date')) {
    //         $query->whereDate('communications.created_at', '<=', $request->end_date);
    //     }

    //     if ($request->input('filter') === 'today') {
    //         $today = date('Y-m-d');
    //         $query->whereDate('communications.created_at', $today);
    //     }

    //     if ($request->input('filter') === 'yesterday') {
    //         $yesterday = date('Y-m-d', strtotime('-1 day'));
    //         $query->whereDate('communications.created_at', $yesterday);
    //     }

    //     $call = $query->get();
    //     $totalAmount = $query->sum('total_price');
    //     $totalDuration = $query->sum('duration_time');
    //     $totalCalls = $query->count();

    //     return view('admin.order.call-history', compact('call', 'totalAmount', 'totalDuration', 'totalCalls'));
    // }

    public function paymentRemedyOrderStatus(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:wallet_astrologers,id', // Validate that the order exists
            'status' => 'required|in:1,2,0', // Validate the status
        ]);

        $order = [
            'payment_status' => $request->status,
            'is_success' => 1,
        ];
        $order2 = [
            'is_approved' => $request->status,
        ];

        $wallet8 = WalletAstrologer::find($request->order_id);
        if (!$wallet8) {
            // Handle case when wallet8 is null
            return response()->json(['status' => false, 'message' => 'Order not found']);
        }

        $price = $wallet8->price;
        $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
        $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%

        $astrologerAmount = ($price * $percentAstrologer) / 100;
        $suggestedAstrologerAmount = ($price * $percentSuggestedAstrologer) / 100;

        $wallet = $this->amountAstrologer($wallet8->astrologer_id);

        if ($wallet) {
            $remainingBalance2 = $astrologerAmount + $wallet;
            $wtotal = $astrologerAmount;
        } else {
            // If wallet is null, handle error or set a default value
            $remainingBalance2 = $astrologerAmount;
            $wtotal = $astrologerAmount;
        }

        $wallet2 = $this->amountAstrologer($wallet8->suggested_astro_id);

        if ($wallet2) {
            $remainingBalance22 = $suggestedAstrologerAmount + $wallet2;
            $wtotal2 = $suggestedAstrologerAmount;
        } else {
            $remainingBalance22 = $suggestedAstrologerAmount;
            $wtotal2 = $suggestedAstrologerAmount;
        }

        $commonFields = [
            'astro_remedy_id' => $wallet8->order_remedy_id,
            'customer_d_id' => $wallet8->customer_d_id,
            'remedy_id' => $wallet8->remedy_id,
            'astro_remedy_id' => $wallet8->astro_remedy_id,
            'payment_type' => 'credit',
            'is_success' => 1,
            'payment_status' => $request->status,
            'remark' => $wallet8->remark,
            'payment_id' => $wallet8->payment_id,
            'user_info_id' => $wallet8->user_info_id,
        ];

        // dd($wallet8->suggested_astro_id , $wallet8->astrologer_id);
        if ($wallet8->suggested_astro_id == $wallet8->astrologer_id) {
            $temp = $remainingBalance2 + $remainingBalance22;
            // dd($wallet->total_value);
            if ($wallet < 0) {
                $temp = $suggestedAstrologerAmount + $astrologerAmount + $wallet;
                // dd( $temp );
            }
            // Single wallet entry when suggested and actual astrologers match
            Wallet::create(
                array_merge($commonFields, [
                    'suggested_astro_id' => $wallet8->suggested_astro_id,
                    'astrologer_id' => $wallet8->astrologer_id,
                    'value' => $wtotal + $wtotal2,
                    'total_value' => $temp,
                    'price' => $wallet8->price,
                ])
            );
        } else {
            $temp1 = $remainingBalance2;
            $temp2 = $remainingBalance22;
            // dd($wallet->total_value);
            if ($wallet < 0) {
                $temp1 = $astrologerAmount + $wallet;
                $temp2 = $suggestedAstrologerAmount + $wallet;
                // dd( $temp );
            }
            // First wallet entry for actual astrologer
            Wallet::create(
                array_merge($commonFields, [
                    'suggested_astro_id' => $wallet8->suggested_astro_id,
                    'astrologer_id' => $wallet8->astrologer_id,
                    'value' => $wtotal,
                    'total_value' => $temp1,
                    'price' => $wallet8->price,
                ])
            );

            // Second wallet entry for suggested astrologer
            Wallet::create(
                array_merge($commonFields, [
                    'astrologer_id' => $wallet8->suggested_astro_id,
                    'value' => $wtotal2,
                    'total_value' => $temp2,
                    'price' => $wallet8->price,
                ])
            );
        }

        $wallet8->update($order);
        $is_approved = DB::table('order_remedies')
            ->where('id', $wallet8->astro_remedy_id)
            ->update($order2);

        return response()->json(['success' => true, 'message' => 'Payment status updated successfully!']);
    }

    private function amountUser($user_id)
    {
        $credits = Wallet::where('user_id', $user_id)
            ->where('payment_type', 'credit')
            ->where('is_success', 1)
            ->sum('value');
        $debits = Wallet::where('user_id', $user_id)
            ->where('payment_type', 'debit')
            ->where('is_success', 1)
            ->sum(DB::raw('wallet_deducted'));

        $checkAmount = $credits - $debits;
        if ($checkAmount < 0) {
            $checkAmount = 0;
        }

        return $checkAmount;
    }

    private function amountAstrologer($astrologer_id)
    {
        $credits1 = Wallet::where('astrologer_id', $astrologer_id)
            ->where('payment_type', 'credit')
            ->where('is_success', 1)
            ->sum('value');

        $debits1 = Wallet::where('astrologer_id', $astrologer_id)
            ->where('payment_type', 'debit')
            ->where('is_success', 1)
            ->sum(DB::raw('wallet_deducted'));

        $checkAmount1 = $credits1 - $debits1;
        if ($checkAmount1 < 0) {
            $checkAmount1 = 0;
        }

        return $checkAmount1;
    }

    public function paymentPoojaOrderStatus(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:wallet_astrologers,id', // Validate that the order exists
            'status' => 'required|in:1,2,0', // Validate the status
        ]);

        $order = [
            'payment_status' => $request->status,
            'is_success' => 1,
        ];
        $order2 = [
            'is_approved' => $request->status,
        ];

        $wallet8 = WalletAstrologer::find($request->order_id);
        if (!$wallet8) {
            // Handle case when wallet8 is null
            return response()->json(['status' => false, 'message' => 'Order not found']);
        }

        $price = $wallet8->price;
        // $percentAdmin = (float) env('PERCENT_ADMIN', 50); // default to 50% if not set
        $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default to 20%
        $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default to 30%

        // Calculate the amounts based on the percentages
        // $adminAmount = ($price * $percentAdmin) / 100;
        $astrologerAmount = ($price * $percentAstrologer) / 100;
        $suggestedAstrologerAmount = ($price * $percentSuggestedAstrologer) / 100;

        $wallet = $this->amountAstrologer($wallet8->astrologer_id);
        // For suggested astrologer wallet check
        // $wallet = Wallet::where(function ($query) {
        //     $query->where('payment_type', 'credit')
        //           ->orWhere('is_miss_call', 1)
        //           ->orWhere('is_penalty', 1)
        //           ->orWhere('is_withdrawal', 1);
        // })
        // ->where('astrologer_id', $wallet8->astrologer_id)
        // ->where('is_success', 1)
        // ->orderBy('id', 'DESC')
        // ->first();
        // dd($wallet);
        if ($wallet) {
            $remainingBalance2 = $astrologerAmount + $wallet;
            $wtotal = $astrologerAmount;
        } else {
            // If wallet is null, handle error or set a default value
            $remainingBalance2 = $astrologerAmount;
            $wtotal = $astrologerAmount;
        }

        $wallet2 = $this->amountAstrologer($wallet8->suggested_astro_id);
        // For suggested astrologer wallet check
        // $wallet2 = Wallet::where(function ($query) {
        //     $query->where('payment_type', 'credit')
        //           ->orWhere('is_miss_call', 1)
        //           ->orWhere('is_penalty', 1)
        //           ->orWhere('is_withdrawal', 1);
        // })
        // ->where('astrologer_id', $wallet8->suggested_astro_id)
        // ->where('is_success', 1)
        // ->orderBy('id', 'DESC')
        // ->first();

        if ($wallet2) {
            $remainingBalance22 = $suggestedAstrologerAmount + $wallet2;
            $wtotal2 = $suggestedAstrologerAmount;
        } else {
            $remainingBalance22 = $suggestedAstrologerAmount;
            $wtotal2 = $suggestedAstrologerAmount;
        }

        // dd($price , $astrologerAmount,$suggestedAstrologerAmount, $remainingBalance22, $remainingBalance2);
        // if ($wallet >= $price) {
        // Define common fields for wallet creation

        $commonFields = [
            'order_pooja_id' => $wallet8->order_pooja_id,
            'customer_d_id' => $wallet8->customer_d_id,
            'pooja_id' => $wallet8->pooja_id,
            'payment_type' => 'credit',
            'is_success' => 1,
            'payment_status' => $request->status,
            'remark' => $wallet8->remark,
            'payment_id' => $wallet8->payment_id,
            'user_info_id' => $wallet8->user_info_id,
        ];

        if ($wallet8->suggested_astro_id == $wallet8->astrologer_id) {
            $temp = $remainingBalance2 + $remainingBalance22;
            // dd($wallet->total_value);
            if ($wallet < 0) {
                $temp = $suggestedAstrologerAmount + $astrologerAmount + $wallet;
                // dd( $temp );
            }
            // Single wallet entry when suggested and actual astrologers match
            Wallet::create(
                array_merge($commonFields, [
                    'suggested_astro_id' => $wallet8->suggested_astro_id,
                    'astrologer_id' => $wallet8->astrologer_id,
                    'value' => $wtotal + $wtotal2,
                    'total_value' => $temp,
                    'price' => $wallet8->price,
                ])
            );
        } else {
            $temp1 = $remainingBalance2;
            $temp2 = $remainingBalance22;
            // dd($wallet->total_value);
            if ($wallet < 0) {
                $temp1 = $astrologerAmount + $wallet;
                $temp2 = $suggestedAstrologerAmount + $wallet;
                // dd( $temp );
            }
            // First wallet entry for actual astrologer
            Wallet::create(
                array_merge($commonFields, [
                    'suggested_astro_id' => $wallet8->suggested_astro_id,
                    'astrologer_id' => $wallet8->astrologer_id,
                    'value' => $wtotal,
                    'total_value' => $temp1,
                    'price' => $wallet8->price,
                ])
            );

            // Second wallet entry for suggested astrologer
            Wallet::create(
                array_merge($commonFields, [
                    'astrologer_id' => $wallet8->suggested_astro_id,
                    'value' => $wtotal2,
                    'total_value' => $temp2,
                    'price' => $wallet8->price,
                ])
            );
        }
        // }
        // dd('ads');
        $wallet8->update($order);
        $is_approved = DB::table('order_poojas')
            ->where('id', $wallet8->order_pooja_id)
            ->update($order2);

        return response()->json(['success' => true, 'message' => 'Payment status updated successfully!']);
    }
    // public function chatHistory(Request $request)
    // {
    //     $query = Communication::join('users', 'communications.user_id', '=', 'users.id')
    //         ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
    //         ->where('communications.type', 'chat')
    //         ->orderBy('communications.created_at', 'DESC')
    //         ->select(
    //             'user_infos.*',
    //             'users.id as user_id',
    //             'users.name',
    //             'users.avatar',
    //             'users.user_type',
    //             'communications.id as communication_id',
    //             'communications.duration_time',
    //             'communications.type as communication_type',
    //             'communications.created_at as communication_created_at',
    //             'communications.start_time',
    //             'communications.end_time',
    //             'communications.total_price',
    //             'communications.info_id',
    //             'communications.is_freechat',
    //             'communications.order_id',
    //             'communications.order_count as communication_order_count'
    //         )
    //         ->orderBy('communications.id', 'DESC');

    //     // Apply date filters
    //     if ($request->filled('start_date')) {
    //         $query->whereDate('communications.created_at', '>=', $request->start_date);
    //     }

    //     if ($request->filled('end_date')) {
    //         $query->whereDate('communications.created_at', '<=', $request->end_date);
    //     }

    //     // Quick filters
    //     if ($request->input('filter') === 'today') {
    //         $today = date('Y-m-d');
    //         $query->whereDate('communications.created_at', $today);
    //     }

    //     if ($request->input('filter') === 'yesterday') {
    //         $yesterday = date('Y-m-d', strtotime('-1 day'));
    //         $query->whereDate('communications.created_at', $yesterday);
    //     }

    //     $chat = $query->get();
    //     $totalAmount = $query->sum('total_price');
    //     $totalDuration = $query->sum('duration_time');
    //     $totalChats = $query->count();
    //     return view('admin.order.chat-history', compact('chat', 'totalAmount', 'totalDuration', 'totalChats'));
    // }

    public function chatHistory(Request $request)
    {

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $today = $request->input('today');
        $yesterday = $request->input('yesterday');

        $query = Communication::join('users', 'communications.user_id', '=', 'users.id')
            ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
            ->where('communications.type', 'chat')
            ->orderBy('communications.created_at', 'DESC')
            ->select(
                'user_infos.*',
                'users.id as user_id',
                'communications.id as communication_id',
                'communications.astrologer_id as c_astrologer_id',
                'communications.duration_time',
                'communications.type as communication_type',
                'communications.created_at as communication_created_at',
                'communications.start_time',
                'communications.total_price',
                'communications.info_id',
                'communications.order_count as communication_order_count'
            )
            ->orderBy('communications.id', 'DESC');


        // Apply date filters (priority: today > yesterday > custom range)
        if ($today) {
            $query->whereDate('communications.created_at', '=', date('Y-m-d'));
        } elseif ($yesterday) {
            $query->whereDate('communications.created_at', '=', date('Y-m-d', strtotime('-1 day')));
        } else {
            if ($startDate) {
                $query->whereDate('communications.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('communications.created_at', '<=', $endDate);
            }
        }


        if ($request->filled('search')) {
            $search = $request->search;

            // Add join only once if search is present
            $query->leftJoin('users as astrologer', 'communications.astrologer_id', '=', 'astrologer.id');

            $query->where(function ($q) use ($search) {
                $q->where('user_infos.first_name', 'like', "{$search}%")
                    ->orWhere('user_infos.last_name', 'like', "{$search}%")
                    ->orWhere('astrologer.display_name', 'like', "{$search}%")
                    ->orWhere(function ($q2) use ($search) {
                        $q2->whereNull('astrologer.display_name')
                            ->where('astrologer.name', 'like', "{$search}%");
                    })
                    ->orWhere('communications.astrologer_id', 'like', "{$search}%")
                    ->orWhere('communications.user_id', 'like', "{$search}%");
            });
        }


        // Handle pagination
        $perPage = $request->get('per_page', 50);
        $paginate = true;

        if ($perPage === 'all') {
            $chat = $query->get();
            $paginate = false;
        } else {
            $chat = $query->paginate((int)$perPage);
            // dd(  $chat );
        }

        $totalAmount = $query->sum('total_price');
        $totalDuration = $query->sum('duration_time');
        $totalChats = $query->count();
        // Return partial view for AJAX
        if ($request->ajax()) {
            $html = view('admin.order.chat-history-list', compact('paginate', 'chat', 'totalAmount', 'totalDuration', 'totalChats'))->render();
            return response()->json(['html' => $html]);
        }

        // Return full view
        return view('admin.order.chat-history', compact('paginate', 'chat', 'totalAmount', 'totalDuration', 'totalChats'));
    }
    // public function chatHistory(Request $request)
    // {
    //     $chat = Communication::join('users', 'communications.user_id', '=', 'users.id')
    //         ->join('user_infos', 'user_infos.id', '=', 'communications.info_id')
    //         ->where('communications.type', 'chat')
    //         // ->where('users.status', 1)
    //         ->orderBy('communications.created_at', 'DESC')
    //         ->select('user_infos.*', 'users.id as user_id', 'users.name', 'users.avatar', 'users.user_type', 'communications.id as communication_id', 'communications.duration_time', 'communications.type as communication_type', 'communications.created_at as communication_created_at', 'communications.start_time', 'communications.end_time', 'communications.total_price', 'communications.info_id', 'communications.is_freechat', 'communications.order_id', 'communications.order_count as communication_order_count')
    //         ->get();

    //     return view('admin.order.chat-history', compact('chat'));
    // }
    public function orderStatusChange(Request $request)
    {
        $table_name = $request->table_name;
        $id = base64_decode($request->id);
        // dd($id);
        $type = $request->type;

        DB::beginTransaction();
        try {
            if (!empty($table_name) && !empty($id)) {
                $query = DB::table($table_name)
                    ->where('id', $id)
                    ->update(['order_status' => $type]);

                if ($query) {
                    DB::commit();
                    return response()->json([
                        'code' => 200,
                        'success' => true,
                        'type' => $type,
                        'message' => 'Status changed successfully.',
                    ]);
                } else {
                    DB::rollback();
                    return response()->json([
                        'code' => 400,
                        'success' => false,
                        'message' => 'Failed to update status.',
                    ]);
                }
            } else {
                DB::rollback();
                return response()->json([
                    'code' => 401,
                    'success' => false,
                    'message' => 'Unauthorized request',
                ]);
            }
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'code' => 500,
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ]);
        }
    }

    public function indexPenalty(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

        $query =  DB::table('wallets')
            ->join('users', 'wallets.astrologer_id', '=', 'users.id') // Correct join between wallets and users
            ->join('astrologers', 'astrologers.user_id', '=', 'users.id') // Correct join between astrologers and users
            ->select('wallets.*', 'users.id', 'users.avatar', 'users.display_name', 'users.name')
            ->where('wallets.is_penalty', 1)
            ->orderBy('wallets.id', 'DESC');

        // if ($request->filled('search')) {
        //     $search = $request->search;
        //     $query->where(function ($q) use ($search) {
        //         $q->where('users.name', 'like', "%{$search}%")
        //         ->orWhere('users.display_name', 'like', "%{$search}%");
        //     });
        // }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereNotNull('users.display_name')
                        ->where('users.display_name', '!=', '')
                        ->where('users.display_name', 'like', "{$search}%");
                })->orWhere(function ($sub) use ($search) {
                    $sub->where(function ($inner) {
                        $inner->whereNull('users.display_name')
                            ->orWhere('users.display_name', '');
                    })->where('users.name', 'like', "{$search}%");
                });
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $penalty = $query->get();
            $paginate = false;
        } else {
            $penalty = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.withdrawal.penalty-list', compact('penalty', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.withdrawal.index', compact('penalty', 'paginate'));
    }
    // public function indexPenalty(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $astrologer = DB::table('wallets')
    //             ->join('users', 'wallets.astrologer_id', '=', 'users.id') // Correct join between wallets and users
    //             ->join('astrologers', 'astrologers.user_id', '=', 'users.id') // Correct join between astrologers and users
    //             ->select('wallets.*', 'users.id', 'users.avatar', 'astrologers.display_name', 'users.name')
    //             ->where('wallets.is_penalty', 1)
    //             ->orderBy('wallets.id', 'DESC') // Order by wallets' ID
    //             ->get();

    //         $penalty = Datatables::of($astrologer)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0"><input type="checkbox" class="form-check-input check-select" id="chk_sel_"><label class="form-check-label" for="chk_sel_"></label></span>';
    //             })
    //             ->editColumn('as_name', function ($row) {
    //                 return !empty($row->display_name) ? $row->display_name : $row->name;
    //             })
    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })
    //             ->editColumn('image', function ($row) {
    //                 $image = $row->avatar && file_exists(public_path() . '/uploads/astrologer/' . $row->avatar) ? url('uploads/astrologer/' . $row->avatar) : url('uploads/astrologer/avatar.png');

    //                 return '<img class="mt-2" src="' . $image . '" width="45px" height="40px" alt="img">';
    //             });

    //         $datatables = $penalty->rawColumns(['check', 'action', 'image', 'as_name'])->make(true);
    //         return $datatables;
    //         // return $penalty->rawColumns(['check','name', 'action', 'image'])->toJson();
    //     }

    //     return view('admin.withdrawal.index');
    // }

    //     public function astrologerPaymentByAdmin(Request $request)
    // {
    //     // dd($request->all());
    //     $astrologer_id = $request->input('id');
    //     $status = $request->input('type');
    //     // $percentage = $request->input('percentage'); // Get the percentage from the request
    //     // $totalValue = $request->input('total_value'); // Get the total value for the calculation
    //     $pId = $request->input('pId');
    //     $orderId = $request->input('order_id');
    //     $payAmount =$request->input('pay_amount');

    //     $user = User::find($astrologer_id);
    //     if (!$user) {
    //         return response()->json(['success' => false, 'message' => 'User not found']);
    //     }

    //     // Fetch the latest wallet entry to calculate the remaining balance
    //     $latestWallet = Wallet::where('astrologer_id', $astrologer_id)
    //                           ->where('is_success', 1)
    //                           ->orderBy('id', 'DESC')
    //                           ->first();

    //     $remainingBalance = isset($latestWallet)
    //         ? $latestWallet->total_value - $payAmount
    //         : $payAmount;
    //     // dd(  $latestWallet->total_value, $remainingBalance,$payAmount );
    //     if ($remainingBalance < 0) {
    //         return response()->json(['success' => false, 'message' => 'Insufficient balance']);
    //     }

    //     // Generate a random payment ID
    //     $randomNumber = Str::random(10);

    //     // Create a new wallet entry
    //     Wallet::create([
    //         'astrologer_id' => $astrologer_id,
    //         'payment_type' => 'debit',
    //         'value' => $payAmount,
    //         // 'percentage' => $percentage,
    //         'astrologer_withdrawal_id' => $orderId,
    //         'total_value' => $remainingBalance,
    //         'payment_id' => 'AW -' . $randomNumber,
    //         'remark' => 'Withdrawal',
    //         'is_success' => 1,
    //         'is_withdrawal' => 1,
    //         'user_id' => auth()->user()->id,
    //     ]);

    //     // dd($paymentId);
    //     // Update the withdrawal status
    //     MonthWithdrawal::where('id', $pId)
    //                    ->where('astrologer_id', $astrologer_id)
    //                    ->update([
    //                        'is_confrim' => 1,
    //                     //    'percentage' => $percentage,
    //                        'month_date' => now()
    //                    ]);

    //     return response()->json(['success' => true, 'message' => 'Payment status updated successfully']);
    // }
    public function astrologerPaymentByAdmin(Request $request)
    {

        // $percentage = $request->input('percentage'); // Get the percentage from the request
        $astrologer_id = $request->input('astrologerId');
        $status = $request->input('type');
        $pId = $request->input('pId');
        $orderId = $request->input('order_id');
        $payAmount = $request->input('pay_amount');
        $totalValue = $request->input('total_value'); // Get the total value for the calculation
        $pg = $request->input('pg');
        $tds = $request->input('tds');
        $finalAmount = json_encode([
            'total_value' => $totalValue,
            'pg' => $pg,
            'tds' => $tds,
            'pay_value' => $payAmount,
        ]);
        // dd($request->all(),$finalAmount);
        $user = User::find($astrologer_id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found']);
        }

        // Fetch the latest wallet entry to calculate the remaining balance
        // $latestWallet = Wallet::where('astrologer_id', $astrologer_id)
        //     ->where('is_success', 1)
        //     ->orderBy('id', 'DESC')
        //     ->first();
        //     $remainingBalance = isset($latestWallet) ? $latestWallet->total_value - $totalValue : $totalValue;
        //     // dd($remainingBalance);
        //     if ($remainingBalance < 0) {
        //         return response()->json(['success' => false, 'message' => 'Insufficient balance']);
        // }

        // Generate a random payment ID
        $randomNumber = Str::random(10);

        // Create a new wallet entry
        Wallet::create([
            // 'percentage' => $percentage,
            'astrologer_id' => $astrologer_id,
            'payment_type' => 'debit',
            'value' => $totalValue,
            'astrologer_withdrawal_id' => $orderId,
            // 'total_value' => $remainingBalance,
            'payment_id' => 'AW -' . $randomNumber,
            'remark' => 'Withdrawal',
            'is_success' => 1,
            'is_withdrawal' => 1,
            'pay_amount_astro' => $finalAmount,
            'user_id' => auth()->user()->id,
        ]);

        // dd($paymentId);
        // Update the withdrawal status
        MonthWithdrawal::where('id', $pId)
            ->where('astrologer_id', $astrologer_id)
            ->update([
                'is_confrim' => 1,
                //    'percentage' => $percentage,
                'month_date' => now(),
            ]);

        return response()->json(['success' => true, 'message' => 'Payment status updated successfully']);
    }


    public function createPenalty(Request $request)
    {
        if ($request->isMethod('get')) {
            // Fetch astrologers with the specific conditions
            $astrologer = DB::table('users')
                ->where('status', 1)
                ->where('approved', 1)
                ->where('is_complete', 1)
                ->where('interview_status', 4)
                ->get();
            return view('admin.withdrawal.create', compact('astrologer'));
        }

        // Validation rules for the request
        $rules = [
            'astrologer_id' => 'required',
            'amount' => 'required|numeric|min:1',
        ];

        // Validate the request inputs
        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        // Begin database transaction
        DB::beginTransaction();

        try {
            $amount = $request->input('amount');
            $astrologer_id = $request->input('astrologer_id');

            // Find the user based on astrologer_id
            $user = User::find($astrologer_id);

            if (!$user) {
                return response()->json(['status' => false, 'message' => 'User not found']);
            }

            // Generate a random number for payment_id
            $randomNumber = Str::random(10);

            // // Get the latest wallet record for the astrologer
            // $walletgit = Wallet::where('astrologer_id', $astrologer_id)
            //     ->where('is_success', 1)
            //     ->orderBy('id', 'DESC')
            //     ->first();

            // For suggested astrologer wallet check
            $walletgit = Wallet::where(function ($query) {
                $query
                    ->where('payment_type', 'credit')
                    ->orWhere('is_miss_call', 1)
                    ->orWhere('is_penalty', 1)
                    ->orWhere('is_withdrawal', 1);
            })
                ->where('astrologer_id', $astrologer_id)
                ->where('is_success', 1)
                ->orderBy('id', 'DESC')
                ->first();
            // Calculate the remaining balance after the penalty
            if ($walletgit) {
                $remainingBalance2 = $walletgit->total_value - $amount;
            } else {
                $remainingBalance2 = -$amount; // Negative balance in case no wallet entry exists
            }

            // Create a new wallet entry for the penalty
            $payment = Wallet::create([
                'astrologer_id' => $astrologer_id,
                'payment_type' => 'debit',
                'value' => $amount,
                'total_value' => $remainingBalance2,
                'payment_id' => 'AP-' . $randomNumber,
                'remark' => 'Penalty',
                'is_success' => 1,
                'is_penalty' => 1,
            ]);

            // Commit the transaction to save the changes
            DB::commit();

            // Return a success response
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            // Rollback the transaction if something goes wrong
            DB::rollback();

            // Log the exception for debugging purposes
            // \Log::error('Error creating penalty: ' . $e->getMessage());

            // Return an error response
            return response()->json(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
        }
    }


    public function WalletHistory(Request $request)
    {

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $today = $request->input('today');
        $yesterday = $request->input('yesterday');

        $query =  Wallet::join('users', 'wallets.user_id', '=', 'users.id')
            ->where('wallets.payment_type', 'debit') // Filter payment type
            ->where('wallets.is_success', 1) // Filter successful payments
            ->where('is_miss_call', 0)
            ->where('is_penalty', 0)
            ->where('is_withdrawal', 0)
            ->select('wallets.*', 'users.name', 'users.mobile', 'users.avatar')
            ->orderBy('wallets.id', 'DESC'); // Order by ID
        // Apply date filters (priority: today > yesterday > custom range)

        if ($today) {
            $query->whereDate('wallets.created_at', '=', date('Y-m-d'));
        } elseif ($yesterday) {
            $query->whereDate('wallets.created_at', '=', date('Y-m-d', strtotime('-1 day')));
        } else {
            if ($startDate) {
                $query->whereDate('wallets.created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('wallets.created_at', '<=', $endDate);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "{$search}%") // customer
                    ->orWhere('users.mobile', 'like', "{$search}%");
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                // Match display_name if not null/empty
                $q->where(function ($sub) use ($search) {
                    $sub->whereNotNull('users.display_name')
                        ->where('users.display_name', '!=', '')
                        ->where('users.display_name', 'like', "{$search}%");
                })
                    // Or fallback to name if display_name is null/empty
                    ->orWhere(function ($sub) use ($search) {
                        $sub->where(function ($inner) {
                            $inner->whereNull('users.display_name')
                                ->orWhere('users.display_name', '');
                        })->where('users.name', 'like', "{$search}%");
                    })
                    // Or match by mobile
                    ->orWhere('users.mobile', 'like', "{$search}%")
                    // Or match by id
                    ->orWhere('users.id', 'like', "{$search}%");
            });
        }



        $perPage = $request->get('per_page', 50);
        $paginate = true;

        if ($perPage === 'all') {
            $wallets = $query->get();
            $paginate = false;
        } else {
            $wallets = $query->paginate((int)$perPage);
        }

        // Return partial view for AJAX
        if ($request->ajax()) {
            $html = view('admin.withdrawal.wallet-history-list', compact('paginate', 'wallets'))->render();
            return response()->json(['html' => $html]);
        }

        // Return full view
        return view('admin.withdrawal.wallet-history', compact('paginate', 'wallets'));
    }
    public function AstrolgoerRemedyList(Request $request)
    {
        $astrologers = DB::table('astrologers')
            ->join('users', 'astrologers.user_id', '=', 'users.id')
            ->select('astrologers.*', 'users.id as u_id', 'users.avatar', 'users.token_number', 'users.name', 'users.suggested_type', 'users.status as as_status')
            ->where('users.status', 1)
            ->orderBy('astrologers.id', 'DESC')
            ->get();

        return view('admin.astrologer.astrologerRemedylist', compact('astrologers'));
    }



    public function AstrolgoerCommisionList(Request $request)
    {
        ini_set('memory_limit', '-1');
        $query = DB::table('astrologers')
            ->join('users', 'astrologers.user_id', '=', 'users.id')
            ->select('astrologers.*', 'users.id as u_id', 'users.avatar', 'users.token_number', 'users.name', 'users.display_name', 'users.suggested_type', 'users.status as as_status')
            ->where('users.status', 1)
            ->orderBy('astrologers.id', 'DESC');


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
                        })->where('users.name', 'like', "{$search}%");
                    })
                    ->orWhere('users.mobile', 'like', "{$search}%")
                    ->orWhere('users.token_number', 'like', "{$search}%")
                    ->orWhere('users.id', 'like', "{$search}%");
            });
        }


        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $astrologers = $query->get();
            $paginate = false;
        } else {
            $astrologers = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.astrologer.commision-list', compact('astrologers', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.astrologer.astrologerCommisionList', compact('astrologers', 'paginate'));
    }

    // public function AstrolgoerTotalTime(Request $request)
    // {
    //     $startDate = $request->input('start_date');
    //     $endDate = $request->input('end_date');
    //     $today = $request->input('today');
    //     $yesterday = $request->input('yesterday');

    //     $query = User::with('onlineTimes');


    //         if ($startDate && $endDate) {
    //             $endDate = date('Y-m-d', strtotime($endDate . ' +1 day'));

    //             $query->whereHas('onlineTimes', function ($q) use ($startDate, $endDate) {
    //                 $q->whereBetween('started_at', [$startDate, $endDate])
    //                 ->where('total_time', '>', 0);
    //             })->with(['onlineTimes' => function ($q) use ($startDate, $endDate) {
    //                 $q->whereBetween('started_at', [$startDate, $endDate])
    //                 ->where('total_time', '>', 0);
    //             }]);
    //         }

    //     else {
    //     // $query->whereHas('onlineTimes')->with('onlineTimes');
    //     $query = User::whereHas('onlineTimes', function ($q) {
    //                 $q->where('total_time', '>', 0);
    //             })->with(['onlineTimes' => function ($q) {
    //                 $q->where('total_time', '>', 0);
    //             }]);

    //     }

    //     // ✅ Search filter
    //     if ($request->filled('search')) {
    //         $search = $request->search;
    //         $query->where(function ($q) use ($search) {
    //             $q->where(function ($subQuery) use ($search) {
    //                 $subQuery->whereNotNull('display_name')
    //                         ->where('display_name', '!=', '')
    //                         ->where('display_name', 'like', "{$search}%");
    //             })->orWhere(function ($subQuery) use ($search) {
    //                 $subQuery->where(function ($inner) {
    //                     $inner->whereNull('display_name')
    //                         ->orWhere('display_name', '');
    //                 })->where('name', 'like', "{$search}%");
    //             })
    //             ->orWhere('mobile', 'like', "{$search}%")
    //             ->orWhere('token_number', 'like', "{$search}%")
    //             ->orWhere('id', 'like', "{$search}%");
    //         });
    //     }

    //     // ✅ Filters
    //     $query->where('status', 1)
    //         ->where('is_complete', 1)
    //         ->where('user_type', 1)
    //         ->where('interview_status', 4)
    //         ->orderBy('id', 'DESC');

    //     // ✅ Pagination
    //     $perPage = $request->get('per_page', 15);
    //     $paginate = true;

    //     if ($perPage === 'all') {
    //         $astrologers = $query->get();
    //         $paginate = false;
    //     } else {
    //         $astrologers = $query->paginate((int) $perPage);
    //     }

    //     // ✅ AJAX Response
    //     if ($request->ajax()) {
    //         // dd( $astrologers );
    //         $html = view('admin.astrologer.total-time-list', compact('astrologers', 'paginate'))->render();
    //         return response()->json(['html' => $html]);
    //     }

    //     // ✅ Page Load
    //     return view('admin.astrologer.astrologerTotalTime', compact('astrologers', 'paginate'));
    // }


    public function AstrolgoerTotalTime(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $perPage = $request->get('per_page', 15);

        $query = AstrologerOnlineTime::with('user')->where('total_time', '>', 0);

        if ($startDate && $endDate) {
            $endDate = date('Y-m-d', strtotime($endDate . ' +1 day'));
            $query->whereBetween('started_at', [$startDate, $endDate]);
        }

        $query->whereHas('user', function ($q) {
            $q->where('status', 1)
                ->where('is_complete', 1)
                ->where('user_type', 1)
                ->where('interview_status', 4);
        });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->whereNotNull('display_name')
                        ->where('display_name', '!=', '')
                        ->where('display_name', 'like', "{$search}%");
                })->orWhere(function ($subQuery) use ($search) {
                    $subQuery->where(function ($inner) {
                        $inner->whereNull('display_name')
                            ->orWhere('display_name', '');
                    })->where('name', 'like', "{$search}%");
                })
                    ->orWhere('mobile', 'like', "{$search}%")
                    ->orWhere('token_number', 'like', "{$search}%")
                    ->orWhere('id', 'like', "{$search}%");
            });
        }

        $query->orderBy('id', 'DESC');
        $rawRecords = $query->get();

        // Group by astrologer_id + date
        $groupedData = $rawRecords->groupBy(function ($item) {
            return $item->astrologer_id . '_' . \Carbon\Carbon::parse($item->started_at)->format('Y-m-d');
        });

        $formattedData = collect();

        foreach ($groupedData as $group) {
            $first = $group->first();
            $callTime = $group->where('type', 'call')->sum('total_time');
            $chatTime = $group->where('type', 'chat')->sum('total_time');
            $videoTime = $group->where('type', 'video')->sum('total_time');
            $totalTime = $callTime + $chatTime + $videoTime;
            $startedAt = \Carbon\Carbon::parse($group->pluck('started_at')->first())->format('d-m-Y');

            $formattedData->push([
                'id' => $first->user->id,
                'avatar' => $first->user->avatar,
                'name' => $first->user->display_name ?? $first->user->name,
                'callTime' => $callTime,
                'chatTime' => $chatTime,
                'videoTime' => $videoTime,
                'totalTime' => $totalTime,
                'date' => $startedAt,
            ]);
        }

        // Manual Pagination after grouping
        $page = request()->get('page', 1);
        $paginated = new LengthAwarePaginator(
            $formattedData->forPage($page, $perPage),
            $formattedData->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        // Format time function
        $formatTime = function ($seconds) {
            $hours = floor($seconds / 3600);
            $minutes = floor(($seconds % 3600) / 60);
            $seconds = $seconds % 60;

            if ($hours > 0) {
                return "{$hours} hr {$minutes} min {$seconds} sec";
            } elseif ($minutes > 0) {
                return "{$minutes} min {$seconds} sec";
            } else {
                return "{$seconds} sec";
            }
        };

        if ($request->ajax()) {
            $html = view('admin.astrologer.total-time-list', [
                'astrologers' => $paginated,
                'formatTime' => $formatTime,
                'paginate' => $paginated->links(),
            ])->render();

            return response()->json(['html' => $html]);
        }

        return view('admin.astrologer.astrologerTotalTime', [
            'astrologers' => $paginated,
            'formatTime' => $formatTime,
            'paginate' => $paginated->links(),
        ]);
    }

    // public function AstrolgoerTotalTime(Request $request)
    // {
    //     $startDate = $request->input('start_date');
    //     $endDate = $request->input('end_date');
    //     $perPage = $request->get('per_page', 15);

    //     $query = AstrologerOnlineTime::with('user')->where('total_time', '>', 0);

    //     if ($startDate && $endDate) {
    //         $endDate = date('Y-m-d', strtotime($endDate . ' +1 day'));
    //         $query->whereBetween('started_at', [$startDate, $endDate]);
    //     }

    //     $query->whereHas('user', function ($q) {
    //         $q->where('status', 1)
    //           ->where('is_complete', 1)
    //           ->where('user_type', 1)
    //           ->where('interview_status', 4);
    //     });

    //     if ($request->filled('search')) {
    //         $search = $request->search;
    //         $query->whereHas('user', function ($q) use ($search) {
    //             $q->where(function ($subQuery) use ($search) {
    //                 $subQuery->whereNotNull('display_name')
    //                          ->where('display_name', '!=', '')
    //                          ->where('display_name', 'like', "{$search}%");
    //             })->orWhere(function ($subQuery) use ($search) {
    //                 $subQuery->where(function ($inner) {
    //                     $inner->whereNull('display_name')
    //                           ->orWhere('display_name', '');
    //                 })->where('name', 'like', "{$search}%");
    //             })
    //             ->orWhere('mobile', 'like', "{$search}%")
    //             ->orWhere('token_number', 'like', "{$search}%")
    //             ->orWhere('id', 'like', "{$search}%");
    //         });
    //     }

    //     $query->orderBy('id', 'DESC');

    //     $paginate = true;

    //     if ($perPage === 'all') {
    //         $astrologers = $query->get();
    //         $paginate = false;
    //     } else {
    //         $astrologers = $query->paginate((int) $perPage);
    //         $paginate = true;
    //     }

    //     if ($request->ajax()) {
    //         $html = view('admin.astrologer.total-time-list', compact('astrologers', 'paginate'))->render();
    //         return response()->json(['html' => $html]);
    //     }

    //     return view('admin.astrologer.astrologerTotalTime', compact('astrologers', 'paginate'));
    // }


    public function AstrolgoerPriceOfferList(Request $request)
    {
        ini_set('memory_limit', '-1');
        $query = DB::table('astrologers')
            ->join('users', 'astrologers.user_id', '=', 'users.id')
            ->leftJoin('astrologer_offer_prices', 'astrologers.user_id', '=', 'astrologer_offer_prices.astrologer_id') // Use correct column
            ->select(
                'astrologers.*',
                'astrologer_offer_prices.*',
                'astrologer_offer_prices.status as status_offer',
                'users.id as u_id',
                'users.avatar',
                'users.token_number',
                'users.name',
                'users.display_name',
                'users.suggested_type',
                'users.status as as_status'
            )
            ->where('users.status', 1)
            ->orderBy('astrologers.id', 'DESC');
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
                        })->where('users.name', 'like', "{$search}%");
                    })
                    ->orWhere('users.mobile', 'like', "{$search}%")
                    ->orWhere('users.token_number', 'like', "{$search}%")
                    ->orWhere('users.id', 'like', "{$search}%");
            });
        }



        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $astrologers = $query->get();
            $paginate = false;
        } else {
            $astrologers = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.astrologer.price-change-list', compact('astrologers', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.astrologer.astrologerPriceChangeList', compact('astrologers', 'paginate'));
    }
    public function updateCommission(Request $request)
    {
        $validated = $request->validate([
            'commision_percentage' => 'required|numeric|min:1|max:100',
        ]);
        // dd($request->all());
        $astrologer = Astrologer::where('user_id', $request->astrologer_id)->first();
        if (!$astrologer) {
            return response()->json(
                [
                    'status' => false,
                    'message' => 'Astrologer not found',
                ],
                404
            );
        }

        // Update the commission percentage
        $astrologer->commision_percentage = $request->commision_percentage;
        $astrologer->save();

        return response()->json(['status' => true]);
    }



    // public function updateAllAstrologerPrice(Request $request)
    // {
    //     // Validate the request
    //     // dd($request->all());
    //     if($request->status == 0){
    //         $request->validate([
    //             'offer_chat_price' => 'required|numeric|min:0',
    //             'offer_call_price' => 'required|numeric|min:0',
    //             'offer_video_price' => 'required|numeric|min:0',
    //             'status_offer_price' => 'required|in:0,1'
    //         ]);
    //     }

    //     DB::beginTransaction();
    //     try {
    //         $astrologers = Astrologer::all();

    //         // Store current discount prices in the `AstrologerOfferPrice` table
    //         foreach ($astrologers as $astrologer) {
    //             AstrologerOfferPrice::create([
    //                 'astrologer_id' => $astrologer->user_id,  // Fix variable name
    //                 'chat_price' => $astrologer->chat_price,
    //                 'call_price' => $astrologer->call_price,
    //                 'video_price' => $astrologer->video_price,
    //                 'chat_discount_price' => $astrologer->chat_discount_price,
    //                 'call_discount_price' => $astrologer->call_discount_price,
    //                 'video_discount_price' => $astrologer->video_discount_price,
    //                 'chat_offer_price' => $request->offer_chat_price,
    //                 'call_offer_price' => $request->offer_call_price,
    //                 'video_offer_price' =>$request->offer_video_price,
    //                 'status' => 1
    //             ]);
    //         }

    //         // Update astrologers' discount prices
    //         // Astrologer::query()->update([
    //         //     'chat_discount_price' => $request->offer_chat_price,
    //         //     'call_discount_price' => $request->offer_call_price,
    //         //     'video_discount_price' => $request->offer_video_price,
    //         //     'status_offer_price' => 1
    //         // ]);

    //         DB::commit();
    //         return response()->json(['status' => true, 'message' => 'Prices updated successfully!']);
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response()->json(['status' => false, 'message' => 'Failed to update prices.', 'error' => $e->getMessage()]);
    //     }
    // }
    // public function updateAllAstrologerPrice(Request $request)
    // {
    //     // dd($request->all());
    //     // Validate the request
    //     if ($request->status_offer_price == 1) { // Offer activate hone par price required
    //         $request->validate([
    //             'offer_chat_price' => 'required|numeric|min:0',
    //             'offer_call_price' => 'required|numeric|min:0',
    //             'offer_video_price' => 'required|numeric|min:0',
    //         ]);
    //     }

    //     DB::beginTransaction();
    //     try {
    //         $astrologers = Astrologer::all();

    //         if ($request->status_offer_price == 1) {
    //             foreach ($astrologers as $astrologer) {
    //                 AstrologerOfferPrice::create([
    //                     'astrologer_id' => $astrologer->user_id,
    //                     'chat_price' => $astrologer->chat_price,
    //                     'call_price' => $astrologer->call_price,
    //                     'video_price' => $astrologer->video_price,
    //                     'chat_discount_price' => $astrologer->chat_discount_price,
    //                     'call_discount_price' => $astrologer->call_discount_price,
    //                     'video_discount_price' => $astrologer->video_discount_price,
    //                     'chat_offer_price' => $request->offer_chat_price,
    //                     'call_offer_price' => $request->offer_call_price,
    //                     'video_offer_price' => $request->offer_video_price,
    //                     'status' => 1
    //                 ]);
    //             }

    //             Astrologer::query()->update([
    //                 'chat_discount_price' => $request->offer_chat_price,
    //                 'call_discount_price' => $request->offer_call_price,
    //                 'video_discount_price' => $request->offer_video_price,
    //             ]);
    //         } else {
    //             $previousPrices = AstrologerOfferPrice::all();

    //             foreach ($previousPrices as $price) {
    //                 Astrologer::where('user_id', $price->astrologer_id)->update([
    //                     'chat_price' => $price->chat_price,
    //                     'call_price' => $price->call_price,
    //                     'video_price' => $price->video_price,
    //                     'chat_discount_price' => $price->chat_discount_price,
    //                     'call_discount_price' => $price->call_discount_price,
    //                     'video_discount_price' => $price->video_discount_price,
    //                 ]);
    //             }

    //             AstrologerOfferPrice::truncate();
    //         }

    //         DB::commit();
    //         return response()->json(['status' => true, 'message' => 'Prices updated successfully!']);
    //         return response()->json(['status' => false, 'message' => 'Prices Deactive successfully!']);
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response()->json(['status' => false, 'message' => 'Failed to update prices.', 'error' => $e->getLine()]);
    //     }
    // }

    // public function updateAllAstrologerPrice(Request $request)
    // {
    //     // Validate the request if activating the offer
    //     if ($request->status_offer_price == 1) {
    //         $request->validate([
    //             'offer_chat_price' => 'required|numeric|min:0',
    //             'offer_call_price' => 'required|numeric|min:0',
    //             'offer_video_price' => 'required|numeric|min:0',
    //         ]);
    //     }

    //     DB::beginTransaction();
    //     try {
    //         $astrologers = Astrologer::all();

    //         if ($request->status_offer_price == 1) { // Activate offer
    //             foreach ($astrologers as $astrologer) {
    //                 AstrologerOfferPrice::create([
    //                     'astrologer_id' => $astrologer->user_id,
    //                     'chat_price' => $astrologer->chat_price,
    //                     'call_price' => $astrologer->call_price,
    //                     'video_price' => $astrologer->video_price,
    //                     'chat_discount_price' => $astrologer->chat_discount_price,
    //                     'call_discount_price' => $astrologer->call_discount_price,
    //                     'video_discount_price' => $astrologer->video_discount_price,
    //                     'chat_offer_price' => $request->offer_chat_price,
    //                     'call_offer_price' => $request->offer_call_price,
    //                     'video_offer_price' => $request->offer_video_price,
    //                     'status' => 1
    //                 ]);
    //             }

    //             // Update all astrologers' discount prices
    //             Astrologer::query()->update([
    //                 'chat_discount_price' => $request->offer_chat_price,
    //                 'call_discount_price' => $request->offer_call_price,
    //                 'video_discount_price' => $request->offer_video_price,
    //             ]);

    //             $message = 'Offer activated successfully!';
    //         } else { // Deactivate offer
    //             $previousPrices = AstrologerOfferPrice::all();

    //             foreach ($previousPrices as $price) {
    //                 Astrologer::where('user_id', $price->astrologer_id)->update([
    //                     'chat_price' => $price->chat_price,
    //                     'call_price' => $price->call_price,
    //                     'video_price' => $price->video_price,
    //                     'chat_discount_price' => $price->chat_discount_price,
    //                     'call_discount_price' => $price->call_discount_price,
    //                     'video_discount_price' => $price->video_discount_price,
    //                 ]);
    //             }

    //             AstrologerOfferPrice::truncate();

    //             $message = 'Offer deactivated successfully!';
    //         }

    //         DB::commit();
    //         return response()->json(['status' => true, 'message' => $message]);

    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response()->json(['status' => false, 'message' => 'Failed to update prices.', 'error' => $e->getMessage()]);
    //     }
    // }

    public function updateAllAstrologerPrice(Request $request)
    {
        // dd($request->all());
        // Validate the request if activating the offer
        if ($request->status_offer_price == 1) {
            $request->validate([
                'offer_chat_price' => 'required|numeric|min:0',
                'offer_call_price' => 'required|numeric|min:0',
                'offer_video_price' => 'required|numeric|min:0',
            ]);

            // $rules = [
            //     'offerCallPrice' => 'required|numeric|min:0',
            //     'offerChatPrice' => 'required|numeric|min:0',
            //     'offerVideoPrice' => 'required|numeric|min:0',
            // ];

            // // Validate the request inputs
            // $validation = Validator::make($request->all(), $rules);

            // if ($validation->fails()) {
            //     return response()->json([
            //         'success' => false,
            //         'errors' => $validation->errors(),
            //     ]);
            // }
        }


        DB::beginTransaction();
        try {
            $astrologers = Astrologer::all();

            if ($request->status_offer_price == 1) {
                // Activate offer
                foreach ($astrologers as $astrologer) {
                    AstrologerOfferPrice::create([
                        'astrologer_id' => $astrologer->user_id,
                        'chat_price' => $astrologer->chat_price,
                        'call_price' => $astrologer->call_price,
                        'video_price' => $astrologer->video_price,
                        'chat_discount_price' => $astrologer->chat_discount_price,
                        'call_discount_price' => $astrologer->call_discount_price,
                        'video_discount_price' => $astrologer->video_discount_price,
                        'chat_offer_price' => $request->offer_chat_price,
                        'call_offer_price' => $request->offer_call_price,
                        'video_offer_price' => $request->offer_video_price,
                        'status' => 1,
                    ]);
                }

                // Update all astrologers' discount prices
                Astrologer::query()->update([
                    'chat_discount_price' => $request->offer_chat_price,
                    'call_discount_price' => $request->offer_call_price,
                    'video_discount_price' => $request->offer_video_price,
                    // 'status_offer_price' => 1 // Ensure status is updated
                ]);

                $message = 'Offer activated successfully!';
            } else {
                // Deactivate offer
                $previousPrices = AstrologerOfferPrice::all();

                foreach ($previousPrices as $price) {
                    Astrologer::where('user_id', $price->astrologer_id)->update([
                        'chat_price' => $price->chat_price,
                        'call_price' => $price->call_price,
                        'video_price' => $price->video_price,
                        'chat_discount_price' => $price->chat_discount_price,
                        'call_discount_price' => $price->call_discount_price,
                        'video_discount_price' => $price->video_discount_price,
                        // 'status_offer_price' => 0 // Ensure status is reset
                    ]);
                }

                // Delete offer prices where status is active
                AstrologerOfferPrice::truncate();

                $message = 'Offer deactivated successfully!'; // ✅ FIXED MESSAGE
                return response()->json(['status' => false, 'message' => $message]);
            }

            DB::commit();
            return response()->json(['status' => true, 'message' => $message]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['status' => false, 'message' => 'Failed to update prices.', 'error' => $e->getLine()]);
        }
    }

    public function updatePrice(Request $request)
    {
        // Validate the request
        $validated = $request->validate([
            'astrologer_id' => 'required|exists:astrologers,user_id',
            'call_discount_price' => 'required|numeric|min:0',
            'chat_discount_price' => 'required|numeric|min:0',
            'video_discount_price' => 'required|numeric|min:0',
        ]);

        // Find the astrologer
        $astrologer = Astrologer::where('user_id', $request->astrologer_id)->firstOrFail();

        // Update prices
        $astrologer->update([
            'call_discount_price' => $request->call_discount_price,
            'chat_discount_price' => $request->chat_discount_price,
            'video_discount_price' => $request->video_discount_price,
        ]);

        // Return response
        return response()->json([
            'status' => true,
            'message' => 'Prices updated successfully!',
        ]);
    }

    // public function updatePrice(Request $request)
    // {
    //     $validated = $request->validate([
    //         'call_discount_price' => 'required|numeric|min:0',
    //         'chat_discount_price' => 'required|numeric|min:0',
    //         'video_discount_price' => 'required|numeric|min:0',
    //     ]);

    //     $astrologer = Astrologer::where('user_id', $request->astrologer_id)->first();

    //     if (!$astrologer) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Astrologer not found',
    //         ]);
    //     }

    //     $astrologer->call_discount_price = $request->call_discount_price;
    //     $astrologer->chat_discount_price = $request->chat_discount_price;
    //     $astrologer->video_discount_price = $request->video_discount_price;
    //     $astrologer->save();

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Prices updated successfully!',
    //     ]);
    // }

    public function updateSuggestedType(Request $request)
    {
        // Validate the request
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'suggested_type' => 'nullable|array', // Ensure it's an array (or null if not selected)
        ]);

        $userId = $request->input('user_id');
        $selectedTypes = $request->input('suggested_type', []); // Get suggested types or empty array

        if (!is_array($selectedTypes)) {
            $selectedTypes = [];
        }

        $data = [
            'suggested_type' => implode(',', $selectedTypes), // Convert array to comma-separated string
        ];
        // dd($data);
        $updated = User::where('id', $userId)->update($data);

        if ($updated) {
            return response()->json(['status' => true, 'message' => 'Suggested type updated successfully']);
        }

        return response()->json(['status' => false, 'message' => 'Failed to update suggested type']);
    }
}
