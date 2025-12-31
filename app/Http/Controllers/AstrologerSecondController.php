<?php

namespace App\Http\Controllers;
use App\Models\Notification;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\Skill;
use App\Models\State;
use App\Models\City;
use App\Models\Language;
use App\Models\Category;
use App\Models\Qualification;
use App\Models\Follower;
use App\Models\Income;
use App\Models\Review;
use App\Models\Customer;
use Illuminate\Http\Request;
use App\Models\Gift;
use App\Models\Recharge;
use App\Models\Performance;
use App\Models\Product;
use App\Models\WalletAstrologer;
use App\Models\Notice;
use App\Models\Wallet;
use App\Models\Unavailability;
use App\Models\Availability;
use App\Models\BookSession;
use App\Models\ScheduleEvent;
use App\Models\AutomatedMessage;
use App\Models\AsrtologerRemedy;
use Carbon\Carbon;
use App\Models\TrainigCategory;
use App\Models\TrainingReel;
use App\Models\Communication;
use App\Models\AstroProduct;
use App\Models\PaymentSuccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Dompdf;
use Log;
use Illuminate\Support\Collection;
use App\Models\ProductPooja;
use App\Models\ReelWatchAstrologer;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Response;
use App\Models\AstrologerGallery;
use App\Models\AstrologerBankDetail;
use App\Models\AstrologerNextOnlineTime;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Support\Facades\Request as FacadesRequest;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
use App\Mail\PaySlipMail;
use Illuminate\Support\Facades\Mail;
class AstrologerSecondController extends Controller
{
    public function AstrologerFollowerList(Request $request)
    {
        $astrologer_id = $request->input('astrologer_id');

        $followers = Follower::where('astrologer_id', $astrologer_id)
            ->where('status', 1)
            ->orderBy('id', 'DESC')
            ->get();

        $followerDetails = [];

        foreach ($followers as $follower) {
            $user = User::where('id', $follower->customer_id)
                ->where('status', 1)
                ->where('user_type', 2)
                ->select('id', 'name', 'avatar', 'user_type', 'display_name')
                ->with([
                    'customer' => function ($query) {
                        $query->select('id', 'user_id', 'gender', 'dob', 'dob_place', 'dob_time', 'current_address', 'address', 'pincode');
                    },
                ])
                ->first();

            if ($user) {
                $follower1 = Follower::where('customer_id', $follower->customer_id)
                    ->where('astrologer_id', $astrologer_id)
                    ->where('status', 1)
                    ->first();

                $user->create_at = $follower1->created_at;
                if ($follower1) {
                    $followerDetails[] = $user;
                }
            }
        }

        return response()->json([
            'status' => true,
            'followerDetails' => $followerDetails, // Return followerDetails array
        ]);
    }

    // public function astrologerRemedy(Request $request)
    // {
    //     $orderID = $request->input('order_id');
    //     // Check for valid types
    //     if(($request->type != 'paid')  && ($request->type != 'free')){
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid items type'
    //         ]);
    //     }

    //     // Validation rules
    //     $rules = [
    //         'image' => 'required|array|max:5',
    //         'image.*' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
    //         'image' => 'required_if:type,==,paid',
    //         'image' => 'required_if:type,==,free',
    //     ];

    //     $validation = Validator::make($request->all(), $rules);

    //     if ($validation->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'errors' => $validation->errors()
    //         ]);
    //     }

    //     // Handling different types
    //     if (($request->type == 'free') && ($request->type2 == 'own')) {

    //         if ($request->hasFile('image')) {
    //             $destination_path = public_path('/uploads/product/');
    //             if (!File::exists($destination_path)) {
    //                 File::makeDirectory($destination_path, $mode = 0777, true, true);
    //             }

    //             $chose_point = [];

    //             foreach ($request->file('image') as $file) {
    //                 $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                 $file->move($destination_path, $imageName);
    //                 $chose_point[] =  $imageName;
    //             }

    //             $json_array = json_encode($chose_point);
    //         }
    //         $numImages = count(json_decode($json_array));
    //         if ($numImages > 5) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Only a maximum of 5 images are allowed.'
    //             ]);
    //         }
    //         $AstrologerRemdey = new AstroProduct();
    //         $AstrologerRemdey->image =  $json_array;
    //         $AstrologerRemdey->astrologer_id = $request->astrologer_id;
    //         $AstrologerRemdey->user_id = $request->user_id;
    //         $AstrologerRemdey->type = $request->type .' '. $request->type2;
    //         $AstrologerRemdey->product_name = $request->product_name;
    //         $AstrologerRemdey->description = $request->description;
    //         $AstrologerRemdey->suggested_astro_id = $request->suggested_astro_id;
    //         $AstrologerRemdey->order_id = $orderID;
    //         // $AstrologerRemdey->status = 1;
    //         $AstrologerRemdey->save();
    //         $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemdey->id)->first();
    //         if ($AstrologerRemedyFetch->image != null) {
    //             $images = json_decode($AstrologerRemedyFetch->image);
    //             $img_arr = [];
    //             if ($images !== null) {
    //                 foreach ($images as $image1) {
    //                     if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
    //                         $img_arr[] =  url('uploads/product/' . $image1);
    //                     }
    //                 }
    //             }
    //             $AstrologerRemedyFetch->image = $img_arr;
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'data' => $AstrologerRemedyFetch,
    //             'message' => 'Data inserted successfully'
    //         ]);
    //     } elseif(($request->type == 'paid') && ($request->type2 == 'mall')){
    //         if ($request->hasFile('image')) {
    //             $destination_path = public_path('/uploads/product/');
    //             if (!File::exists($destination_path)) {
    //                 File::makeDirectory($destination_path, $mode = 0777, true, true);
    //             }

    //             $chose_point = [];

    //             foreach ($request->file('image') as $file) {
    //                 $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                 $file->move($destination_path, $imageName);
    //                 $chose_point[] =  $imageName;
    //             }

    //             $json_array = json_encode($chose_point);
    //         }
    //         $numImages = count(json_decode($json_array));
    //         if ($numImages > 5) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Only a maximum of 5 images are allowed.'
    //             ]);
    //         }

    //         $product = Product::Where('id',$request->product_name)->first();

    //         if($product==null)
    //         {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Select product is wrong'
    //             ]);
    //         }

    //         $price = $product->price;
    //         // dd(  $price);
    //         $AstrologerRemdey = new AstroProduct();
    //         $AstrologerRemdey->astrologer_id = $request->astrologer_id;
    //         $AstrologerRemdey->user_id = $request->user_id;
    //         $AstrologerRemdey->image =  $json_array;
    //         $AstrologerRemdey->type =$request->type .' '. $request->type2;
    //         $AstrologerRemdey->category_id = $request->category;
    //         $AstrologerRemdey->product_id = $request->product_name;
    //         $AstrologerRemdey->suggested_astro_id = $request->suggested_astro_id;
    //         $AstrologerRemdey->description = $request->description;
    //         $AstrologerRemdey->price = $price;
    //         // $AstrologerRemdey->status = 1;
    //         $AstrologerRemdey->order_id = $orderID;
    //         $AstrologerRemdey->save();
    //         $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemdey->id)->first();
    //         if ($AstrologerRemedyFetch->image != null) {
    //             $images = json_decode($AstrologerRemedyFetch->image);
    //             $img_arr = [];
    //             if ($images !== null) {
    //                 foreach ($images as $image1) {
    //                     if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
    //                         $img_arr[] =  url('uploads/product/' . $image1);
    //                     }
    //                 }
    //             }
    //             $AstrologerRemedyFetch->image = $img_arr;
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'data' => $AstrologerRemedyFetch,
    //             'message' => 'Data inserted successfully'
    //         ]);
    //     }elseif(($request->type == 'paid') && ($request->type2 == 'own')){
    //         if ($request->hasFile('image')) {
    //             $destination_path = public_path('/uploads/product/');
    //             if (!File::exists($destination_path)) {
    //                 File::makeDirectory($destination_path, $mode = 0777, true, true);
    //             }

    //             $chose_point = [];

    //             foreach ($request->file('image') as $file) {
    //                 $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                 $file->move($destination_path, $imageName);
    //                 $chose_point[] =  $imageName;
    //             }

    //             $json_array = json_encode($chose_point);
    //             // dd( $json_array);
    //         }
    //         $numImages = count(json_decode($json_array));
    //         if ($numImages > 5) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Only a maximum of 5 images are allowed.'
    //             ]);
    //         }
    //         $decodedArray = json_decode($json_array, true);

    //         $firstImage= array();
    //         $firstImage[] = $decodedArray[0];
    //         // dd($arr);
    //         $AstrologerRemdey = new Product();

    //         if (!empty($json_array)) {
    //             $AstrologerRemdey->image = json_encode($firstImage); // Assigning only the first image
    //         }

    //         $AstrologerRemdey->astrologer_id = $request->astrologer_id;
    //         $AstrologerRemdey->category = $request->category;
    //         $AstrologerRemdey->title = $request->product_name;
    //         $AstrologerRemdey->status = 1;
    //         $AstrologerRemdey->price = $request->price;
    //         $AstrologerRemdey->save();

    //         $AstrologerRemdey1 = new AstroProduct();
    //         $AstrologerRemdey1->astrologer_id = $request->astrologer_id;
    //         $AstrologerRemdey1->user_id = $request->user_id;
    //         $AstrologerRemdey1->image =  $json_array;
    //         $AstrologerRemdey1->product_id =  $AstrologerRemdey->id;
    //         $AstrologerRemdey1->suggested_astro_id = $request->suggested_astro_id;
    //         $AstrologerRemdey1->type = $request->type .' '. $request->type2;
    //         $AstrologerRemdey1->category_id = $request->category;
    //         $AstrologerRemdey1->description = $request->description;
    //         $AstrologerRemdey1->price = $request->price;
    //         // $AstrologerRemdey1->status = 1;
    //         $AstrologerRemdey1->order_id = $orderID;
    //         $AstrologerRemdey1->save();

    //         // $AstroProduct = AstroProduct::Where('id',$AstrologerRemdey1->id)->first();
    //         // // dd($AstroProduct);
    //         // $paddingLength = ($AstroProduct->id < 10) ? 11 : 10;
    //         // AstroProduct::where('id', $AstroProduct->id)->update([
    //         //         'order_id' => str_pad($AstroProduct->id, 1 + $paddingLength, '0', STR_PAD_LEFT),
    //         //     ]);

    //         $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemdey1->id)->first();
    //         if ($AstrologerRemedyFetch->image != null) {
    //             $images = json_decode($AstrologerRemedyFetch->image);
    //             $img_arr = [];
    //             if ($images !== null) {
    //                 foreach ($images as $image1) {
    //                     if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
    //                         $img_arr[] =  url('uploads/product/' . $image1);
    //                     }
    //                 }
    //             }
    //             $AstrologerRemedyFetch->image = $img_arr;
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'data' => $AstrologerRemedyFetch,
    //             'message' => 'Data inserted successfully'
    //         ]);
    //     }
    //     else{

