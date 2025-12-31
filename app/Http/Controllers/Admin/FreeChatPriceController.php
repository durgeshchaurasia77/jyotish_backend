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
use App\Models\FreeChatPrice;
use App\Models\Communication;


class FreeChatPriceController extends Controller
{

public function freeChatPrice(Request $request)
{
    if ($request->isMethod('get')) {
        $free = FreeChatPrice::first();
        return view('admin.free-chat.create', compact('free'));
    }

    $rules = [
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
        $data = [
            'price' => $request->input('price'),
        ];

        // If record exists, update it; otherwise insert new
        $freeChat = FreeChatPrice::first();

        if ($freeChat) {
            $freeChat->update($data);
        } else {
            $data['created_at'] = now();
            FreeChatPrice::create($data);
        }

        DB::commit();
        return response()->json([
            'success' => true,
        ]);
    } catch (\Exception $e) {
        DB::rollback();
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ]);
    }
}


public function waitListDelete(Request $request)
{
    $query = Communication::join('users', 'communications.user_id', '=', 'users.id')
        ->join('users as astrologer', 'communications.astrologer_id', '=', 'astrologer.id')
        ->where('communications.order_count',0)
        ->select(
            'communications.*',
            'users.id as u_id',
            'users.avatar',
            'users.name as customer_name',
            'users.email',
            'users.mobile',
            'users.status as u_status',
            'astrologer.name as astrologer_name',
            'astrologer.display_name as astrologer_display_name'
        );
  if ($request->filled('search')) {
    $search = $request->search;

    $query->where(function ($q) use ($search) {
        $q->where(function ($subQuery) use ($search) {
            $subQuery->whereNotNull('astrologer.display_name')
                     ->where('astrologer.display_name', '!=', '')
                     ->where('astrologer.display_name', 'like', "{$search}%");
        })
        ->orWhere(function ($subQuery) use ($search) {
            $subQuery->where(function ($innerQuery) use ($search) {
                $innerQuery->whereNull('astrologer.display_name')
                           ->orWhere('astrologer.display_name', '=', '');
            })->where('astrologer.name', 'like', "{$search}%");
        })
        ->orWhere('users.name', 'like', "{$search}%")
        ->orWhere('users.id', 'like', "{$search}%");
    });
}


    $perPage = $request->get('per_page', 50);
    $paginate = true;

    if ($perPage === 'all') {
        $waitList = $query->get();
        $paginate = false;
    } else {
        $waitList = $query->paginate((int) $perPage);
    }


      if ($request->ajax()) {
        $html = view('admin.free-chat.wait-list', compact('waitList', 'paginate'))->render();
        return response()->json(['html' => $html]);
    }

    return view('admin.free-chat.wait-list-delete', compact('waitList', 'paginate'));
}



     public function WaitDelete(Request $request)
    {
        $table_name = $request->table_name;

        $id = base64_decode($request->id);
        if ($request->ajax() && !empty($table_name) && !empty($id)) {
            DB::beginTransaction();
                $query = DB::table($table_name)->where('id', $id)->delete();
            DB::commit();
            $data['code'] = 200;
            $data['result'] = 'success';
            $data['message'] = 'Data has been deleted';
        } else {
            $data['code'] = 401;
            $data['result'] = 'failure';
            $data['message'] = 'Unauthorized request';
        }

        return json_encode($data);
    }


    public function WaitSelectedDeleteAction(Request $request)
    {
        $table_name = $request->table_name;
        $ids = $request->ids;
        if (!is_array($ids)) {
            return response()->json(['message' => 'Invalid data format'], 400);
        }

        if ($request->ajax() && !empty($table_name) && !empty($ids)) {
            DB::beginTransaction();
            try {
                DB::table($table_name)
                    ->whereIn('id', $ids)
                   ->delete();
                DB::commit();

                return response()->json([
                    'code' => 200,
                    'result' => 'success',
                    'message' => 'Data has been deleted',
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'code' => 500,
                    'result' => 'failure',
                    'message' => 'Something went wrong',
                ]);
            }
        }

        return response()->json([
            'code' => 401,
            'result' => 'failure',
            'message' => 'Unauthorized request',
        ]);
    }
}
