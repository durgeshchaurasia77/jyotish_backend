<?php

namespace App\Http\Controllers;
use App\Models\Kundli;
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
use App\Models\Coupon;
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
class KundliController extends Controller
{
    public function kundliInformation(Request $request)
    {
        $rules = [
            'name' => 'required',
            'gender' => 'required',
            'dob_time' => 'required',
            'pob' => 'required',
        ];

        $validation = Validator::make($request->all(), $rules);

        if ($validation->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validation->errors(),
            ]);
        }
        $user_id = $request->input('user_id');
        $id = $request->input('id');
        $name = $request->input('name');
        $gender = $request->input('gender');
        $dob_time = $request->input('dob_time');
        $pob = $request->input('pob');
        $lng = $request->input('lng');
        $lat = $request->input('lat');
        $dob = $request->input('dob');
        $kundli_details = $request->input('kundli_details');
        $order_id = $request->input('order_id');
        $info_id = $request->input('info_id');

        $Kundli = Kundli::where('id', $id)->first();

        if ($Kundli) {
            $KundliInfo = [
                'name' => (string) $name,
                'dob_time' => (string) $dob_time,
                'gender' => (string) $gender,
                'pob' => (string) $pob,
                'lng' => (string) $lng,
                'lat' => (string) $lat,
                'dob' => (string) $dob,
                'kundli_details' => (string) $kundli_details,
                'order_id' => (string) $order_id,
                'info_id' => (string) $info_id,
            ];
            Kundli::where('id', $id)->update($KundliInfo);
            $KundliInfoUpdate = Kundli::where('id', $id)->first();
            return response()->json([
                'status' => true,
                'message' => 'Automated message updated successfully',
                'data' => $KundliInfoUpdate,
            ]);
        } else {
            // If no automated message exists, create a new one
            $KundliInfo = [
                'id' => (string) $id,
                'dob' => (string) $dob,
                'user_id' => (string) $user_id,
                'name' => (string) $name,
                'dob_time' => (string) $dob_time,
                'gender' => (string) $gender,
                'pob' => (string) $pob,
                'lng' => (string) $lng,
                'lat' => (string) $lat,
                'kundli_details' => (string) $kundli_details,
                'order_id' => (string) $order_id,
                'info_id' => (string) $info_id,
            ];
            $newKundli = Kundli::create($KundliInfo);
            return response()->json([
                'status' => true,
                'message' => 'Automated message added successfully',
                'data' => $newKundli,
            ]);
        }
    }

    public function kundliInformationList(Request $request)
    {
        $user_id = $request->input('user_id');
        $kundliInformationList = Kundli::where('user_id', $user_id)
            ->orderBy('id', 'DESC')
            ->get();
        return response()->json([
            'status' => true,
            'kundliInformationList' => $kundliInformationList,
        ]);
    }
    public function kundliInformationDelete(Request $request)
    {
        $id = $request->input('id');
        $kundliInformationList = Kundli::where('id', $id)->delete();
        return response()->json([
            'status' => true,
        ]);
    }
}
