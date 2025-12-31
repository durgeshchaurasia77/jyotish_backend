<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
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
use App\Models\Astrologer;
use Illuminate\Support\Carbon;
use App\Models\InterviewerAssign;

class InterviewerAssignController extends Controller
{
    // public function assign(Request $request)
    // {
    //     $rules = [
    //         'interview_name' => 'required',
    //         'interview_date' => 'required',
    //     ];

    //     $validation = Validator::make($request->all(), $rules);

    //     if ($validation->fails()) {
    //         return response()->json([
    //             'success' => false,
    //             'errors' => $validation->errors()
    //         ]);
    //     }

    //     DB::beginTransaction();
    //     try {
    //         $interviewer_id =$request->input('user_id');
    //         $existingInterviewer = DB::table('interviewer_assigns')->where('user_id',$interviewer_id)->first();
    //         if ($existingInterviewer) {
    //             $data = [
    //                 'user_id' => $interviewer_id,
    //                 'interview_name' => $request->input('interview_name'),
    //                 'interview_date_time' => $request->input('interview_date'),
    //                 'updated_at' => date('Y-m-d H:i:s')
    //             ];
    //             DB::table('interviewer_assigns')->where('user_id', $interviewer_id)->update($data);
    //         } else {
    //             $user_id = $request->input('user_id');
    //             $data = [
    //                 'user_id' => $interviewer_id,
    //                 'interview_name' => $request->input('interview_name'),
    //                 'interview_date_time' => $request->input('interview_date'),
    //                 'created_at' => date('Y-m-d H:i:s'),
    //             ];
    //             DB::table('interviewer_assigns')->insert($data);
    //         }

    //         // Fetch the latest interview assignment
    //         $interviewAssign = DB::table('interviewer_assigns')->orderBy('id', 'desc')->first();

    //         if ($interviewAssign && isset($interviewer_id)) { // Ensure $user_id is set
    //             $data1 = [
    //                 'interview_time' => $interviewAssign->interview_date_time,
    //                 'assign_to' => $interviewAssign->id
    //             ];
    //             DB::table('users')->where('id', $interviewer_id)->update($data1);
    //         }

    //         DB::commit();
    //         return response()->json([
    //             'success' => true
    //         ]);
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response()->json([
    //             'success' => false,
    //             'error' => $e->getMessage()
    //         ]);
    //     }
    // }

    public function assign(Request $request)
    {
        $rules = [
            'interview_name' => 'required',
            'interview_date' => 'required',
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
            $token = [];
            $user_id = $request->input('user_id');
            if ($user_id) {
                $user = User::where('id', $user_id)
                    ->with('astrologer')
                    ->first();
                $token[] = $user->device_token;
            }
            // Prepare the payload for the push notification
            $payload = [
                'registration_ids' => $token,
                'mutable_content' => true,
                'notification' => [
                    'title' => "Jyotish Rahsaya",
                    'body' => "Assign the interviewer",
                ],
                'body' => [
                    'title' => "Jyotish Rahsaya",
                    'body' => "Assign the interviewer",
                ],
            ];

            $url = 'https://fcm.googleapis.com/fcm/send';
            $encodedData = json_encode($payload);

            $headers = ['Authorization:key=' . env('API_SERVER_KEY'), 'Content-Type: application/json'];
            // dd($headers);
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
            // Disabling SSL Certificate support temporarly
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedData);
            // Execute post
            $result = curl_exec($ch);
            if ($result === false) {
                die('Curl failed: ' . curl_error($ch));
            }
            // Close connection
            curl_close($ch);
            // dd($payload,$result);
            // $interviewer_id =$request->input('user_id');

            $data = [
                'assign_to' => $request->input('interview_name'),
                'interview_time' => $request->input('interview_date'),
            ];
            DB::table('users')
                ->where('id', $user_id)
                ->update($data);

            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function assignEdit(Request $request)
    {
        $a_id = base64_decode($request->t_id);
        $interviewer5 = DB::table('interviewers')
            ->join('users', 'interviewers.id', '=', 'users.assign_to')
            ->select('users.*', 'interviewers.interview_name', 'interviewers.interview_email', 'interviewers.interview_mobile')
            ->where('users.id', $a_id)
            ->first();
        // dd($a_id);
        return view('admin.astrologer.assignedit', compact('interviewer5', 'a_id'));
    }

    public function bankDetail(Request $request)
    {
        $a_id = base64_decode($request->t_id);
        // $interviewer5 = DB::table('interviewers')
        // ->join('users', 'interviewers.id', '=', 'users.assign_to')
        // ->select('users.*','interviewers.interview_name','interviewers.interview_email' ,'interviewers.interview_mobile')
        // ->where('users.id',$a_id)
        // ->first();
        // dd($a_id);
        return view('admin.astrologer.bank-detail', compact('a_id'));
    }
}
