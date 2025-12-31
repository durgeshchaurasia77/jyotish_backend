<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\Skill;
use App\Models\State;
use App\Models\City;
use App\Models\Degree;
use App\Models\FreeChatPrice;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Income;
use App\Models\Customer;
use App\Jobs\SendMessage;
use App\Models\Communication;
use App\Models\LiveCommunication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use App\Models\UserInfo;
use Illuminate\Support\Facades\Response;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use Chatify\Facades\ChatifyMessenger as Chatify;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
use App\Events\MessageSent2;
use Storage;
// use App\Models\ChatMessage;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Request as FacadesRequest;
class UserController extends Controller
{
    // login and registration in customer
    public function sendOTPToNumber($mobileNumber, $otpValue)
    {
        $curl = curl_init();
        $data = [
            "template_id" => env('TEMPLATE_ID'),
            "recipients" => [
                [
                    "mobiles" => $mobileNumber,
                    "var1" => $otpValue,
                ],
            ],
        ];

        $json_data = json_encode($data);

        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://control.msg91.com/api/v5/flow/',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $json_data,
            CURLOPT_HTTPHEADER => ['authkey: ' . env('SEND_OTP_AUTH'), 'Content-Type: application/json'],
        ]);

        $response = curl_exec($curl);
        $response_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        // dd($response );

        return $response;
    }

    public function generateCustomerOTP(Request $request)
    {
        $newUser2 = User::where('mobile', $request->mobile)
            ->where('user_type', 2)
            ->first();

        if ($newUser2 == null) {
            $rules = [
                'mobile' => 'required',
                'device_token' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }
            $otpValue = mt_rand(1000, 9999);
            $mobileNumber = '+91' . $request->mobile;
             $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);
            $query = User::where('mobile', $request->mobile)
                ->where('user_type', 2)
                ->first();
            if ($query === null) {
                $user = [
                    'mobile' => $request->mobile,
                    'device_token' => $request->device_token,
                    // 'device_id' => $request->device_id,
                    'user_type' => 2,
                    'is_complete' => '1',
                    'status' => 1,
                    'otp' => $otpValue,
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ];

                $user_id = DB::table('users')->insertGetId($user);
                $customer = User::where('mobile', $request->mobile)
                    ->where('id', $user_id)
                    ->first();
                $cust = [
                    'id' => '',
                    'user_id' => '',
                    'image' => '',
                    'gender' => '',
                    'dob' => '',
                    'dob_place' => '',
                    'current_address' => '',
                    'dob_time' => '',
                    'address' => '',
                    'pincode' => '',
                ];
                $user3 = [
                    'id' => $customer->id,
                    'name' => $customer->name ?? "",
                    'image' => $customer->avatar,
                    'mobile' => $customer->mobile,
                    'user_type' => $customer->user_type,
                    'status' => $customer->status,
                    'is_complete' => $customer->is_complete,
                    'device_token' => $customer->device_token,
                    'customer' => $cust,
                ];
                return response()->json([
                    'status' => true,
                    'data' => $user3,
                    'message' => 'Send OTP successfully!',
                ]);
            } else {
                if ($query->is_complete === '1') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Mobile Number is Already Customer Registered and Complete!',
                    ]);
                } else {
                    $cust3 = [
                        'id' => '',
                        'user_id' => '',
                        'image' => '',
                        'gender' => '',
                        'dob' => '',
                        'dob_place' => '',
                        'current_address' => '',
                        'dob_time' => '',
                        'address' => '',
                        'pincode' => '',
                    ];
                    $user2 = [
                        'id' => $query->id,
                        'name' => $query->name ?? "",
                        'image' => $query->avatar,
                        'mobile' => $query->mobile,
                        'user_type' => $query->user_type,
                        'status' => $query->status,
                        'is_complete' => $query->is_complete,
                        'device_token' => $query->device_token,
                        'customer' => $cust3,
                    ];

                    //    $customerRegistrationNotification =[
                    //     'customer_id' => $user->id,
                    //     'url' => url('admin/customer'),
                    //     'message' => "New Registration  successfully",
                    // ];
                    // Notification::create($customerRegistrationNotification);
                    return response()->json([
                        'status' => true,
                        'data' => $user2,
                        'message' => ' Customer Register successfully!',
                    ]);
                }
            }
        } else {
            $user = User::where('mobile', $request->mobile)
                ->where('user_type', 2)
                ->where('is_complete', 1)
                ->where('status', 1)
                ->first();
            if ($request->mobile == '9540449634') {
                $otpValue = '1111';
            } else {
                $otpValue = mt_rand(1000, 9999);
            }

            if ($user != null) {
                $mobileNumber = '+91' . $request->mobile;
                $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);
                $update_id = DB::table('users')
                    ->where('mobile', $request->mobile)
                    ->where('user_type', 2)
                    ->update([
                        'device_token' => $request->device_token,
                        'otp' => $otpValue,
                    ]);
            } else {
                $mobileNumber = '+91' . $request->mobile;
                $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);
                $update_id = DB::table('users')
                    ->where('mobile', $request->mobile)
                    ->where('user_type', 2)
                    ->update([
                        'device_token' => $request->device_token,
                        'otp' => $otpValue,
                    ]);
            }
            $loggedInUser = User::Where('mobile', $request->mobile)
                ->Where('user_type', 2)
                ->where('status', 1)
                ->with('customer')
                ->first();

            if ($loggedInUser) {
                // if ($loggedInUser->is_complete === '1') {

                $cust4 = [
                    'id' => '',
                    'user_id' => '',
                    'image' => '',
                    'gender' => '',
                    'dob' => '',
                    'dob_place' => '',
                    'current_address' => '',
                    'dob_time' => '',
                    'address' => '',
                    'pincode' => '',
                ];
                $customer = $loggedInUser->customer == null ? (object)$cust4 : $loggedInUser->customer;
                $customer->address = "$customer->address";
                $customer->pincode = $customer->pincode ?? "";
                $customer->rashi = $customer->rashi ?? "";
                $customer->current_address = $customer->current_address ?? "";
                $user = [
                    'id' => $loggedInUser->id,
                    'name' => $loggedInUser->name ?? "",
                    'image' => $loggedInUser->avatar,
                    'mobile' => $loggedInUser->mobile,
                    'user_type' => $loggedInUser->user_type,
                    'status' => $loggedInUser->status,
                    'is_complete' => $loggedInUser->is_complete,
                    'device_token' => $loggedInUser->device_token,
                    'customer' => $customer,
                ];

                if ($loggedInUser) {
                    return response()->json([
                        'status' => true,
                        'data' => $user,
                    ]);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Your Account is Blocked Please Contact Support',
                    ]);
                }
            }
        }

        return response()->json([
            'status' => false,
            'message' => 'Not Registered or Incomplete Registration!',
        ]);
        // }
    }

    //    public function detailCustomer(Request $request)
    //    {
    //          $loggedInUser = User::Where('id', $request->user_id)->Where('user_type', 2)->with('customer')->first();

    //                 if ($loggedInUser) {
    //                    $cust4 =[
    //                        'id'=> '',
    //                        'user_id' =>'',
    //                        'image' =>'',
    //                        'gender' => '',
    //                        'dob' => '',
    //                        'dob_place' => '',
    //                        'current_address' => '',
    //                        'dob_time' => '',
    //                        'address' => '',
    //                        'pincode' => '',
    //                        'lat' => '',
    //                        'lon' =>'',

    //                    ];
    //                    $user=[
    //                        'id'=> $loggedInUser->id,
    //                        'name' => $loggedInUser->name ?? "",
    //                        'image' => $loggedInUser->avatar ??"",
    //                        'mobile' => $loggedInUser->mobile,
    //                        'user_type' => $loggedInUser->user_type,
    //                        'status' => $loggedInUser->status,
    //                        'is_complete' => $loggedInUser->is_complete,
    //                        'device_token' => $loggedInUser->device_token,
    //                        'customer' => ($loggedInUser->customer == null)?$cust4:$loggedInUser->customer,
    //                    ];
    //                        return response()->json([
    //                        'status' => true,
    //                        'data' => $user,
    //                    ]);
    //                }

    //   }

    public function detailCustomer(Request $request)
    {
        $loggedInUser = User::where('id', $request->user_id)
            ->where('user_type', 2)
            ->with('customer')
            ->first();

        if ($loggedInUser) {
            $cust4 = [
                'id' => '',
                'user_id' => '',
                'image' => '',
                'gender' => '',
                'dob' => '',
                'dob_place' => '',
                'current_address' => '',
                'dob_time' => '',
                'address' => '',
                'pincode' => '',
                'lat' => '',
                'lon' => '',
            ];

            $customer = $loggedInUser->customer ? $loggedInUser->customer->toArray() : $cust4;

            // ✅ Convert null values to empty string
            foreach ($customer as $key => $value) {
                $customer[$key] = $value ?? "";
            }

            $user = [
                'id' => $loggedInUser->id,
                'name' => $loggedInUser->name ?? "",
                'image' => $loggedInUser->avatar ?? "",
                'mobile' => $loggedInUser->mobile,
                'user_type' => $loggedInUser->user_type,
                'status' => $loggedInUser->status,
                'is_complete' => $loggedInUser->is_complete,
                'device_token' => $loggedInUser->device_token,
                'customer' => $customer,
            ];

            return response()->json([
                'status' => true,
                'data' => $user,
            ]);
        }

        return response()->json(['status' => false, 'message' => 'User not found']);
    }

    public function registrationCustomer(Request $request)
    {
        $rules = [
            'name' => 'required',
            'gender' => 'required',
            'dob' => 'required',
            'dob_time' => 'required',
            'dob_place' => 'required',
            'address' => 'required',
            'current_address' => 'required',
            'pincode' => 'required',
            // 'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        try {
            $Customer3 = User::where('id', $request->user_id)->first();
            // dd($Customer);
            if ($request->file('image')) {
                $image = $request->file('image');
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

                $destination_path = public_path('/uploads/customer/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }
                $image->move($destination_path, $final_image_name);
            }
            // else{
            //     $final_image_name =$Customer3->avatar;
            // }
            // if ($existingCustomer != null) {
            //     return response()->json([
            //         'status' => false,
            //         'message' => 'User with this user_id already exists.'
            //     ]);
            // }
            $Customer = Customer::where('user_id', $request->user_id)->first();

            if ($Customer != null) {
                $customer = Customer::where('user_id', $request->user_id)->update([
                    'user_id' => $request->user_id,
                    'gender' => $request->gender,
                    'dob' => date('Y-m-d', strtotime($request->dob)),
                    'dob_time' => $request->dob_time,
                    'dob_place' => $request->dob_place,
                    'lat' => $request->lat,
                    'lon' => $request->lon,
                    'address' => $request->address,
                    'current_address' => $request->current_address,
                    'pincode' => $request->pincode,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $customer = Customer::create([
                    'user_id' => $request->user_id,
                    'gender' => $request->gender,
                    'dob' => date('Y-m-d', strtotime($request->dob)),
                    'dob_time' => $request->dob_time,
                    'dob_place' => $request->dob_place,
                    'lat' => $request->lat,
                    'lon' => $request->lon,
                    'address' => $request->address,
                    'current_address' => $request->current_address,
                    'pincode' => $request->pincode,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $user = User::where('id', $request->user_id)->update([
                'name' => $request->name,
                'is_complete' => '1',
                'avatar' => !empty($final_image_name) ? $final_image_name : 'avatar.png',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $loggedInUser1 = User::where('id', $request->user_id)
                ->where('user_type', 2)
                ->first();

            // if ($loggedInUser1 != null) {
            //     if ($loggedInUser1->avatar != null && file_exists(public_path() . '/uploads/customer/' . $loggedInUser1->avatar)) {
            //         $loggedInUser1->avatar = url('uploads/customer/' . $loggedInUser1->avatar);
            //     } else {
            //         $loggedInUser1->avatar = url('uploads/astrologer/avatar.png');
            //     }
            // }
            $Customer1 = Customer::where('user_id', $request->user_id)->first();
            $Customer1->name = $loggedInUser1->name;
            $Customer1->image = $loggedInUser1->avatar;
            return response()->json([
                'status' => true,
                'customer' => $Customer1,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Registration failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    // public function verifyOTP(Request $request)
    // {
    //     DB::beginTransaction();

    //     try {
    //         $rules = [
    //             'mobile' => 'required|numeric|digits:10',
    //             'otp' => 'required',
    //         ];

    //         $validation = Validator::make($request->all(), $rules);

    //         if ($validation->fails()) {
    //             return response()->json([
    //                 'success' => false,
    //                 'errors' => $validation->errors(),
    //             ]);
    //         }

    //         // Check if user with matching mobile and OTP exists
    //         $user = User::where(['mobile' => $request->mobile, 'otp' => $request->otp])->first();

    //         if (!$user) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Invalid OTP!',
    //             ]);
    //         }
    //         $freeChat = FreeChatPrice::first();
    //         // Check soft-deleted users for is_flag_free = 1
    //         $isFlagFree = User::withTrashed()
    //             ->where('mobile', $request->mobile)
    //             ->where('is_flag_free', 1)
    //             ->exists() ? 1 : 0;

    //         // Get astrologer display_name if exists
    //         $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //             ->where('users.id', $user->id)
    //             ->select('users.*', 'astrologers.display_name')
    //             ->first();

    //         // Clear OTP
    //         $user->otp = null;
    //         $user->save();

    //         // Login and issue token
    //         Auth::login($user);
    //         $user1 = Auth::user();
    //         $user1->tokens()->delete();
    //         $token = $user1->createToken('auth_token')->plainTextToken;

    //         DB::commit(); // ✅ All good!

    //         $userData = $user->toArray();
    //         $userData['name'] = $user2->display_name ?? $user->name ?? "";
    //         $userData['access_token'] = $token;
    //         $userData['token_type'] = 'Bearer';
    //         $userData['is_flag_free'] = $isFlagFree;
    //         $userData['free_chat_price'] = $freeChat->price ?? 0;

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'OTP verified successfully!',
    //             'data' => $userData,
    //         ]);
    //     } catch (\Exception $e) {
    //         DB::rollBack(); // ❌ Something went wrong
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Something went wrong. Please try again later.',
    //             'error' => $e->getMessage(),
    //         ]);
    //     }
    // }


    public function verifyOTP(Request $request)
{
    DB::beginTransaction();

    try {
        // \Log::info('OTP Verification Request', ['request' => $request->all()]);
        $rules = [
            'mobile' => 'required|numeric|digits:10',
            'otp' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        // Check if user with matching mobile and OTP exists
        $user = User::where(['mobile' => $request->mobile, 'otp' => $request->otp])->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP!',
            ]);
        }

        $data = null; // default value

        if ($user->user_type == 2) {
            $followers = DB::table('followers')
                ->where('customer_id', $user->id)
                ->where('status', 1) // Active followers
                ->orderBy('id', 'DESC')
                ->get();

            $followerIds = collect($followers)->pluck('astrologer_id')->unique()->toArray();
            $prefixedFollowerIds = array_map(function ($id) {
                return 'astrologer_' . $id;
            }, $followerIds);

            $data = [
                'followersIds' => $prefixedFollowerIds,
            ];
        }

        $freeChat = FreeChatPrice::first();

        // Check soft-deleted users for is_flag_free = 1
        $isFlagFree = User::withTrashed()
            ->where('mobile', $request->mobile)
            ->where('is_flag_free', 1)
            ->exists() ? 1 : 0;

        // Get astrologer display_name if exists
        $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->where('users.id', $user->id)
            ->select('users.*', 'astrologers.display_name')
            ->first();

        // Clear OTP
        $user->otp = null;
        $user->save();

        // Login and issue token
        Auth::login($user);
        $user1 = Auth::user();
        $user1->tokens()->delete();
        $token = $user1->createToken('auth_token')->plainTextToken;

        DB::commit(); // ✅ All good!

        $userData = $user->toArray();
        $userData['name'] = $user2->display_name ?? $user->name ?? "";
        $userData['access_token'] = $token;
        $userData['token_type'] = 'Bearer';
        $userData['is_flag_free'] = $isFlagFree;
        $userData['free_chat_price'] = $freeChat->price ?? 0;

        return response()->json([
            'status' => true,
            'message' => 'OTP verified successfully!',
            'data' => $userData,
            'followerId' => $data,
        ]);
    } catch (\Exception $e) {
        DB::rollBack(); // ❌ Something went wrong
        return response()->json([
            'status' => false,
            'message' => 'Something went wrong. Please try again later.',
            'error' => $e->getMessage(),
        ]);
    }
}

    // // otp verity both astrologer and customer
    // public function verifyOTP(Request $request)
    // {
    //     $rules = [
    //         'mobile' => 'required|numeric|digits:10',
    //         'otp' => 'required',
    //     ];

    //     $validation = Validator::make($request->all(), $rules);

    //     if ($validation->fails()) {
    //         return response()->json([
    //             'success' => false,
    //             'errors' => $validation->errors(),
    //         ]);
    //     }

    //     $user = User::where(['mobile' => $request->mobile, 'otp' => $request->otp])
    //         ->skip('otp')
    //         ->first();
    //     $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
    //         ->where('users.id', $user->id)
    //         ->select('users.*', 'astrologers.display_name')
    //         ->first();

    //     // $loggedInUser = User::where('mobile', $request->mobile)->where('user_type', 1)->with('astrologer')->first();
    //     Auth::login($user);
    //     $user1 = Auth::user();
    //     $user1->tokens()->delete();
    //     $token = $user1->createToken('auth_token')->plainTextToken;
    //     // dd( $user2 );
    //     if ($user) {
    //         $userData = $user->toArray();
    //         unset($userData['otp']);
    //         $userData['name'] = isset($user2->display_name) ? $user2->display_name : (isset($user->name) ? $user->name : "");

    //         // $userData['name'] = $user2->display_name ??  $user->name  ;
    //         $userData['access_token'] = $token;
    //         $userData['token_type'] = 'Bearer';
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'OTP verified successfully!',
    //             'data' => $userData,
    //             // 'access_token' => $token,
    //             // 'token_type' => 'Bearer',
    //         ]);
    //     } else {
    //         // OTP verification failed
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid OTP!',
    //         ]);
    //     }
    // }

    public function verifyHiringOTP(Request $request)
    {
        $rules = [
            'mobile' => 'required|numeric|digits:10',
            'otp' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $user = User::where(['mobile' => $request->mobile, 'otp' => $request->otp])
            ->skip('otp')
            ->first();
        $user2 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->where('users.id', $user->id)
            ->select('users.*', 'astrologers.display_name')
            ->first();

        // $loggedInUser = User::where('mobile', $request->mobile)->where('user_type', 1)->with('astrologer')->first();
        Auth::login($user);
        $user1 = Auth::user();
        $user1->tokens()->delete();
        $token = $user1->createToken('auth_token')->plainTextToken;
        // dd( $user2 );
        if ($user) {
            $userData = $user->toArray();
            unset($userData['otp']);
            $userData['name'] = isset($user2->display_name) ? $user2->display_name : (isset($user->name) ? $user->name : "");

            // $userData['name'] = $user2->display_name ??  $user->name  ;
            $userData['access_token'] = $token;
            $userData['token_type'] = 'Bearer';
            return response()->json([
                'status' => true,
                'message' => 'OTP verified successfully!',
                'data' => $userData,
                // 'access_token' => $token,
                // 'token_type' => 'Bearer',
            ]);
        } else {
            // OTP verification failed
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP!',
            ]);
        }
    }

    // login and registration in Astrologer

    public function generateOTP(Request $request)
    {
        if ($request->type == 'signup') {
            $rules = [
                'email' => 'required_if:type,==,signup',
                'name' => 'required_if:type,==,signup',
                'mobile' => 'required|numeric|digits:10',
                'device_token' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            $otpValue = mt_rand(1000, 9999);
            $mobileNumber = '+91' . $request->mobile;
            $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);
            $query = User::where('mobile', $request->mobile)
                ->where('user_type', 1)
                ->first();
            if ($query == null) {
                $user = [
                    'name' => $request->name,
                    'email' => $request->email,
                    'mobile' => $request->mobile,
                    'hiring_device_token' => $request->device_token,
                    'otp' => $otpValue,
                    'user_type' => 1,
                    'status' => 1,
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ];

                $user_id = DB::table('users')->insertGetId($user);
                $tokenNumber = '100' . $user_id;
                $update_id = DB::table('users')
                    ->where('id', $user_id)
                    ->update([
                        'token_number' => $tokenNumber,
                    ]);

                $newUser = User::where('mobile', $request->mobile)
                    ->where('id', $user_id)
                    ->first();
                if ($newUser) {
                    $userData = $newUser->toArray();
                    unset($userData['otp']);
                    return response()->json([
                        'status' => true,
                        'message' => 'Send OTP successfully!',
                        'data' => $userData,
                    ]);
                }
            } else {
                // $update_id = DB::table('users')->where('mobile', $request->mobile)->where('user_type',1)->update([
                //     'otp' => $otpValue,
                // ]);
                $update_id = DB::table('users')
                    ->where('mobile', $request->mobile)
                    ->where('user_type', 1)
                    ->update([
                        'otp' => $otpValue,
                    ]);
                if ($query->is_complete == '1') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Mobile Number is Already Registered and Complete!',
                    ]);
                } else {
                    return response()->json([
                        'status' => true,
                        'data' => $query,
                        'message' => 'Send OTP successfully!',
                    ]);
                }
            }
        }

        if ($request->type == 'login') {
            $user = User::where('mobile', $request->mobile)
                ->where('user_type', 1)
                ->where('is_complete', 1)
                ->first();
            if ($request->mobile == '8115555857') {
                $otpValue = '1111';
            } else {
                $otpValue = mt_rand(1000, 9999);
            }
            if ($user) {
                $mobileNumber = '+91' . $request->mobile;
                $responseCode = $this->sendOTPToNumber($mobileNumber, $otpValue);

                $user->update([
                    'hiring_device_token' => $request->device_token,
                    'otp' => $otpValue,
                ]);
            }

            $loggedInUser = User::where('mobile', $request->mobile)
                ->where('user_type', 1)
                ->with('astrologer')
                ->first();
            // Auth::login($loggedInUser);
            // $user = Auth::user();
            // $token = $user->createToken('auth_token')->plainTextToken;
            if ($loggedInUser != null) {
                if ($loggedInUser->avatar != null && file_exists(public_path() . '/uploads/astrologer/' . $loggedInUser->avatar)) {
                    $loggedInUser->avatar = url('uploads/astrologer/' . $loggedInUser->avatar);
                } else {
                    $loggedInUser->avatar = url('uploads/customer/avatar.png');
                }
            }
            if ($loggedInUser) {
                if ($loggedInUser->is_complete === '1') {
                    $userData = $loggedInUser->toArray();
                    unset($userData['otp']);
                    return response()->json([
                        'status' => true,
                        'data' => $userData,
                        // 'access_token' => $token,
                        // 'token_type' => 'Bearer',
                    ]);
                }
            }

            return response()->json([
                'status' => false,
                'message' => 'Not Registered or Incomplete Registration!',
            ]);
        }
    }

   
    public function registrationAstrologer(Request $request)
    {
        $rules = [
            'gender' => 'required',
            'dob' => 'required',
            'marital' => 'required',
            'state_id' => 'required',
            'city_id' => 'required',
            'country' => 'required',
            'pincode' => 'required',
            'primary_skill_id' => 'required',
            'all_skill_id' => 'required',
            'language_id' => 'required',
            'experience_year' => 'required',
            'hours' => 'required',
            'hear_astrotalk' => 'required',
            'working_platform' => 'required',
            'onboard' => 'required',
            'source_income_id' => 'required',
            'qualification_id' => 'required',
            'learn_astrology' => 'required',
            'refer_jyotish' => 'required',
            'address' => 'required',
            'minimum_earning' => 'required',
            'bio' => 'required',
            'travel_countries' => 'required',
            'currently_working_stauts' => 'required',
            'challenges' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        try {
            $existingAstrologer = Astrologer::where('user_id', $request->user_id)->first();

            if ($existingAstrologer != null) {
                return response()->json([
                    'status' => false,
                    'message' => 'User with this user_id already exists.',
                ]);
            }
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
            // dd($request->all());

            $state = State::where('name', $request->state_id)->first();

            // If the state doesn't exist, insert it
            if (!$state) {
                $newState = State::create([
                    'name' => $request->state_id,
                    'status' => 1,
                    // Other state details like state_name, etc.
                ]);
                $stateId = $newState->id;
            } else {
                $stateId = $state->id; // Use the existing state ID
            }

            // Check if the city exists in the given state
            $city = City::where('state_id', $stateId)
                ->where('city_name', $request->city_id)
                ->first();

            // If the city doesn't exist, insert it
            if (!$city) {
                $newCity = City::create([
                    'city_name' => $request->city_id,
                    'state_id' => $stateId,
                    'status' => 1,
                ]);
                $cityId = $newCity->city_name;
            } else {
                $cityId = $city->city_name; // Use the existing city ID
            }

            $astrologer = Astrologer::create([
                'user_id' => $request->user_id,
                // 'mobile'=> $request->user_id,
                'image' => !empty($final_image_name) ? $final_image_name : 'avatar.png',
                'gender' => $request->gender,
                'dob' => date('Y-m-d', strtotime($request->dob)),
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
                'working_platform' => $request->working_platform == 'yes' || $request->working_platform == 1 ? 1 : 0,
                'onboard' => $request->onboard,
                'source_income_id' => implode(',', $request->source_income_id) ?? null,
                'qualification_id' => $request->qualification_id,
                'learn_astrology' => $request->learn_astrology,
                'instagram_link' => $request->instagram_link,
                'facebook_link' => $request->facebook_link,
                'linkedin_link' => $request->linkedin_link,
                'youtube_link' => $request->youtube_link,
                'website_link' => $request->website_link,
                'refer_jyotish' => $request->refer_jyotish == 'yes' || $request->refer_jyotish == 1 ? 1 : 0,
                'minimum_earning' => $request->minimum_earning,
                'bio' => $request->bio,
                'travel_countries' => $request->travel_countries,
                'currently_working_stauts' => $request->currently_working_stauts,
                'challenges' => $request->challenges,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $referralCode = Str::random(10);

            // if ($request->has('referral') && $request->get('referral') != '') {
            //     $user  = User::where('id', $request->user_id)->update([
            //         'is_complete' => '1',
            //         'referral' => $referralCode,
            //         'refer' => $request->referral,
            //         'avatar'=> !empty($final_image_name) ? $final_image_name : 'avatar.png',
            //         'updated_at' => date('Y-m-d H:i:s')
            //     ]);
            // }else{
            $user = User::where('id', $request->user_id)->update([
                'is_complete' => '1',
                'referral' => $referralCode,
                'avatar' => !empty($final_image_name) ? $final_image_name : 'avatar.png',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            // }
            $user = User::where('id', $request->user_id)
                ->With('astrologer')
                ->first();
            if ($user != null) {
                if ($user->avatar != null && file_exists(public_path() . '/uploads/astrologer/' . $user->avatar)) {
                    $user->avatar = url('uploads/astrologer/' . $user->avatar);
                } else {
                    $user->avatar = url('uploads/customer/avatar.png');
                }
            }
            // $user  = User::where('id', $request->user_id,)->With('astrologer')->first();
            // if ($user != null && $user->astrologer != null) {
            //     if ($user->astrologer->image != null && file_exists( public_path() . '/uploads/astrologer/' . $user->astrologer->image )) {
            //         $user->astrologer->image = url('uploads/astrologer/'.$user->astrologer->image);
            //     } else {
            //         $user->astrologer->image = url('uploads/customer/avatar.png');
            //     }
            // }
            $userData = $user->toArray();
            unset($userData['otp']);

            // $sendRegistrationNotification =[
            //     'asrtologer_id' => $user->id,
            //     'url' => url('admin/astrologer'),
            //     'message' => "New Registration  successfully",
            // ];
            // Notification::create($sendRegistrationNotification);
            return response()->json([
                'status' => true,
                'message' => 'Registration  successfully !',
                'data' => $userData,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Registration failed. Please try again later.',
                'cause' => $e->getMessage(),
            ]);
        }
    }

    public function skill(Request $request)
    {
        $skillExists = $request->type;
        $query = Skill::where('status', 1);

        if ($skillExists == 'skill') {
            $query->where('p_skill', $skillExists);
        }
        $skills = $query->get();
        return response()->json(['status' => true, 'data' => $skills]);
    }

    public function city(Request $request)
    {
        //  return $request->all();
        $stateIdExists = $request->state_id;
        $query = City::where('status', 1);

        if ($stateIdExists) {
            $query->where('state_id', $stateIdExists);
        }

        $citys = $query->get();
        return response()->json(['status' => true, 'data' => $citys]);
    }

    public function degree(Request $request)
    {
        //  return $request->all();
        $stateIdExists = $request->qualification_id;
        $query = Degree::where('status', 1);

        if ($stateIdExists) {
            $query->where('qualification_id', $stateIdExists);
        }

        $degree = $query->get();
        return response()->json(['status' => true, 'data' => $degree]);
    }

    public function language(Request $request)
    {
        $languages = Language::Where('status', 1)->get();
        return response()->json(['status' => true, 'data' => $languages]);
    }

    public function state(Request $request)
    {
        $states = State::Where('status', 1)->get();
        return response()->json(['status' => true, 'data' => $states]);
    }
    public function income(Request $request)
    {
        $incomes = Income::Where('status', 1)->get();
        return response()->json(['status' => true, 'data' => $incomes]);
    }

    public function qualification(Request $request)
    {
        $qualifications = Qualification::Where('status', 1)->get();
        return response()->json(['status' => true, 'data' => $qualifications]);
    }

    public function interviewStatus(Request $request)
    {
        $user_id = $request->id;
        // dd($user_id);

        if ($request->isMethod('get')) {
            $user = User::where('id', $user_id)->first();
               $interview_list = DB::table('interviewers')
                ->leftJoin('users', 'interviewers.id', '=', 'users.assign_to')
                ->where('users.id',$user_id)
                ->select('interviewers.*')
                ->first();
            // dd($interview_list);
            // $interview_list = DB::table('interviewers')
            //     ->leftJoin('users', 'interviewers.interview_name', '=', 'users.id')
            //     ->select('interviewers.*')
            //     ->first();
            // dd($interview_list);
            if (!$user) {
                return response()->json(['status' => false, 'message' => 'User not found']);
            }
            if ($interview_list != null) {
                if ($interview_list->image != null && file_exists(public_path() . '/uploads/interviewer/' . $interview_list->image)) {
                    $interview_list->image = url('uploads/interviewer/' . $interview_list->image);
                }
            }
            $interview_token = $user->interview_token;
            $channelName = $user->channelName;
            $interviewStatus = $user->interview_status;
            $interviewReject1 = $user->approved;
            $interviewAssign = $user->assign_to;
            $currentTime = now();
            $waitlist = $user->is_waitlist;
            $interview_time_date = date("Y-m-d H", strtotime($user->interview_time));
            $interviewTime = $user->interview_expire_time;

            if (($currentTime > $interviewTime || $user->interview_token == null || $user->channelName == null) && empty($user->assign_to) && empty($user->interview_time)) {
                $dataObj = new \stdClass(); // Interview time has expired
                return response()->json([
                    'status' => false,
                    'interviewStatus' => $interviewStatus,
                    'interviewReject' => $interviewReject1,
                    'interview_token' => "",
                    'channelName' => '',
                    'interview_time_date' => "",
                    'interview_id' => '',
                    'interview' => $dataObj,
                    'wishlist' => $waitlist,
                ]); // 'message' => 'Interview time has expired'
            } else {
                // Interview is within the scheduled time

                return response()->json([
                    'status' => true,
                    'interviewReject' => $interviewReject1,
                    'interviewStatus' => $interviewStatus,
                    'interview_token' => $interview_token,
                    'channelName' => $channelName,
                    'interview_id' => $interviewAssign,
                    'interview_time_date' => $interview_time_date,
                    'interview' => $interview_list,
                    'wishlist' => $waitlist,
                ]); //'message' =>  'Interview is active'
            }
        }
        if ($request->isMethod('post')) {
            try {
                $interviewReject = $request->interview_reject;
                $user = User::where('id', $user_id)->first();
                if ($user == null) {
                    return response()->json(['status' => false, 'message' => 'User not found']);
                }
                if ($user != null) {
                    User::where('id', $user_id)->update(['approved' => 0]);
                    return response()->json(['status' => true, 'interviewReject' => $interviewReject]);
                } else {
                    return response()->json(['status' => false, 'message' => 'Failed to update interview status']);
                }
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function customerAstrologerchats(Request $request)
    {
        $from_id = $request->from_id;
        $to_id = $request->to_id;
        $chatInfo = $request->chat_info_id;
        $messages = DB::table('ch_messages')
            ->where(function ($query) use ($from_id, $to_id, $chatInfo) {
                $query
                    ->where('from_id', $from_id)
                    ->where('to_id', $to_id)
                    ->where('chat_info_id', $chatInfo);
            })
            ->orWhere(function ($query) use ($from_id, $to_id, $chatInfo) {
                $query
                    ->where('from_id', $to_id)
                    ->where('to_id', $from_id)
                    ->where('chat_info_id', $chatInfo);
            })

            ->orderBy('created_at', 'DESC')
            ->paginate(20)
            ->through(function ($item) {
                $data = json_decode($item->attachment, true);
                $item->attachment = $data['new_name'] ?? '';
                if ($item->attachment != null && file_exists(public_path('storage/attachments/' . $item->attachment))) {
                    $item->attachment = url('storage/attachments/' . $item->attachment);
                }
                return $item;
            });

        $messages2 = $messages->reverse();
        $messages2 = $messages2->values()->all();

        $reversedPaginatedData = new \Illuminate\Pagination\LengthAwarePaginator($messages2, $messages->total(), $messages->perPage(), $messages->currentPage(), [
            'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
        // $messages = $messages->reverse()->values()->all(); // Reversing the messages

        $reviews = DB::table('reviews')
            ->join('users', 'reviews.customer_id', '=', 'users.id')
            ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
            ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
            ->where('astrologer_id', $to_id)
            ->where('customer_id', $from_id)
            ->where('reviews.status', 1)
            ->get();

        foreach ($reviews as $review) {
            $review->customer_image = url('/uploads/customer/' . $review->customer_image);
            $review->reply = $review->reply ?? "";
        }
        // $userListInfo = UserInfo::where('user_id', $request->from_id)
        // ->first();
        // dd($userListInfo);
        // Return both messages and reviews in the response
        return response()->json([
            'status' => true,
            'messages' => $reversedPaginatedData,
            'reviews' => $reviews,
        ]);
    }

    public function customerAstrologerchatsFirst(Request $request)
    {
        $chatInfo = $request->id;

        // Fetch the message
        $message = Message::where('id', $chatInfo)->first();

        // Check if the message was found
        if (!$message) {
            return response()->json(
                [
                    'status' => false,
                    'message' => 'Message not found.',
                ],
                404
            );
        }

        // Process the attachment
        $data = json_decode($message->attachment, true);
        $message->attachment = $data['new_name'] ?? '';
        // dd( $message->attachment);
        if ($message->attachment && file_exists(public_path('storage/attachments/' . $message->attachment))) {
            $message->attachment = url('storage/attachments/' . $message->attachment);
            // dd( $message->attachment);
        } else {
            $message->attachment = null; // Set to null if the file does not exist
        }

        return response()->json([
            'status' => true,
            'message' => $message,
        ]);
    }

    public function chats(Request $request)
    {
        $from_id = $request->from_id;
        $to_id = $request->to_id;

        $messages = DB::table('ch_messages')
            ->where(function ($query) use ($from_id, $to_id) {
                $query->where('from_id', $from_id)->where('to_id', $to_id);
            })
            ->orWhere(function ($query) use ($from_id, $to_id) {
                $query->where('from_id', $to_id)->where('to_id', $from_id);
            })
            ->orderBy('created_at', 'DESC')
            ->paginate(20)
            ->through(function ($item) {
                $data = json_decode($item->attachment, true);
                $item->attachment = $data['new_name'] ?? '';
                // if ($item->attachment != null && file_exists(Storage::path('storage/attachments/' . $item->attachment))) {
                $item->attachment = asset('storage/attachments/' . $item->attachment);
                // dd( $item->attachment);
                //

                return $item;
            });

        $messages2 = $messages->reverse();
        $messages2 = $messages2->values()->all();

        $reversedPaginatedData = new \Illuminate\Pagination\LengthAwarePaginator($messages2, $messages->total(), $messages->perPage(), $messages->currentPage(), [
            'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
        // dd($reversedPaginatedData);
        return response()->json(['status' => true, 'message' => $reversedPaginatedData]);
    }

    public function poojaRemedyCustomerAstrologerchats(Request $request)
    {
        $from_id = $request->from_id;
        $to_id = $request->to_id;
        $poojaId = $request->order_pooja_id;
        $remedyId = $request->remedy_order_id;
        if ($remedyId) {
            $messages = DB::table('ch_messages')
                ->where(function ($query) use ($from_id, $to_id, $remedyId) {
                    $query
                        ->where('from_id', $from_id)
                        ->where('to_id', $to_id)
                        ->where('remedy_order_id', $remedyId);
                })
                ->orWhere(function ($query) use ($from_id, $to_id, $remedyId) {
                    $query
                        ->where('from_id', $to_id)
                        ->where('to_id', $from_id)
                        ->where('remedy_order_id', $remedyId);
                })
                ->orderBy('created_at', 'DESC')
                ->paginate(20)
                ->through(function ($item) {
                    $data = json_decode($item->attachment, true);
                    $item->attachment = $data['new_name'] ?? '';
                    if ($item->attachment != null && file_exists(public_path('storage/attachments/' . $item->attachment))) {
                        $item->attachment = url('storage/attachments/' . $item->attachment);
                    }
                    // else{
                    //     $item->attachment = url('storage/attachments/' . $item->attachment);
                    // }
                    // dd( $item);
                    return $item;
                });
        } else {
            $messages = DB::table('ch_messages')
                ->where(function ($query) use ($from_id, $to_id, $poojaId) {
                    $query
                        ->where('from_id', $from_id)
                        ->where('to_id', $to_id)
                        ->where('order_pooja_id', $poojaId);
                })
                ->orWhere(function ($query) use ($from_id, $to_id, $poojaId) {
                    $query
                        ->where('from_id', $to_id)
                        ->where('to_id', $from_id)
                        ->where('order_pooja_id', $poojaId);
                })
                ->orderBy('created_at', 'DESC')
                ->paginate(20)
                ->through(function ($item) {
                    $data = json_decode($item->attachment, true);
                    $item->attachment = $data['new_name'] ?? '';
                    if ($item->attachment != null && file_exists(public_path('storage/attachments/' . $item->attachment))) {
                        $item->attachment = url('storage/attachments/' . $item->attachment);
                    }
                    // else{
                    //     $item->attachment = url('storage/attachments/' . $item->attachment);
                    // }
                    // dd( $item);
                    return $item;
                });
        }

        $messages2 = $messages->reverse();
        $messages2 = $messages2->values()->all();

        $reversedPaginatedData = new \Illuminate\Pagination\LengthAwarePaginator($messages2, $messages->total(), $messages->perPage(), $messages->currentPage(), [
            'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
        // $messages = $messages->reverse()->values()->all(); // Reversing the messages

        $reviews = DB::table('reviews')
            ->join('users', 'reviews.customer_id', '=', 'users.id')
            ->join('customers', 'reviews.customer_id', '=', 'customers.user_id')
            ->select('reviews.*', 'users.avatar as customer_image', 'users.name as customer_name')
            ->where('astrologer_id', $to_id)
            ->where('customer_id', $from_id)
            ->where('reviews.status', 1)
            ->get();

        foreach ($reviews as $review) {
            $review->customer_image = url('/uploads/customer/' . $review->customer_image);
            $review->reply = $review->reply ?? "";
        }
        // $userListInfo = UserInfo::where('user_id', $request->from_id)
        // ->first();
        // dd($userListInfo);
        // Return both messages and reviews in the response
        return response()->json([
            'status' => true,
            'messages' => $reversedPaginatedData,
            'reviews' => $reviews,
        ]);
    }

    public function createMessageAdmin(Request $request)
    {
        // dd($request->all());
        // default variables
        $error = (object) [
            'status' => 0,
            'message' => null,
        ];
        $attachment = null;
        $attachment_title = null;

        // if there is attachment [file]
        if ($request->hasFile('attachment')) {
            // allowed extensions
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $file = $request->file('attachment');
            // check file size
            if ($file->getSize() < Chatify::getMaxUploadSize()) {
                if (in_array(strtolower($file->extension()), $allowed)) {
                    // get attachment name
                    $attachment_title = $file->getClientOriginalName();
                    // upload attachment and store the new name
                    $attachment = Str::uuid() . "." . $file->extension();

                    $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
                    // dd($re);
                } else {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "File size you are trying to upload is too large!";
            }
        }

        if (!$error->status) {
            $message = Chatify::newMessage([
                'from_id' => $request->input('from_id'),
                'to_id' => $request->input('to_id'),
                'body' => $request->input('body'),
                'attachment' => $attachment
                    ? json_encode([
                        'new_name' => $attachment,
                        'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                        'type' => 'image', // Assuming the attachment type is always 'image'
                    ])
                    : null,
            ]);

            if ($request->input('from_id') != $request->input('to_id')) {
                // Check if the message is empty and assign a default value if necessary
                $messageContent = $request->input('body');

                // Initialize attachment object
                $attachment = new \stdClass();

                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name) ? $attachmentData->new_name : null;
                    $attachment->title = isset($attachmentData->old_name) ? $attachmentData->old_name : null;
                    $attachment->type = isset($attachmentData->type) ? $attachmentData->type : null;
                }
                // $reference_id = $request->input('reference_id');
                $a = [
                    'id' => $message->id,
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => $messageContent,
                    'attachment' => $attachment,
                    'reference_id' => $request->input('reference_id'),
                    'timeAgo' => "1 second ago",
                    'created_at' => date('Y-m-d H:i:s'),
                    'isSender' => true,
                    'seen' => null,
                ];
                // dd($a );
                if (isset($a['attachment']->file)) {
                    $chat_image = url('chatify/download/' . $a['attachment']->file);
                } else {
                    $chat_image = "";
                }
                // dd($chat_image);
                // Push the message to the appropriate channel
                Chatify::push("private-chatify." . $request->input('to_id'), 'messaging', [
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => Chatify::messageCard($a, true),
                ]);
                $ms1 = DB::table('ch_messages')
                    ->where('from_id', $request->input('from_id'))
                    ->where('to_id', $request->input('to_id'))
                    ->orderBy('created_at', 'DESC')
                    ->first();
                DB::table('ch_messages')
                    ->where('id', $ms1->id)
                    ->update([
                        'reference_id' => $request->input('reference_id'),
                    ]);
            }
        }

        return Response::json([
            'status' => '200',
            'error' => $error,
            'chatId' => $a['id'],
            'message' => Chatify::messageCard(@$a),
            'tempID' => $request['temporaryMsgId'],
        ]);
    }

    public function createMessage(Request $request)
    {
        // dd($request->all());
        // default variables
        $check = Communication::where('info_id', $request->input('chat_info_id'))
            ->where('order_count', 2)
            ->first();

        if ($check) {
            $error = (object) [
                'status' => 0,
                'message' => null,
            ];
            $attachment = null;
            $attachment_title = null;

            // if there is attachment [file]
            if ($request->hasFile('attachment')) {
                // allowed extensions
                $allowed_images = Chatify::getAllowedImages();
                $allowed_files = Chatify::getAllowedFiles();
                $allowed = array_merge($allowed_images, $allowed_files);

                $file = $request->file('attachment');
                // check file size
                if ($file->getSize() < Chatify::getMaxUploadSize()) {
                    if (in_array(strtolower($file->extension()), $allowed)) {
                        // get attachment name
                        $attachment_title = $file->getClientOriginalName();
                        // upload attachment and store the new name
                        $attachment = Str::uuid() . "." . $file->extension();
                        $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
                    } else {
                        $error->status = 1;
                        $error->message = "File extension not allowed!";
                    }
                } else {
                    $error->status = 1;
                    $error->message = "File size you are trying to upload is too large!";
                }
            }

            if (!$error->status) {
                $message = Chatify::newMessage([
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'body' => $request->input('body'),
                    'attachment' => $attachment
                        ? json_encode([
                            'new_name' => $attachment,
                            'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                            'type' => 'image', // Assuming the attachment type is always 'image'
                        ])
                        : null,
                ]);

                if ($request->input('from_id') != $request->input('to_id')) {
                    // Check if the message is empty and assign a default value if necessary
                    $messageContent = $request->input('body');

                    // Initialize attachment object
                    $attachment = new \stdClass();

                    // Decode the JSON attachment data if available
                    if ($message->attachment) {
                        $attachmentData = json_decode($message->attachment);

                        // Assign attachment data if available
                        $attachment->file = isset($attachmentData->new_name) ? $attachmentData->new_name : null;
                        $attachment->title = isset($attachmentData->old_name) ? $attachmentData->old_name : null;
                        $attachment->type = isset($attachmentData->type) ? $attachmentData->type : null;
                    }
                    // $reference_id = $request->input('reference_id');
                    $a = [
                        'id' => $message->id,
                        'from_id' => $request->input('from_id'),
                        'to_id' => $request->input('to_id'),
                        'message' => $messageContent,
                        'attachment' => $attachment,
                        'reference_id' => $request->input('reference_id'),
                        'chat_info_id' => $request->input('chat_info_id'),
                        'timeAgo' => "1 second ago",
                        'created_at' => date('Y-m-d H:i:s'),
                        'isSender' => true,
                        'message_type' => "chat",
                        'seen' => null,
                    ];
                    // dd($a );
                    if (isset($a['attachment']->file)) {
                        $chat_image = url('chatify/download/' . $a['attachment']->file);
                    } else {
                        $chat_image = "";
                    }

                    Chatify::push("private-chatify." . $request->input('to_id'), 'messaging', [
                        'from_id' => $request->input('from_id'),
                        'to_id' => $request->input('to_id'),
                        'message' => Chatify::messageCard($a, true),
                    ]);

                    $ms1 = DB::table('ch_messages')
                        ->where('from_id', $request->input('from_id'))
                        ->where('to_id', $request->input('to_id'))
                        ->orderBy('created_at', 'DESC')
                        ->first();

                    if ($ms1) {
                        DB::table('ch_messages')
                            ->where('id', $ms1->id)
                            ->update([
                                'reference_id' => $request->input('reference_id'),
                                'chat_info_id' => $request->input('chat_info_id'),
                                'message_type' => "chat",
                            ]);
                    }
                }
            }

            $ms = DB::table('users')
                ->where('id', $request->input('from_id'))
                ->first();
            $ts = DB::table('users')
                ->where('id', $request->input('to_id'))
                ->first();

            $ms4 = DB::table('user_infos')
                ->where('id', $a['chat_info_id'])
                ->first();

            if ($ms->user_type == 1) {
                $messageData = [
                    'message' => [
                        'token' => $ts->device_token,
                        'notification' => [
                            'title' => $ms->display_name ?? $ms->name,
                            'body' => $a['message'] ?? 'Attachment',
                        ],
                        'data' => [
                            'id' => (string) $ms->id,
                            'type' => "astrologer",
                            'chat-id' => $a['id'],
                            'chat-image' => $chat_image,
                            'chat-referenceId' => $a['reference_id'],
                        ],
                    ],
                ];

                $customerFCMService = new CustomerFCMService();
                $customerFCMService->sendMessage($messageData);
            } else {
                $messageData = [
                    'message' => [
                        'token' => $ts->device_token,
                        'notification' => [
                            'title' => $ms4->first_name . ' ' . $ms4->last_name,
                            // 'title' =>  $ms->name,
                            'body' => $a['message'] ?? 'Attachment',
                        ],
                        'data' => [
                            'id' => (string) $ms->id,
                            'type' => "customer",
                            'chat-id' => $a['id'],
                            // 'is_resume' => $is_resume ?? false,
                            'chat-image' => $chat_image,
                            'chat-referenceId' => $a['reference_id'],
                        ],
                    ],
                ];

                $astrologerFCMService = new AstrologerFCMService();
                $astrologerFCMService->sendMessage($messageData);
            }
            return Response::json([
                'status' => '200',
                'error' => $error,
                'chatId' => $a['id'],
                'message' => Chatify::messageCard(@$a),
                'tempID' => $request['temporaryMsgId'],
            ]);
        } else {
            return Response::json([
                'status' => '403',
                'message' => 'chat ended',
                'is_chat_ended' => '1',
            ]);
        }
    }
    public function createMessage1(Request $request): JsonResponse
    {
        // dd($request->all());
        // default variables
        $error = (object) [
            'status' => 0,
            'message' => null,
        ];
        $attachment = null;
        $attachment_title = null;

        // if there is attachment [file]
        if ($request->hasFile('attachment')) {
            // allowed extensions
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $file = $request->file('attachment');
            // check file size
            if ($file->getSize() < Chatify::getMaxUploadSize()) {
                if (in_array(strtolower($file->extension()), $allowed)) {
                    // get attachment name
                    $attachment_title = $file->getClientOriginalName();
                    // upload attachment and store the new name
                    $attachment = Str::uuid() . "." . $file->extension();
                    $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
                } else {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "File size you are trying to upload is too large!";
            }
        }

        if (!$error->status) {
            $message = Chatify::newMessage([
                'from_id' => $request->input('from_id'),
                'to_id' => $request->input('to_id'),
                'body' => $request->input('body'),
                'attachment' => $attachment
                    ? json_encode([
                        'new_name' => $attachment,
                        'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                        'type' => 'image', // Assuming the attachment type is always 'image'
                    ])
                    : null,
            ]);

            if ($request->input('from_id') != $request->input('to_id')) {
                // Check if the message is empty and assign a default value if necessary
                $messageContent = $request->input('body');

                // Initialize attachment object
                $attachment = new \stdClass();

                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name) ? $attachmentData->new_name : null;
                    $attachment->title = isset($attachmentData->old_name) ? $attachmentData->old_name : null;
                    $attachment->type = isset($attachmentData->type) ? $attachmentData->type : null;
                }
                // $reference_id = $request->input('reference_id');
                $a = [
                    'id' => $message->id,
                    'chat_id' => Str::uuid()->toString(), // Cast UUID to string
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => $messageContent,
                    'attachment' => $attachment,
                    'reference_id' => $request->input('reference_id') ?? "",
                    'chat_info_id' => $request->input('chat_info_id'),
                    'timeAgo' => "1 second ago",
                    'created_at' => date('Y-m-d H:i:s'),
                    'isSender' => true,
                    'seen' => "",
                ];
                // dd($a);
                // dd(gettype(Str::uuid()->toString()));  // This will now print 'string'

                if (isset($a['attachment']->file)) {
                    $chat_image = url('chatify/download/' . $a['attachment']->file);
                } else {
                    $chat_image = "";
                }
                // $a = [
                //     'id' => $message->id,
                //     'chat_id' => Str::uuid()->toString(),  // Cast UUID to string
                //     'from_id' => $request->input('from_id'),
                //     'to_id' => $request->input('to_id'),
                //     'message' => $messageContent,
                //     'attachment' => is_object($attachment) ? $attachment->file : $attachment,  // Ensure attachment is string or file URL
                //     'reference_id' => $request->input('reference_id') ?? "",
                //     'chat_info_id' => $request->input('chat_info_id'),
                //     'timeAgo' => "1 second ago",
                //     'created_at' => date('Y-m-d H:i:s'),
                //     'isSender' => true,
                //     'seen' => ""
                // ];

                // // Print the array

                // // Handle attachment logic
                // if (isset($a['attachment']) && !empty($a['attachment'])) {
                //     // If attachment exists, prepend the base URL
                //     $chat_image = 'https://jyotish.techsaga.live/chatify/download/' . $a['attachment'];
                //     $a['attachment'] = $chat_image;  // Update the attachment URL
                // } else {
                //     // No attachment
                //     $chat_image = "";
                //     $a['attachment'] = '';  // Set attachment to empty string
                // }
                // dd($a);

                SendMessage::dispatch($a);
                // dd($a);
                // Push the message to the appropriate channel
                Chatify::push("private-chatify." . $request->input('to_id'), 'messaging', [
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => Chatify::messageCard($a, true),
                ]);

                // SendMessage::dispatch($a);
                // broadcast(new MessageSent2($a))->toOthers();
                $ms1 = DB::table('ch_messages')
                    ->where('from_id', $request->input('from_id'))
                    ->where('to_id', $request->input('to_id'))
                    ->orderBy('created_at', 'DESC')
                    ->first();

                DB::table('ch_messages')
                    ->where('id', $ms1->id)
                    ->update([
                        'chat_id' => $a['chat_id'],
                        'reference_id' => $request->input('reference_id'),
                        'chat_info_id' => $request->input('chat_info_id'),
                    ]);
            }
        }

        // $ms = DB::table('users')->where('id',$request->input('from_id'))->first();
        // $ts = DB::table('users')->where('id',$request->input('to_id'))->first();

        // $ms4 = DB::table('user_infos')
        //         ->where('id', $a['chat_info_id'])
        //         ->first();

        // $token=[];
        // if ($ms->user_type == 1) {

        //     $messageData = [
        //         'message' => [
        //         'token' => $ts->device_token,
        //         'notification' => [
        //             'title' => $ms->name,
        //             'body' => $a['message'] ?? 'Attachment'
        //         ],
        //         'data' => [
        //             'id' =>(string)$ms->id,
        //             'type' => "astrologer",
        //             'chat-id' => $a['id'],
        //             'chat-image' =>  $chat_image,
        //             'chat-referenceId' => $a['reference_id']
        //         ]
        //     ]
        // ];

        //     $customerFCMService = new CustomerFCMService();
        //     $customerFCMService->sendMessage($messageData);

        // } else{

        //     $messageData = [
        //         'message' => [
        //         'token' => $ts->device_token,
        //         'notification' => [
        //             'title' => $ms4->first_name . ' ' . $ms4->last_name,
        //             // 'title' =>  $ms->name,
        //             'body' => $a['message'] ?? 'Attachment'
        //         ],
        //         'data' => [
        //             'id' =>(string)$ms->id,
        //             'type' => "customer",
        //             'chat-id' => $a['id'],
        //             // 'is_resume' => $is_resume ?? false,
        //             'chat-image' =>  $chat_image,
        //             'chat-referenceId' => $a['reference_id'],
        //         ]
        //     ]
        // ];

        // $astrologerFCMService = new AstrologerFCMService();
        // $astrologerFCMService->sendMessage($messageData);
        // }

        // broadcast(new MessageSent($message));

        // return  $message;

        return Response::json([
            'status' => '200',
            'error' => $error,
            'chatId' => $a['chat_id'],
            'message' => Chatify::messageCard(@$a),
            'tempID' => $request['temporaryMsgId'],
        ]);
    }
    //TODO: Under Development
    public function createMessage2(Request $request)
    {
        // Initialize error object and attachment variables
        $error = (object) [
            'status' => 0,
            'message' => null,
        ];
        $attachment = null;
        $attachment_title = null;

        // $request->validate([
        //     'attachment' => [
        //         'nullable',
        //         'file',
        //         'mimes:jpg,jpeg,png,pdf,doc,docx', // Allowed file types
        //         'max:150000' // Max size in KB (2048 KB = 2MB)
        //     ],
        // ]);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachment_title = $file->getClientOriginalName();
            $attachment = Str::uuid() . "." . $file->getClientOriginalExtension();

            // Store file
            $file->storeAs('attachments', $attachment, 'public');
        }
        // Check if the request has an attachment file
        // if ($request->hasFile('attachment')) {
        //     $file = $request->file('attachment');
        //     $allowed_extensions = array_merge(Chatify::getAllowedImages(), Chatify::getAllowedFiles());

        //     // Validate file size and extension
        //     if ($file->getSize() < Chatify::getMaxUploadSize() && in_array(strtolower($file->extension()), $allowed_extensions)) {
        //         $attachment_title = $file->getClientOriginalName();
        //         $attachment = Str::uuid() . "." . $file->extension();
        //         $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
        //     } else {
        //         $error->status = 1;
        //         $error->message = $file->getSize() >= Chatify::getMaxUploadSize() ? "File size too large!" : "File extension not allowed!";
        //     }
        // }

        // If no error, proceed to save the message
        if (!$error->status) {
            $message = Chatify::newMessage([
                'from_id' => $request->input('from_id'),
                'to_id' => $request->input('to_id'),
                'body' => $request->input('body'),
                'attachment' => $attachment
                    ? json_encode([
                        'new_name' => $attachment,
                        'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                        'type' => 'image', // Assuming attachment type as 'image'
                    ])
                    : null,
            ]);

            if ($request->input('from_id') != $request->input('to_id')) {
                // Prepare the message data
                $messageData = [
                    'id' => $message->id,
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => $request->input('body'),
                    'attachment' => $attachment
                        ? (object) [
                            'file' => $attachment,
                            'title' => $attachment_title,
                            'type' => 'image',
                        ]
                        : null,
                    'reference_id' => $request->input('reference_id'),
                    'chat_info_id' => $request->input('chat_info_id'),
                    'timeAgo' => "1 second ago",
                    'created_at' => date('Y-m-d H:i:s'),
                    'isSender' => true,
                    'seen' => null,
                ];
                if (!empty($messageData['attachment']) && isset($messageData['attachment']->file)) {
                    $chat_image = url('/chatify/download/' . $messageData['attachment']->file);
                } else {
                    $chat_image = "";
                }

                // Broadcast the message event
                broadcast(new MessageSent2($messageData))->toOthers();

                DB::table('ch_messages')
                    ->where('id', $message->id)
                    ->update([
                        'reference_id' => $request->input('reference_id'),
                        'chat_info_id' => $request->input('chat_info_id'),
                    ]);
                //  response()->json([
                //     'status' => 200,
                //     'error' => $error,
                //     'chatId' => $messageData['id'],
                //     'message' => Chatify::messageCard($messageData),
                //     'tempID' => $request['temporaryMsgId'],
                // ]);
            }
        } else {
            return Response::json([
                'status' => '403',
                'error' => $error->message,
            ]);
        }

        // Get user and recipient information
        // $sender = DB::table('users')->where('id', $request->input('from_id'))->first();
        // $recipient = DB::table('users')->where('id', $request->input('to_id'))->first();
        // $userInfo = DB::table('user_infos')->where('id', $request->input('chat_info_id'))->first();

        // Prepare FCM data
        // $notificationBody = $messageData['message'] ?? 'Attachment';
        // $messageData1 = [
        //     'message' => [
        //         'token' => $recipient->device_token,
        //         'notification' => [
        //             'title' => $sender->user_type == 1 ? $sender->name : $userInfo->first_name . ' ' . $userInfo->last_name,
        //             'body' => $notificationBody
        //         ],
        //         'data' => [
        //             'id' => (string)$sender->id,
        //             'type' => $sender->user_type == 1 ? "astrologer" : "customer",
        //             'chat-id' => $messageData['id'],
        //             'chat-image' => $chat_image,
        //             'chat-referenceId' => $messageData['reference_id']
        //         ]
        //     ]
        // ];

        // // Send FCM notification based on user type
        // if ($sender->user_type == 1) {
        //     (new CustomerFCMService())->sendMessage($messageData1);
        // } else {
        //     (new AstrologerFCMService())->sendMessage($messageData1);
        // }

        return response()->json([
            'status' => 200,
            'error' => $error,
            'chatId' => $messageData['id'],
            'message' => Chatify::messageCard($messageData),
            'tempID' => $request['temporaryMsgId'],
        ]);
    }

    public function createPoojaRemedyMessage(Request $request)
    {
        $checkPooja = DB::table('order_poojas')
            ->where('id', $request->input('order_pooja_id'))
            ->where('status', 3)
            ->first();
        if ($checkPooja) {
            return Response::json([
                'status' => '403',
                'message' => 'Order Closed',
            ]);
        }

        $checkRemedy = DB::table('astro_products')
            ->where('id', $request->input('remedy_order_id'))
            ->where('status', 3)
            ->first();
        if ($checkRemedy) {
            return Response::json([
                'status' => '403',
                'message' => 'Order Closed',
            ]);
        }
        $error = (object) [
            'status' => 0,
            'message' => null,
        ];
        $attachment = null;
        $attachment_title = null;

        // if there is attachment [file]
        if ($request->hasFile('attachment')) {
            // allowed extensions
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $file = $request->file('attachment');
            // check file size
            if ($file->getSize() < Chatify::getMaxUploadSize()) {
                if (in_array(strtolower($file->extension()), $allowed)) {
                    // get attachment name
                    $attachment_title = $file->getClientOriginalName();
                    // upload attachment and store the new name
                    $attachment = Str::uuid() . "." . $file->extension();
                    $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
                } else {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "File size you are trying to upload is too large!";
            }
        }
        // dd($error);
        if (!$error->status) {
            $message = Chatify::newMessage([
                'from_id' => $request->input('from_id'),
                'to_id' => $request->input('to_id'),
                'body' => $request->input('body'),
                'attachment' => $attachment
                    ? json_encode([
                        'new_name' => $attachment,
                        'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                        'type' => 'image', // Assuming the attachment type is always 'image'
                    ])
                    : null,
            ]);

            if ($request->input('from_id') != $request->input('to_id')) {
                // Check if the message is empty and assign a default value if necessary
                $messageContent = $request->input('body');

                // Initialize attachment object
                $attachment = new \stdClass();

                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name) ? $attachmentData->new_name : null;
                    $attachment->title = isset($attachmentData->old_name) ? $attachmentData->old_name : null;
                    $attachment->type = isset($attachmentData->type) ? $attachmentData->type : null;
                }
                // $reference_id = $request->input('reference_id');
                $a = [
                    'id' => $message->id,
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => $messageContent,
                    'attachment' => $attachment,
                    'reference_id' => $request->input('reference_id'),
                    'order_pooja_id' => $request->input('order_pooja_id'),
                    'remedy_order_id' => $request->input('remedy_order_id'),
                    'chat_info_id' => $request->input('chat_info_id'),
                    'timeAgo' => "1 second ago",
                    'created_at' => date('Y-m-d H:i:s'),
                    'isSender' => true,
                    'message_type' => $request->input('message_type'),
                    // 'message_type'=> "pooja",
                    'seen' => null,
                ];
                // dd($a );
                if (isset($a['attachment']->file)) {
                    $chat_image = url('chatify/download/' . $a['attachment']->file);
                } else {
                    $chat_image = "";
                }
                // dd($chat_image);
                // Push the message to the appropriate channel
                Chatify::push("private-chatify." . $request->input('to_id'), 'messaging', [
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => Chatify::messageCard($a, true),
                ]);
                $ms1 = DB::table('ch_messages')
                    ->where('from_id', $request->input('from_id'))
                    ->where('to_id', $request->input('to_id'))
                    ->orderBy('created_at', 'DESC')
                    ->first();

                DB::table('ch_messages')
                    ->where('id', $ms1->id)
                    ->update([
                        'reference_id' => $request->input('reference_id'),
                        'message_type' => $request->input('message_type'),
                        'remedy_order_id' => $request->input('remedy_order_id'),
                        'order_pooja_id' => $request->input('order_pooja_id'),
                    ]);
            }
        } else {
            return Response::json([
                'status' => '403',
                'error' => $error->message,
            ]);
        }
        $ms = DB::table('users')
            ->where('id', $request->input('from_id'))
            ->first();
        $ts = DB::table('users')
            ->where('id', $request->input('to_id'))
            ->first();

        // $ms4 = DB::table('user_infos')
        //         ->where('id', $a['order_pooja_id'])
        //         ->first();

        $token = [];
        if ($ms->user_type == 1) {
            $messageData = [
                'message' => [
                    'token' => $ts->device_token,
                    'notification' => [
                        'title' => $ms->display_name ?? $ms->name,
                        'body' => $a['message'] ?? 'Attachment',
                    ],
                    'data' => [
                        'id' => (string) $ms->id,
                        'type' => "astrologer",
                        'chat-id' => $a['id'],
                        'chat-image' => $chat_image,
                        'chat-referenceId' => $a['reference_id'],
                    ],
                ],
            ];

            $customerFCMService = new CustomerFCMService();
            $customerFCMService->sendMessage($messageData);
        } else {
            $messageData = [
                'message' => [
                    'token' => $ts->device_token,
                    'notification' => [
                        'title' => $ts->display_name ?? $ts->name,
                        // 'title' =>  $ms->name,
                        'body' => $a['message'] ?? 'Attachment',
                    ],
                    'data' => [
                        'id' => (string) $ms->id,
                        'type' => "customer",
                        'chat-id' => $a['id'],
                        // 'is_resume' => $is_resume ?? false,
                        'chat-image' => $chat_image,
                        'chat-referenceId' => $a['reference_id'],
                    ],
                ],
            ];

            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
        }

        return Response::json([
            'status' => '200',
            'error' => $error,
            'chatId' => $a['id'],
            'message' => Chatify::messageCard(@$a),
            'tempID' => $request['temporaryMsgId'],
        ]);
    }
    public function createPoojaMessage1(Request $request)
    {
        // dd($request->all());
        // default variables
        $error = (object) [
            'status' => 0,
            'message' => null,
        ];
        $attachment = null;
        $attachment_title = null;

        // if there is attachment [file]
        if ($request->hasFile('attachment')) {
            // allowed extensions
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files = Chatify::getAllowedFiles();
            $allowed = array_merge($allowed_images, $allowed_files);

            $file = $request->file('attachment');
            // check file size
            if ($file->getSize() < Chatify::getMaxUploadSize()) {
                if (in_array(strtolower($file->extension()), $allowed)) {
                    // get attachment name
                    $attachment_title = $file->getClientOriginalName();
                    // upload attachment and store the new name
                    $attachment = Str::uuid() . "." . $file->extension();
                    $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
                } else {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "File size you are trying to upload is too large!";
            }
        }

        if (!$error->status) {
            $message = Chatify::newMessage([
                'from_id' => $request->input('from_id'),
                'to_id' => $request->input('to_id'),
                'body' => $request->input('body'),
                'attachment' => $attachment
                    ? json_encode([
                        'new_name' => $attachment,
                        'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                        'type' => 'image', // Assuming the attachment type is always 'image'
                    ])
                    : null,
            ]);

            if ($request->input('from_id') != $request->input('to_id')) {
                // Check if the message is empty and assign a default value if necessary
                $messageContent = $request->input('body');

                // Initialize attachment object
                $attachment = new \stdClass();

                // Decode the JSON attachment data if available
                if ($message->attachment) {
                    $attachmentData = json_decode($message->attachment);

                    // Assign attachment data if available
                    $attachment->file = isset($attachmentData->new_name) ? $attachmentData->new_name : null;
                    $attachment->title = isset($attachmentData->old_name) ? $attachmentData->old_name : null;
                    $attachment->type = isset($attachmentData->type) ? $attachmentData->type : null;
                }
                // $reference_id = $request->input('reference_id');
                $a = [
                    'id' => $message->id,
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => $messageContent,
                    'attachment' => $attachment,
                    'reference_id' => $request->input('reference_id'),
                    'chat_info_id' => $request->input('chat_info_id'),
                    'order_pooja_id' => $request->input('order_pooja_id'),
                    'timeAgo' => "1 second ago",
                    'created_at' => date('Y-m-d H:i:s'),
                    'isSender' => true,
                    'seen' => null,
                ];
                // dd($a );
                if (isset($a['attachment']->file)) {
                    $chat_image = url('chatify/download/' . $a['attachment']->file);
                } else {
                    $chat_image = "";
                }
                // dd($chat_image);
                // Push the message to the appropriate channel
                Chatify::push("private-chatify." . $request->input('to_id'), 'messaging', [
                    'from_id' => $request->input('from_id'),
                    'to_id' => $request->input('to_id'),
                    'message' => Chatify::messageCard($a, true),
                ]);
                $ms1 = DB::table('ch_messages')
                    ->where('from_id', $request->input('from_id'))
                    ->where('to_id', $request->input('to_id'))
                    ->orderBy('created_at', 'DESC')
                    ->first();

                DB::table('ch_messages')
                    ->where('id', $ms1->id)
                    ->update([
                        'order_pooja_id' => $request->input('order_pooja_id'),
                    ]);
            }
        }

        $ms = DB::table('users')
            ->where('id', $request->input('from_id'))
            ->first();
        $ts = DB::table('users')
            ->where('id', $request->input('to_id'))
            ->first();

        $ms4 = DB::table('order_poojas')
            ->where('id', $a['order_pooja_id'])
            ->first();

        $token = [];
        if ($ms->user_type == 1) {
            $messageData = [
                'message' => [
                    'token' => $ts->device_token,
                    'notification' => [
                        'title' => $ms->name,
                        'body' => $a['message'] ?? 'Attachment',
                    ],
                    'data' => [
                        'id' => (string) $ms->id,
                        'type' => "astrologer",
                        'chat-id' => $a['id'],
                        'chat-image' => $chat_image,
                        'orderPoojaId' => $a['order_pooja_id'],
                        'chat-referenceId' => $a['reference_id'],
                    ],
                ],
            ];

            $customerFCMService = new CustomerFCMService();
            $customerFCMService->sendMessage($messageData);
        } else {
            $messageData = [
                'message' => [
                    'token' => $ts->device_token,
                    'notification' => [
                        'title' => $ms4->first_name . ' ' . $ms4->last_name,
                        // 'title' =>  $ms->name,
                        'body' => $a['message'] ?? 'Attachment',
                    ],
                    'data' => [
                        'id' => (string) $ms->id,
                        'type' => "customer",
                        'chat-id' => $a['id'],
                        // 'is_resume' => $is_resume ?? false,
                        'chat-image' => $chat_image,
                        'chat-referenceId' => $a['reference_id'],
                        'orderPoojaId' => $a['order_pooja_id'],
                    ],
                ],
            ];

            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
        }

        return Response::json([
            'status' => '200',
            'error' => $error,
            'chatId' => $a['id'],
            'message' => Chatify::messageCard(@$a),
            'tempID' => $request['temporaryMsgId'],
        ]);
    }

    public function seenMessage(Request $request)
    {
        $from_id = $request->input('from_id');
        $to_id = $request->input('to_id');
        $chat_info_id = $request->input('chat_info_id');

        // Validate input
        if (!$from_id || !$to_id || !$chat_info_id || $from_id == $to_id) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid input data',
            ]);
        }

        // Fetch messages between users in the chat session
        $messages = DB::table('ch_messages')
            ->where('from_id', $from_id)
            ->where('to_id', $to_id)
            ->where('chat_info_id', $chat_info_id)
            ->orderBy('created_at', 'DESC')
            ->get();

        // Check if messages exist and update seen status
        if ($messages->isNotEmpty()) {
            $messageIds = $messages->pluck('id');
            DB::table('ch_messages')
                ->whereIn('id', $messageIds)
                ->update(['seen' => 1]);
        }

        // Retrieve user details for from_id and to_id
        $ms = DB::table('users')
            ->where('id', $from_id)
            ->first();
        $ts = DB::table('users')
            ->where('id', $to_id)
            ->first();

        // Validate users
        if (!$ms || !$ts) {
            return response()->json([
                'status' => false,
                'message' => 'User not found',
            ]);
        }

        // Prepare the FCM notification data
        $messageData = [
            'message' => [
                'token' => $ts->device_token,
                'notification' => [
                    'title' => $ms->display_name ?? $ms->name,
                ],
                'data' => [
                    'id' => (string) $ms->id,
                    'type' => "seen-status",
                ],
            ],
        ];

        // Send FCM notification based on user type
        if ($ms->user_type == 1) {
            $customerFCMService = new CustomerFCMService();
            $customerFCMService->sendMessage($messageData);
        } else {
            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
        }

        // Return success response
        return response()->json([
            'status' => true,
            // 'message' => 'Seen status updated and notification sent'
        ]);
    }

    // public function seenPoojaMessage(Request $request)
    // {
    //     $from_id = $request->input('from_id');
    //     $to_id = $request->input('to_id');
    //     $order_pooja_id = $request->input('order_pooja_id');
    //     $order_remedy_id = $request->input('remedy_order_id');

    //     // Validate input
    //     if (!$from_id || !$to_id || !$order_pooja_id || $from_id == $to_id) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid input data'
    //         ]);
    //     }

    //     if (!$from_id || !$to_id || !$order_remedy_id || $from_id == $to_id) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid input data'
    //         ]);
    //     }

    //     if($order_pooja_id){
    //         $messages = DB::table('ch_messages')
    //         ->where('from_id', $from_id)
    //         ->where('to_id', $to_id)
    //         ->where('order_pooja_id', $order_pooja_id)
    //         ->orderBy('created_at', 'DESC')
    //         ->get();

    //     // Check if messages exist and update seen status
    //     if ($messages->isNotEmpty()) {
    //         $messageIds = $messages->pluck('id');
    //         DB::table('ch_messages')
    //             ->whereIn('id', $messageIds)
    //             ->update(['seen' => 1]);
    //     }
    //     }elseif($order_remedy_id){
    //         // Fetch messages between users in the chat session
    //         $messages = DB::table('ch_messages')
    //         ->where('from_id', $from_id)
    //         ->where('to_id', $to_id)
    //         ->where('remedy_order_id', $order_remedy_id)
    //         ->orderBy('created_at', 'DESC')
    //         ->get();

    //         // Check if messages exist and update seen status
    //         if ($messages->isNotEmpty()) {
    //         $messageIds = $messages->pluck('id');
    //         DB::table('ch_messages')
    //             ->whereIn('id', $messageIds)
    //             ->update(['seen' => 1]);
    //         }
    //     }else{
    //         return response()->json([
    //             'status' => false,
    //         ]);
    //     }

    //     // Retrieve user details for from_id and to_id
    //     $ms = DB::table('users')->where('id', $from_id)->first();
    //     $ts = DB::table('users')->where('id', $to_id)->first();

    //     // Validate users
    //     if (!$ms || !$ts) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'User not found'
    //         ]);
    //     }

    //     // Prepare the FCM notification data
    //     $messageData = [
    //         'message' => [
    //             'token' => $ts->device_token,
    //             'notification' => [
    //                 'title' =>$ms->display_name ?? $ms->name,
    //             ],
    //             'data' => [
    //                 'id' => (string) $ms->id,
    //                 'type' => "seen-status",
    //             ]
    //         ]
    //     ];

    //     // Send FCM notification based on user type
    //     if ($ms->user_type == 1) {
    //         $customerFCMService = new CustomerFCMService();
    //         $customerFCMService->sendMessage($messageData);
    //     } else {
    //         $astrologerFCMService = new AstrologerFCMService();
    //         $astrologerFCMService->sendMessage($messageData);
    //     }

    //     // Return success response
    //     return response()->json([
    //         'status' => true,
    //         // 'message' => 'Seen status updated and notification sent'
    //     ]);
    // }

    public function seenPoojaMessage(Request $request)
    {
        $from_id = $request->input('from_id');
        $to_id = $request->input('to_id');
        $order_pooja_id = $request->input('order_pooja_id');
        $order_remedy_id = $request->input('remedy_order_id');

        // Validate input
        if (!$from_id || !$to_id || $from_id == $to_id) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid input data',
            ]);
        }

        if (!$order_pooja_id && !$order_remedy_id) {
            return response()->json([
                'status' => false,
                'message' => 'Order ID is required',
            ]);
        }

        $messages = collect(); // Default empty collection

        if ($order_pooja_id) {
            $messages = DB::table('ch_messages')
                ->where('from_id', $from_id)
                ->where('to_id', $to_id)
                ->where('order_pooja_id', $order_pooja_id)
                ->orderBy('created_at', 'DESC')
                ->get();
        } elseif ($order_remedy_id) {
            $messages = DB::table('ch_messages')
                ->where('from_id', $from_id)
                ->where('to_id', $to_id)
                ->where('remedy_order_id', $order_remedy_id)
                ->orderBy('created_at', 'DESC')
                ->get();
        }

        // Check if messages exist and update seen status
        if ($messages->isNotEmpty()) {
            $messageIds = $messages->pluck('id');
            DB::table('ch_messages')
                ->whereIn('id', $messageIds)
                ->update(['seen' => 1]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'No messages found',
            ]);
        }

        // Retrieve user details for from_id and to_id
        $ms = DB::table('users')
            ->where('id', $from_id)
            ->first();
        $ts = DB::table('users')
            ->where('id', $to_id)
            ->first();

        // Validate users
        if (!$ms || !$ts) {
            return response()->json([
                'status' => false,
                'message' => 'User not found',
            ]);
        }

        // Ensure the receiver has a device token
        if (!$ts->device_token) {
            return response()->json([
                'status' => false,
                'message' => 'Recipient has no device token',
            ]);
        }

        // Prepare the FCM notification data
        $messageData = [
            'message' => [
                'token' => $ts->device_token,
                'notification' => [
                    'title' => $ms->display_name ?? $ms->name,
                ],
                'data' => [
                    'id' => (string) $ms->id,
                    'type' => "seen-status",
                ],
            ],
        ];

        // Send FCM notification based on user type
        if ($ms->user_type == 1) {
            $customerFCMService = new CustomerFCMService();
            $customerFCMService->sendMessage($messageData);
        } else {
            $astrologerFCMService = new AstrologerFCMService();
            $astrologerFCMService->sendMessage($messageData);
        }

        // Return success response
        return response()->json([
            'status' => true,
            'message' => 'Seen status updated and notification sent',
        ]);
    }

    public function waitlistStatusAction(Request $request)
    {
        $user_id = $request->id;
        User::where('id', $user_id)->update(['is_waitlist' => 1]);
        return response()->json([
            'status' => true,
        ]);
    }

    //customer app login and registration
    public function generateCustomerOTP2(Request $request)
    {
        $newUser2 = User::where('mobile', $request->mobile)
            ->where('user_type', 2)
            ->first();

        if ($newUser2 == null) {
            $rules = [
                'mobile' => 'required|numeric|digits:10',
                'device_token' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            $query = User::where('mobile', $request->mobile)
                ->where('user_type', 2)
                ->first();
            if ($query === null) {
                $user = [
                    'mobile' => $request->mobile,
                    'device_token' => $request->device_token,
                    'user_type' => 2,
                    'status' => 1,
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ];

                $user_id = DB::table('users')->insertGetId($user);
                $customer = User::where('mobile', $request->mobile)
                    ->where('id', $user_id)
                    ->first();
                $cust = [
                    'id' => '',
                    'user_id' => '',
                    'image' => '',
                    'gender' => '',
                    'dob' => '',
                    'dob_place' => '',
                    'current_address' => '',
                    'dob_time' => '',
                    'address' => '',
                    'pincode' => '',
                ];
                $user3 = [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'image' => $customer->avatar,
                    'mobile' => $customer->mobile,
                    'user_type' => $customer->user_type,
                    'status' => $customer->status,
                    'is_complete' => $customer->is_complete,
                    'device_token' => $customer->device_token,
                    'customer' => $cust,
                ];
                return response()->json([
                    'status' => true,
                    'data' => $user3,
                    'message' => ' Customer Registered successfully!',
                ]);
            } else {
                if ($query->is_complete === '1') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Mobile Number is Already Customer Registered and Complete!',
                    ]);
                } else {
                    $cust3 = [
                        'id' => '',
                        'user_id' => '',
                        'image' => '',
                        'gender' => '',
                        'dob' => '',
                        'dob_place' => '',
                        'current_address' => '',
                        'dob_time' => '',
                        'address' => '',
                        'pincode' => '',
                    ];
                    $user2 = [
                        'id' => $query->id,
                        'name' => $query->name,
                        'image' => $query->avatar,
                        'mobile' => $query->mobile,
                        'user_type' => $query->user_type,
                        'status' => $query->status,
                        'is_complete' => $query->is_complete,
                        'device_token' => $query->device_token,
                        'customer' => $cust3,
                    ];
                    return response()->json([
                        'status' => true,
                        'data' => $user2,
                        'message' => ' Customer Register successfully!',
                    ]);
                }
            }
        } else {
            $user = User::where('mobile', $request->mobile)->update([
                'device_token' => $request->device_token,
            ]);

            $loggedInUser = User::Where('mobile', $request->mobile)
                ->Where('user_type', 2)
                ->with('customer')
                ->first();
            // dd($request->all());
            // if ($loggedInUser != null) {
            //     if ($loggedInUser->avatar != null && file_exists( public_path() . '/uploads/customer/' . $loggedInUser->avatar )) {
            //         $loggedInUser->avatar = url('uploads/customer/'.$loggedInUser->avatar);
            //       } else {
            //         $loggedInUser->avatar = url('uploads/customer/avatar.png');
            //     }
            // }
            if ($loggedInUser) {
                // if ($loggedInUser->is_complete === '1') {

                $cust4 = [
                    'id' => '',
                    'user_id' => '',
                    'image' => '',
                    'gender' => '',
                    'dob' => '',
                    'dob_place' => '',
                    'current_address' => '',
                    'dob_time' => '',
                    'address' => '',
                    'pincode' => '',
                ];
                $user = [
                    'id' => $loggedInUser->id,
                    'name' => $loggedInUser->name,
                    'image' => $loggedInUser->avatar,
                    'mobile' => $loggedInUser->mobile,
                    'user_type' => $loggedInUser->user_type,
                    'status' => $loggedInUser->status,
                    'is_complete' => $loggedInUser->is_complete,
                    'device_token' => $loggedInUser->device_token,
                    'customer' => $loggedInUser->customer == null ? $cust4 : $loggedInUser->customer,
                ];
                return response()->json([
                    'status' => true,
                    'data' => $user,
                ]);
            }
        }

        return response()->json([
            'status' => false,
            'message' => 'Not Registered or Incomplete Registration!',
        ]);
        // }
    }
    public function generateOTP2(Request $request)
    {
        if ($request->type == 'signup') {
            $rules = [
                'email' => 'required_if:type,==,signup',
                'name' => 'required_if:type,==,signup',
                'mobile' => 'required|numeric|digits:10',
                'device_token' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            $query = User::where('mobile', $request->mobile)
                ->where('user_type', 1)
                ->first();
            if ($query == null) {
                $user = [
                    'name' => $request->name,
                    'email' => $request->email,
                    'mobile' => $request->mobile,
                    'device_token' => $request->device_token,
                    'user_type' => 1,
                    'status' => 1,
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ];

                $user_id = DB::table('users')->insertGetId($user);
                $tokenNumber = '100' . $user_id;
                $update_id = DB::table('users')
                    ->where('id', $user_id)
                    ->update([
                        'token_number' => $tokenNumber,
                    ]);
                // SMS API
                $newUser = User::where('mobile', $request->mobile)
                    ->where('id', $user_id)
                    ->where('user_type', 1)
                    ->first();

                return response()->json([
                    'status' => true,
                    'data' => $newUser,
                    'message' => 'Registered successfully!',
                ]);
            } else {
                if ($query->is_complete === '1') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Mobile Number is Already Registered and Complete!',
                    ]);
                } else {
                    return response()->json([
                        'status' => true,
                        'data' => $query,
                        'message' => 'Register successfully!',
                    ]);
                }
            }
        }

        if ($request->type == 'login') {
            $user = User::where('mobile', $request->mobile)->update([
                'device_token' => $request->device_token,
            ]);

            $loggedInUser = User::Where('mobile', $request->mobile)
                ->with('astrologer')
                ->first();

            if ($loggedInUser != null) {
                if ($loggedInUser->avatar != null && file_exists(public_path() . '/uploads/astrologer/' . $loggedInUser->avatar)) {
                    $loggedInUser->avatar = url('uploads/astrologer/' . $loggedInUser->avatar);
                } else {
                    $loggedInUser->avatar = url('uploads/customer/avatar.png');
                }
            }
            if ($loggedInUser) {
                if ($loggedInUser->is_complete === '1') {
                    return response()->json([
                        'status' => true,
                        'data' => $loggedInUser,
                    ]);
                }
            }

            return response()->json([
                'status' => false,
                'message' => 'Not Registered or Incomplete Registration!',
            ]);
        }
    }

    public function logout(Request $request)
    {
        if ($request->isMethod('post')) {
            // dd($request->all());
            try {
                $rules = [
                    'id' => 'required',
                ];

                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('id');

                $token = $request->user()->currentAccessToken();
                // dd($id);
                $token->delete();
                $logout = User::Where('id', $id)->Update([
                    'device_token' => "",
                ]);
                // dd($logout);
                if ($logout) {
                    return response()->json([
                        'status' => true,
                    ]);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Unauthenticated',
                    ]);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function token_check(Request $request)
    {
        try {
            // $rules = [
            //     'user_id' => 'required',
            // ];

            // $validation = Validator::make($request->all(), $rules);

            // if ($validation->fails()) {
            //     return response()->json([
            //         'status' => false,
            //         'errors' => $validation->errors()
            //     ]);
            // }
            // $user_id = $request->input('user_id');
            // if($user_id == 0){
            //     return response()->json(['status' => true, 'message' => 'Geust Person.']);
            // }

            // $user = DB::table('personal_access_tokens')->where('tokenable_id',$user_id)->first();
            return response()->json(['status' => true, 'message' => 'Authorized Person.']);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'An unexpected error occurred. Please try again later.']);
        }
    }

    public function SendMessage(SendMessageRequest $request)
    {
        if ($request->to == auth("sanctum")->user()->name) {
            return response()->json(['message' => "You cannot send message to yourself"]);
        }

        $OtherUserId = User::where("name", $request->to)->first()->id;
        $collection = $this->IsTherePreviousChat($OtherUserId, auth("sanctum")->user()->id);

        if ($collection == false) {
            $chat = Chat::create([
                'user_id' => auth("sanctum")->user()->id,
            ]);
        }
        $message = Message::create([
            'from_user' => auth("sanctum")->user()->id,
            'to_user' => $OtherUserId,
            'content' => $request->message,
            'chat_id' => $collection == false ? $chat->id : $collection[0]->chat_id,
        ]);

        broadcast(new SendMessageEvent($message->toArray()))->toOthers();
    }
    // public function createPusher(Request $request):JsonResponse
    // {
    //     // dd($request->all());
    //     // default variables
    //     $error = (object)[
    //         'status' => 0,
    //         'message' => null
    //     ];
    //     $attachment = null;
    //     $attachment_title = null;

    //     // if there is attachment [file]
    //     if ($request->hasFile('attachment')) {
    //         // allowed extensions
    //         $allowed_images = Chatify::getAllowedImages();
    //         $allowed_files  = Chatify::getAllowedFiles();
    //         $allowed        = array_merge($allowed_images, $allowed_files);

    //         $file = $request->file('attachment');
    //         // check file size
    //         if ($file->getSize() < Chatify::getMaxUploadSize()) {
    //             if (in_array(strtolower($file->extension()), $allowed)) {
    //                 // get attachment name
    //                 $attachment_title = $file->getClientOriginalName();
    //                 // upload attachment and store the new name
    //                 $attachment = Str::uuid() . "." . $file->extension();
    //                 $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
    //             } else {
    //                 $error->status = 1;
    //                 $error->message = "File extension not allowed!";
    //             }
    //         } else {
    //             $error->status = 1;
    //             $error->message = "File size you are trying to upload is too large!";
    //         }
    //     }

    //     if (!$error->status) {
    //         $message = Chatify::newMessage([
    //             'from_id' => $request->input('from_id'),
    //             'to_id' => $request->input('to_id'),
    //             'body' => $request->input('body'),
    //                 'attachment' => ($attachment) ? json_encode([
    //                 'new_name' => $attachment,
    //                 'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
    //                 'type' => 'image', // Assuming the attachment type is always 'image'
    //             ]) : null,
    //         ]);

    //         if ($request->input('from_id') != $request->input('to_id')) {
    //             // Check if the message is empty and assign a default value if necessary
    //             $messageContent = $request->input('body');

    //             // Initialize attachment object
    //             $attachment = new \stdClass();

    //             // Decode the JSON attachment data if available
    //             if ($message->attachment) {
    //                 $attachmentData = json_decode($message->attachment);

    //                 // Assign attachment data if available
    //                 $attachment->file = isset($attachmentData->new_name) ? $attachmentData->new_name : null;
    //                 $attachment->title = isset($attachmentData->old_name) ? $attachmentData->old_name : null;
    //                 $attachment->type = isset($attachmentData->type) ? $attachmentData->type : null;
    //             }
    //             // $reference_id = $request->input('reference_id');
    //             $a = [
    //                 'id' => $message->id,
    //                 'chat_id' => Str::uuid()->toString(),  // Cast UUID to string
    //                 'from_id' => $request->input('from_id'),
    //                 'to_id' => $request->input('to_id'),
    //                 'message' => $messageContent,
    //                 'attachment' => $attachment,
    //                 'reference_id' => $request->input('reference_id') ?? "",
    //                 'chat_info_id' => $request->input('chat_info_id'),
    //                 'timeAgo' => "1 second ago",
    //                 'created_at' => date('Y-m-d H:i:s'),
    //                 'isSender' => true,
    //                 'seen' => ""
    //             ];

    //             if(isset($a['attachment']->file)){
    //                 $chat_image = url('chatify/download/' . $a['attachment']->file);;
    //             }else{
    //                 $chat_image = "";
    //             }

    //             SendMessage::dispatch($a);
    //             Chatify::push("private-chatify." . $request->input('to_id'), 'messaging', [
    //                 'from_id' => $request->input('from_id'),
    //                 'to_id' => $request->input('to_id'),
    //                 'message' => Chatify::messageCard($a, true)
    //             ]);

    //             $ms1 = DB::table('ch_messages')->where('from_id',$request->input('from_id'))->where('to_id',$request->input('to_id'))->orderBy('created_at', 'DESC')->first();

    //             DB::table('ch_messages')->where('id',$ms1->id)
    //             ->update([
    //                 'chat_id' =>$a['chat_id'],
    //                 'reference_id' =>$request->input('reference_id'),
    //                 'chat_info_id' =>$request->input('chat_info_id'),
    //             ]);

    //         }
    //     }

    //     return Response::json([
    //         'status' => '200',
    //         'error' => $error,
    //         'chatId' => $a['chat_id'],
    //         'message' => Chatify::messageCard(@$a),
    //         'tempID' => $request['temporaryMsgId'],
    //     ]);
    // }

    public function delete(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'id' => 'required',
                    'user_type' => 'required',
                ];

                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('id');
                $user_type = $request->input('user_type');
                Communication::where('user_id', $id)
                    ->where('order_count', '!=', 1)
                    ->delete();
                LiveCommunication::where('user_id', $id)
                    ->where('order_count', '!=', 1)
                    ->delete();
                $delete = User::where('id', $id)
                    ->where('user_type', $user_type)
                    ->update(['status' => 2, 'deleted_at' => date('Y-m-d H:i:s')]);
                if ($delete) {
                    return response()->json([
                        'status' => true,
                    ]);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Unauthenticated',
                    ]);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                // // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function deviceTokenUpdate(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $rules = [
                    'id' => 'required',
                    'device_token' => 'required',
                ];

                $validation = Validator::make($request->all(), $rules);

                if ($validation->fails()) {
                    return response()->json([
                        'status' => false,
                        'errors' => $validation->errors(),
                    ]);
                }
                $id = $request->input('id');
                $device_token = $request->input('device_token');
                $delete = User::where('id', $id)->update(['device_token' => $device_token]);
                if ($delete) {
                    return response()->json([
                        'status' => true,
                    ]);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'Unauthenticated',
                    ]);
                }
            } catch (\Exception $e) {
                // Log the exception for debugging
                // // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }
    // public function delete2(Request $request)
    // {
    //     $user_id = $request->id;
    //     $user = User::find($user_id);
    //         // dd($user_id);
    //     if($user){
    //         Astrologer::where('user_id', $user_id)->delete();
    //         $user->delete();
    //         return response()->json([
    //             'success' => true,
    //             // 'message' => 'User and associated Astrologer deleted successfully.'
    //         ]);
    //     }else{
    //         return response()->json([
    //             'success' => false,
    //             // 'message' => 'User and associated Astrologer deleted successfully.'
    //         ]);
    //     }
    // }
}
