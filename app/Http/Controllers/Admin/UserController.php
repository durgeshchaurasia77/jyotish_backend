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
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class UserController extends Controller
{
    public function __construct()
    {
        // $this->middleware('permission:view user', ['only' => ['index']]);
        $this->middleware('permission:create user', ['only' => ['create']]);
        $this->middleware('permission:edit user', ['only' => ['edit']]);
        // $this->middleware('permission:delete user');
        $this->middleware('permission:view user', ['only' => ['index']]);
    }


    public function index(Request $request)
    {
        ini_set('memory_limit', '-1'); // Increase memory limit for large data sets

//         $query = User::where('user_type', 3)
//                     ->orwhere('user_type', 0)
//                     ->where('status', '<>', 2)
//                     ->select('users.*')
//                     ->orderBy('id', 'DESC');


// if ($request->filled('search')) {
//     $search = $request->search;
//     $query->where(function ($q) use ($search) {
//         $q->where('users.display_name', 'like', "{$search}%")
//           ->orWhere('users.email', 'like', "{$search}%");
//     });
// }


$query = User::where(function ($query) {
                $query->where('user_type', 3)
                      ->orWhere('user_type', 0);
            })
            ->where('status', '<>', 2)
            ->select('users.*')
            ->orderBy('id', 'DESC');

if ($request->filled('search')) {
    $search = $request->search;
    $query->where(function ($q) use ($search) {
        $q->where('users.display_name', 'like', "{$search}%")
          ->orWhere('users.email', 'like', "{$search}%");
    });
}
        // Pagination
        $perPage = $request->get('per_page', 15);
        $paginate = true;

        if ($perPage === 'all') {
            $user = $query->get();
            $paginate = false;
        } else {
            $user = $query->paginate((int) $perPage);
        }

        // If AJAX request, return partial view
        if ($request->ajax()) {
            $html = view('admin.role-permission.user.user-list', compact('user', 'paginate'))->render();
            return response()->json(['html' => $html]);
        }

        // For full page view
        return view('admin.role-permission.user.index', compact('user', 'paginate'));
    }
    // public function index(Request $request)
    // {
    //     if ($request->ajax()) {
    //         $user = User::where('user_type', 3)
    //             ->orwhere('user_type', 0)
    //             ->where('status', '<>', 2)
    //             ->orderBy('id', 'DESC')
    //             ->get();
    //         $datatables = Datatables::of($user)
    //             ->editColumn('check', function ($row) {
    //                 return '<span class="form-check mb-0">
    //                             <input type="checkbox" class="form-check-input check-select" data-id="' .
    //                     $row->id .
    //                     '">
    //                         </span>';
    //             })

    //             ->editColumn('role', function ($user) {
    //                 if (!empty($user->getRoleNames())) {
    //                     $badges = '';
    //                     foreach ($user->getRoleNames() as $rolename) {
    //                         $badges .= '<label class="badge bg-primary mx-1">' . e($rolename) . '</label>';
    //                     }
    //                     return $badges;
    //                 }
    //                 return '';
    //             })
    //             ->editColumn('display_name', function ($row) {
    //                 return $row->display_name ?? $row->email;
    //             })

    //             ->editColumn('created_at', function ($row) {
    //                 return date('d M, Y', strtotime($row->created_at));
    //             })
    //             ->addColumn('action', function ($row) {
    //                 $action_1 = '';
    //                 $action_2 = '';
    //                 $action_3 = '';
    //                 $action_4 = '';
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

    //                 if (Auth::user()->can('edit user')) {
    //                     $edit_url = url('/admin/user/edit', ['id' => base64_encode($row->id)]);

    //                     $action_2 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Edit" href="' .
    //                         $edit_url .
    //                         '">
    //                                     <span class="icon">
    //                                         <span class="feather-icon">
    //                                             <i class="fas fa-edit text-info"></i>
    //                                         </span>
    //                                     </span>
    //                                 </a>';
    //                 }

    //                 if (Auth::user()->can('delete user')) {
    //                     $action_3 =
    //                         '<a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover deleteBtn"
    //                                     data-bs-toggle="tooltip" data-placement="top" title=""
    //                                     data-bs-original-title="Delete" href="javascript:void(0)" data-id="' .
    //                         base64_encode($row->id) .
    //                         '">
    //                                     <span class="icon">
    //                                         <span class="feather-icon">
    //                                             <i class="fas fa-trash text-danger"></i>
    //                                         </span>
    //                                     </span>
    //                                 </a>';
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

    //         $datatables = $datatables->rawColumns(['check', 'action', 'role','display_name'])->make(true);

    //         return $datatables;
    //     }

    //     return view('admin.role-permission.user.index');
    // }

    public function create(Request $request)
    {
        if ($request->isMethod('get')) {
            $roles = Role::where('status', '<>', 2)->pluck('name', 'name')->all();
            return view('admin.role-permission.user.create', ['roles' => $roles]);
        }

        $rules = [
            'user_name' => 'required|string|max:255|unique:users,display_name',
            'password' => 'required|string|min:8|max:20',
            'roles' => 'required',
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
            $user = User::create([
                'display_name' => $request->user_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'status' => 1,
                'user_type' => 3,
            ]);

            $user->syncRoles($request->roles);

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
            $user = User::where('id', $user_id)->first();
            $roles = Role::where('status', '<>', 2)->pluck('name', 'name')->all();
            $userRoles = $user->roles->pluck('name', 'name')->all();
            return view('admin.role-permission.user.edit', [
                'user' => $user,
                'roles' => $roles,
                'userRoles' => $userRoles,
            ]);
        }

        $rules = [
            'user_name' => 'required|string|max:255',
            'roles' => 'required',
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
            $user = User::where('id', $user_id)->first();
            $data = [
                'display_name' => $request->input('user_name'),
            ];

            $user->update($data);
            $user->syncRoles($request->roles);

            // User::where('id',$user_id)->update($data);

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