    //         return response()->json([
    //             'status' => false,
    //             'data' => array(),
    //             'message' => 'Oops something went wrong'
    //         ]);
    //     }
    // }
    public function astrologerRemedy2(Request $request)
    {
        $orderID = $request->input('order_id');

        // Check for valid types
        if ($request->type != 'paid' && $request->type != 'free') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid items type',
            ]);
        }

        // Validation rules
        $rules = [
            'image' => 'nullable|array|max:5', // Make image nullable
            'image.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048', // Individual image validation
        ];

        // Conditional rules based on type
        if ($request->type === 'paid' || $request->type === 'free') {
            $rules['image'] = 'nullable|array|max:5'; // Require images if type is paid or free
        }

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        // Initialize json_array for later use
        $json_array = null;

        // Handling different types
        if ($request->type == 'free' && $request->type2 == 'own') {
            if ($request->hasFile('image')) {
                $destination_path = public_path('/uploads/product/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }

                $chose_point = [];
                foreach ($request->file('image') as $file) {
                    $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                    $file->move($destination_path, $imageName);
                    $chose_point[] = $imageName;
                }

                $json_array = json_encode($chose_point);
            }

            // Check if json_array is not null before counting
            if ($json_array !== null) {
                $numImages = count(json_decode($json_array));
                if ($numImages > 5) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Only a maximum of 5 images are allowed.',
                    ]);
                }
            }

            $AstrologerRemedy = new AstroProduct();
            $AstrologerRemedy->image = $json_array;
            $AstrologerRemedy->astrologer_id = $request->astrologer_id;
            $AstrologerRemedy->user_id = $request->user_id;
            $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
            $AstrologerRemedy->product_name = $request->product_name;
            $AstrologerRemedy->description = $request->description;
            $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
            $AstrologerRemedy->order_id = $orderID;
            $AstrologerRemedy->save();

            $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
            if ($AstrologerRemedyFetch->image != null) {
                $images = json_decode($AstrologerRemedyFetch->image);
                $img_arr = [];
                if ($images !== null) {
                    foreach ($images as $image1) {
                        if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
                            $img_arr[] = url('uploads/product/' . $image1);
                        }
                    }
                }
                $AstrologerRemedyFetch->image = $img_arr;
            }

            return response()->json([
                'status' => true,
                'data' => $AstrologerRemedyFetch,
                'message' => 'Data inserted successfully',
            ]);
        } elseif ($request->type == 'paid' && $request->type2 == 'mall') {
            if ($request->hasFile('image')) {
                $destination_path = public_path('/uploads/product/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }

                $chose_point = [];
                foreach ($request->file('image') as $file) {
                    $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                    $file->move($destination_path, $imageName);
                    $chose_point[] = $imageName;
                }

                $json_array = json_encode($chose_point);
            }

            // Check if json_array is not null before counting
            if ($json_array !== null) {
                $numImages = count(json_decode($json_array));
                if ($numImages > 5) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Only a maximum of 5 images are allowed.',
                    ]);
                }
            }

            $product = Product::where('id', $request->product_name)->first();
            if ($product == null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Select product is wrong',
                ]);
            }

            $price = $product->price;

            $AstrologerRemedy = new AstroProduct();
            $AstrologerRemedy->astrologer_id = $request->astrologer_id;
            $AstrologerRemedy->user_id = $request->user_id;
            $AstrologerRemedy->image = $json_array;
            $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
            $AstrologerRemedy->category_id = $request->category;
            $AstrologerRemedy->product_id = $request->product_name;
            $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
            $AstrologerRemedy->description = $request->description;
            $AstrologerRemedy->price = $price;
            $AstrologerRemedy->order_id = $orderID;
            $AstrologerRemedy->save();

            $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
            if ($AstrologerRemedyFetch->image != null) {
                $images = json_decode($AstrologerRemedyFetch->image);
                $img_arr = [];
                if ($images !== null) {
                    foreach ($images as $image1) {
                        if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
                            $img_arr[] = url('uploads/product/' . $image1);
                        }
                    }
                }
                $AstrologerRemedyFetch->image = $img_arr;
            }

            return response()->json([
                'status' => true,
                'data' => $AstrologerRemedyFetch,
                'message' => 'Data inserted successfully',
            ]);
        } elseif ($request->type == 'paid' && $request->type2 == 'own') {
            // dd('hhh',$request->price);
            if ($request->hasFile('image')) {
                $destination_path = public_path('/uploads/product/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, $mode = 0777, true, true);
                }

                $chose_point = [];
                foreach ($request->file('image') as $file) {
                    $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                    $file->move($destination_path, $imageName);
                    $chose_point[] = $imageName;
                }

                $json_array = json_encode($chose_point);
            }

            // Check if json_array is not null before counting
            if ($json_array !== null) {
                $numImages = count(json_decode($json_array));
                if ($numImages > 5) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Only a maximum of 5 images are allowed.',
                    ]);
                }
            }

            $decodedArray = json_decode($json_array, true);
            $firstImage = [];
            if (!empty($decodedArray)) {
                $firstImage[] = $decodedArray[0];
            }

            $AstrologerRemedy = new Product();
            if (!empty($json_array)) {
                $AstrologerRemedy->image = json_encode($firstImage); // Assigning only the first image
            }

            $AstrologerRemedy->astrologer_id = $request->astrologer_id;
            $AstrologerRemedy->category = $request->category;
            $AstrologerRemedy->title = $request->product_name;
            $AstrologerRemedy->status = 1;
            $AstrologerRemedy->price = $request->price;
            $AstrologerRemedy->save();

            $AstrologerRemedy1 = new AstroProduct();
            $AstrologerRemedy1->astrologer_id = $request->astrologer_id;
            $AstrologerRemedy1->user_id = $request->user_id;
            $AstrologerRemedy1->product_id = $AstrologerRemedy->id;
            $AstrologerRemedy1->type = $request->type . ' ' . $request->type2;
            $AstrologerRemedy1->suggested_astro_id = $request->suggested_astro_id;
            $AstrologerRemedy1->description = $request->description;
            $AstrologerRemedy1->order_id = $orderID;
            $AstrologerRemedy1->price = $request->price;
            $AstrologerRemedy1->save();

            return response()->json([
                'status' => true,
                'message' => 'Data inserted successfully',
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Invalid type or type2',
            ]);
        }
    }

    public function astrologerRemedy(Request $request)
    {
        $orderID = $request->input('order_id');

        // Check for valid types
        if ($request->type != 'paid' && $request->type != 'free') {
            return response()->json([
                'status' => false,
                'message' => 'Invalid items type',
            ]);
        }

        // Validation rules
        $rules = [
            'image' => 'nullable|array|max:5', // Make image nullable
            'image.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048', // Individual image validation
        ];

        // Conditional rules based on type
        if ($request->type === 'paid' || $request->type === 'free') {
            $rules['image'] = 'nullable|array|max:5'; // Require images if type is paid or free
        }

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        // Initialize json_array for later use
        $json_array = null;

        // Handling different types
        if ($request->type == 'free' && $request->type2 == 'own') {
            if ($request->suggested_type == 1) {
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product_pooja/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, 0777, true, true);
                    }

                    $chosen_points = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chosen_points[] = $imageName;
                    }

                    // Check if more than 5 images are uploaded
                    if (count($chosen_points) > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }

                    // Convert array to a single string separated by a custom delimiter (e.g., "|")
                    $images_string = implode(',', $chosen_points);
                }

                $dataPooja = [
                    'customer_id' => $request->user_id,
                    'astrologer_id' => $request->astrologer_id,
                    // 'poojas_id' =>  $request->pooja_id,
                    // 'pooja_time' => $request->pooja_time,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID,
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    'pooja_name' => $request->product_name,
                    'image' => $images_string ?? "",
                    'created_at' => now(),
                ];
                $orderPoojas = DB::table('order_poojas')->insert($dataPooja);

                $AstrologerRemedyFetch = DB::table('order_poojas')
                    ->where('id', $orderPoojas->id)
                    ->first();
                if ($AstrologerRemedyFetch->image != null) {
                    $images = json_decode($AstrologerRemedyFetch->image);
                    $img_arr = [];
                    if ($images !== null) {
                        foreach ($images as $image1) {
                            if (isset($image1) && file_exists(public_path('uploads/product_pooja/' . $image1))) {
                                $img_arr[] = url('uploads/product_pooja/' . $image1);
                            }
                        }
                    }
                    $AstrologerRemedyFetch->image = $img_arr;
                }
            } elseif ($request->suggested_type == 2) {
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, $mode = 0777, true, true);
                    }

                    $chose_point = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chose_point[] = $imageName;
                    }

                    $json_array = json_encode($chose_point);
                }

                // Check if json_array is not null before counting
                if ($json_array !== null) {
                    $numImages = count(json_decode($json_array));
                    if ($numImages > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }
                }

                $AstrologerRemedy = new AstroProduct();
                $AstrologerRemedy->image = $json_array;
                $AstrologerRemedy->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy->user_id = $request->user_id;
                $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
                $AstrologerRemedy->product_name = $request->product_name;
                $AstrologerRemedy->description = $request->description;
                $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
                $AstrologerRemedy->order_id = $orderID;
                $AstrologerRemedy->save();

                $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
                if ($AstrologerRemedyFetch->image != null) {
                    $images = json_decode($AstrologerRemedyFetch->image);
                    $img_arr = [];
                    if ($images !== null) {
                        foreach ($images as $image1) {
                            if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
                                $img_arr[] = url('uploads/product/' . $image1);
                            }
                        }
                    }
                    $AstrologerRemedyFetch->image = $img_arr;
                }
            } elseif ($request->suggested_type == 3) {
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, $mode = 0777, true, true);
                    }

                    $chose_point = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chose_point[] = $imageName;
                    }

                    $json_array = json_encode($chose_point);
                }

                // Check if json_array is not null before counting
                if ($json_array !== null) {
                    $numImages = count(json_decode($json_array));
                    if ($numImages > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }
                }

                $AstrologerRemedy = new AstroProduct();
                $AstrologerRemedy->image = $json_array;
                $AstrologerRemedy->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy->user_id = $request->user_id;
                $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
                $AstrologerRemedy->product_name = $request->product_name;
                $AstrologerRemedy->description = $request->description;
                $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
                $AstrologerRemedy->order_id = $orderID;
                $AstrologerRemedy->save();

                $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
                if ($AstrologerRemedyFetch->image != null) {
                    $images = json_decode($AstrologerRemedyFetch->image);
                    $img_arr = [];
                    if ($images !== null) {
                        foreach ($images as $image1) {
                            if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
                                $img_arr[] = url('uploads/product/' . $image1);
                            }
                        }
                    }
                    $AstrologerRemedyFetch->image = $img_arr;
                }
            }

            return response()->json([
                'status' => true,
                'data' => $AstrologerRemedyFetch,
                'message' => 'Data inserted successfully',
            ]);
        } elseif ($request->type == 'paid' && $request->type2 == 'mall') {
            if ($request->suggested_type == 1) {
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product_pooja/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, 0777, true, true);
                    }

                    $chosen_points = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chosen_points[] = $imageName;
                    }

                    // Check if more than 5 images are uploaded
                    if (count($chosen_points) > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }

                    // Convert array to a single string separated by a custom delimiter (e.g., "|")
                    $images_string = implode(',', $chosen_points);
                }

                $product = ProductPooja::where('id', $request->product_name)->first();
                if ($product == null) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Select pooja is wrong',
                    ]);
                }

                // $price = $product->price;

                $dataPooja = [
                    'customer_id' => $request->user_id,
                    'astrologer_id' => $request->astrologer_id,
                    'poojas_id' => $request->product_name,
                    'pooja_time' => $product->time,
                    'price' => "",
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID,
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    'product_name' => $request->product_name,
                    'image' => $images_string ?? "",
                    'category_id' => $request->category,
                    'created_at' => now(),
                ];
                $AstrologerPooja = DB::table('order_poojas')->insertGetId($dataPooja);
                $AstrologerRemedyFetch = DB::table('order_poojas')
                    ->where('id', $AstrologerPooja)
                    ->first();
                if ($AstrologerRemedyFetch && $AstrologerRemedyFetch->image != null) {
                    // Assuming images are stored as a single string separated by "|"
                    $images = explode(',', $AstrologerRemedyFetch->image);
                    $img_arr = [];

                    foreach ($images as $image) {
                        $image = trim($image); // Remove any extra spaces
                        if ($image && file_exists(public_path('uploads/product_pooja/' . $image))) {
                            $img_arr[] = url('uploads/product_pooja/' . $image);
                        }
                    }

                    // Update the `image` attribute to contain URLs instead of filenames
                    $AstrologerRemedyFetch->image = $img_arr;
                }
            } elseif ($request->suggested_type == 2) {
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, $mode = 0777, true, true);
                    }

                    $chose_point = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chose_point[] = $imageName;
                    }

                    $json_array = json_encode($chose_point);
                }

                // Check if json_array is not null before counting
                if ($json_array !== null) {
                    $numImages = count(json_decode($json_array));
                    if ($numImages > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }
                }

                $product = Product::where('id', $request->product_name)->first();
                if ($product == null) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Select Remedy is wrong',
                    ]);
                }

                $price = $product->price;

                $AstrologerRemedy = new AstroProduct();
                $AstrologerRemedy->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy->user_id = $request->user_id;
                $AstrologerRemedy->image = $json_array;
                $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
                $AstrologerRemedy->category_id = $request->category;
                $AstrologerRemedy->product_id = $request->product_name;
                $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
                $AstrologerRemedy->description = $request->description;
                $AstrologerRemedy->price = $price;
                $AstrologerRemedy->order_id = $orderID;
                $AstrologerRemedy->save();

                $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
                if ($AstrologerRemedyFetch->image != null) {
                    $images = json_decode($AstrologerRemedyFetch->image);
                    $img_arr = [];
                    if ($images !== null) {
                        foreach ($images as $image1) {
                            if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
                                $img_arr[] = url('uploads/product/' . $image1);
                            }
                        }
                    }
                    $AstrologerRemedyFetch->image = $img_arr;
                }
            } elseif ($request->suggested_type == 3) {
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, $mode = 0777, true, true);
                    }

                    $chose_point = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chose_point[] = $imageName;
                    }

                    $json_array = json_encode($chose_point);
                }

                // Check if json_array is not null before counting
                if ($json_array !== null) {
                    $numImages = count(json_decode($json_array));
                    if ($numImages > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }
                }

                $product = Product::where('id', $request->product_name)->first();
                if ($product == null) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Select product is wrong',
                    ]);
                }

                $price = $product->price;

                $AstrologerRemedy = new AstroProduct();
                $AstrologerRemedy->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy->user_id = $request->user_id;
                $AstrologerRemedy->image = $json_array;
                $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
                $AstrologerRemedy->category_id = $request->category;
                $AstrologerRemedy->product_id = $request->product_name;
                $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
                $AstrologerRemedy->description = $request->description;
                $AstrologerRemedy->price = $price;
                $AstrologerRemedy->order_id = $orderID;
                $AstrologerRemedy->save();

                $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
                if ($AstrologerRemedyFetch->image != null) {
                    $images = json_decode($AstrologerRemedyFetch->image);
                    $img_arr = [];
                    if ($images !== null) {
                        foreach ($images as $image1) {
                            if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
                                $img_arr[] = url('uploads/product/' . $image1);
                            }
                        }
                    }
                    $AstrologerRemedyFetch->image = $img_arr;
                }
            }
            return response()->json([
                'status' => true,
                'data' => $AstrologerRemedyFetch,
                'message' => 'Data inserted successfully',
            ]);
        } elseif ($request->type == 'paid' && $request->type2 == 'own') {
            if ($request->suggested_type == 1) {
                // dd('adfkahsf');
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product_pooja/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, 0777, true, true);
                    }

                    $chosen_points = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chosen_points[] = $imageName;
                    }

                    // Check if more than 5 images are uploaded
                    if (count($chosen_points) > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }

                    // Convert array to a single string separated by a custom delimiter (e.g., "|")
                    $images_string = implode(',', $chosen_points);
                }
                $chose_point = [];

                if ($request->has('price') && is_array($request->price) && count($request->price) > 0) {
                    foreach ($request->price as $key => $value) {
                        // Ensure all required fields are set to avoid null access errors
                        $chose_point[] = [
                            'price' => $request->price[$key] ?? null,
                            'price_description' => null,
                            'price_title' => null,
                            'price_discount' => null,
                        ];
                    }
                }

                $json_array = json_encode($chose_point);

                $AstrologerRemedy = new ProductPooja();
                $AstrologerRemedy->image = $images_string ?? "";
                $AstrologerRemedy->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy->category = $request->category;
                // $AstrologerRemedy->time = $request->time ??"";
                $AstrologerRemedy->type = 'suggested';
                $AstrologerRemedy->title = $request->product_name;
                $AstrologerRemedy->description = $request->description;
                $AstrologerRemedy->status = 1;
                $AstrologerRemedy->price = count($chose_point) > 0 ? $json_array : null;
                $AstrologerRemedy->save();

                // Prepare data for inserting into the table
                $dataPooja = [
                    'customer_id' => $request->user_id,
                    'astrologer_id' => $request->astrologer_id,
                    'poojas_id' => $AstrologerRemedy->id,
                    // 'pooja_time' => $request->time ??"",
                    // 'price' => $request->price,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID ?? '', // Ensure $orderID is defined or set a default
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    // 'product_name' => $request->product_name,
                    'image' => $images_string ?? "", // Full list of images or empty JSON array
                    'category_id' => $request->category,
                    'created_at' => now(),
                ];

                // Insert data into `order_poojas` table and get the inserted ID
                $Astrologerpooja1 = DB::table('order_poojas')->insertGetId($dataPooja);

                // Optionally, update `image` field with only the first image if needed
                if (!empty($firstImage)) {
                    DB::table('order_poojas')
                        ->where('id', $Astrologerpooja1)
                        ->update(['image' => json_encode($firstImage)]);
                }

                $AstrologerRemedyFetch = DB::table('order_poojas')
                    ->where('id', $Astrologerpooja1)
                    ->first();
                if ($AstrologerRemedyFetch && $AstrologerRemedyFetch->image != null) {
                    // Assuming images are stored as a single string separated by "|"
                    $images = explode(',', $AstrologerRemedyFetch->image);
                    $img_arr = [];

                    foreach ($images as $image) {
                        $image = trim($image); // Remove any extra spaces
                        if ($image && file_exists(public_path('uploads/product_pooja/' . $image))) {
                            $img_arr[] = url('uploads/product_pooja/' . $image);
                        }
                    }

                    // Update the `image` attribute to contain URLs instead of filenames
                    $AstrologerRemedyFetch->image = $img_arr;
                }
            } elseif ($request->suggested_type == 2) {
                // dd('dfhasjdhfajskfhkja');
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, $mode = 0777, true, true);
                    }

                    $chose_point = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chose_point[] = $imageName;
                    }

                    $json_array = json_encode($chose_point);
                }

                // Check if json_array is not null before counting
                if ($json_array !== null) {
                    $numImages = count(json_decode($json_array));
                    if ($numImages > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }
                }

                $decodedArray = json_decode($json_array, true);
                $firstImage = [];
                if (!empty($decodedArray)) {
                    $firstImage[] = $decodedArray[0];
                }

                $AstrologerRemedy = new Product();
                if (!empty($json_array)) {
                    $AstrologerRemedy->image = json_encode($firstImage); // Assigning only the first image
                }
                $AstrologerRemedy->type = 'suggested';
                $AstrologerRemedy->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy->category = $request->category;
                $AstrologerRemedy->title = $request->product_name;
                $AstrologerRemedy->status = 1;
                $AstrologerRemedy->price = $request->price;
                $AstrologerRemedy->save();

                // Prepare data for inserting into the table
                $AstrologerRemedy12 = [
                    'user_id' => $request->user_id,
                    'astrologer_id' => $request->astrologer_id,
                    'product_id' => $AstrologerRemedy->id,
                    // 'pooja_time' => $request->time,
                    'price' => $request->price,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID ?? '', // Ensure $orderID is defined or set a default
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    // 'product_name' => $request->product_name,
                    'image' => $images_string ?? "", // Full list of images or empty JSON array
                    'category_id' => $request->category,
                    'created_at' => now(),
                ];

                // dd(   $AstrologerRemedy12);
                // Insert data into `order_poojas` table and get the inserted ID
                $AstrologerRemedy1 = AstroProduct::insertGetId($AstrologerRemedy12);

                // $AstrologerRemedy1 = new AstroProduct();
                // $AstrologerRemedy1->astrologer_id = $request->astrologer_id;
                // $AstrologerRemedy1->user_id = $request->user_id;
                // $AstrologerRemedy1->product_id = $AstrologerRemedy->id;
                // $AstrologerRemedy1->type = $request->type . ' ' . $request->type2;
                // $AstrologerRemedy1->suggested_astro_id = $request->suggested_astro_id;
                // $AstrologerRemedy1->description = $request->description;
                // $AstrologerRemedy1->order_id = $orderID;
                // $AstrologerRemedy1->price = $request->price;
                // $AstrologerRemedy1->save();
            } elseif ($request->suggested_type == 3) {
                // dd($request->all());
                if ($request->hasFile('image')) {
                    $destination_path = public_path('/uploads/product/');
                    if (!File::exists($destination_path)) {
                        File::makeDirectory($destination_path, $mode = 0777, true, true);
                    }

                    $chose_point = [];
                    foreach ($request->file('image') as $file) {
                        $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
                        $file->move($destination_path, $imageName);
                        $chose_point[] = $imageName;
                    }

                    $json_array = json_encode($chose_point);
                }

                // Check if json_array is not null before counting
                if ($json_array !== null) {
                    $numImages = count(json_decode($json_array));
                    if ($numImages > 5) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Only a maximum of 5 images are allowed.',
                        ]);
                    }
                }

                $decodedArray = json_decode($json_array, true);
                $firstImage = [];
                if (!empty($decodedArray)) {
                    $firstImage[] = $decodedArray[0];
                }

                $AstrologerRemedy = new Product();
                if (!empty($json_array)) {
                    $AstrologerRemedy->image = json_encode($firstImage); // Assigning only the first image
                }

                $AstrologerRemedy->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy->category = $request->category;
                $AstrologerRemedy->title = $request->product_name;
                $AstrologerRemedy->status = 1;
                $AstrologerRemedy->price = $request->price;
                $AstrologerRemedy->save();

                $AstrologerRemedy1 = new AstroProduct();
                $AstrologerRemedy1->astrologer_id = $request->astrologer_id;
                $AstrologerRemedy1->user_id = $request->user_id;
                $AstrologerRemedy1->product_id = $AstrologerRemedy->id;
                $AstrologerRemedy1->type = $request->type . ' ' . $request->type2;
                $AstrologerRemedy1->suggested_astro_id = $request->suggested_astro_id;
                $AstrologerRemedy1->description = $request->description;
                $AstrologerRemedy1->order_id = $orderID;
                $AstrologerRemedy1->price = $request->price;
                $AstrologerRemedy1->save();
            }
            return response()->json([
                'status' => true,
                'message' => 'Data inserted successfully',
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Invalid type or type2',
            ]);
        }
    }

    // public function astrologerRemedy(Request $request)
    // {
    //     $orderID = $request->input('order_id');

    //     // Check for valid types
    //     if (($request->type != 'paid') && ($request->type != 'free')) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid items type'
    //         ]);
    //     }

    //     // Validation rules
    //     $rules = [
    //         'image' => 'nullable|array|max:5', // Make image nullable
    //         'image.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048', // Individual image validation
    //     ];

    //     // Conditional rules based on type
    //     if ($request->type === 'paid' || $request->type === 'free') {
    //         $rules['image'] = 'nullable|array|max:5'; // Require images if type is paid or free
    //     }

    //     $validation = Validator::make($request->all(), $rules);

    //     if ($validation->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'errors' => $validation->errors()
    //         ]);
    //     }

    //     // Initialize json_array for later use
    //     $json_array = null;

    //     // Handling different types
    //     if (($request->type == 'free') && ($request->type2 == 'own')) {
    //         if ($request->suggested_type == 1) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product_pooja/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $dataPooja = [
    //                 'customer_id' => $request->user_id,
    //                 'astrologer_id' => $request->astrologer_id,
    //                 // 'poojas_id' =>  $request->pooja_id,
    //                 // 'pooja_time' => $request->pooja_time,
    //                 'suggested_astro_id' => $request->suggested_astro_id,
    //                 'order_id' => $orderID,
    //                 'type' => $request->type . ' ' . $request->type2,
    //                 'description' => $request->description,
    //                 'pooja_name' => $request->product_name,
    //                 'image' => $json_array,
    //             ];
    //             $orderPoojas = DB::table('order_poojas')->insert($dataPooja);

    //             $AstrologerRemedyFetch = DB::table('order_poojas')->where('id', $orderPoojas->id)->first();
    //             if ($AstrologerRemedyFetch->image != null) {
    //                 $images = json_decode($AstrologerRemedyFetch->image);
    //                 $img_arr = [];
    //                 if ($images !== null) {
    //                     foreach ($images as $image1) {
    //                         if (isset($image1) && file_exists(public_path('uploads/product_pooja/' . $image1))) {
    //                             $img_arr[] = url('uploads/product_pooja/' . $image1);
    //                         }
    //                     }
    //                 }
    //                 $AstrologerRemedyFetch->image = $img_arr;
    //             }
    //         } elseif ($request->suggested_type ==2) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $AstrologerRemedy = new AstroProduct();
    //             $AstrologerRemedy->image = $json_array;
    //             $AstrologerRemedy->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy->user_id = $request->user_id;
    //             $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
    //             $AstrologerRemedy->product_name = $request->product_name;
    //             $AstrologerRemedy->description = $request->description;
    //             $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
    //             $AstrologerRemedy->order_id = $orderID;
    //             $AstrologerRemedy->save();

    //             $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
    //             if ($AstrologerRemedyFetch->image != null) {
    //                 $images = json_decode($AstrologerRemedyFetch->image);
    //                 $img_arr = [];
    //                 if ($images !== null) {
    //                     foreach ($images as $image1) {
    //                         if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
    //                             $img_arr[] = url('uploads/product/' . $image1);
    //                         }
    //                     }
    //                 }
    //                 $AstrologerRemedyFetch->image = $img_arr;
    //             }
    //         } elseif ($request->suggested_type == 3) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $AstrologerRemedy = new AstroProduct();
    //             $AstrologerRemedy->image = $json_array;
    //             $AstrologerRemedy->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy->user_id = $request->user_id;
    //             $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
    //             $AstrologerRemedy->product_name = $request->product_name;
    //             $AstrologerRemedy->description = $request->description;
    //             $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
    //             $AstrologerRemedy->order_id = $orderID;
    //             $AstrologerRemedy->save();

    //             $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
    //             if ($AstrologerRemedyFetch->image != null) {
    //                 $images = json_decode($AstrologerRemedyFetch->image);
    //                 $img_arr = [];
    //                 if ($images !== null) {
    //                     foreach ($images as $image1) {
    //                         if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
    //                             $img_arr[] = url('uploads/product/' . $image1);
    //                         }
    //                     }
    //                 }
    //                 $AstrologerRemedyFetch->image = $img_arr;
    //             }
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'data' => $AstrologerRemedyFetch,
    //             'message' => 'Data inserted successfully'
    //         ]);
    //     } elseif (($request->type == 'paid') && ($request->type2 == 'mall')) {
    //         if ($request->suggested_type == 1) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product_pooja/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $product = ProductPooja::where('id', $request->product_name)->first();
    //             if ($product == null) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'Select product is wrong'
    //                 ]);
    //             }

    //             // $price = $product->price;

    //             $dataPooja = [
    //                 'customer_id' => $request->user_id,
    //                 'astrologer_id' => $request->astrologer_id,
    //                 'poojas_id' => $request->product_name,
    //                 'pooja_time' => $request->time,
    //                 'price' => "",
    //                 'suggested_astro_id' => $request->suggested_astro_id,
    //                 'order_id' => $orderID,
    //                 'type' => $request->type . ' ' . $request->type2,
    //                 'description' => $request->description,
    //                 'product_name' => $request->product_name,
    //                 'image' => $json_array,
    //                 'category_id' => $request->category,
    //             ];
    //             $AstrologerPooja = DB::table('order_poojas')->insertGetId($dataPooja);

    //             $AstrologerRemedyFetch = DB::table('order_poojas')->where('id', $AstrologerPooja)->first();
    //             if ($AstrologerRemedyFetch->image != null) {
    //                 $images = json_decode($AstrologerRemedyFetch->image);
    //                 $img_arr = [];
    //                 if ($images !== null) {
    //                     foreach ($images as $image1) {
    //                         if (isset($image1) && file_exists(public_path('uploads/product_pooja/' . $image1))) {
    //                             $img_arr[] = url('uploads/product_pooja/' . $image1);
    //                         }
    //                     }
    //                 }
    //                 $AstrologerRemedyFetch->image = $img_arr;
    //             }

    //         } elseif ($request->suggested_type == 2) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $product = Product::where('id', $request->product_name)->first();
    //             if ($product == null) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'Select product is wrong'
    //                 ]);
    //             }

    //             $price = $product->price;

    //             $AstrologerRemedy = new AstroProduct();
    //             $AstrologerRemedy->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy->user_id = $request->user_id;
    //             $AstrologerRemedy->image = $json_array;
    //             $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
    //             $AstrologerRemedy->category_id = $request->category;
    //             $AstrologerRemedy->product_id = $request->product_name;
    //             $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
    //             $AstrologerRemedy->description = $request->description;
    //             $AstrologerRemedy->price = $price;
    //             $AstrologerRemedy->order_id = $orderID;
    //             $AstrologerRemedy->save();

    //             $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
    //             if ($AstrologerRemedyFetch->image != null) {
    //                 $images = json_decode($AstrologerRemedyFetch->image);
    //                 $img_arr = [];
    //                 if ($images !== null) {
    //                     foreach ($images as $image1) {
    //                         if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
    //                             $img_arr[] = url('uploads/product/' . $image1);
    //                         }
    //                     }
    //                 }
    //                 $AstrologerRemedyFetch->image = $img_arr;
    //             }
    //         } elseif ($request->suggested_type = 3) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $product = Product::where('id', $request->product_name)->first();
    //             if ($product == null) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'Select product is wrong'
    //                 ]);
    //             }

    //             $price = $product->price;

    //             $AstrologerRemedy = new AstroProduct();
    //             $AstrologerRemedy->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy->user_id = $request->user_id;
    //             $AstrologerRemedy->image = $json_array;
    //             $AstrologerRemedy->type = $request->type . ' ' . $request->type2;
    //             $AstrologerRemedy->category_id = $request->category;
    //             $AstrologerRemedy->product_id = $request->product_name;
    //             $AstrologerRemedy->suggested_astro_id = $request->suggested_astro_id;
    //             $AstrologerRemedy->description = $request->description;
    //             $AstrologerRemedy->price = $price;
    //             $AstrologerRemedy->order_id = $orderID;
    //             $AstrologerRemedy->save();

    //             $AstrologerRemedyFetch = AstroProduct::where('id', $AstrologerRemedy->id)->first();
    //             if ($AstrologerRemedyFetch->image != null) {
    //                 $images = json_decode($AstrologerRemedyFetch->image);
    //                 $img_arr = [];
    //                 if ($images !== null) {
    //                     foreach ($images as $image1) {
    //                         if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
    //                             $img_arr[] = url('uploads/product/' . $image1);
    //                         }
    //                     }
    //                 }
    //                 $AstrologerRemedyFetch->image = $img_arr;
    //             }
    //         }
    //         return response()->json([
    //             'status' => true,
    //             'data' => $AstrologerRemedyFetch,
    //             'message' => 'Data inserted successfully'
    //         ]);
    //     } elseif (($request->type == 'paid') && ($request->type2 == 'own')) {
    //         // dd('hhh',$request->price);

    //         if ($request->suggested_type = 1) {
    //             // if ($request->hasFile('image')) {
    //             //     $destination_path = public_path('/uploads/product_pooja/');
    //             //     if (!File::exists($destination_path)) {
    //             //         File::makeDirectory($destination_path, $mode = 0777, true, true);
    //             //     }

    //             //     $chose_point = [];
    //             //     foreach ($request->file('image') as $file) {
    //             //         $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //             //         $file->move($destination_path, $imageName);
    //             //         $chose_point[] = $imageName;
    //             //     }

    //             //     $json_array = json_encode($chose_point);
    //             // }

    //             // // Check if json_array is not null before counting
    //             // if ($json_array !== null) {
    //             //     $numImages = count(json_decode($json_array));
    //             //     if ($numImages > 5) {
    //             //         return response()->json([
    //             //             'status' => false,
    //             //             'message' => 'Only a maximum of 5 images are allowed.'
    //             //         ]);
    //             //     }
    //             // }

    //             // $decodedArray = json_decode($json_array, true);
    //             // $firstImage = [];
    //             // if (!empty($decodedArray)) {
    //             //     $firstImage[] = $decodedArray[0];
    //             // }

    //             // $AstrologerRemedy =DB::table('order_poojas');
    //             // if (!empty($json_array)) {
    //             //     $AstrologerRemedy->image = json_encode($firstImage); // Assigning only the first image
    //             // }

    //             // $AstrologerRemedy->astrologer_id = $request->astrologer_id;
    //             // $AstrologerRemedy->category = $request->category;
    //             // $AstrologerRemedy->time = $request->time;
    //             // $AstrologerRemedy->title = $request->product_name;
    //             // $AstrologerRemedy->description = $request->description;
    //             // $AstrologerRemedy->status = 1;
    //             // $AstrologerRemedy->price = $request->price;
    //             // $AstrologerRemedy->save();

    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product_pooja/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, 0777, true, true);
    //                 }

    //                 $chosen_points = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chosen_points[] = $imageName;
    //                 }

    //                 // Convert array to JSON
    //                 $json_array = json_encode($chosen_points);

    //                 // Check if more than 5 images were uploaded
    //                 if (count($chosen_points) > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             // Get the first image if available
    //             $firstImage = [];
    //             if (!empty($chosen_points)) {
    //                 $firstImage[] = $chosen_points[0];
    //             }

    //             // Prepare data for inserting into the table
    //             $dataPooja = [
    //                 'customer_id' => $request->user_id,
    //                 'astrologer_id' => $request->astrologer_id,
    //                 'poojas_id' => "",  // Assuming this will be set later
    //                 'pooja_time' => $request->time,
    //                 'price' => $request->price,
    //                 'suggested_astro_id' => $request->suggested_astro_id,
    //                 'order_id' => $orderID ?? '',  // Ensure $orderID is defined or set a default
    //                 'type' => $request->type . ' ' . $request->type2,
    //                 'description' => $request->description,
    //                 'product_name' => $request->product_name,
    //                 'image' => $json_array ?? json_encode([]),  // Full list of images or empty JSON array
    //                 'category_id' => $request->category,
    //             ];

    //             // Insert data into `order_poojas` table and get the inserted ID
    //             $Astrologerpooja1 = DB::table('order_poojas')->insertGetId($dataPooja);

    //             // Optionally, update `image` field with only the first image if needed
    //             if (!empty($firstImage)) {
    //                 DB::table('order_poojas')->where('id', $Astrologerpooja1)->update(['image' => json_encode($firstImage)]);
    //             }

    //             // $dataPooja = [
    //             //     'customer_id' => $request->user_id,
    //             //     'astrologer_id' => $request->astrologer_id,
    //             //     'poojas_id' =>   "",
    //             //     'pooja_time' => $request->pooja_time,
    //             //     'price' => $request->price,
    //             //     'suggested_astro_id' => $request->suggested_astro_id,
    //             //     'order_id' => $orderID,
    //             //     'type' => $request->type . ' ' . $request->type2,
    //             //     'description' =>$request->description,
    //             //     'pooja_time' =>$request->time,
    //             //     'image' =>$json_array,
    //             //     'category_id' =>$request->category,
    //             // ];
    //             // $Astrologerpooja1 = DB::table('order_poojas')->insertGetId($dataPooja);

    //             $AstrologerRemedyFetch = DB::table('order_poojas')->where('id', $Astrologerpooja1)->first();
    //             if ($AstrologerRemedyFetch->image != null) {
    //                 $images = json_decode($AstrologerRemedyFetch->image);
    //                 $img_arr = [];
    //                 if ($images !== null) {
    //                     foreach ($images as $image1) {
    //                         if (isset($image1) && file_exists(public_path('uploads/product_pooja/' . $image1))) {
    //                             $img_arr[] = url('uploads/product_pooja/' . $image1);
    //                         }
    //                     }
    //                 }
    //                 $AstrologerRemedyFetch->image = $img_arr;
    //             }

    //         } elseif ($request->suggested_type = 2) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $decodedArray = json_decode($json_array, true);
    //             $firstImage = [];
    //             if (!empty($decodedArray)) {
    //                 $firstImage[] = $decodedArray[0];
    //             }

    //             $AstrologerRemedy = new Product();
    //             if (!empty($json_array)) {
    //                 $AstrologerRemedy->image = json_encode($firstImage); // Assigning only the first image
    //             }

    //             $AstrologerRemedy->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy->category = $request->category;
    //             $AstrologerRemedy->title = $request->product_name;
    //             $AstrologerRemedy->status = 1;
    //             $AstrologerRemedy->price = $request->price;
    //             $AstrologerRemedy->save();

    //             $AstrologerRemedy1 = new AstroProduct();
    //             $AstrologerRemedy1->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy1->user_id = $request->user_id;
    //             $AstrologerRemedy1->product_id = $AstrologerRemedy->id;
    //             $AstrologerRemedy1->type = $request->type . ' ' . $request->type2;
    //             $AstrologerRemedy1->suggested_astro_id = $request->suggested_astro_id;
    //             $AstrologerRemedy1->description = $request->description;
    //             $AstrologerRemedy1->order_id = $orderID;
    //             $AstrologerRemedy1->price = $request->price;
    //             $AstrologerRemedy1->save();

    //         } elseif ($request->suggested_type = 3) {
    //             if ($request->hasFile('image')) {
    //                 $destination_path = public_path('/uploads/product/');
    //                 if (!File::exists($destination_path)) {
    //                     File::makeDirectory($destination_path, $mode = 0777, true, true);
    //                 }

    //                 $chose_point = [];
    //                 foreach ($request->file('image') as $file) {
    //                     $imageName = date('YmdHis') . mt_rand(100, 999) . '.' . $file->getClientOriginalExtension();
    //                     $file->move($destination_path, $imageName);
    //                     $chose_point[] = $imageName;
    //                 }

    //                 $json_array = json_encode($chose_point);
    //             }

    //             // Check if json_array is not null before counting
    //             if ($json_array !== null) {
    //                 $numImages = count(json_decode($json_array));
    //                 if ($numImages > 5) {
    //                     return response()->json([
    //                         'status' => false,
    //                         'message' => 'Only a maximum of 5 images are allowed.'
    //                     ]);
    //                 }
    //             }

    //             $decodedArray = json_decode($json_array, true);
    //             $firstImage = [];
    //             if (!empty($decodedArray)) {
    //                 $firstImage[] = $decodedArray[0];
    //             }

    //             $AstrologerRemedy = new Product();
    //             if (!empty($json_array)) {
    //                 $AstrologerRemedy->image = json_encode($firstImage); // Assigning only the first image
    //             }

    //             $AstrologerRemedy->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy->category = $request->category;
    //             $AstrologerRemedy->title = $request->product_name;
    //             $AstrologerRemedy->status = 1;
    //             $AstrologerRemedy->price = $request->price;
    //             $AstrologerRemedy->save();

    //             $AstrologerRemedy1 = new AstroProduct();
    //             $AstrologerRemedy1->astrologer_id = $request->astrologer_id;
    //             $AstrologerRemedy1->user_id = $request->user_id;
    //             $AstrologerRemedy1->product_id = $AstrologerRemedy->id;
    //             $AstrologerRemedy1->type = $request->type . ' ' . $request->type2;
    //             $AstrologerRemedy1->suggested_astro_id = $request->suggested_astro_id;
    //             $AstrologerRemedy1->description = $request->description;
    //             $AstrologerRemedy1->order_id = $orderID;
    //             $AstrologerRemedy1->price = $request->price;
    //             $AstrologerRemedy1->save();

    //         }
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Data inserted successfully'
    //         ]);
    //     } else {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid type or type2'
    //         ]);
    //     }
    // }
    public function automatedMessage(Request $request)
    {
        $rules = [
            'user_id' => 'required',
            'question' => 'required',
            'answer' => 'required',

        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors()
            ]);
        }
        $userID = $request->input('user_id');
        $id = $request->input('id');
        $question = $request->input('question');
        $answer = $request->input('answer');
        $user = User::find($userID);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User id not found']);
        }
        $automatedMessage = AutomatedMessage::where('id', $id)->first();

        if ($automatedMessage) {
            // If an automated message already exists, update it
            $automatedMessage->question = $question;
            $automatedMessage->answer = $answer;
            $automatedMessage->save();

            return response()->json([
                'status' => true,
                'message' => 'Automated message updated successfully',
                'data' => $automatedMessage,
            ]);
        } else {
            // If no automated message exists, create a new one
            $newAutomatedMessage = new AutomatedMessage();
            $newAutomatedMessage->astrologer_id = $userID;
            $newAutomatedMessage->question = $question;
            $newAutomatedMessage->answer = $answer;
            $newAutomatedMessage->save();

            return response()->json([
                'status' => true,
                'message' => 'Automated message added successfully',
                'data' => $newAutomatedMessage,
            ]);
        }
    }
    public function automatedMessageList(Request $request)
    {
        $astrologer_id = $request->input('astrologer_id');
        $automatedMessageList = AutomatedMessage::where('astrologer_id', $astrologer_id)
            ->orderBy('id', 'DESC')
            ->get();
        return response()->json([
            'status' => true,
            'automatedMessageList' => $automatedMessageList
        ]);
    }
    public function selectedMessage(Request $request)
    {
        $id = $request->input('id');
        $selectedMessage = AutomatedMessage::where('id', $id)
            ->update([
                'is_selected' =>1
            ]);
        return response()->json([
            'status' => true
        ]);
    }
    public function automatedMessageDelete(Request $request)
    {
        $id = $request->input('id');
        $automatedMessageList = AutomatedMessage::where('id', $id)
            ->delete();
        return response()->json([
            'status' => true,
            'automatedMessageList' => $automatedMessageList
        ]);
    }


    public function AstrologerBankDetail(Request $request)
    {
        $rules = [
            'user_id' => 'required',
            'account_number' => 'required|confirmed',
            'account_number_confirmation' => 'required',
            'account_holder_name' => 'required',
            'ifsc_code' => 'required',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }

        $userID = $request->input('user_id');
        $account_number = $request->input('account_number');
        $account_holder_name = $request->input('account_holder_name');
        $ifsc_code = $request->input('ifsc_code');
        $bank_name = $request->input('bank_name');

        if ($request->file('image')) {
            $image = $request->file('image');
            $date = date('YmdHis');
            $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
            $random_no = substr($no, 0, 2);
            $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();

            $destination_path = public_path('/uploads/bank/');
            if (!File::exists($destination_path)) {
                File::makeDirectory($destination_path, $mode = 0777, true, true);
            }
            $image->move($destination_path, $final_image_name);
        }
        $user = User::find($userID);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User id not found']);
        }

        // If no automated message exists, create a new one
        $asrtrologerBankDetail = new AstrologerBankDetail();
        $asrtrologerBankDetail->astrologer_id = $userID;
        $asrtrologerBankDetail->bank_name = $bank_name;
        $asrtrologerBankDetail->account_number = $account_number;
        $asrtrologerBankDetail->ifsc_code = $ifsc_code;
        $asrtrologerBankDetail->account_holder_name = $account_holder_name;
        $asrtrologerBankDetail->image = !empty($final_image_name) ? $final_image_name : '';
        $asrtrologerBankDetail->save();

        return response()->json([
            'status' => true,
            'message' => 'Asrtrologer Bank Detail added Successfully',
            'data' => $asrtrologerBankDetail,
        ]);
    }
    public function AstrologerBankDetailList(Request $request)
    {
        $user_id = $request->input('user_id');
        $asrtrologerBankDetailList = AstrologerBankDetail::where('astrologer_id', $user_id)
            ->orderBy('id', 'DESC')
            ->get();
        foreach ($asrtrologerBankDetailList as $asrtrologerBank) {
            if ($asrtrologerBank->image != null && file_exists(public_path() . '/uploads/bank/' . $asrtrologerBank->image)) {
                $asrtrologerBank->image = url('uploads/bank/' . $asrtrologerBank->image);
            }
        }
        return response()->json([
            'status' => true,
            'asrtrologerBankDetailList' => $asrtrologerBankDetailList,
        ]);
    }

    // public function AstrologerdashboardRankList(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //             try {
    //             $user_id = $request->input('astrologer_id');

    //             $startOfYear = date('Y-01-01 00:00:00'); // First day of the current year
    //             $endOfYear = date('Y-12-31 23:59:59');   // Last day of the current year

    //             $startOfMonth = date('Y-m-01 00:00:00'); // First day of the current month
    //             $endOfMonth = date('Y-m-t 23:59:59');    // Last day of the current month

    //             $monday = strtotime('monday this week');
    //             $sunday = strtotime('sunday this week');

    //             // Convert timestamps to MySQL date format
    //             $startOfWeek = date('Y-m-d H:i:s', $monday);
    //             $endOfWeek = date('Y-m-d H:i:s', $sunday);

    //             // Query to get earnings from astrologers within the current week and rank them
    //             $earningsByAstrologer = DB::table('wallets')
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
    //                 ->whereNotNull('customer_d_id')
    //                 ->whereNotNull('astrologer_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->get();

    //             $earningsByAstrologer2 = Wallet::where('astrologer_id', $user_id)
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
    //                 ->whereNotNull('customer_d_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->first();

    //             $earningsByAstrologerLifeTime = DB::table('wallets')
    //             ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //             ->where('astrologer_id', $user_id)
    //             ->whereNotNull('customer_d_id')
    //             ->groupBy('astrologer_id') // Include astrologer_id in GROUP BY clause
    //             ->first();
    //         // Query to get earnings from astrologers within the current month for the specific astrologer
    //         $earningsByAstrologerMonthly2 = DB::table('wallets')
    //             ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //             ->where('astrologer_id', $user_id)
    //             ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
    //             ->whereNotNull('customer_d_id')
    //             ->groupBy('astrologer_id') // Include astrologer_id in GROUP BY clause
    //             ->first();

    //             $payAvailableBalance = ($earningsByAstrologerLifeTime->earnings ?? 0) / 2;

    //             // Apply 10% TDS and 2.5% PGW charge
    //             $tdsCharge = $payAvailableBalance * 0.10;
    //             $payTdsCharge = $payAvailableBalance - $tdsCharge;
    //             $pgsCharge = $payTdsCharge * 0.025;
    //             $payPgsCharge = $payTdsCharge - $pgsCharge;
    //             // $payAvailableBalance = $payAvailableBalance - $tdsCharge - $pgwCharge;

    //             // Ensure minimum value (for demonstration, set it to 0 if it goes negative)
    //             $payAvailableBalance = max($payAvailableBalance, 0);
    //             // if ($earningsByAstrologerLifeTime) {
    //             //     $payAvailableBalance = $earningsByAstrologerLifeTime->earnings / 2;
    //             // } else {
    //             //     $payAvailableBalance = 0;
    //             // }
    //             $earningsByAstrologerList = [];
    //             // You can then iterate over $earningsByAstrologer to display or use the data
    //             foreach ($earningsByAstrologer as $key => $earning) {

    //                 $earningsByAstrologer1 = [
    //                     'astrologerId' => $earning->astrologer_id,
    //                     'earnings' => $earning->earnings,
    //                     'rank'   => $key + 1,
    //                 ];

    //                 if ($user_id == $earning->astrologer_id) {
    //                     $earningsByAstrologer2['rank'] = $key + 1;
    //                 } else {
    //                     $earningsByAstrologer23 = [
    //                         'astrologer_id' => $earningsByAstrologer2->astrologer_id ?? "",
    //                         'earnings' => (string)$earningsByAstrologer2->earnings ?? "",
    //                         'rank'   => (string) $earningsByAstrologer2['rank'] ?? "",
    //                     ];
    //                 }

    //                 $earningsByAstrologerList[] = $earningsByAstrologer1;
    //             }
    //                 if($earningsByAstrologerMonthly2 != null && isset($earningsByAstrologerMonthly2->earnings) ){
    //                     $earningsByAstrologerMonthly2->earnings = "$earningsByAstrologerMonthly2->earnings";
    //                 }
    //                 if($earningsByAstrologerLifeTime != null && isset($earningsByAstrologerLifeTime->earnings) ){
    //                     $earningsByAstrologerLifeTime->earnings = "$earningsByAstrologerLifeTime->earnings";
    //                 }
    //             return response()->json([
    //                 'status' => true,
    //                 // 'earningsByAstrologerYearly' => $earningsByAstrologerYearly2 ?? (object) [],
    //                 'tdsCharge' => (string) $tdsCharge,
    //                 'payTdsCharge' => (string)$payTdsCharge,
    //                 'pgsCharge' => (string) $pgsCharge,
    //                 'payPgsCharge' => (string)$payPgsCharge,
    //                 'payAvailableBalance' => (string) $payAvailableBalance,
    //                 'availableBalance' => $earningsByAstrologerLifeTime ?? (object)[],
    //                 'earningsByAstrologerLifeTime' => $earningsByAstrologerLifeTime ?? (object) [],
    //                 'earningsByAstrologerMonthly' =>$earningsByAstrologerMonthly2 ?? (object) [],
    //                 'earningsByAstrologerWeekly' => $earningsByAstrologer23  ?? (object) [],
    //             ]);

    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     }
    // }
    // public function AstrologerdashboardRankList(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $user_id = $request->input('astrologer_id');

    //             // Define date ranges
    //             $startOfYear = date('Y-01-01 00:00:00');
    //             $endOfYear = date('Y-12-31 23:59:59');
    //             $startOfMonth = date('Y-m-01 00:00:00');
    //             $endOfMonth = date('Y-m-t 23:59:59');
    //             $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week'));
    //             $endOfWeek = date('Y-m-d 23:59:59', strtotime('sunday this week'));

    //             // Get earnings by astrologer within the current week and rank them
    //             $earningsByAstrologer = DB::table('wallets')
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
    //                 ->whereNotNull('customer_d_id')
    //                 ->whereNotNull('astrologer_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->get();

    //             // Get earnings for the specific astrologer within the current week
    //             $earningsByAstrologer2 = Wallet::where('astrologer_id', $user_id)
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
    //                 ->whereNotNull('customer_d_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->first();

    //             // Get lifetime earnings for the specific astrologer
    //             $earningsByAstrologerLifeTime = DB::table('wallets')
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->where('astrologer_id', $user_id)
    //                 ->whereNotNull('customer_d_id')
    //                 ->groupBy('astrologer_id')
    //                 ->first();

    //             // Get monthly earnings for the specific astrologer
    //             $earningsByAstrologerMonthly2 = DB::table('wallets')
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->where('astrologer_id', $user_id)
    //                 ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
    //                 ->whereNotNull('customer_d_id')
    //                 ->groupBy('astrologer_id')
    //                 ->first();

    //             // Calculate available balance
    //             $payAvailableBalance = ($earningsByAstrologerLifeTime->earnings ?? 0) / 2;
    //             $tdsCharge = $payAvailableBalance * 0.10;
    //             $payTdsCharge = $payAvailableBalance - $tdsCharge;
    //             $pgsCharge = $payTdsCharge * 0.025;
    //             $payPgsCharge = $payTdsCharge - $pgsCharge;
    //             $payAvailableBalance = max($payAvailableBalance, 0);

    //             // Prepare earnings list and rank
    //             $earningsByAstrologerList = [];
    //             foreach ($earningsByAstrologer as $key => $earning) {
    //                 $earningsByAstrologerList[] = [
    //                     'astrologerId' => $earning->astrologer_id,
    //                     'earnings' => $earning->earnings,
    //                     'rank' => $key + 1,
    //                 ];
    //                 if ($user_id == $earning->astrologer_id) {
    //                     $earningsByAstrologer2->rank = $key + 1;
    //                 }
    //             }
    //             $earningsByAstrologer2Data = [
    //                 'astrologer_id' => $earningsByAstrologer2->astrologer_id ?? "",
    //                 'earnings' => (string)($earningsByAstrologer2->earnings ?? ""),
    //                 'rank' => (string)($earningsByAstrologer2->rank ?? ""),
    //             ];

    //             if ($earningsByAstrologerMonthly2) {
    //                 $earningsByAstrologerMonthly2->earnings = (string)$earningsByAstrologerMonthly2->earnings;
    //             }

    //             if ($earningsByAstrologerLifeTime) {
    //                 $earningsByAstrologerLifeTime->earnings = (string)$earningsByAstrologerLifeTime->earnings;
    //             }

    //             return response()->json([
    //                 'status' => true,
    //                 'payAvailableBalance' => (string)$payAvailableBalance,
    //                 'tdsCharge' => (string)$tdsCharge,
    //                 'payTdsCharge' => (string)$payTdsCharge,
    //                 'pgsCharge' => (string)$pgsCharge,
    //                 'payPgsCharge' => (string)$payPgsCharge,
    //                 'availableBalance' => $earningsByAstrologerLifeTime ?? (object)[],
    //                 'earningsByAstrologerLifeTime' => $earningsByAstrologerLifeTime ?? (object)[],
    //                 'earningsByAstrologerMonthly' => $earningsByAstrologerMonthly2 ?? (object)[],
    //                 'earningsByAstrologerWeekly' => $earningsByAstrologer2Data,
    //                 // 'rankLifetime' => (string)$lifetimeRank,
    //             ]);
    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getLine()]);
    //         }
    //     }
    // }
    public function AstrologerdashboardRankList(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');

                // Define date ranges
                $startOfYear = date('Y-01-01 00:00:00');
                $endOfYear = date('Y-12-31 23:59:59');
                $startOfMonth = date('Y-m-01 00:00:00');
                $endOfMonth = date('Y-m-t 23:59:59');
                $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week'));
                $endOfWeek = date('Y-m-d 23:59:59', strtotime('sunday this week'));

                // Get weekly earnings by astrologer
                $earningsByAstrologerWeekly = DB::table('wallets')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->whereNotNull('astrologer_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->get();

                // Get earnings for the specific astrologer within the current week
                $earningsByAstrologerWeeklySpecific = Wallet::where('astrologer_id', $user_id)
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->first();

                // Get monthly earnings by astrologer
                $earningsByAstrologerMonthly = DB::table('wallets')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                    ->whereNotNull('customer_d_id')
                    ->whereNotNull('astrologer_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->get();
                // Get earnings for the specific astrologer within the current month
                $earningsByAstrologerMonthlySpecific = Wallet::where('astrologer_id', $user_id)
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                    ->whereNotNull('customer_d_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->first();

                // Get lifetime earnings for the specific astrologer
                $earningsByAstrologerLifeTime = DB::table('wallets')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->where('astrologer_id', $user_id)
                     ->where('payment_type', 'credit')
                    ->whereNotNull('customer_d_id')
                    ->groupBy('astrologer_id')
                    ->first();

                $earningsByAstrologerWeekly23 = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where('payment_type', 'debit')
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->where(function ($query) {
                        $query
                            ->where('is_penalty', 1)
                            ->orWhere('is_miss_call', 1)
                            ->orWhere('is_withdrawal', 1);
                    })
                    ->groupBy('astrologer_id')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->first();

                $earningsByAstrologerMonthly23 = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where('payment_type', 'debit')
                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                    ->whereNotNull('customer_d_id')
                    ->where(function ($query) {
                        $query
                            ->where('is_penalty', 1)
                            ->orWhere('is_miss_call', 1)
                            ->orWhere('is_withdrawal', 1);
                    })
                    ->groupBy('astrologer_id')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->first();

                // $earningsByAstrologerLifeTime23 = Wallet::where('astrologer_id', $user_id)
                // ->where('is_success', 1)
                // ->where('payment_type', 'debit')
                // ->whereNotNull('customer_d_id')
                // ->where(function ($query) {
                //     $query->where('is_penalty', 1)
                //         ->orWhere('is_miss_call', 1)
                //         ->orWhere('is_withdrawal', 1);
                // })
                // ->groupBy('astrologer_id')
                // ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                // ->first();

                // Query to calculate aggregated earnings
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

                $earningsByAstrologerWeeklyList = [];
                foreach ($earningsByAstrologerWeekly as $key => $earning) {
                    $earningsByAstrologerWeeklyList[] = [
                        'astrologerId' => $earning->astrologer_id,
                        'earnings' => $earning->earnings,
                        'rank' => $key + 1,
                    ];
                    if ($user_id == $earning->astrologer_id) {
                        $earningsByAstrologerWeeklySpecific->rank = $key + 1;
                    }
                }
                $ByAstrologerWeekly = $earningsByAstrologerWeeklySpecific->earnings ?? 0;
                $deductionByAstrologerWeekly = $earningsByAstrologerWeekly23->earnings ?? 0;
                $earningsByAstrologerWeeklyData = [
                    'astrologer_id' => $earningsByAstrologerWeeklySpecific->astrologer_id ?? "",
                    'earnings' => (string) ($ByAstrologerWeekly - $deductionByAstrologerWeekly) ?? 0,
                    'rank' => (string) ($earningsByAstrologerWeeklySpecific->rank ?? ""),
                ];

                // Prepare earnings list and rank for monthly
                $earningsByAstrologerMonthlyList = [];
                foreach ($earningsByAstrologerMonthly as $key => $earning) {
                    $earningsByAstrologerMonthlyList[] = [
                        'astrologerId' => $earning->astrologer_id,
                        'earnings' => $earning->earnings,
                        'rank' => $key + 1,
                    ];
                    if ($user_id == $earning->astrologer_id) {
                        $earningsByAstrologerMonthlySpecific->rank = $key + 1;
                    }
                }
                $ByAstrologerMonthly = $earningsByAstrologerMonthlySpecific->earnings ?? 0;
                $deductionByAstrologerMonthly = $earningsByAstrologerMonthly23->earnings ?? 0;
                $earningsByAstrologerMonthlyData = [
                    'astrologer_id' => $earningsByAstrologerMonthlySpecific->astrologer_id ?? "",
                    'earnings' => (string) ($ByAstrologerMonthly - $deductionByAstrologerMonthly) ?? 0,
                    'rank' => (string) ($earningsByAstrologerMonthlySpecific->rank ?? ""),
                ];

                if ($earningsByAstrologerLifeTime) {
                    $earningsByAstrologerLifeTime->earnings = (string) ($earningsByAstrologerLifeTime->earnings ?? 0);
                }
                // if ($earningsByAstrologerLifeTime) {
                //     $earningsByAstrologerLifeTime->earnings = (string) (($earningsByAstrologerLifeTime->earnings -  $earningsByAstrologerLifeTime23->earnings) ?? 0) ;
                // }

                // Safely extract the `earnings` value from the first result
                $availableEarnings = $earningsByAstrologerAvailable2->first()->earnings ?? 0; // Default to 0 if no result
                $lifeTimeEarnings = $earningsByAstrologerLifeTime->earnings ?? 0;
                $totalAvailable = (string) ($lifeTimeEarnings - $availableEarnings);
                // $totalAvailable = round(max($totalAvailable1, 0), 2);
                $response = [
                    'astrologer_id' => $user_id,
                    'earnings' => (string) $totalAvailable ?? 0,
                ];

                // $payAvailableBalance = round(($totalAvailable ?? 0) / 2, 2);
                $payAvailableBalance = round($totalAvailable ?? 0, 2);
                $pgsCharge = round($payAvailableBalance * 0.025, 2);
                $payPgsCharge = round($payAvailableBalance - $pgsCharge, 2);

                $tdsCharge = round($payPgsCharge * 0.1, 2);
                $payTdsCharge = round($payPgsCharge - $tdsCharge, 2);

                // Ensure that the available balance is non-negative
                $payAvailableBalance = round(max($payTdsCharge, 0), 2);
                // $payAvailableBalance = round(max($payAvailableBalance, 0), 2);

                return response()->json([
                    'status' => true,
                    'totalByAstrologerLifeTime' => $earningsByAstrologerLifeTime->earnings ?? 0,
                    'deductionByAstrologerLifeTime' => (string) $availableEarnings ?? 0,
                    'currentAvailableBalance' => (string) $totalAvailable ?? 0,
                    'pgsCharge' => (string) $pgsCharge,
                    'payPgsCharge' => (string) $payPgsCharge,
                    'tdsCharge' => (string) $tdsCharge,
                    'payTdsCharge' => (string) $payTdsCharge,
                    'payAvailableBalance' => (string) $payAvailableBalance ?? 0,
                    'availableBalance' => $response ?? (object) [],
                    'earningsByAstrologerLifeTime' => $earningsByAstrologerLifeTime ?? (object) [],
                    'earningsByAstrologerMonthly' => $earningsByAstrologerMonthlyData,
                    'earningsByAstrologerWeekly' => $earningsByAstrologerWeeklyData,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }
    // public function AstrologerdashboardRankList(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $user_id = $request->input('astrologer_id');

    //             // Define date ranges
    //             $startOfYear = date('Y-01-01 00:00:00');
    //             $endOfYear = date('Y-12-31 23:59:59');
    //             $startOfMonth = date('Y-m-01 00:00:00');
    //             $endOfMonth = date('Y-m-t 23:59:59');
    //             $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week'));
    //             $endOfWeek = date('Y-m-d 23:59:59', strtotime('sunday this week'));

    //             // Get weekly earnings by astrologer
    //             $earningsByAstrologerWeekly = DB::table('wallets')
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
    //                 ->whereNotNull('customer_d_id')
    //                 ->whereNotNull('astrologer_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->get();

    //             // Get monthly earnings by astrologer
    //             $earningsByAstrologerMonthly = DB::table('wallets')
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
    //                 ->whereNotNull('customer_d_id')
    //                 ->whereNotNull('astrologer_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->get();

    //             // Get earnings for the specific astrologer within the current week
    //             $earningsByAstrologerWeeklySpecific = Wallet::where('astrologer_id', $user_id)
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
    //                 ->whereNotNull('customer_d_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->first();

    //             // Get earnings for the specific astrologer within the current month
    //             $earningsByAstrologerMonthlySpecific = Wallet::where('astrologer_id', $user_id)
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
    //                 ->whereNotNull('customer_d_id')
    //                 ->groupBy('astrologer_id')
    //                 ->orderByDesc('earnings')
    //                 ->first();

    //             // Get lifetime earnings for the specific astrologer
    //             $earningsByAstrologerLifeTime = DB::table('wallets')
    //                 ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
    //                 ->where('astrologer_id', $user_id)
    //                 ->whereNotNull('customer_d_id')
    //                 ->groupBy('astrologer_id')
    //                 ->first();

    //             // Calculate available balance
    //             $payAvailableBalance = round(($earningsByAstrologerLifeTime->earnings ?? 0) / 2, 2);

    //             $tdsCharge = round($payAvailableBalance * 0.10, 2);
    //             $payTdsCharge = round($payAvailableBalance - $tdsCharge, 2);

    //             $pgsCharge = round($payTdsCharge * 0.025, 2);
    //             $payPgsCharge = round($payTdsCharge - $pgsCharge, 2);

    //             // Ensure that the available balance is non-negative
    //             $payAvailableBalance = round(max($payAvailableBalance, 0), 2);
    //             // $payAvailableBalance = ($earningsByAstrologerLifeTime->earnings ?? 0) / 2;
    //             // $tdsCharge = $payAvailableBalance * 0.10;
    //             // $payTdsCharge = $payAvailableBalance - $tdsCharge;
    //             // $pgsCharge = $payTdsCharge * 0.025;
    //             // $payPgsCharge = $payTdsCharge - $pgsCharge;
    //             // $payAvailableBalance = max($payAvailableBalance, 0);

    //             // Prepare earnings list and rank for weekly
    //             $earningsByAstrologerWeeklyList = [];
    //             foreach ($earningsByAstrologerWeekly as $key => $earning) {
    //                 $earningsByAstrologerWeeklyList[] = [
    //                     'astrologerId' => $earning->astrologer_id,
    //                     'earnings' => $earning->earnings,
    //                     'rank' => $key + 1,
    //                 ];
    //                 if ($user_id == $earning->astrologer_id) {
    //                     $earningsByAstrologerWeeklySpecific->rank = $key + 1;
    //                 }
    //             }
    //             $earningsByAstrologerWeeklyData = [
    //                 'astrologer_id' => $earningsByAstrologerWeeklySpecific->astrologer_id ?? "",
    //                 'earnings' => (string)($earningsByAstrologerWeeklySpecific->earnings ?? "")/2,
    //                 'rank' => (string)($earningsByAstrologerWeeklySpecific->rank ?? ""),
    //             ];

    //             // Prepare earnings list and rank for monthly
    //             $earningsByAstrologerMonthlyList = [];
    //             foreach ($earningsByAstrologerMonthly as $key => $earning) {
    //                 $earningsByAstrologerMonthlyList[] = [
    //                     'astrologerId' => $earning->astrologer_id,
    //                     'earnings' => $earning->earnings,
    //                     'rank' => $key + 1,
    //                 ];
    //                 if ($user_id == $earning->astrologer_id) {
    //                     $earningsByAstrologerMonthlySpecific->rank = $key + 1;
    //                 }
    //             }
    //             $earningsByAstrologerMonthlyData = [
    //                 'astrologer_id' => $earningsByAstrologerMonthlySpecific->astrologer_id ?? "",
    //                 'earnings' => (string)($earningsByAstrologerMonthlySpecific->earnings ?? "")/2,
    //                 'rank' => (string)($earningsByAstrologerMonthlySpecific->rank ?? ""),
    //             ];

    //             if ($earningsByAstrologerLifeTime) {
    //                 $earningsByAstrologerLifeTime->earnings = (string)$earningsByAstrologerLifeTime->earnings/2;
    //             }

    //             return response()->json([
    //                 'status' => true,
    //                 'payAvailableBalance' => (string)$payAvailableBalance,
    //                 'tdsCharge' => (string)$tdsCharge,
    //                 'payTdsCharge' => (string)$payTdsCharge,
    //                 'pgsCharge' => (string)$pgsCharge,
    //                 'payPgsCharge' => (string)$payPgsCharge,
    //                 'availableBalance' => $payAvailableBalance ?? (object)[],
    //                 'earningsByAstrologerLifeTime' => $earningsByAstrologerLifeTime ?? (object)[],
    //                 'earningsByAstrologerMonthly' => $earningsByAstrologerMonthlyData,
    //                 'earningsByAstrologerWeekly' => $earningsByAstrologerWeeklyData,
    //             ]);
    //             // return response()->json([
    //             //     'status' => true,
    //             //     'payAvailableBalance' => (string)$payAvailableBalance,
    //             //     'tdsCharge' => (string)$tdsCharge,
    //             //     'payTdsCharge' => (string)$payTdsCharge,
    //             //     'pgsCharge' => (string)$pgsCharge,
    //             //     'payPgsCharge' => (string)$payPgsCharge,
    //             //     'availableBalance' => $earningsByAstrologerLifeTime ?? (object)[],
    //             //     'earningsByAstrologerLifeTime' => $earningsByAstrologerLifeTime ?? (object)[],
    //             //     'earningsByAstrologerMonthly' => $earningsByAstrologerMonthlyData,
    //             //     'earningsByAstrologerWeekly' => $earningsByAstrologerWeeklyData,
    //             // ]);
    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     }
    // }

    // public function astrologerPaymentHistoryList(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $user_id = $request->input('astrologer_id');
    //             // $wallets = Wallet::where('astrologer_id', $user_id)
    //             //     ->where(function ($query) {
    //             //         $query->where('is_penalty', 1)
    //             //         ->orwhereNotNull('customer_d_id')
    //             //               ->orWhere('is_miss_call', 1);
    //             //     })
    //             //     // ->whereNotNull('customer_d_id')
    //             //     ->where('is_success', 1)
    //             //     ->orderBy('id', 'DESC')
    //             //     ->select('wallets.*')
    //             //     ->get();
    //             $wallets = Wallet::where('astrologer_id', $user_id)
    //             ->where('is_success', 1)
    //             ->orderBy('id', 'DESC')
    //             ->select('wallets.*');

    //         // Apply conditions based on payment_type
    //         if ($wallets->type === 'debit') {
    //             $wallets = $wallets->where(function ($query) {
    //                 $query->where('is_penalty', 1)
    //                       ->orWhere('is_miss_call', 1);
    //             });
    //         } elseif ($wallets->type === 'credit') {
    //             $wallets = $wallets->where(function ($query) {
    //                 $query->whereNotNull('customer_d_id')
    //                       ->orWhere('is_miss_call', 1);
    //             });
    //         }

    //             $walletList = [];

    //             foreach ($wallets as $wallet) {
    //                 // Check if the payment_type is 'credit' and divide the amount by 2

    //                 $amount = ($wallet->payment_status == 1)
    //                     ? $wallet->value
    //                     : ($wallet->payment_type == 'credit' ? $wallet->value / 2 : $wallet->value);

    //                 // $amount = $wallet->payment_type == 'credit' ? $wallet->value / 2 : $wallet->value;

    //                 $walletItem = [
    //                     'id' => $wallet->id,
    //                     'user_id' => $wallet->customer_d_id,
    //                     'astrologer_id' => $wallet->astrologer_id,
    //                     'amount' => (string) $amount,
    //                     'balance' => $wallet->total_value,
    //                     'created_at' => $wallet->created_at,
    //                     'payment_type' => $wallet->payment_type,
    //                     'remark' => $wallet->remark,
    //                     'is_success' => $wallet->is_success,
    //                 ];
    //                 $walletList[] = $walletItem;
    //             }

    //             return response()->json([
    //                 'status' => true,
    //                 'walletList' => $walletList,
    //             ]);
    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     }
    // }

    // public function astrologerPaymentHistoryList(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $user_id = $request->input('astrologer_id');

    //             // Base query with CASE WHEN logic in a single query
    //             $wallets = Wallet::where('astrologer_id', $user_id)
    //                 ->where('is_success', 1)
    //                 ->where(function ($query) {
    //                     $query->where(function ($subQuery) {
    //                         $subQuery->where('payment_type', 'debit')
    //                             ->where(function ($q) {
    //                                 $q->where('is_penalty', 1)
    //                                   ->orWhere('is_miss_call', 1)
    //                                   ->orWhere('is_withdrawal', 1);
    //                             });
    //                     })
    //                     ->orWhere(function ($subQuery) {
    //                         $subQuery->where('payment_type', 'credit')
    //                             ->whereNotNull('customer_d_id');
    //                     });
    //                 })
    //                 ->orderBy('id', 'DESC')
    //                 ->select('wallets.*')
    //                 ->get();

    //             $walletList = [];

    //             foreach ($wallets as $wallet) {
    //                 // Adjust amount based on payment_status and payment_type
    //                 $amount = ($wallet->payment_status == 1)
    //                 ? $wallet->value
    //                 : ($wallet->payment_type == 'credit' ? $wallet->value  : $wallet->value);

    //                 // $amount = ($wallet->payment_status == 1)
    //                 //     ? $wallet->value
    //                 //     : ($wallet->payment_type == 'credit' ? $wallet->value / 2 : $wallet->value);

    //                 $walletItem = [
    //                     'id' => $wallet->id,
    //                     'user_id' => $wallet->customer_d_id ?? "",
    //                     'astrologer_id' => $wallet->astrologer_id,
    //                     'amount' => (string) $amount,
    //                     'balance' => $wallet->total_value,
    //                     'created_at' => $wallet->created_at,
    //                     'payment_type' => $wallet->payment_type,
    //                     'remark' => $wallet->remark,
    //                     'is_success' => $wallet->is_success,
    //                    'pay_amount_astro' => json_decode($wallet->pay_amount_astro, true) ?? [
    //                                             "total_value" => "",
    //                                             "pg" => "",
    //                                             "tds" => "",
    //                                             "pay_value" => ""
    //                                         ],

    //                 ];
    //                 $walletList[] = $walletItem;
    //             }

    //             return response()->json([
    //                 'status' => true,
    //                 'walletList' => $walletList,
    //             ]);
    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     }
    // }

    public function astrologerPaymentHistoryList(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');
                $date_filter = $request->input('date_filter');
                $start_date = $request->input('start_date');
                $end_date = $request->input('end_date');

                // Base query
                $wallets = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where(function ($query) {
                        $query
                            ->where(function ($subQuery) {
                                $subQuery->where('payment_type', 'debit')->where(function ($q) {
                                    $q
                                        ->where('is_penalty', 1)
                                        ->orWhere('is_miss_call', 1)
                                        ->orWhere('is_withdrawal', 1);
                                });
                            })
                            ->orWhere(function ($subQuery) {
                                $subQuery->where('payment_type', 'credit')->whereNotNull('customer_d_id');
                            });
                    });

                // Apply date filters
                if ($date_filter) {
                    switch ($date_filter) {
                        case 'today':
                            $wallets->whereDate('created_at', now()->toDateString());
                            break;
                        case 'yesterday':
                            $wallets->whereDate(
                                'created_at',
                                now()
                                    ->subDay()
                                    ->toDateString()
                            );
                            break;
                        case 'month':
                            $wallets->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
                            break;
                        case 'year':
                            $wallets->whereYear('created_at', now()->year);
                            break;
                        case 'custom':
                            if ($start_date && $end_date) {
                                $wallets->whereBetween('created_at', [$start_date, $end_date]);
                            }
                            break;
                    }
                }

                $wallets = $wallets
                    ->orderBy('id', 'DESC')
                    ->select('wallets.*')
                    ->get();

                $walletList = [];
                foreach ($wallets as $wallet) {
                    $amount = $wallet->payment_status == 1 ? $wallet->value : ($wallet->payment_type == 'credit' ? $wallet->value : $wallet->value);

                    $walletItem = [
                        'id' => $wallet->id,
                        'user_id' => $wallet->customer_d_id ?? "",
                        'astrologer_id' => $wallet->astrologer_id,
                        'amount' => (string) $amount,
                        'balance' => $wallet->total_value,
                        'created_at' => $wallet->created_at,
                        'payment_type' => $wallet->payment_type,
                        'remark' => $wallet->remark,
                        'is_success' => $wallet->is_success,
                        'pay_amount_astro' => json_decode($wallet->pay_amount_astro, true) ?? [
                            "total_value" => "",
                            "pg" => "",
                            "tds" => "",
                            "pay_value" => "",
                        ],
                    ];
                    $walletList[] = $walletItem;
                }

                return response()->json([
                    'status' => true,
                    'walletList' => $walletList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function astrologerRankList(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');

                // $monday = strtotime('monday this week');
                // $sunday = strtotime('sunday this week');

                // // Convert timestamps to MySQL date format
                // $startOfWeek = date('Y-m-d H:i:s', $monday);
                // $endOfWeek = date('Y-m-d H:i:s', $sunday);

                // Define date ranges
                $startOfYear = date('Y-01-01 00:00:00');
                $endOfYear = date('Y-12-31 23:59:59');
                $startOfMonth = date('Y-m-01 00:00:00');
                $endOfMonth = date('Y-m-t 23:59:59');
                $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week'));
                $endOfWeek = date('Y-m-d 23:59:59', strtotime('sunday this week'));

                // Query to get earnings from astrologers within the current week and rank them
                $earningsByAstrologer = DB::table('wallets')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->whereNotNull('astrologer_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->get();

                $earningsByAstrologer2 = Wallet::where('astrologer_id', $user_id)
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->first();

                $deductionByAstrologer = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where('payment_type', 'debit')
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->where(function ($query) {
                        $query
                            ->where('is_penalty', 1)
                            ->orWhere('is_miss_call', 1)
                            ->orWhere('is_withdrawal', 1);
                    })
                    ->groupBy('astrologer_id')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->first();
                $earningsByAstrologerList = [];
                // You can then iterate over $earningsByAstrologer to display or use the data
                foreach ($earningsByAstrologer as $key => $earning) {
                    $ByAstrologerWeekly = $earning->earnings ?? 0;
                    $deductionByAstrologerWeekly = $deductionByAstrologer->earnings ?? 0;
                    $earningsByAstrologer1 = [
                        'astrologerId' => (string) $earning->astrologer_id,
                        'earnings' => (string) ($ByAstrologerWeekly - $deductionByAstrologerWeekly) ?? 0,
                        'rank' => (string) ($key + 1),
                    ];

                    if ($user_id == $earning->astrologer_id) {
                        $earningsByAstrologer2['rank'] = (string) ($key + 1);
                    } else {
                        $ByAstrologerWeekly2 = $earningsByAstrologer2->earnings ?? 0;
                        $deductionByAstrologerWeekly2 = $deductionByAstrologer->earnings ?? 0;
                        $earningsByAstrologer22 = [
                            'astrologerId' => (string) ($earningsByAstrologer2->astrologer_id ?? ""),
                            'earnings' => (string) ($ByAstrologerWeekly2 - $deductionByAstrologerWeekly2) ?? 0,
                            'rank' => (string) ($earningsByAstrologer2['rank'] ?? ""),
                        ];
                    }

                    $earningsByAstrologerList[] = $earningsByAstrologer1;
                }

                return response()->json([
                    'status' => true,
                    'earningsByAstrologerWeekly' => $earningsByAstrologer22 ?? (object) [],
                    'earningsByAstrologer' => $earningsByAstrologerList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function astrologerMallRankList(Request $request)
    {

        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');

                // Define week range (Monday to Sunday)
                $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week'));
                $endOfWeek = date('Y-m-d 23:59:59', strtotime('sunday this week'));

                // Get total earnings of all astrologers this week
                $earningsByAstrologer = DB::table('wallets')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->whereNotNull('astrologer_id')
                    ->whereNotNull('remedy_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->get();

                // Get total earnings of the selected astrologer this week
                $earningsByAstrologer2 = Wallet::where('astrologer_id', $user_id)
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
                    ->whereNotNull('remedy_id')
                    ->groupBy('astrologer_id')
                    ->orderByDesc('earnings')
                    ->first();

                // Dummy deduction (or use your real deduction query here)
                $deductionByAstrologer = (object) ['earnings' => 0];

                $earningsByAstrologerList = [];
                $rankFound = false;
                $earningsByAstrologer20 = (object)[];

                foreach ($earningsByAstrologer as $key => $earning) {
                    $ByAstrologerWeekly = $earning->earnings ?? 0;
                    $deductionByAstrologerWeekly = $deductionByAstrologer->earnings ?? 0;

                    $earningsByAstrologer1 = [
                        'astrologerId' => (string) $earning->astrologer_id,
                        'earnings' => (string) ($ByAstrologerWeekly - $deductionByAstrologerWeekly),
                        'rank' => (string) ($key + 1),
                    ];

                    if ($user_id == $earning->astrologer_id) {
                        $earningsByAstrologer2['rank'] = (string) ($key + 1);
                        $rankFound = true;

                        $earningsByAstrologer20 = [
                            'astrologerId' => (string) $earning->astrologer_id,
                            'earnings' => (string) ($ByAstrologerWeekly - $deductionByAstrologerWeekly),
                            'rank' => (string) ($key + 1),
                        ];
                    }

                    $earningsByAstrologerList[] = $earningsByAstrologer1;
                }

                if (!$rankFound && $earningsByAstrologer2) {
                    $ByAstrologerWeekly2 = $earningsByAstrologer2->earnings ?? 0;
                    $deductionByAstrologerWeekly2 = $deductionByAstrologer->earnings ?? 0;

                    $earningsByAstrologer20 = [
                        'astrologerId' => (string) $earningsByAstrologer2->astrologer_id ?? "",
                        'earnings' => (string) ($ByAstrologerWeekly2 - $deductionByAstrologerWeekly2),
                        'rank' => "",
                    ];
                }

                return response()->json([
                    'status' => true,
                    'earningsByAstrologerWeekly' => $earningsByAstrologer20,
                    'earningsByAstrologer' => $earningsByAstrologerList,
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Exception: ' . $e->getMessage(),
                ]);
            }
        }

        // if ($request->isMethod('post')) {
        //     try {
        //         $user_id = $request->input('astrologer_id');

        //         // $monday = strtotime('monday this week');
        //         // $sunday = strtotime('sunday this week');

        //         // // Convert timestamps to MySQL date format
        //         // $startOfWeek = date('Y-m-d H:i:s', $monday);
        //         // $endOfWeek = date('Y-m-d H:i:s', $sunday);
        //         // Define date ranges
        //         $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week'));
        //         $endOfWeek = date('Y-m-d 23:59:59', strtotime('sunday this week'));

        //         // Query to get earnings from astrologers within the current week and rank them
        //         $earningsByAstrologer = DB::table('wallets')
        //             ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
        //             ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
        //             ->whereNotNull('customer_d_id')
        //             ->whereNotNull('astrologer_id')
        //             ->whereNotNull('remedy_id')
        //             ->groupBy('astrologer_id')
        //             ->orderByDesc('earnings')
        //             ->get();

        //         $earningsByAstrologer2 = Wallet::where('astrologer_id', $user_id)
        //             ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
        //             ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
        //             ->whereNotNull('customer_d_id')
        //             ->whereNotNull('remedy_id')
        //             ->groupBy('astrologer_id')
        //             ->orderByDesc('earnings')
        //             ->first();

        //         // $deductionByAstrologer = Wallet::where('astrologer_id', $user_id)
        //         //     ->where('is_success', 1)
        //         //     ->where('payment_type', 'debit')
        //         //     ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
        //         //     ->whereNotNull('customer_d_id')
        //         //     ->where(function ($query) {
        //         //         $query
        //         //             ->where('is_penalty', 1)
        //         //             ->orWhere('is_miss_call', 1)
        //         //             ->orWhere('is_withdrawal', 1);
        //         //     })
        //         //     ->groupBy('astrologer_id')
        //         //     ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
        //         //     ->first();

        //         $earningsByAstrologerList = [];
        //         // You can then iterate over $earningsByAstrologer to display or use the data
        //         foreach ($earningsByAstrologer as $key => $earning) {
        //             $ByAstrologerWeekly = $earning->earnings ?? 0;
        //             $deductionByAstrologerWeekly = $deductionByAstrologer->earnings ?? 0;
        //             $earningsByAstrologer1 = [
        //                 'astrologerId' => (string) $earning->astrologer_id,
        //                 'earnings' => (string) ($ByAstrologerWeekly - $deductionByAstrologerWeekly) ?? 0,
        //                 'rank' => (string) ($key + 1),
        //             ];

        //             if ($user_id == $earning->astrologer_id) {
        //                 $earningsByAstrologer2['rank'] = (string) ($key + 1);
        //             } else {
        //                 $ByAstrologerWeekly2 = $earningsByAstrologer2->earnings ?? 0;
        //                 $deductionByAstrologerWeekly2 = $deductionByAstrologer->earnings ?? 0;
        //                 $earningsByAstrologer20 = [
        //                     'astrologerId' => (string) $earningsByAstrologer2->astrologer_id ?? "",
        //                     'earnings' => (string) ($ByAstrologerWeekly2 - $deductionByAstrologerWeekly2) ?? 0,
        //                     'rank' => (string) $earningsByAstrologer2['rank'] ?? "",
        //                 ];
        //             }

        //             $earningsByAstrologerList[] = $earningsByAstrologer1;
        //         }

        //         return response()->json([
        //             'status' => true,
        //             'earningsByAstrologerWeekly' => $earningsByAstrologer20 ?? (object) [],
        //             'earningsByAstrologer' => $earningsByAstrologerList,
        //         ]);
        //     } catch (\Exception $e) {
        //         return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        //     }
        // }
    }

    public function astrologerRemedyList(Request $request)
    {
        $astrologer_id = $request->input('astrologer_id');
        $astrologer_ids1 = DB::table('astro_products')
            ->join('users', 'users.id', '=', 'astro_products.user_id')
            ->select('astro_products.*', 'users.name as customerName')
            ->where('suggested_astro_id', $astrologer_id)
            ->whereNotNull('astro_products.user_id')
            ->orderBy('astro_products.id', 'DESC')
            ->get();

        foreach ($astrologer_ids1 as $astrologer_ids) {
            $category = $astrologer_ids->category_id;
            $category1 = Category::where('id', $category)->first(); // Assuming you want to retrieve the first matching category
            if ($category1) {
                $astrologer_ids->categoryName = $category1->name;
            }

            $suggested_astro = $astrologer_ids->suggested_astro_id;
            $suggested_astro1 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                ->where('users.id', $suggested_astro)
                ->select('users.*', 'astrologers.display_name')
                ->first(); // Assuming you want to retrieve the first matching suggested_astro
            if ($suggested_astro1) {
                $astrologer_ids->performBy = $suggested_astro1->display_name ?? $suggested_astro1->name;
            }
            // $suggested_astro1 = User::where('id', $suggested_astro)->first(); // Assuming you want to retrieve the first matching suggested_astro
            // if ($suggested_astro1) {
            //     $astrologer_ids->performBy = $suggested_astro1->name;
            // }

            $product = $astrologer_ids->product_id;
            $product1 = Product::where('id', $product)->first(); // Assuming you want to retrieve the first matching product

            if ($product1) {
                $astrologer_ids->product_name = $product1->title;
            }
            $AstrologerRemedyFetch = AstroProduct::where('id', $astrologer_ids->id)->first();
            $img_arr = [];
            if ($AstrologerRemedyFetch) {
                if ($AstrologerRemedyFetch->image != null) {
                    $images = json_decode($AstrologerRemedyFetch->image);
                    if ($images !== null) {
                        foreach ($images as $image1) {
                            if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
                                $img_arr[] = url('uploads/product/' . $image1);
                            }
                        }
                    }
                    $astrologer_ids->image = $img_arr;
                    // }
                }
            }
        }

        return response()->json([
            'status' => true,
            'astrologers' => $astrologer_ids1,
        ]);
    }

    public function astrologerRemedyListNew2(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');

                $wallets2 = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where('remedy_id', '!=', '')
                    ->where('payment_type', 'debit')
                    ->whereNotNull('pooja_id')
                    ->whereNotNull('product_id')
                    ->orderBy('id', 'DESC')
                    ->get();

                $wallets = Wallet::join('order_remedies', 'wallets.astro_remedy_id', '=', 'order_remedies.id')
                    ->leftJoin('connect_lists', 'order_remedies.remedy_id', '=', 'connect_lists.pooja_id')
                    ->leftJoin('user_infos', 'wallets.user_id', '=', 'user_infos.user_id')
                    ->where('wallets.astrologer_id', $user_id)
                    ->where('wallets.is_success', 1)
                    ->whereNotNull('order_remedies.user_id')
                    ->where('wallets.payment_type', 'debit')
                    ->where(function ($query) {
                        $query->where('wallets.remedy_id', '!=', '');
                    })

                    ->orderBy('wallets.id', 'DESC')
                    ->select('user_infos.*')
                    ->get();
                $orders = $wallets2
                    ->merge($wallets)
                    ->sortByDesc('id')
                    ->values();

                $productList = [];

                foreach ($orders as &$wallet) {
                    // Retrieve associated product details
                    $product = Product::where('status', 1)
                        ->where('id', $wallet->remedy_id)
                        ->first();

                    $category = Category::find($wallet->category_id);
                    $wallet->categoryName = $category ? $category->name : null;

                    // Initialize variable for the first image of the main product
                    $firstImage = null;
                    if ($product && $product->image) {
                        $images = json_decode($product->image);
                        if (is_array($images) && !empty($images)) {
                            $firstImage = $images[0];
                            if ($firstImage && file_exists(public_path('uploads/product/' . $firstImage))) {
                                $firstImage = url('uploads/product/' . $firstImage);
                            } else {
                                $firstImage = null; // Image doesn't exist in the file path
                            }
                        }
                    }

                    $firstImage2 = null;
                    if ($wallet && $wallet->image) {
                        $images = json_decode($wallet->image);
                        if (is_array($images) && !empty($images)) {
                            $firstImage2 = $images[0];
                            if ($firstImage2 && file_exists(public_path('uploads/product/' . $firstImage2))) {
                                $firstImage2 = url('uploads/product/' . $firstImage2);
                            } else {
                                $firstImage2 = "1"; // Image doesn't exist in the file path
                            }
                        } else {
                            $firstImage2 = "2"; // No images found in the array
                        }
                    } else {
                        $firstImage2 = "3"; // AstrologerRemedyFetch or its image field is null
                    }

                    // Retrieve astrologer (user) details
                    $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->select('astrologers.display_name', 'users.name')
                        ->where('users.id', $wallet->astrologer_id)
                        ->first();

                    $astrologer_name = $astrologer && $astrologer->display_name ? $astrologer->display_name : ($astrologer ? $astrologer->name : '');

                    // Creating a custom response structure
                    $productItem = [
                        'id' => $wallet->id,
                        'order_id' => $wallet->order_id ?? "", // Use the selected `order_id`
                        'user_id' => $wallet->user_id ?? "",
                        'user_info_id' => $wallet->user_info_id ?? "",
                        'product_price' => $product ? number_format($product->price, 2, '.', '') : "",
                        'astrologer_id' => $wallet->astrologer_id ?? "",
                        'suggested_astro_id' => $wallet->suggested_astro_id ?? "",
                        'remedy_id' => $wallet->remedy_id ?? "",
                        'order_remedy_id' => $wallet->astro_remedy_id ?? "",
                        'pooja_id' => $wallet->pooja_id ?? "",
                        'transaction_id' => $wallet->payment_id ?? "",
                        'amount' => $wallet->value ?? "",
                        'dob' => $wallet->dob ?? "",
                        'dob_time' => $wallet->dob_time ?? "",
                        'dob_place' => $wallet->dob_place ?? "",
                        'not_exact_dob_time' => $wallet->not_exact_dob_time ?? "",
                        'lat' => $wallet->lat ?? "",
                        'lon' => $wallet->lon ?? "",
                        'connect_token' => $wallet->connect_token ?? "",
                        'channel_name' => $wallet->channel_name ?? "",
                        'gst_amount' => "",
                        'wallet_deducted' => "",
                        'total_amount' => "",
                        'is_success' => $wallet->is_success ?? "",
                        'payment_type' => $wallet->payment_type ?? "",
                        'remark' => $wallet->remark ?? "",
                        'is_approved' => $wallet->is_approved ?? "",
                        'current_date_time' => now(),
                        'created_at' => $wallet->created_at,
                        'updated_at' => $wallet->updated_at,
                        'product_title' => $product ? $product->title : $wallet->product_name,
                        'product_image' => $firstImage ?? $firstImage2, // Return the first image available
                        'suggested_astro_name' => $astrologer_name,
                        'category_name' => $wallet->categoryName ?? 'NA',
                        'category_id' => $wallet->category_id ?? '',
                        'type' => $wallet->type ?? 'NA',
                        'description' => $wallet->description ?? '',
                        'status' => $wallet->status ?? '',
                    ];

                    $user = User::where('id', $productItem['user_id'])
                        ->withTrashed()
                        ->with('customer')
                        ->first();
                    if ($user) {
                        $productItem['avatar'] = $user->avatar;
                        $productItem['customerName'] = $user->name;
                        $productItem['dob'] = $user->customer->dob;
                        $productItem['tob'] = $user->customer->dob_time;
                        $productItem['pob'] = $user->customer->dob_place;
                        $productItem['gender'] = $user->customer->gender;
                    }
                    $productList[] = $productItem;
                }

                return response()->json([
                    'status' => true,
                    'astrologers' => $productList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function astrologerRemedyListNew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');

                $wallets2 = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where('remedy_id', '!=', '')
                    ->where('payment_type', 'debit')
                    ->whereNotNull('pooja_id')
                    ->whereNotNull('product_id')
                    ->orderBy('id', 'DESC')
                    ->get();

                $wallets = Wallet::join('order_remedies', 'wallets.astro_remedy_id', '=', 'order_remedies.id')
                    ->leftJoin('connect_lists', 'order_remedies.remedy_id', '=', 'connect_lists.pooja_id')
                    //   ->leftJoin('user_infos', 'wallets.user_id', '=', 'user_infos.user_id')
                    ->where('wallets.astrologer_id', $user_id)
                    ->where('wallets.is_success', 1)
                    ->whereNotNull('order_remedies.user_id')
                    ->where('wallets.payment_type', 'debit')
                    ->where(function ($query) {
                        $query->where('wallets.remedy_id', '!=', '');
                    })

                    ->orderBy('wallets.id', 'DESC')
                    ->select(
                        'wallets.*',
                        'connect_lists.connect_token',
                        'connect_lists.channel_name',
                        'order_remedies.*',
                        //   'user_infos.lat',
                        'order_remedies.user_info_id',
                        //   'user_infos.lon',
                        //   'user_infos.dob_time',
                        //   'user_infos.dob',
                        //   'user_infos.dob_place',
                        //   'user_infos.not_exact_dob_time',
                        'wallets.created_at as order_date'
                    )
                    ->get();
                $orders = $wallets2
                    ->merge($wallets)
                    ->sortByDesc('id')
                    ->values();

                $productList = [];

                foreach ($orders as &$wallet) {
                    // Retrieve associated product details
                    $product = Product::where('status', 1)
                        ->where('id', $wallet->remedy_id)
                        ->first();

                    $category = Category::find($wallet->category_id);
                    $wallet->categoryName = $category ? $category->name : null;

                    // Initialize variable for the first image of the main product
                    $firstImage = null;
                    if ($product && $product->image) {
                        $images = json_decode($product->image);
                        if (is_array($images) && !empty($images)) {
                            $firstImage = $images[0];
                            if ($firstImage && file_exists(public_path('uploads/product/' . $firstImage))) {
                                $firstImage = url('uploads/product/' . $firstImage);
                            } else {
                                $firstImage = null; // Image doesn't exist in the file path
                            }
                        }
                    }

                    $firstImage2 = null;
                    if ($wallet && $wallet->image) {
                        $images = json_decode($wallet->image);
                        if (is_array($images) && !empty($images)) {
                            $firstImage2 = $images[0];
                            if ($firstImage2 && file_exists(public_path('uploads/product/' . $firstImage2))) {
                                $firstImage2 = url('uploads/product/' . $firstImage2);
                            } else {
                                $firstImage2 = ""; // Image doesn't exist in the file path
                            }
                        } else {
                            $firstImage2 = ""; // No images found in the array
                        }
                    } else {
                        $firstImage2 = ""; // AstrologerRemedyFetch or its image field is null
                    }

                    // Retrieve astrologer (user) details
                    $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->select('astrologers.display_name', 'users.name')
                        ->where('users.id', $wallet->astrologer_id)
                        ->first();

                    $astrologer_name = $astrologer && $astrologer->display_name ? $astrologer->display_name : ($astrologer ? $astrologer->name : '');

                    // Creating a custom response structure
                    $productItem = [
                        'id' => $wallet->id,
                        'order_id' => $wallet->order_id ?? "", // Use the selected `order_id`
                        'user_id' => $wallet->user_id ?? "",
                        'user_info_id' => $wallet->user_info_id ?? "",
                        'product_price' => $product ? number_format($product->price, 2, '.', '') : "",
                        'astrologer_id' => $wallet->astrologer_id ?? "",
                        'suggested_astro_id' => $wallet->suggested_astro_id ?? "",
                        'remedy_id' => $wallet->remedy_id ?? "",
                        'order_remedy_id' => $wallet->astro_remedy_id ?? "",
                        'pooja_id' => $wallet->pooja_id ?? "",
                        'transaction_id' => $wallet->payment_id ?? "",
                        'amount' => $wallet->value ?? "",
                        'customerName' => "",
                        'dob' => $wallet->dob ?? "",
                        'dob_time' => $wallet->dob_time ?? "",
                        'dob_place' => $wallet->dob_place ?? "",
                        'not_exact_dob_time' => $wallet->not_exact_dob_time ?? "",
                        'lat' => $wallet->lat ?? "",
                        'lon' => $wallet->lon ?? "",
                        'connect_token' => $wallet->connect_token ?? "",
                        'channel_name' => $wallet->channel_name ?? "",
                        'gst_amount' => "",
                        'wallet_deducted' => "",
                        'total_amount' => "",
                        'is_success' => $wallet->is_success ?? "",
                        'payment_type' => $wallet->payment_type ?? "",
                        'remark' => $wallet->remark ?? "",
                        'is_approved' => $wallet->is_approved ?? "",
                        'current_date_time' => now(),
                        'created_at' => $wallet->created_at,
                        'updated_at' => $wallet->updated_at,
                        'product_title' => $product ? $product->title ?? "": $wallet->product_name ?? "",
                        'product_image' => $firstImage ?? $firstImage2, // Return the first image available
                        'suggested_astro_name' => $astrologer_name ?? "",
                        'category_name' => $wallet->categoryName ?? 'NA',
                        'category_id' => $wallet->category_id ?? '',
                        'type' => $wallet->type ?? 'NA',
                        'description' => $wallet->description ?? '',
                        'status' => $wallet->status ?? '',
                    ];

                    if ($productItem['user_info_id']) {
                        $user = DB::table('user_infos')
                            ->where('id', $productItem['user_info_id'])
                            ->first();
                        if ($user) {
                            // $productItem['avatar'] = $user->avatar;
                            $productItem['customerName'] = $user->first_name . $user->last_name;
                            $productItem['dob'] = $user->dob;
                            $productItem['dob_time'] = $user->dob_time;
                            $productItem['dob_place'] = $user->dob_place;
                            $productItem['lat'] = $user->lat;
                            $productItem['lon'] = $user->lon;
                            $productItem['not_exact_dob_time'] = $user->not_exact_dob_time;
                        }
                    } else {
                        $user = User::where('id', $productItem['user_id'])
                            ->withTrashed()
                            ->with('customer')
                            ->first();
                        if ($user) {
                            $productItem['avatar'] = $user->avatar;
                            $productItem['customerName'] = $user->name;
                            $productItem['dob'] = $user->customer->dob;
                            $productItem['dob_time'] = $user->customer->dob_time;
                            $productItem['dob_place'] = $user->customer->dob_place;
                            $productItem['lat'] = $user->customer->lat ?? "";
                            $productItem['lon'] = $user->customer->lon ?? "";
                        }
                    }

                    $productList[] = $productItem;
                }

                return response()->json([
                    'status' => true,
                    'astrologers' => $productList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function orderCloseByAstrolgoer(Request $request)
    {
        if ($request->type == 'pooja') {
            $rules = [
                'order_pooja_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }
            $order_pooja_id = $request->input('order_pooja_id');
            DB::table('order_poojas')
                ->where('id', $order_pooja_id)
                ->update(['status' => 3]);
            $check_n = DB::table('order_poojas')
                ->where('id', $order_pooja_id)
                ->first();
            $sendPoojaNotification = [
                'astrologer_id' => $check_n->astrologer_id,
                'customer_id' => $check_n->customer_id,
                'url' => url('admin/order-pooja-history/'),
                // 'url' => url('admin/order-pooja-history/' . $check_n->id),
                'message' => "New Order Pooja Close",
            ];
            // dd($sendPoojaNotification);
            Notification::create($sendPoojaNotification);

            return response()->json([
                'status' => true,
                'message' => 'Order Pooja Close',
            ]);
        } elseif ($request->type == 'remedy') {
            $rules = [
                'order_remedy_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }
            $order_remedy_id = $request->input('order_remedy_id');
            //  dd($order_product_id);
            DB::table('order_remedies')
                ->where('id', $order_remedy_id)
                ->update(['status' => 3]);
            $check_n = DB::table('order_remedies')
                ->where('id', $order_remedy_id)
                ->first();
            $sendRemedyNotification = [
                'astrologer_id' => $check_n->astrologer_id ?? "",
                'customer_id' => $check_n->user_id,
                'url' => url('admin/order-remedy-history/'),
                // 'url' => url('admin/order-remedy-history/' . $check_n->id),
                'message' => "New Order Remedy Close",
            ];
            Notification::create($sendRemedyNotification);
            return response()->json([
                'status' => true,
                'message' => 'Order Remedy Close',
            ]);
        } elseif ($request->type == 'product') {
            $rules = [
                'order_product_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }
            $order_product_id = $request->input('order_product_id');
            //  dd($order_product_id);
            DB::table('astro_products')
                ->where('id', $order_product_id)
                ->update(['status' => 3]);

            $check_n = DB::table('order_products')
                ->where('id', $order_product_id)
                ->first();
            $sendProductNotification = [
                'astrologer_id' => $check_n->astrologer_id,
                'customer_id' => $check_n->customer_id,
                'url' => url('admin/order-product-history/'),
                // 'url' => url('admin/order-product-history/'. $check_n->id),
                'message' => "New Order Product Close",
            ];
            Notification::create($sendProductNotification);
            return response()->json([
                'status' => true,
                'message' => 'Order Close',
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Not Item ',
            ]);
        }
    }

    public function endRemedyByAstrolgoer(Request $request)
    {
        if ($request->type == 'pooja') {
            $rules = [
                'order_pooja_id' => 'required',
                'customer_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            $order_pooja_id = $request->input('order_pooja_id');

            // Check if order_pooja_id exists in the database
            $checkRemedy = DB::table('order_poojas')
                ->where('id', $order_pooja_id)
                ->first();

            if (!$checkRemedy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Order remedy ID does not exist.',
                ]);
            }

            // Update status if exists
            DB::table('order_poojas')
                ->where('id', $order_pooja_id)
                ->update(['status' => 2]);
            $customer = User::where('id', $request->customer_id)->first();
            $messageData = [
                'message' => [
                    'token' => $customer->device_token,
                    'notification' => [
                        'title' => 'Remedy Status',
                        'body' => 'Your Remedy is Completed',
                    ],
                ],
            ];
            $customerFCMService2 = new CustomerFCMService();
            $customerFCMService2->sendMessage($messageData);
            return response()->json([
                'status' => true,
                'message' => 'Your Remedy is Completed',
            ]);
        } elseif ($request->type == 'remedy') {
            $rules = [
                'order_remedy_id' => 'required',
                'customer_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }

            $order_remedy_id = $request->input('order_remedy_id');

            // Check if order_remedy_id exists in the database
            $checkRemedy = DB::table('astro_products')
                ->where('id', $order_remedy_id)
                ->first();

            if (!$checkRemedy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Order remedy ID does not exist.',
                ]);
            }

            // Update status if exists
            DB::table('astro_products')
                ->where('id', $order_remedy_id)
                ->update(['status' => 2]);

            $customer = User::where('id', $request->customer_id)->first();
            $messageData = [
                'message' => [
                    'token' => $customer->device_token,
                    'notification' => [
                        'title' => 'Remedy Status',
                        'body' => 'Your Remedy is Completed',
                    ],
                ],
            ];
            $customerFCMService2 = new CustomerFCMService();
            $customerFCMService2->sendMessage($messageData);
            return response()->json([
                'status' => true,
                'message' => 'Your Remedy is Completed',
            ]);
        } elseif ($request->type == 'product') {
            $rules = [
                'order_product_id' => 'required',
                'customer_id' => 'required',
            ];

            $validation = Validator::make($request->all(), $rules);

            if ($validation->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validation->errors(),
                ]);
            }
            $order_product_id = $request->input('order_product_id');

            // Check if order_product_id exists in the database
            $checkRemedy = DB::table('astro_products')
                ->where('id', $order_product_id)
                ->first();

            if (!$checkRemedy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Order remedy ID does not exist.',
                ]);
            }

            // Update status if exists
            DB::table('astro_products')
                ->where('id', $order_product_id)
                ->update(['status' => 2]);
            $customer = User::where('id', $request->customer_id)->first();
            $messageData = [
                'message' => [
                    'token' => $customer->device_token,
                    'notification' => [
                        'title' => 'Remedy Status',
                        'body' => 'Your Remedy is Completed',
                    ],
                ],
            ];
            $customerFCMService2 = new CustomerFCMService();
            $customerFCMService2->sendMessage($messageData);
            return response()->json([
                'status' => true,
                'message' => 'Your Remedy is Completed',
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Not Item ',
            ]);
        }
    }

    public function endRemedyByAstrolgoer2(Request $request)
    {
        $rules = [
            'order_product_id' => 'required',
            'customer_id' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }
        $order_product_id = $request->input('order_product_id');
        //  dd($order_product_id);
        DB::table('astro_products')
            ->where('id', $order_product_id)
            ->update(['status' => 2]);
        $customer = User::where('id', $request->customer_id)->first();
        $messageData = [
            'message' => [
                'token' => $customer->device_token,
                'notification' => [
                    'title' => 'Remedy Status',
                    'body' => 'Your Remedy is Completed',
                ],
            ],
        ];
        $customerFCMService2 = new CustomerFCMService();
        $customerFCMService2->sendMessage($messageData);
        return response()->json([
            'status' => true,
            'message' => 'Your Remedy is Completed',
        ]);
    }

    public function astrologerRemedyListDelete(Request $request)
    {
        $id = $request->input('id');
        $astrologerRemedyListDelete = AstroProduct::where('id', $id)->delete();
        if ($astrologerRemedyListDelete) {
            return response()->json(['status' => true]);
        } else {
            return response()->json(['status' => false]);
        }
    }

    public function astrologerRemedyListUserNote(Request $request)
    {
        $request->validate([
            'note' => 'required',
        ]);

        $id = $request->input('id');
        $note = $request->input('note');

        try {
            $astrologerRemedy = AstroProduct::find($id);

            if ($astrologerRemedy) {
                $astrologerRemedy->note = $note;
                $astrologerRemedy->save();
                return response()->json(['status' => true, 'message' => 'Note updated successfully.']);
            } else {
                return response()->json(['status' => false, 'message' => 'Astrologer remedy not found.']);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'An error occurred while updating the note.']);
        }
    }

    public function notice(Request $request)
    {
        if ($request->isMethod('get')) {
            $notice = Notice::where('status', 1)->get();
            return response()->json(['status' => true, 'notice' => $notice]);
        }
    }

    public function customerRemedyList(Request $request)
    {
        // Get the astrologer_id from the request
        $user_id = $request->input('user_id');

        // Query the AstroProduct model to find all records with the provided user_id
        $user_ids1 = DB::table('astro_products')
            ->join('users', 'users.id', '=', 'astro_products.astrologer_id')
            ->select('astro_products.*', 'users.name as AstrologerName')
            ->where('user_id', $user_id)
            ->where('astro_products.status', 0)
            ->whereNotNull('astro_products.user_id')
            ->orderBy('astro_products.id', 'DESC')
            ->get();

        foreach ($user_ids1 as $user_ids) {
            $category = $user_ids->category_id;
            $category1 = Category::where('id', $category)->first(); // Assuming you want to retrieve the first matching category
            if ($category1) {
                $user_ids->categoryName = $category1->name;
            }

            $suggested_astro = $user_ids->suggested_astro_id;
            $suggested_astro1 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                ->where('users.id', $suggested_astro)
                ->select('users.*', 'astrologers.display_name')
                ->first(); // Assuming you want to retrieve the first matching suggested_astro
            if ($suggested_astro1) {
                $user_ids->performBy = $suggested_astro1->display_name ?? $suggested_astro1->name;
            }

            $product = $user_ids->product_id;
            $product1 = Product::where('id', $product)->first(); // Assuming you want to retrieve the first matching product

            if ($product1) {
                $user_ids->product_name = $product1->title;

                // Handle product images
                $img_arr = [];
                if ($product1->image) {
                    $images = json_decode($product1->image);
                    if (is_array($images)) {
                        foreach ($images as $image) {
                            if ($image && file_exists(public_path('uploads/product/' . $image))) {
                                $img_arr[] = url('uploads/product/' . $image);
                            }
                        }
                    }
                    $user_ids->image = $img_arr;
                }
            }
            // $product1 = Product::where('id', $product)->first(); // Assuming you want to retrieve the first matching product

            // if ($product1) {
            //     $user_ids->product_name = $product1->title;
            // }
            // $AstrologerRemedyFetch = Product::where('id', $product)->first();
            //     // $AstrologerRemedyFetch = AstroProduct::where('id', $user_ids->id)->first();
            //     $img_arr = [];
            //     if ($AstrologerRemedyFetch) {
            //         if ($AstrologerRemedyFetch->image != null) {
            //             $images = json_decode($AstrologerRemedyFetch->image);
            //             if ($images !== null) {
            //                 foreach ($images as $image1) {
            //                     if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
            //                         $img_arr[] = url('uploads/product/' . $image1);
            //                     }
            //                 }
            //             }
            //             $user_ids->image = $img_arr;
            //         // }
            //     }
            // }
        }
        return response()->json([
            'status' => true,
            'customer' => $user_ids1,
        ]);
    }

    public function customerRemedyPurchasedList(Request $request)
    {
        // Get the astrologer_id from the request
        $user_id = $request->input('user_id');

        // Query the AstroProduct model to find all records with the provided user_id
        $user_ids1 = DB::table('astro_products')
            ->join('users', 'users.id', '=', 'astro_products.astrologer_id')
            ->select('astro_products.*', 'users.name as AstrologerName')
            ->where('user_id', $user_id)
            ->where('astro_products.status', 1)
            ->whereNotNull('astro_products.user_id')
            ->orderBy('astro_products.id', 'DESC')
            ->get();
        // dd(  $user_ids1);
        foreach ($user_ids1 as $user_ids) {
            $category = $user_ids->category_id;
            $category1 = Category::where('id', $category)->first(); // Assuming you want to retrieve the first matching category
            if ($category1) {
                $user_ids->categoryName = $category1->name;
            }

            $suggested_astro = $user_ids->suggested_astro_id;

            $suggested_astro1 = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                ->where('users.id', $suggested_astro)
                ->select('users.*', 'astrologers.display_name')
                ->first(); // Assuming you want to retrieve the first matching suggested_astro
            if ($suggested_astro1) {
                $user_ids->performBy = $suggested_astro1->display_name ?? $suggested_astro1->name;
            }
            // $suggested_astro1 = User::where('id', $suggested_astro)->first(); // Assuming you want to retrieve the first matching suggested_astro
            // if ($suggested_astro1) {
            //     $user_ids->performBy = $suggested_astro1->name;
            // }

            $product = $user_ids->product_id;
            $product1 = Product::where('id', $product)->first(); // Assuming you want to retrieve the first matching product

            if ($product1) {
                $user_ids->product_name = $product1->title;

                // Handle product images
                $img_arr = [];
                if ($product1->image) {
                    $images = json_decode($product1->image);
                    if (is_array($images)) {
                        foreach ($images as $image) {
                            if ($image && file_exists(public_path('uploads/product/' . $image))) {
                                $img_arr[] = url('uploads/product/' . $image);
                            }
                        }
                    }
                    $user_ids->image = $img_arr;
                }
            }
            // if ($product1) {
            //     $user_ids->product_name = $product1->title;
            // }
            //     $AstrologerRemedyFetch = Product::where('id', $product)->first();
            //     $img_arr = [];
            //     if ($AstrologerRemedyFetch) {
            //         if ($AstrologerRemedyFetch->image != null) {
            //             $images = json_decode($AstrologerRemedyFetch->image);
            //             if ($images !== null) {
            //                 foreach ($images as $image1) {
            //                     if (isset($image1) && file_exists(public_path('uploads/product/' . $image1))) {
            //                         $img_arr[] = url('uploads/product/' . $image1);
            //                     }
            //                 }
            //             }
            //             $user_ids->image = $img_arr;
            //         // }
            //     }
            // }
        }
        return response()->json([
            'status' => true,
            'customer' => $user_ids1,
        ]);
    }
    public function commentSend(Request $request)
    {
        $user_id = $request->user_id;
        $userExists = DB::table('users')
            ->where('id', $user_id)
            ->exists();
        $user = [
            'live_id' => $request->input('live_id'),
            'comment' => $request->comment,
            'user_id' => $userExists ? $user_id : -1,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ];
        $comment_id = DB::table('comment_lives')->insertGetId($user);
        $comment_id1 = DB::table('comment_lives')
            ->where('id', $comment_id)
            ->first();
        return response()->json([
            'status' => true,
            'Live' => $comment_id1,
        ]);
    }

    // public function commentGet(Request $request)
    // {
    //     $live_id = $request->live_id;
    //     $comment = DB::table('comment_lives')->where('live_id', $live_id)->get();
    //     return response()->json([
    //         'status' => true,
    //         'Live' => $comment,
    //     ]);
    // }

    public function commentGet(Request $request)
    {
        $live_id = $request->live_id;

        // Get comments for the given live_id
        $comments = DB::table('comment_lives')
            ->where('live_id', $live_id)
            ->get();

        // Iterate through each comment to fetch user details
        $formattedComments = [];
        foreach ($comments as $comment) {
            // Initialize userImage variable
            $userImage = null;

            // Fetch user details if user_id exists
            if ($comment->user_id != -1) {
                $user = DB::table('users')
                    ->where('id', $comment->user_id)
                    ->first();

                if ($user != null) {
                    if ($user->avatar != null && file_exists(public_path() . '/uploads/customers/' . $user->avatar)) {
                        $userImage = url('uploads/customer/' . $user->avatar);
                    } else {
                        $userImage = url('uploads/customer/avatar.png');
                    }
                }
                $userName = $user->name;
            } else {
                $userName = 'Guest User';
                $userImage = url('uploads/customer/avatar.png');
            }

            $formattedComment = [
                'comment_id' => $comment->id,
                'live_id' => $comment->live_id,
                'comment' => $comment->comment,
                'user_id' => $comment->user_id,
                'user_name' => $userName,
                'user_image' => $userImage,
                'created_at' => $comment->created_at,
            ];

            // Add formatted comment to the array
            $formattedComments[] = $formattedComment;
        }

        return response()->json([
            'status' => true,
            'comments' => $formattedComments,
        ]);
    }

   public function reel(Request $request)
{
    $reelCategoryId = $request->reel_category_id;
    $id = $request->astrologer_id;

    $query = TrainingReel::leftJoin('reel_watch_astrologers', function($join) use ($id) {
            $join->on('reel_watch_astrologers.reel_id', '=', 'training_reels.id')
                 ->where('reel_watch_astrologers.astrologer_id', '=', $id);
        })
        ->where('training_reels.status', 1)
        ->orderBy('training_reels.id', 'DESC')
        ->select('training_reels.*', 'reel_watch_astrologers.status as is_watched');

    if ($reelCategoryId && $reelCategoryId !== 'all') {
        $query->where('training_reels.category_id', $reelCategoryId);
    }

    $reels = $query->get();

    foreach ($reels as $a) {
        $a->is_watched = $a->is_watched ?? 0;
    }

    return response()->json(['status' => true, 'data' => $reels]);
}


    public function reelCategory(Request $request)
    {
        $TrainigCategory = TrainigCategory::Where('status', 1)->get();
        return response()->json(['status' => true, 'data' => $TrainigCategory]);
    }

    public function reelWatch(Request $request)
    {
        $reelId = $request->reel_id;
        $astrologerId = $request->astrologer_id;

        $reelWatch = [
            'reel_id' => $reelId,
            'astrologer_id' => $astrologerId,
            'status' => 1,
            'created_at' => now(),
        ];
        $reels = ReelWatchAstrologer::insert($reelWatch);
        return response()->json(['status' => true, 'data' => $reels]);
    }

    public function paySlip(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');
                $currentDateTime = Carbon::now();
                $formattedDateTime = $currentDateTime->format('M d, Y');
                // Define date ranges for each month within the specified range
                $startDate = new \DateTime($request->input('start_date'));
                $endDate = new \DateTime($request->input('end_date'));
                $endDate->modify('last day of this month'); // Set to the end of the month

                $earningsByAstrologerMonthly = [];
                $interval = new \DateInterval('P1M');
                $period = new \DatePeriod($startDate, $interval, $endDate);

                foreach ($period as $dt) {
                    $startOfMonth = $dt->format('Y-m-01 00:00:00');
                    $endOfMonth = $dt->format('Y-m-t 23:59:59');

                    // Get monthly earnings for the specific astrologer
                    $earnings = DB::table('wallets')
                        ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                        ->where('astrologer_id', $user_id)
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereNotNull('customer_d_id')
                        ->groupBy('astrologer_id')
                        ->first();

                    // Calculate available balance
                    $monthlyEarnings = $earnings->earnings ?? 0;
                    $payAvailableBalance = $monthlyEarnings / 2;
                    $tdsCharge = $payAvailableBalance * 0.1;
                    $payTdsCharge = $payAvailableBalance - $tdsCharge;
                    $pgsCharge = $payTdsCharge * 0.025;
                    $payPgsCharge = $payTdsCharge - $pgsCharge;
                    $payAvailableBalance = max($payAvailableBalance, 0);

                    // Format earnings as strings
                    if ($earnings) {
                        $earnings->earnings = (string) $earnings->earnings;
                    }

                    $earningsByAstrologerMonthly[] = [
                        'month' => $dt->format('F Y'),
                        'earnings' => $earnings ?? (object) [],
                        'payAvailableBalance' => (string) $payAvailableBalance,
                        'tdsCharge' => (string) $tdsCharge,
                        'payTdsCharge' => (string) $payTdsCharge,
                        'pgsCharge' => (string) $pgsCharge,
                        'payPgsCharge' => (string) $payPgsCharge,
                        'date' => (string) $formattedDateTime,
                    ];
                }
                // $astrologer = user::join('astrologers','users.id','=','astrologers.user_id')->where('id', $user_id)->first();
                $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $user_id)
                    ->select('users.*', 'astrologers.display_name', 'astrologers.created_at as  astro_created_at')
                    ->first();
                // Generate the PDF
                $pdf = PDF::loadView('emails.payslip', compact('earningsByAstrologerMonthly', 'astrologer'));
                $pdfPath = storage_path('app/public/payslip.pdf');
                // $pdfPath->setPaper('letter', 'landscape');
                $pdf->save($pdfPath);

                Mail::to($astrologer->email)->send(new PaySlipMail($earningsByAstrologerMonthly, $astrologer, $pdfPath));
                return response()->json([
                    'status' => true,
                    'earningsByAstrologerMonthly' => $earningsByAstrologerMonthly,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage() . ' on line: ' . $e->getLine()]);
                // return $e;
            }
        }
    }

    public function performanceDashboard(Request $request)
    {
        $astrologerId = $request->input('astrologer_id');
        $startOfMonth = date('Y-m-01 00:00:00');
        $endOfMonth = date('Y-m-t 23:59:59');
        $Performance = Performance::where('astrologer_id', $astrologerId)->first();

        // Get monthly earnings by astrologer
        $earningsByAstrologerMonthly = DB::table('wallets')
            ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereNotNull('customer_d_id')
            ->whereNotNull('astrologer_id')
            ->groupBy('astrologer_id')
            ->orderByDesc('earnings')
            ->get();
        // Get earnings for the specific astrologer within the current month
        $earningsByAstrologerMonthlySpecific = Wallet::where('astrologer_id', $astrologerId)
            ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereNotNull('customer_d_id')
            ->groupBy('astrologer_id')
            ->orderByDesc('earnings')
            ->first();

        $earningsByAstrologerMonthlyList = [];
        foreach ($earningsByAstrologerMonthly as $key => $earning) {
            $earningsByAstrologerMonthlyList[] = [
                'astrologerId' => $earning->astrologer_id,
                'earnings' => $earning->earnings,
                'rank' => $key + 1,
            ];
            if ($astrologerId == $earning->astrologer_id) {
                $earningsByAstrologerMonthlySpecific->rank = $key + 1;
            }
        }

        $Performance->astrologerEarning = (string) ($earningsByAstrologerMonthlySpecific->earnings ?? 0);
        $Performance->astrologerRank = (string) ($earningsByAstrologerMonthlySpecific->rank ?? "");

        return response()->json([
            'status' => true,
            'data' => $Performance,
        ]);
    }

    public function availabilityDashboard(Request $request)
    {
        // Get the date 30 days ago from today
        $date30DaysAgo = Carbon::now()->subDays(30);

        // Retrieve astrologer_id from the request
        $astrologerId = $request->input('astrologer_id');

        // Check if astrologer_id is provided
        if (!$astrologerId) {
            return response()->json(['status' => false, 'message' => 'Astrologer ID is required.']);
        }

        // Retrieve the astrologer
        $astrologer = User::find($astrologerId);

        // Check if the astrologer exists
        if (!$astrologer) {
            return response()->json(['status' => false, 'message' => 'Astrologer not found.']);
        }

        // Retrieve communication data for the specific astrologer for the last 30 days
        $communications = Communication::where('astrologer_id', $astrologerId)
            ->where('order_count', 1)
            ->where('created_at', '>=', $date30DaysAgo)
            ->orderBy('created_at', 'desc')
            ->get(['astrologer_id', 'type', 'created_at', 'duration_time']);

        // Initialize an array to store the processed data
        $data = [];

        // Process the data
        foreach ($communications as $communication) {
            $date = $communication->created_at->toDateString();
            $type = strtolower($communication->type); // Convert type to lowercase for consistency
            $duration = $communication->duration_time;

            // Check if there's already an entry for this date, if not create one
            $existingDateIndex = array_search($date, array_column($data, 'date'));

            if ($existingDateIndex === false) {
                // Initialize the array for a new date
                $data[] = [
                    'chat' => 0,
                    'video' => 0,
                    'call' => 0,
                    'date' => $date,
                ];
                $existingDateIndex = array_key_last($data);
            }

            // Add the duration to the corresponding type
            if (isset($data[$existingDateIndex][$type])) {
                $data[$existingDateIndex][$type] += $duration;
            }
        }

        // Check if communications were found
        if (empty($data)) {
            return response()->json(['status' => false, 'message' => 'No communications found for the last 30 days.']);
        }

        // Return the processed data
        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function performBy(Request $request)
    {
        $perform = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->where('users.interview_status', 4)
            ->where('users.status', 1)
            ->where('users.user_type', 1)
            ->select('users.id', 'users.name', 'astrologers.display_name')
            ->get();

        $perform = $perform->map(function ($user) {
            if ($user->display_name) {
                $user->name = $user->display_name;
            }
            // Unset display_name from the user object
            unset($user->display_name);
            return $user;
        });

        return response()->json([
            'status' => true,
            'astrologer' => $perform,
        ]);
    }
    public function performByNew(Request $request)
    {
        // Validate input
        $request->validate([
            'suggested_type' => 'required|string', // Expecting a single string value
        ]);

        $suggestedType = $request->input('suggested_type'); // Get the single suggested type

        $perform = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->where('users.interview_status', 4)
            ->where('users.status', 1)
            ->where('users.user_type', 1)
            ->whereRaw('FIND_IN_SET(?, suggested_type)', [$suggestedType]) // Use the single type directly
            ->select('users.id', 'users.name', 'astrologers.display_name')
            ->get();

        // Map the results to replace name with display_name if it exists
        $perform = $perform->map(function ($user) {
            if ($user->display_name) {
                $user->name = $user->display_name;
            }
            unset($user->display_name); // Remove display_name from the user object
            return $user;
        });

        return response()->json([
            'status' => true,
            'astrologer' => $perform,
        ]);
    }
}
