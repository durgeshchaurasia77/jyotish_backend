<?php

namespace App\Http\Controllers;
use App\Models\UserInfo;
use App\Models\PaymentSuccess;
use App\Models\User;
use App\Models\AstrologerBankDetail;
use App\Models\Astrologer;
use App\Models\AstrologerCategory;
use App\Models\AstrologerChoice;
use App\Models\WalletAstrologer;
use App\Models\Blog;
use App\Models\Category;
use App\Models\FreeChatPrice;
use App\Models\Celebrity;
use App\Models\Customer;
use App\Models\Language;
use App\Models\Product;
use App\Models\ProductPooja;
use App\Models\AstrologerOnlineTime;
use App\Models\Slider;
use Carbon\Carbon;
use App\Models\Interaction;
use App\Models\MonthWithdrawal;
use App\Models\Review;
use App\Models\Refund;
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
use App\Models\InterviewerAssign;
use App\Models\Interviewer;
use App\Models\AstrologerGallery;
use App\Models\Gift;
use App\Models\Recharge;
use App\Models\Coupon;
use App\Models\Wallet;
use App\Models\Communication;
use Log;
use DateTime;
use App\Models\ChMessage;
use App\Models\Skill;
use Illuminate\Support\Facades\Config;
use App\Models\AstroProduct;
use App\Services\Firebase\CustomerFCMService;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
class PaymentSuccessController extends Controller
{

       public function freeChatDelete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'communication_id' => 'required|integer|exists:communications,id',
            'user_id' => 'required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ]);
        }

        $communication_id = $request->input('communication_id');
        $user_id = $request->input('user_id');

        DB::beginTransaction();

        try {
            // Reset the is_flag_free flag
            DB::table('users')
                ->where('id', $user_id)
                ->update(['is_flag_free' => 0]);

            // Delete the free chat communication
            DB::table('communications')
                ->where('id', $communication_id)
                ->where('user_id', $user_id)
                ->update(['is_freechat' => 0]);
                // ->where('is_freechat', 1)
                // ->delete();

            wallet::where('id', $communication_id)->where('user_id', $user_id)->delete();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Free chat deleted successfully.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'An error occurred.',
                'error' => $e->getMessage(),
            ]);
        }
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

    public function paymentOrderProductTest(Request $request)
    {
        try {
            $order_id = $request->input('order_id');

            $randomNumber = Str::random(10);
            $transaction_id = $request->input('transaction_id');
            $remedy_order_id = $request->input('remedy_order_id');
            $order_pooja_id = $request->input('astro_pooja_id');
            $astro_product_id = $request->input('astro_product_id');

            $is_success = $request->input('is_success');

            $url = "https://api.razorpay.com/v1/orders/" . $order_id;

            $apiKey = env('RAZORPAY_KEY_ID_TEST');
            $apiSecret = env('RAZORPAY_KEY_SECRET_TEST');

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret");

            $response = curl_exec($ch);

            curl_close($ch);

            $responseArray = json_decode($response, true);

            // \Log::info('Razorpay Response: ', $responseArray);

            $razorpayOrderId = $responseArray['id'];
            $paymentStatus = $responseArray['status'];

            $wallet1 = Wallet::where('payment_id', $order_id)
                ->orderBy('id', 'DESC')
                ->first();
            $newPaymentId = "";
            if (isset($wallet1->product_id)) {
            } elseif (isset($wallet1->pooja_id)) {
            } elseif (isset($wallet1->remedy_id)) {
            } else {
                $cashbackSuffix = '';
                if (isset($wallet1->cashback) && $wallet1->cashback != '0.00') {
                    $prefix = 'CB';
                    $cashbackSuffix = $wallet1->cashback . '.00';
                    $newPaymentId = $prefix . $cashbackSuffix . ' -PL-' . $randomNumber;
                    $wallet1->update([
                        'payment_id' => $newPaymentId,
                        'updated_at' => now(),
                    ]);
                }
            }

            if ($astro_product_id) {
                AstroProduct::where('id', $astro_product_id)->update([
                    'status' => 1,
                    'updated_at' => now(),
                ]);
            }

            if ($order_pooja_id) {
                DB::table('order_poojas')
                    ->where('id', $order_pooja_id)
                    ->update([
                        'status' => 1,
                        'updated_at' => now(),
                    ]);
            }

            if ($remedy_order_id) {
                DB::table('order_remedies')
                    ->where('id', $remedy_order_id)
                    ->update([
                        'status' => 1,
                        'updated_at' => now(),
                    ]);
            }

            $payment = PaymentSuccess::where('order_id', $razorpayOrderId)->first();

            if ($paymentStatus == 'paid' || $paymentStatus == 'captured') {
                $wallet = Wallet::where('payment_id', $order_id)->first();
                $wallet->update(['is_success' => 1]);

                Wallet::where('parent_id', $wallet->id)
                    ->whereNotNull('parent_id')
                    ->update(['is_success' => 1]);
            }

            if ($paymentStatus == 'paid' || $paymentStatus == 'captured') {
                $final = 1;
            } elseif ($paymentStatus == 'failed') {
                $final = 2;
            } else {
                $final = 0;
            }
            if ($payment) {
                $payment->update([
                    'transaction_id' => $transaction_id ?? "",
                    'is_success' => $final,
                    'payment_status' => $paymentStatus ?? "",
                    'updated_at' => now(),
                ]);
            } else {
                // \Log::warning("Payment record not found for order_id: $razorpayOrderId");
            }

            return response()->json([
                'status' => true,
                'payment' => $payment,
                'wallet' => $wallet1 ?? '',
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }
    public function createOrderPoojaTest(Request $request)
    {
        if ($request->isMethod('post')) {
            if ($request->is_wallet == 1) {
                $check = $this->amountUser($request->user_id);
                if ($check == 0) {
                    return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                }
            }

            $current_time = Carbon::now();

            $checkpooja = DB::table('order_poojas')
                ->join('wallets', 'order_poojas.id', '=', 'wallets.order_pooja_id')
                ->where('order_poojas.customer_id', $request->user_id)
                ->where('order_poojas.poojas_id', $request->product_id)
                ->where('order_poojas.astrologer_id', $request->astrologer_id)
                ->where('wallets.is_success', 1)
                ->first();

            if ($checkpooja) {
                // Convert the pooja_time from the database to a Carbon instance
                $pooja_time = Carbon::parse($checkpooja->pooja_time);

                // Check if the pooja_time has not expired
                if ($current_time->lt($pooja_time)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Pooja order already exists for this user and cannot be booked again until the current pooja_time expires.',
                    ]);
                }
            }

            try {
                $randomNumber = Str::random(10);
                $user_id = $request->input('user_id');
                $user_info_id = $request->input('user_info_id');
                $astrologer_id = $request->input('astrologer_id');
                $suggested_astro_id = $request->input('suggested_astro_id');
                $order_pooja_id = $request->input('product_id');
                $poojaPrice = $request->input('pooja_price');
                $amount = $request->input('amount');
                $remainingBalance1 = 0;
                $astroPooja21 = 0;
                if ($suggested_astro_id == null) {
                    $astroPoojas = ProductPooja::where('id', $order_pooja_id)
                        ->where('astrologer_id', $astrologer_id)
                        ->first();
                    if (!$astroPoojas) {
                        return response()->json(['status' => false, 'message' => 'AstroPooja not found for the astrologer 1.']);
                    }
                    $dataPooja = [
                        'customer_id' => $user_id,
                        'astrologer_id' => $astrologer_id,
                        'poojas_id' => $astroPoojas->id,
                        'pooja_time' => $astroPoojas->time,
                        'category_id' => $astroPoojas->category,
                        'created_at' => now(),
                    ];
                    $astroPooja21 = DB::table('order_poojas')->insertGetId($dataPooja);
                }
                $customer = User::find($user_id);
                if (!$customer) {
                    return response()->json(['status' => false, 'message' => 'User ID does not exist.']);
                }
                if ($suggested_astro_id) {
                    $astroPooja = DB::table('order_poojas')->where('suggested_astro_id', $suggested_astro_id);

                    if ($astroPooja21 != 0) {
                        $astroPooja = $astroPooja->where('id', $astroPooja21)->first();
                    } else {
                        $astroPooja = $astroPooja
                            ->where('poojas_id', $order_pooja_id)
                            ->orderBy('id', 'desc')
                            ->first();
                    }
                    if (!$astroPooja) {
                        return response()->json(['status' => false, 'message' => 'AstroPooja not found for the create own suggested_astro.']);
                    }
                } else {
                    $astroPooja = DB::table('order_poojas')->where('astrologer_id', $astrologer_id);
                    if ($astroPooja21 != 0) {
                        $astroPooja = $astroPooja->where('id', $astroPooja21);
                    }
                    $astroPooja = $astroPooja->orderBy('id', 'desc')->first();
                    if (!$astroPooja) {
                        return response()->json(['status' => false, 'message' => 'AstroPooja not found for the astrologer 3.']);
                    }
                }
                $url = "https://api.razorpay.com/v1/orders";
                $apiKey = env('RAZORPAY_KEY_ID_TEST');
                $apiSecret = env('RAZORPAY_KEY_SECRET_TEST');
                $data = [
                    'amount' => (int) $amount * 100, // Amount in paise
                    'currency' => 'INR',
                    'receipt' => 'PR-RA-' . $randomNumber,
                    'payment_capture' => 1, // Auto-capture payment
                ];
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret"); // Razorpay API Authentication
                $response = curl_exec($ch);
                if (curl_errno($ch)) {
                    throw new \Exception('Razorpay API Error: ' . curl_error($ch));
                }
                curl_close($ch);
                $responseArray = json_decode($response, true);
                if (!isset($responseArray['id'])) {
                    throw new \Exception('Failed to retrieve order_id from Razorpay');
                }
                $razorpayOrderId = $responseArray['id'];
                $gstRate = 0.18;
                $amountWithoutGST = $amount / (1 + $gstRate);
                $gstAmountnew1 = $amount - $amountWithoutGST;
                $gstAmount = round(max($gstAmountnew1, 0), 2);

                $price = (int) $poojaPrice;
                $a = $amountWithoutGST;
                $wallet = $this->amountUser($user_id);
                $astroPooja1 = ProductPooja::where('id', $order_pooja_id)->first();
                // dd($astroPooja1->title);
                if ($wallet > 0) {
                    if ($request->is_wallet == 1 && $wallet != null && $wallet > 0) {
                        if ($price >= $wallet) {
                            $remainingBalance = $price - $wallet;
                            if ($remainingBalance >= 0) {
                                $remainingBalance = 0;
                            }
                            $remainingBalance1 = $price - $wallet;
                            $walletDeducted = $wallet;
                            $wtotal = $wallet;
                            $gstAmountnew2 = $remainingBalance1 * $gstRate;
                            $gstAmount = round(max($gstAmountnew2, 0), 2);
                        } else {
                            $remainingBalance = $wallet - $price;
                            $walletDeducted = $wallet;
                            $wtotal = $price;
                        }
                        $o_id = $razorpayOrderId;
                        if ($wallet != 0 && $wallet >= $poojaPrice) {
                            $payment3 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => $wtotal,
                                'price' => $poojaPrice,
                                // 'total_value' => $remainingBalance,
                                'wallet_deducted' => $wtotal,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja13',
                                'is_success' => 1,
                                'is_wallet' => 1,
                            ]);
                            $payments = DB::table('order_poojas')
                                ->where('id', $payment3->order_pooja_id)
                                ->update([
                                    'status' => 1,
                                    'updated_at' => now(),
                                ]);
                            $payment = $payment3;
                            $payment->order_id = $payment3->payment_id;
                            $payment->amount = $payment3->value;
                            $payment->current_date_time = "";
                            $payment->gst_amount = 0;
                            $payment->total_amount = $payment3->total_value;
                            $payment->wallet_deducted = 0;
                        } else {
                            $payment = PaymentSuccess::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $request->user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'order_id' => $o_id,
                                'amount' => round(max($a, 0), 2),
                                'price' => $poojaPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                'total_amount' => $walletDeducted + $a + $gstAmount,
                                'current_date_time' => now(),
                                'payment_type' => 'debit',
                                'remark' => 'Purchase of AT-Money via razorpay3',
                                'is_success' => 0,
                            ]);
                            $payment9 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => round(max($a, 0), 2),
                                'price' => $poojaPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                // 'total_value' => $remainingBalance,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja11',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet8 = $this->amountAstrologer($astrologer_id);
                        if ($wallet8 > 0) {
                            $remainingBalance2 = $price + $wallet8;
                            $remainingBalance3 = $price - $wallet8;
                            $walletDeducted = $wallet8;
                            $wtotal = $price;
                            $gstAmountnew3 = $remainingBalance2 * $gstRate;
                            $gstAmount = round(max($gstAmountnew3, 0), 2);
                        } else {
                            $remainingBalance2 = $wallet8 ?? 0 + $price;
                            $walletDeducted = $wallet8 ?? 0;
                            $wtotal = $price;
                        }
                        if ($wallet > $poojaPrice) {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => $wtotal,
                                'price' => $poojaPrice,
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja10',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => round(max($a, 0), 2),
                                'price' => $poojaPrice,
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja9',
                                'is_success' => 0,
                            ]);
                        }
                    } else {
                        $totalPriceWithGST = $a + $gstAmount;
                        $payment = PaymentSuccess::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'user_id' => $request->user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'order_id' => $razorpayOrderId,
                            'amount' => round(max($a, 0), 2),
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            'total_amount' => $totalPriceWithGST,
                            'payment_type' => 'debit',
                            'current_date_time' => now(),
                            'is_success' => 0,
                            'remark' => 'Purchase of AT-Money via razorpay43',
                        ]);
                        $wallet6 = $this->amountUser($user_id);
                        if ($wallet6 > 0) {
                            $paymenta = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                // 'total_value' => $wallet6,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Booked Pooja', //direct
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment8 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja7',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet5 = $this->amountAstrologer($astrologer_id);
                        if ($wallet5 > 0) {
                            $payment6 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                // 'total_value' => $price + $wallet5,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja6',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment3 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja5',
                                'is_success' => 0,
                            ]);
                        }
                    }
                } else {
                    $totalPriceWithGST = $a + $gstAmount;
                    $payment = PaymentSuccess::create([
                        'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                        'order_pooja_id' => $astroPooja->id,
                        'user_id' => $request->user_id,
                        'user_info_id' => $user_info_id,
                        'astrologer_id' => $astrologer_id,
                        'pooja_id' => $astroPooja->poojas_id,
                        'order_id' => $razorpayOrderId,
                        'amount' => round(max($a, 0), 2),
                        'price' => $poojaPrice,
                        'gst_amount' => $gstAmount,
                        'total_amount' => $totalPriceWithGST,
                        'payment_type' => 'debit',
                        'current_date_time' => now(),
                        'is_success' => 0,
                        'remark' => 'Purchase of AT-Money via razorpay direct',
                    ]);
                    $wallet6 = $this->amountUser($user_id);
                    if ($wallet6 > 0) {
                        $paymenta = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            'wallet_deducted' => $price,
                            // 'total_value' => $wallet6 - $price,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja4',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment8 = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            // 'wallet_deducted' => $price,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja3',
                            'is_success' => 0,
                        ]);
                    }
                    $wallet5 = $this->amountAstrologer($astrologer_id);
                    if ($wallet5 > 0) {
                        $payment6 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'customer_d_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'credit',
                            'value' => $price,
                            'price' => $poojaPrice,
                            // 'total_value' => $price + $wallet5,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja2',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment3 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'customer_d_id' => $user_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'credit',
                            'user_info_id' => $user_info_id,
                            'value' => $price,
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja1',
                            'is_success' => 0,
                        ]);
                    }
                }

                $payment = [
                    'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                    'order_pooja_id' => $astroPooja->id,
                    'user_info_id' => $payment->user_info_id ?? "",
                    'user_id' => $payment->user_id,
                    'astrologer_id' => $payment->astrologer_id,
                    'pooja_id' => $payment->pooja_id,
                    'order_id' => $payment->order_id,
                    'price' => $payment->price,
                    'value' => (string) $payment->amount,
                    'gst_amount' => (string) $payment->gst_amount,
                    'total_value' => (string) $payment->total_amount,
                    'payment_type' => $payment->payment_type,
                    'current_date_time' => $payment->current_date_time ?? "",
                    'is_success' => $payment->is_success,
                    'remark' => $payment->remark,
                    'remark2' => $payment->remark2,
                    'wallet_deducted' => $payment->wallet_deducted ?? "",
                    'created_at' => $payment->created_at ?? "",
                    'id' => $payment->id,
                    'RAZORPAY_KEY_ID' => $apiKey,
                    'RAZORPAY_KEY_SECRET' => $apiSecret,
                ];

                return response()->json([
                    'status' => true,
                    'payment' => $payment,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage(), 'line' => $e->getLine()]);
            }
        }
    }


    public function createOrderProductTest(Request $request)
    {
        // dd($request->all());
        if ($request->isMethod('post')) {
            if ($request->is_wallet == 1) {
                $check = $this->amountUser($request->user_id);
                if ($check == 0) {
                    return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                }
            }

            try {
                $randomNumber = Str::random(10);
                $user_id = $request->input('user_id');
                $user_info_id = $request->input('user_info_id');
                $astrologer_id = $request->input('astrologer_id');
                $suggested_astro_id = $request->input('suggested_astro_id');
                $astro_remedy_id = $request->input('remedy_id');
                $remedyPrice = $request->input('remedy_price');
                $amount = $request->input('amount');
                $remainingBalance1 = 0;
                $astroRemedy1 = 0;
                if ($suggested_astro_id == null) {
                    $astroRemedys = Product::join('astro_products', 'products.id', '=', 'astro_products.product_id')
                        ->where('astro_products.product_id', $astro_remedy_id)
                        ->where('astro_products.astrologer_id', $astrologer_id)
                        ->first();
                    if (!$astroRemedys) {
                        return response()->json(['status' => false, 'message' => ' Remedy No Found']);
                    }
                    $dataRemedy = [
                        'user_id' => $user_id,
                        'astrologer_id' => $astrologer_id,
                        'remedy_id' => $astroRemedys->product_id,
                        'category_id' => $astroRemedys->category,
                        'created_at' => now(),
                    ];
                    $astroRemedy1 = DB::table('order_remedies')->insertGetId($dataRemedy);
                }
                $customer = User::find($user_id);

                if (!$customer) {
                    return response()->json(['status' => false, 'message' => 'User ID does not exist.']);
                }
                if ($suggested_astro_id) {
                    $astroRemedies = DB::table('order_remedies')->where('suggested_astro_id', $suggested_astro_id);

                    if ($astroRemedy1 != 0) {
                        // dd('1');
                        $astroRemedies = $astroRemedies->where('id', $astroRemedy1)->first();
                    } else {
                        $astroRemedies = $astroRemedies
                            ->where('remedy_id', $astro_remedy_id)
                            ->orderBy('id', 'desc')
                            ->first();
                        // dd($astroRemedies);
                    }
                    if (!$astroRemedies) {
                        return response()->json(['status' => false, 'message' => 'astroRemedies not found for the create own suggested_astro.']);
                    }
                } else {
                    $astroRemedies = DB::table('order_remedies')->where('astrologer_id', $astrologer_id);
                    if ($astroRemedy1 != 0) {
                        $astroRemedies = $astroRemedies->where('id', $astroRemedy1);
                    }
                    $astroRemedies = $astroRemedies->orderBy('id', 'desc')->first();
                    if (!$astroRemedies) {
                        return response()->json(['status' => false, 'message' => 'astroRemedies not found for the astrologer 3.']);
                    }
                }
                $url = "https://api.razorpay.com/v1/orders";
                $apiKey = env('RAZORPAY_KEY_ID_TEST');
                $apiSecret = env('RAZORPAY_KEY_SECRET_TEST');
                $data = [
                    'amount' => (int) $amount * 100, // Amount in paise
                    'currency' => 'INR',
                    'receipt' => 'PR-RA-' . $randomNumber,
                    'payment_capture' => 1, // Auto-capture payment
                ];
                // dd($data);
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret"); // Razorpay API Authentication
                $response = curl_exec($ch);
                if (curl_errno($ch)) {
                    throw new \Exception('Razorpay API Error: ' . curl_error($ch));
                }
                curl_close($ch);
                $responseArray = json_decode($response, true);
                // dd( $response );
                if (!isset($responseArray['id'])) {
                    throw new \Exception('Failed to retrieve order_id from Razorpay');
                }
                $razorpayOrderId = $responseArray['id'];
                $gstRate = 0.18;
                $amountWithoutGST = $amount / (1 + $gstRate);
                $gstAmountnew1 = $amount - $amountWithoutGST;
                // dd($amountWithoutGST ,$gstAmountnew1);
                // $gstAmount = round(max($gstAmountnew1, 0), 2);
                $price = (int) $remedyPrice;
                $a = $amountWithoutGST;
                // if($request->is_wallet == 1){

                $gstAmount = round(max($gstAmountnew1, 0), 2);
                // }
                $wallet = $this->amountUser($user_id);

                $astroRemedy = Product::where('id', $astro_remedy_id)->first();
                // dd('HERE',$astroRemedy );
                if ($wallet > 0) {
                    if ($request->is_wallet == 1 && $wallet != null && $wallet > 0) {
                        if ($price >= $wallet) {
                            $remainingBalance = $price - $wallet;
                            if ($remainingBalance >= 0) {
                                $remainingBalance = 0;
                            }
                            $remainingBalance1 = $price - $wallet;
                            $walletDeducted = $wallet;
                            $wtotal = $wallet;
                            $gstAmountnew2 = $remainingBalance1 * $gstRate;
                            $gstAmount = round(max($gstAmountnew2, 0), 2);
                        } else {
                            $remainingBalance = $wallet - $price;
                            $walletDeducted = $wallet;
                            $wtotal = $price;
                        }
                        // dd( $price);

                        $o_id = $razorpayOrderId;
                        if ($wallet != 0 && $wallet >= $remedyPrice) {
                            $payment3 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => $wtotal,
                                'price' => $remedyPrice,
                                // 'total_value' => $remainingBalance,
                                'wallet_deducted' => $wtotal,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy13',
                                'is_success' => 1,
                                'is_wallet' => 1,
                            ]);
                            $payments = DB::table('order_remedies')
                                ->where('id', $payment3->astro_remedy_id)
                                ->update([
                                    'status' => 1,
                                    'updated_at' => now(),
                                ]);
                            $payment = $payment3;
                            $payment->order_id = $payment3->payment_id;
                            $payment->amount = $payment3->value;
                            $payment->current_date_time = "";
                            $payment->gst_amount = 0;
                            $payment->total_amount = $payment3->total_value;
                            $payment->wallet_deducted = 0;
                        } else {
                            $payment = PaymentSuccess::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $request->user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'order_id' => $o_id,
                                'amount' => round(max($a, 0), 2),
                                'price' => $remedyPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                'total_amount' => $walletDeducted + $a + $gstAmount,
                                'current_date_time' => now(),
                                'payment_type' => 'debit',
                                'remark' => 'Purchase of AT-Money via razorpay3',
                                'is_success' => 0,
                            ]);
                            $payment9 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => round(max($a, 0), 2),
                                'price' => $remedyPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                // 'total_value' => $remainingBalance,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy11',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet8 = $this->amountAstrologer($astrologer_id);
                        if ($wallet8 > 0) {
                            $remainingBalance2 = $price + $wallet8;
                            $remainingBalance3 = $price - $wallet8;
                            $walletDeducted = $wallet8;
                            $wtotal = $price;
                            $gstAmountnew3 = $remainingBalance2 * $gstRate;
                            $gstAmount = round(max($gstAmountnew3, 0), 2);
                        } else {
                            $remainingBalance2 = $wallet8 ?? 0 + $price;
                            $walletDeducted = $wallet8 ?? 0;
                            $wtotal = $price;
                        }
                        if ($wallet > $remedyPrice) {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'value' => $wtotal,
                                'price' => $remedyPrice,
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy10',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'price' => $remedyPrice,
                                'value' => round(max($a, 0), 2),
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy9',
                                'is_success' => 0,
                            ]);
                        }
                    } else {
                        $totalPriceWithGST = $a + $gstAmount;
                        $payment = PaymentSuccess::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'user_id' => $request->user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'order_id' => $razorpayOrderId,
                            'amount' => round(max($a, 0), 2),
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            'total_amount' => $totalPriceWithGST,
                            'payment_type' => 'debit',
                            'current_date_time' => now(),
                            'is_success' => 0,
                            'remark' => 'Purchase of AT-Money via razorpay43',
                        ]);
                        $wallet6 = $this->amountUser($user_id);
                        if ($wallet6 > 0) {
                            $paymenta = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                // 'total_value' => $wallet6,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Booked Remedy', //direct
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment8 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy7',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet5 = $this->amountAstrologer($astrologer_id);
                        if ($wallet5 > 0) {
                            $payment6 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                // 'total_value' => $price + $wallet5,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy6',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment3 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy5',
                                'is_success' => 0,
                            ]);
                        }
                    }
                } else {
                    // $gstAmount = round(max($gstAmountnew1, 0), 2);

                    $totalPriceWithGST = $a + $gstAmount;
                    // dd(    $totalPriceWithGST);
                    $payment = PaymentSuccess::create([
                        'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                        'astro_remedy_id' => $astroRemedies->id,
                        'user_id' => $request->user_id,
                        'user_info_id' => $user_info_id,
                        'astrologer_id' => $astrologer_id,
                        'remedy_id' => $astroRemedies->remedy_id,
                        'order_id' => $razorpayOrderId,
                        'amount' => round(max($a, 0), 2),
                        'price' => $remedyPrice,
                        'gst_amount' => $gstAmount,
                        'total_amount' => $totalPriceWithGST,
                        'payment_type' => 'debit',
                        'current_date_time' => now(),
                        'is_success' => 0,
                        'remark' => 'Purchase of AT-Money via razorpay direct',
                    ]);
                    $wallet6 = $this->amountUser($user_id);
                    if ($wallet6 > 0) {
                        $paymenta = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            'wallet_deducted' => $price,
                            // 'total_value' => $wallet6 - $price,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy4',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment8 = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            // 'wallet_deducted' => $price,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy3',
                            'is_success' => 0,
                        ]);
                    }
                    $wallet5 = $this->amountAstrologer($astrologer_id);
                    if ($wallet5 > 0) {
                        $payment6 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'customer_d_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'credit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            // 'total_value' => $price + $wallet5,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy2',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment3 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'customer_d_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'credit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy1',
                            'is_success' => 0,
                        ]);
                    }
                }

                $payment = [
                    'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                    'astro_remedy_id' => $astroRemedies->id,
                    'user_id' => $payment->user_id,
                    'user_info_id' => $payment->user_info_id ?? "",
                    'astrologer_id' => $payment->astrologer_id,
                    'remedy_id' => $payment->remedy_id,
                    'order_id' => $payment->order_id,
                    'price' => $payment->price,
                    'value' => (string) $payment->amount,
                    'gst_amount' => (string) $payment->gst_amount,
                    'total_value' => (string) $payment->total_amount,
                    'payment_type' => $payment->payment_type,
                    'current_date_time' => $payment->current_date_time ?? "",
                    'is_success' => $payment->is_success,
                    'remark' => $payment->remark,
                    'remark2' => $payment->remark2,
                    'wallet_deducted' => $payment->wallet_deducted ?? "",
                    'created_at' => $payment->created_at ?? "",
                    'id' => $payment->id,
                    'RAZORPAY_KEY_ID' => $apiKey,
                    'RAZORPAY_KEY_SECRET' => $apiSecret,
                ];

                return response()->json([
                    'status' => true,
                    'payment' => $payment,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage(), 'line' => $e->getLine()]);
            }
        }
    }

    public function createTransactionNewTest(Request $request)
    {
        if ($request->isMethod('get')) {
            $amount = $request->input('amount');
            $recharge = Recharge::where('status', 1)
                ->where('price', $amount)
                ->first();

            $cashback = $recharge != null && $recharge->discount_percentage > 0 ? $amount * ($recharge->discount_percentage / 100) : 0;

            $gstAmount2 = ($amount * 18) / 100;
            $totalPriceWithGST = $amount + $gstAmount2;
            $gstAmountnew = $totalPriceWithGST - $amount;
            $gstAmount = round(max($gstAmountnew, 0), 2);

            return response()->json([
                'status' => true,
                'recharge' => [
                    'price' => $amount,
                    'discount_percentage' => $recharge->discount_percentage ?? "0",
                    'cashback' => $cashback,
                    'gst_amount' => $gstAmount,
                    'total_price_with_gst' => $totalPriceWithGST,
                ],
            ]);
        }

        if ($request->isMethod('post')) {
            try {
                // Generate Random Order ID
                $randomNumber = Str::random(10);
                $amount = $request->input('amount');

                // Calculate GST and Cashback
                $gstRate = 0.18;
                $amountWithoutGST = $amount / (1 + $gstRate);
                $gstAmountnew = $amount - $amountWithoutGST;
                $gstAmount = round(max($gstAmountnew, 0), 2);
                // Check if the recharge plan exists
                $recharge = Recharge::where('status', 1)
                    ->where('price', $amountWithoutGST)
                    ->first();

                // Razorpay API credentials
                $url = "https://api.razorpay.com/v1/orders";
                $apiKey = env('RAZORPAY_KEY_ID_TEST');
                $apiSecret = env('RAZORPAY_KEY_SECRET_TEST');

                // Prepare Razorpay order data
                $data = [
                    'amount' => $amount * 100, // Amount in paise
                    'currency' => 'INR',
                    'receipt' => 'PR-RA-' . $randomNumber,
                    'payment_capture' => 1, // Auto-capture payment
                ];

                // Make API request to Razorpay
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret");

                $response = curl_exec($ch);
                if (curl_errno($ch)) {
                    throw new \Exception('Razorpay API Error: ' . curl_error($ch));
                }
                curl_close($ch);

                $responseArray = json_decode($response, true);
                if (!isset($responseArray['id'])) {
                    throw new \Exception('Failed to retrieve order_id from Razorpay');
                }

                $razorpayOrderId = $responseArray['id'];
                $cashback = $recharge ? $amountWithoutGST * ($recharge->discount_percentage / 100) : null;

                // Store Payment Data
                $payment = PaymentSuccess::create([
                    'user_id' => $request->user_id,
                    'amount' => $amountWithoutGST,
                    'gst_amount' => $gstAmount,
                    'total_amount' => $amount,
                    'current_date_time' => now(),
                    'order_id' => $razorpayOrderId,
                    'is_success' => 0,
                    'remark' => 'Purchase of AT-Money via Razorpay',
                ]);

                // Update Wallet
                $lastWallet = Wallet::where('user_id', $payment->user_id)
                    ->where('is_success', 1)
                    ->latest()
                    ->first();
                $newWalletTotal = ($lastWallet->total_value ?? 0) + $payment->amount;

                $wallet = Wallet::create([
                    'user_id' => $payment->user_id,
                    'payment_id' => $razorpayOrderId,
                    'payment_type' => 'credit',
                    'value' => $payment->amount,
                    'total_value' => $newWalletTotal,
                    'gst_amount' => $payment->gst_amount,
                    'remark' => 'Purchase of AT-Money via Razorpay',
                    'is_success' => 0,
                ]);

                // Handle Cashback
                if ($cashback) {
                    $wallet->total_value += $cashback;
                    Wallet::create([
                        'parent_id' => $wallet->id,
                        'user_id' => $payment->user_id,
                        'payment_id' => $razorpayOrderId,
                        'payment_type' => 'credit',
                        'value' => $cashback,
                        'total_value' => $wallet->total_value,
                        'cashback' => $cashback,
                        'remark' => 'Cashback',
                        'is_success' => 0,
                    ]);
                }

                // Prepare API response
                $pay = PaymentSuccess::where('user_id', $request->user_id)
                    ->where('is_success', 0)
                    ->latest()
                    ->first();

                return response()->json([
                    'status' => true,
                    'payment' => [
                        'RAZORPAY_KEY_ID' => $apiKey,
                        'RAZORPAY_KEY_SECRET' => $apiSecret,
                        'user_id' => $pay->user_id,
                        'order_id' => $pay->order_id,
                        'value' => $pay->amount,
                        'gst_amount' => $pay->gst_amount,
                        'total_value' => $pay->total_amount,
                        'current_date_time' => $pay->current_date_time ?? "",
                        'is_success' => $pay->is_success,
                        'remark' => $pay->remark,
                        'created_at' => $pay->created_at ?? "",
                        'updated_at' => $pay->updated_at ?? "",
                        'id' => $pay->id,
                    ],
                ]);
            } catch (\Exception $e) {
                // \Log::error('Razorpay Exception: ' . $e->getMessage());
                return response()->json([
                    'status' => false,
                    'message' => 'Error: ' . $e->getMessage(),
                ]);
            }
        }
    }

    public function astrologerRemedyTest(Request $request)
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

                $dataRemedy = [
                    'customer_id' => $request->user_id,
                    'astrologer_id' => $request->astrologer_id,
                    // 'poojas_id' =>  $request->pooja_id,
                    // 'pooja_time' => $request->pooja_time,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID,
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    'remedy_name' => $request->product_name,
                    'image' => $json_array,
                    'created_at' => now(),
                ];
                $AstrologerRemedy = DB::table('order_remedies')->insert($dataRemedy);
                $AstrologerRemedyFetch = DB::table('order_remedies')
                    ->where('id', $AstrologerRemedy->id)
                    ->first();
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
                    // 'product_name' => $request->product_name,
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
                // dd($product);
                if ($product == null) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Select Remedy is wrong',
                    ]);
                }

                $price = $product->price;

                $dataRemedy = [
                    'astrologer_id' => $request->astrologer_id,
                    'user_id' => $request->user_id,
                    'image' => $json_array ?? "",
                    'type' => $request->type . ' ' . $request->type2,
                    'category_id' => $request->category,
                    // 'remedy_name' => $request->product_name,
                    'remedy_id' => $request->product_name,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'description' => $request->description,
                    'price' => $price,
                    'order_id' => $orderID,
                    'created_at' => now(),
                ];
                $AstrologerRemedy = DB::table('order_remedies')->insertGetId($dataRemedy);
                $AstrologerRemedyFetch = DB::table('order_remedies')
                    ->where('id', $AstrologerRemedy)
                    ->first();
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
                    'remedy_id' => $AstrologerRemedy->id,
                    'price' => $request->price,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID ?? '', // Ensure $orderID is defined or set a default
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    'image' => $images_string ?? "", // Full list of images or empty JSON array
                    'category_id' => $request->category,
                    'created_at' => now(),
                ];

                $AstrologerRemedy1 = DB::table('order_remedies')->insertGetId($AstrologerRemedy12);
            } elseif ($request->suggested_type == 3) {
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

    public function createTransactionNew(Request $request)
    {
        if ($request->isMethod('get')) {
            $amount = $request->input('amount');
            $recharge = Recharge::where('status', 1)
                ->where('price', $amount)
                ->first();

            $cashback = $recharge != null && $recharge->discount_percentage > 0 ? $amount * ($recharge->discount_percentage / 100) : 0;

            $gstAmount2 = ($amount * 18) / 100;
            $totalPriceWithGST = $amount + $gstAmount2;
            $gstAmountnew = $totalPriceWithGST - $amount;
            $gstAmount = round(max($gstAmountnew, 0), 2);

            return response()->json([
                'status' => true,
                'recharge' => [
                    'price' => $amount,
                    'discount_percentage' => $recharge->discount_percentage ?? "0",
                    'cashback' => $cashback,
                    'gst_amount' => $gstAmount,
                    'total_price_with_gst' => $totalPriceWithGST,
                ],
            ]);
        }

        if ($request->isMethod('post')) {
            try {
                // Generate Random Order ID
                $randomNumber = Str::random(10);
                $amount = $request->input('amount');

                // Calculate GST and Cashback
                $gstRate = 0.18;
                $amountWithoutGST = $amount / (1 + $gstRate);
                $gstAmountnew = $amount - $amountWithoutGST;
                $gstAmount = round(max($gstAmountnew, 0), 2);
                // Check if the recharge plan exists
                $recharge = Recharge::where('status', 1)
                    ->where('price', $amountWithoutGST)
                    ->first();

                // Razorpay API credentials
                $url = "https://api.razorpay.com/v1/orders";
                $apiKey = env('RAZORPAY_KEY_ID');
                $apiSecret = env('RAZORPAY_KEY_SECRET');

                // Prepare Razorpay order data
                $data = [
                    'amount' => $amount * 100, // Amount in paise
                    'currency' => 'INR',
                    'receipt' => 'PR-RA-' . $randomNumber,
                    'payment_capture' => 1, // Auto-capture payment
                ];

                // Make API request to Razorpay
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret");

                $response = curl_exec($ch);
                if (curl_errno($ch)) {
                    throw new \Exception('Razorpay API Error: ' . curl_error($ch));
                }
                curl_close($ch);

                $responseArray = json_decode($response, true);
                if (!isset($responseArray['id'])) {
                    throw new \Exception('Failed to retrieve order_id from Razorpay');
                }

                $razorpayOrderId = $responseArray['id'];
                $cashback = $recharge ? $amountWithoutGST * ($recharge->discount_percentage / 100) : null;

                // Store Payment Data
                $payment = PaymentSuccess::create([
                    'user_id' => $request->user_id,
                    'amount' => $amountWithoutGST,
                    'gst_amount' => $gstAmount,
                    'total_amount' => $amount,
                    'current_date_time' => now(),
                    'order_id' => $razorpayOrderId,
                    'is_success' => 0,
                    'remark' => 'Purchase of AT-Money via Razorpay',
                ]);

                // Update Wallet
                $lastWallet = Wallet::where('user_id', $payment->user_id)
                    ->where('is_success', 1)
                    ->latest()
                    ->first();
                $newWalletTotal = ($lastWallet->total_value ?? 0) + $payment->amount;

                $wallet = Wallet::create([
                    'user_id' => $payment->user_id,
                    'payment_id' => $razorpayOrderId,
                    'payment_type' => 'credit',
                    'value' => $payment->amount,
                    'total_value' => $newWalletTotal,
                    'gst_amount' => $payment->gst_amount,
                    'remark' => 'Purchase of AT-Money via Razorpay',
                    'is_success' => 0,
                ]);

                // Handle Cashback
                if ($cashback) {
                    $wallet->total_value += $cashback;
                    Wallet::create([
                        'parent_id' => $wallet->id,
                        'user_id' => $payment->user_id,
                        'payment_id' => $razorpayOrderId,
                        'payment_type' => 'credit',
                        'value' => $cashback,
                        'total_value' => $wallet->total_value,
                        'cashback' => $cashback,
                        'remark' => 'Cashback',
                        'is_success' => 0,
                    ]);
                }

                // Prepare API response
                $pay = PaymentSuccess::where('user_id', $request->user_id)
                    ->where('is_success', 0)
                    ->latest()
                    ->first();

                return response()->json([
                    'status' => true,
                    'payment' => [
                        'RAZORPAY_KEY_ID' => $apiKey,
                        'RAZORPAY_KEY_SECRET' => $apiSecret,
                        'user_id' => $pay->user_id,
                        'order_id' => $pay->order_id,
                        'value' => $pay->amount,
                        'gst_amount' => $pay->gst_amount,
                        'total_value' => $pay->total_amount,
                        'current_date_time' => $pay->current_date_time ?? "",
                        'is_success' => $pay->is_success,
                        'remark' => $pay->remark,
                        'created_at' => $pay->created_at ?? "",
                        'updated_at' => $pay->updated_at ?? "",
                        'id' => $pay->id,
                    ],
                ]);
            } catch (\Exception $e) {
                // \Log::error('Razorpay Exception: ' . $e->getMessage());
                return response()->json([
                    'status' => false,
                    'message' => 'Error: ' . $e->getMessage(),
                ]);
            }
        }
    }

    public function paymentOrderProduct(Request $request)
    {
        try {
            $order_id = $request->input('order_id');

            $randomNumber = Str::random(10);
            $transaction_id = $request->input('transaction_id');
            $remedy_order_id = $request->input('remedy_order_id');
            $order_pooja_id = $request->input('astro_pooja_id');
            $astro_product_id = $request->input('astro_product_id');

            $is_success = $request->input('is_success');

            $url = "https://api.razorpay.com/v1/orders/" . $order_id;

            $apiKey = env('RAZORPAY_KEY_ID');
            $apiSecret = env('RAZORPAY_KEY_SECRET');

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret");

            $response = curl_exec($ch);

            curl_close($ch);

            $responseArray = json_decode($response, true);

            // \Log::info('Razorpay Response: ', $responseArray);

            $razorpayOrderId = $responseArray['id'];
            $paymentStatus = $responseArray['status'];

            $wallet1 = Wallet::where('payment_id', $order_id)
                ->orderBy('id', 'DESC')
                ->first();
            $newPaymentId = "";
            if (isset($wallet1->product_id)) {
            } elseif (isset($wallet1->pooja_id)) {
            } elseif (isset($wallet1->remedy_id)) {
            } else {
                $cashbackSuffix = '';
                if (isset($wallet1->cashback) && $wallet1->cashback != '0.00') {
                    $prefix = 'CB';
                    $cashbackSuffix = $wallet1->cashback . '.00';
                    $newPaymentId = $prefix . $cashbackSuffix . ' -PL-' . $randomNumber;
                    $wallet1->update([
                        'payment_id' => $newPaymentId,
                        'updated_at' => now(),
                    ]);
                }
            }

            if ($astro_product_id) {
                AstroProduct::where('id', $astro_product_id)->update([
                    'status' => 1,
                    'updated_at' => now(),
                ]);
            }

            if ($order_pooja_id) {
                // \Log::warning("Payment record not found for id: $order_pooja_id");
                DB::table('order_poojas')
                    ->where('id', $order_pooja_id)
                    ->update([
                        'status' => 1,
                        'updated_at' => now(),
                    ]);
            }

            if ($remedy_order_id) {
                DB::table('order_remedies')
                    ->where('id', $remedy_order_id)
                    ->update([
                        'status' => 1,
                        'updated_at' => now(),
                    ]);
            }

            $payment = PaymentSuccess::where('order_id', $razorpayOrderId)->first();

            if ($paymentStatus == 'paid' || $paymentStatus == 'captured') {
                $wallet = Wallet::where('payment_id', $order_id)->first();
                $wallet->update(['is_success' => 1]);

                Wallet::where('parent_id', $wallet->id)
                    ->whereNotNull('parent_id')
                    ->update(['is_success' => 1]);
            }

            if ($paymentStatus == 'paid' || $paymentStatus == 'captured') {
                $final = 1;
            } elseif ($paymentStatus == 'failed') {
                $final = 2;
            } else {
                $final = 0;
            }
            if ($payment) {
                $payment->update([
                    'transaction_id' => $transaction_id ?? "",
                    'is_success' => $final,
                    'payment_status' => $paymentStatus ?? "",
                    'updated_at' => now(),
                ]);
            } else {
                // \Log::warning("Payment record not found for order_id: $razorpayOrderId");
            }

            return response()->json([
                'status' => true,
                'payment' => $payment,
                'wallet' => $wallet1 ?? '',
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }
    public function createOrderPooja(Request $request)
    {
        if ($request->isMethod('post')) {
            if ($request->is_wallet == 1) {
                $check = $this->amountUser($request->user_id);
                if ($check == 0) {
                    return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                }
            }

            $current_time = Carbon::now();

            $checkpooja = DB::table('order_poojas')
                ->join('wallets', 'order_poojas.id', '=', 'wallets.order_pooja_id')
                ->where('order_poojas.customer_id', $request->user_id)
                ->where('order_poojas.poojas_id', $request->product_id)
                ->where('order_poojas.astrologer_id', $request->astrologer_id)
                ->where('wallets.is_success', 1)
                ->first();

            if ($checkpooja) {
                // Convert the pooja_time from the database to a Carbon instance
                $pooja_time = Carbon::parse($checkpooja->pooja_time);

                // Check if the pooja_time has not expired
                if ($current_time->lt($pooja_time)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Pooja order already exists for this user and cannot be booked again until the current pooja_time expires.',
                    ]);
                }
            }

            try {
                $randomNumber = Str::random(10);
                $user_id = $request->input('user_id');
                $user_info_id = $request->input('user_info_id');
                $astrologer_id = $request->input('astrologer_id');
                $suggested_astro_id = $request->input('suggested_astro_id');
                $order_pooja_id = $request->input('product_id');
                $poojaPrice = $request->input('pooja_price');
                $amount = $request->input('amount');
                $remainingBalance1 = 0;
                $astroPooja21 = 0;
                if ($suggested_astro_id == null) {
                    $astroPoojas = ProductPooja::where('id', $order_pooja_id)
                        ->where('astrologer_id', $astrologer_id)
                        ->first();
                    if (!$astroPoojas) {
                        return response()->json(['status' => false, 'message' => 'AstroPooja not found for the astrologer 1.']);
                    }
                    $dataPooja = [
                        'customer_id' => $user_id,
                        'astrologer_id' => $astrologer_id,
                        'poojas_id' => $astroPoojas->id,
                        'pooja_time' => $astroPoojas->time,
                        'category_id' => $astroPoojas->category,
                        'created_at' => now(),
                    ];
                    $astroPooja21 = DB::table('order_poojas')->insertGetId($dataPooja);
                }
                $customer = User::find($user_id);
                if (!$customer) {
                    return response()->json(['status' => false, 'message' => 'User ID does not exist.']);
                }
                if ($suggested_astro_id) {
                    $astroPooja = DB::table('order_poojas')->where('suggested_astro_id', $suggested_astro_id);

                    if ($astroPooja21 != 0) {
                        $astroPooja = $astroPooja->where('id', $astroPooja21)->first();
                    } else {
                        $astroPooja = $astroPooja
                            ->where('poojas_id', $order_pooja_id)
                            ->orderBy('id', 'desc')
                            ->first();
                    }
                    if (!$astroPooja) {
                        return response()->json(['status' => false, 'message' => 'AstroPooja not found for the create own suggested_astro.']);
                    }
                } else {
                    $astroPooja = DB::table('order_poojas')->where('astrologer_id', $astrologer_id);
                    if ($astroPooja21 != 0) {
                        $astroPooja = $astroPooja->where('id', $astroPooja21);
                    }
                    $astroPooja = $astroPooja->orderBy('id', 'desc')->first();
                    if (!$astroPooja) {
                        return response()->json(['status' => false, 'message' => 'AstroPooja not found for the astrologer 3.']);
                    }
                }
                $url = "https://api.razorpay.com/v1/orders";
                $apiKey = env('RAZORPAY_KEY_ID');
                $apiSecret = env('RAZORPAY_KEY_SECRET');
                $data = [
                    'amount' => (int) $amount * 100, // Amount in paise
                    'currency' => 'INR',
                    'receipt' => 'PR-RA-' . $randomNumber,
                    'payment_capture' => 1, // Auto-capture payment
                ];
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret"); // Razorpay API Authentication
                $response = curl_exec($ch);
                if (curl_errno($ch)) {
                    throw new \Exception('Razorpay API Error: ' . curl_error($ch));
                }
                curl_close($ch);
                $responseArray = json_decode($response, true);
                if (!isset($responseArray['id'])) {
                    throw new \Exception('Failed to retrieve order_id from Razorpay');
                }
                $razorpayOrderId = $responseArray['id'];
                $gstRate = 0.18;
                $amountWithoutGST = $amount / (1 + $gstRate);
                $gstAmountnew1 = $amount - $amountWithoutGST;
                $gstAmount = round(max($gstAmountnew1, 0), 2);

                $price = (int) $poojaPrice;
                $a = $amountWithoutGST;
                $wallet = $this->amountUser($user_id);
                $astroPooja1 = ProductPooja::where('id', $order_pooja_id)->first();
                // dd($astroPooja1->title);
                if ($wallet > 0) {
                    if ($request->is_wallet == 1 && $wallet != null && $wallet > 0) {
                        if ($price >= $wallet) {
                            $remainingBalance = $price - $wallet;
                            if ($remainingBalance >= 0) {
                                $remainingBalance = 0;
                            }
                            $remainingBalance1 = $price - $wallet;
                            $walletDeducted = $wallet;
                            $wtotal = $wallet;
                            $gstAmountnew2 = $remainingBalance1 * $gstRate;
                            $gstAmount = round(max($gstAmountnew2, 0), 2);
                        } else {
                            $remainingBalance = $wallet - $price;
                            $walletDeducted = $wallet;
                            $wtotal = $price;
                        }
                        $o_id = $razorpayOrderId;
                        if ($wallet != 0 && $wallet >= $poojaPrice) {
                            $payment3 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => $wtotal,
                                'price' => $poojaPrice,
                                // 'total_value' => $remainingBalance,
                                'wallet_deducted' => $wtotal,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja13',
                                'is_success' => 1,
                                'is_wallet' => 1,
                            ]);
                            $payments = DB::table('order_poojas')
                                ->where('id', $payment3->order_pooja_id)
                                ->update([
                                    'status' => 1,
                                    'updated_at' => now(),
                                ]);
                            $payment = $payment3;
                            $payment->order_id = $payment3->payment_id;
                            $payment->amount = $payment3->value;
                            $payment->current_date_time = "";
                            $payment->gst_amount = 0;
                            $payment->total_amount = $payment3->total_value;
                            $payment->wallet_deducted = 0;
                        } else {
                            $payment = PaymentSuccess::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $request->user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'order_id' => $o_id,
                                'amount' => round(max($a, 0), 2),
                                'price' => $poojaPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                'total_amount' => $walletDeducted + $a + $gstAmount,
                                'current_date_time' => now(),
                                'payment_type' => 'debit',
                                'remark' => 'Purchase of AT-Money via razorpay3',
                                'is_success' => 0,
                            ]);
                            $payment9 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => round(max($a, 0), 2),
                                'price' => $poojaPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                // 'total_value' => $remainingBalance,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja11',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet8 = $this->amountAstrologer($astrologer_id);
                        if ($wallet8 > 0) {
                            $remainingBalance2 = $price + $wallet8;
                            $remainingBalance3 = $price - $wallet8;
                            $walletDeducted = $wallet8;
                            $wtotal = $price;
                            $gstAmountnew3 = $remainingBalance2 * $gstRate;
                            $gstAmount = round(max($gstAmountnew3, 0), 2);
                        } else {
                            $remainingBalance2 = $wallet8 ?? 0 + $price;
                            $walletDeducted = $wallet8 ?? 0;
                            $wtotal = $price;
                        }
                        if ($wallet > $poojaPrice) {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => $wtotal,
                                'price' => $poojaPrice,
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja10',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => round(max($a, 0), 2),
                                'price' => $poojaPrice,
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja9',
                                'is_success' => 0,
                            ]);
                        }
                    } else {
                        $totalPriceWithGST = $a + $gstAmount;
                        $payment = PaymentSuccess::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'user_id' => $request->user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'order_id' => $razorpayOrderId,
                            'amount' => round(max($a, 0), 2),
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            'total_amount' => $totalPriceWithGST,
                            'payment_type' => 'debit',
                            'current_date_time' => now(),
                            'is_success' => 0,
                            'remark' => 'Purchase of AT-Money via razorpay43',
                        ]);
                        $wallet6 = $this->amountUser($user_id);
                        if ($wallet6 > 0) {
                            $paymenta = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                // 'total_value' => $wallet6,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Booked Pooja', //direct
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment8 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja7',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet5 = $this->amountAstrologer($astrologer_id);
                        if ($wallet5 > 0) {
                            $payment6 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                // 'total_value' => $price + $wallet5,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja6',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment3 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'order_pooja_id' => $astroPooja->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'pooja_id' => $astroPooja->poojas_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $poojaPrice,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroPooja1->title,
                                'remark2' => 'Pooja5',
                                'is_success' => 0,
                            ]);
                        }
                    }
                } else {
                    $totalPriceWithGST = $a + $gstAmount;
                    $payment = PaymentSuccess::create([
                        'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                        'order_pooja_id' => $astroPooja->id,
                        'user_id' => $request->user_id,
                        'user_info_id' => $user_info_id,
                        'astrologer_id' => $astrologer_id,
                        'pooja_id' => $astroPooja->poojas_id,
                        'order_id' => $razorpayOrderId,
                        'amount' => round(max($a, 0), 2),
                        'price' => $poojaPrice,
                        'gst_amount' => $gstAmount,
                        'total_amount' => $totalPriceWithGST,
                        'payment_type' => 'debit',
                        'current_date_time' => now(),
                        'is_success' => 0,
                        'remark' => 'Purchase of AT-Money via razorpay direct',
                    ]);
                    $wallet6 = $this->amountUser($user_id);
                    if ($wallet6 > 0) {
                        $paymenta = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            'wallet_deducted' => $price,
                            // 'total_value' => $wallet6 - $price,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja4',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment8 = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            // 'wallet_deducted' => $price,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja3',
                            'is_success' => 0,
                        ]);
                    }
                    $wallet5 = $this->amountAstrologer($astrologer_id);
                    if ($wallet5 > 0) {
                        $payment6 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'customer_d_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'credit',
                            'value' => $price,
                            'price' => $poojaPrice,
                            // 'total_value' => $price + $wallet5,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja2',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment3 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'order_pooja_id' => $astroPooja->id,
                            'customer_d_id' => $user_id,
                            'astrologer_id' => $astrologer_id,
                            'pooja_id' => $astroPooja->poojas_id,
                            'payment_type' => 'credit',
                            'user_info_id' => $user_info_id,
                            'value' => $price,
                            'price' => $poojaPrice,
                            'gst_amount' => $gstAmount,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroPooja1->title,
                            'remark2' => 'Pooja1',
                            'is_success' => 0,
                        ]);
                    }
                }

                $payment = [
                    'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                    'order_pooja_id' => $astroPooja->id,
                    'user_info_id' => $payment->user_info_id ?? "",
                    'user_id' => $payment->user_id,
                    'astrologer_id' => $payment->astrologer_id,
                    'pooja_id' => $payment->pooja_id,
                    'order_id' => $payment->order_id,
                    'price' => $payment->price,
                    'value' => (string) $payment->amount,
                    'gst_amount' => (string) $payment->gst_amount,
                    'total_value' => (string) $payment->total_amount,
                    'payment_type' => $payment->payment_type,
                    'current_date_time' => $payment->current_date_time ?? "",
                    'is_success' => $payment->is_success,
                    'remark' => $payment->remark,
                    'remark2' => $payment->remark2,
                    'wallet_deducted' => $payment->wallet_deducted ?? "",
                    'created_at' => $payment->created_at ?? "",
                    'id' => $payment->id,
                    'RAZORPAY_KEY_ID' => $apiKey,
                    'RAZORPAY_KEY_SECRET' => $apiSecret,
                ];

                return response()->json([
                    'status' => true,
                    'payment' => $payment,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage(), 'line' => $e->getLine()]);
            }
        }
    }

    public function createOrderProduct(Request $request)
    {
        // dd($request->all());
        if ($request->isMethod('post')) {
            if ($request->is_wallet == 1) {
                $check = $this->amountUser($request->user_id);
                if ($check == 0) {
                    return response()->json(['status' => false, 'message' => 'Insufficient Amount.']);
                }
            }

            try {
                $randomNumber = Str::random(10);
                $user_id = $request->input('user_id');
                $user_info_id = $request->input('user_info_id');
                $astrologer_id = $request->input('astrologer_id');
                $suggested_astro_id = $request->input('suggested_astro_id');
                $astro_remedy_id = $request->input('remedy_id');
                $remedyPrice = $request->input('remedy_price');
                $amount = $request->input('amount');
                $remainingBalance1 = 0;
                $astroRemedy1 = 0;
                if ($suggested_astro_id == null) {
                    $astroRemedys = Product::join('astro_products', 'products.id', '=', 'astro_products.product_id')
                        ->where('astro_products.product_id', $astro_remedy_id)
                        ->where('astro_products.astrologer_id', $astrologer_id)
                        ->first();
                    if (!$astroRemedys) {
                        return response()->json(['status' => false, 'message' => ' Remedy No Found']);
                    }
                    $dataRemedy = [
                        'user_id' => $user_id,
                        'astrologer_id' => $astrologer_id,
                        'remedy_id' => $astroRemedys->product_id,
                        'category_id' => $astroRemedys->category,
                        'created_at' => now(),
                    ];
                    $astroRemedy1 = DB::table('order_remedies')->insertGetId($dataRemedy);
                }
                $customer = User::find($user_id);

                if (!$customer) {
                    return response()->json(['status' => false, 'message' => 'User ID does not exist.']);
                }
                if ($suggested_astro_id) {
                    $astroRemedies = DB::table('order_remedies')->where('suggested_astro_id', $suggested_astro_id);

                    if ($astroRemedy1 != 0) {
                        // dd('1');
                        $astroRemedies = $astroRemedies->where('id', $astroRemedy1)->first();
                    } else {
                        $astroRemedies = $astroRemedies
                            ->where('remedy_id', $astro_remedy_id)
                            ->orderBy('id', 'desc')
                            ->first();
                        // dd($astroRemedies);
                    }
                    if (!$astroRemedies) {
                        return response()->json(['status' => false, 'message' => 'astroRemedies not found for the create own suggested_astro.']);
                    }
                } else {
                    $astroRemedies = DB::table('order_remedies')->where('astrologer_id', $astrologer_id);
                    if ($astroRemedy1 != 0) {
                        $astroRemedies = $astroRemedies->where('id', $astroRemedy1);
                    }
                    $astroRemedies = $astroRemedies->orderBy('id', 'desc')->first();
                    if (!$astroRemedies) {
                        return response()->json(['status' => false, 'message' => 'astroRemedies not found for the astrologer 3.']);
                    }
                }
                $url = "https://api.razorpay.com/v1/orders";
                $apiKey = env('RAZORPAY_KEY_ID');
                $apiSecret = env('RAZORPAY_KEY_SECRET');
                $data = [
                    'amount' => (int) $amount * 100, // Amount in paise
                    'currency' => 'INR',
                    'receipt' => 'PR-RA-' . $randomNumber,
                    'payment_capture' => 1, // Auto-capture payment
                ];
                // dd($data);
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret"); // Razorpay API Authentication
                $response = curl_exec($ch);
                if (curl_errno($ch)) {
                    throw new \Exception('Razorpay API Error: ' . curl_error($ch));
                }
                curl_close($ch);
                $responseArray = json_decode($response, true);
                // dd( $response );
                if (!isset($responseArray['id'])) {
                    throw new \Exception('Failed to retrieve order_id from Razorpay');
                }
                $razorpayOrderId = $responseArray['id'];
                $gstRate = 0.18;
                $amountWithoutGST = $amount / (1 + $gstRate);
                $gstAmountnew1 = $amount - $amountWithoutGST;
                // dd($amountWithoutGST ,$gstAmountnew1);
                // $gstAmount = round(max($gstAmountnew1, 0), 2);
                $price = (int) $remedyPrice;
                $a = $amountWithoutGST;
                // if($request->is_wallet == 1){

                $gstAmount = round(max($gstAmountnew1, 0), 2);
                // }
                $wallet = $this->amountUser($user_id);

                $astroRemedy = Product::where('id', $astro_remedy_id)->first();
                // dd('HERE',$astroRemedy );
                if ($wallet > 0) {
                    if ($request->is_wallet == 1 && $wallet != null && $wallet > 0) {
                        if ($price >= $wallet) {
                            $remainingBalance = $price - $wallet;
                            if ($remainingBalance >= 0) {
                                $remainingBalance = 0;
                            }
                            $remainingBalance1 = $price - $wallet;
                            $walletDeducted = $wallet;
                            $wtotal = $wallet;
                            $gstAmountnew2 = $remainingBalance1 * $gstRate;
                            $gstAmount = round(max($gstAmountnew2, 0), 2);
                        } else {
                            $remainingBalance = $wallet - $price;
                            $walletDeducted = $wallet;
                            $wtotal = $price;
                        }
                        // dd( $price);

                        $o_id = $razorpayOrderId;
                        if ($wallet != 0 && $wallet >= $remedyPrice) {
                            $payment3 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => $wtotal,
                                'price' => $remedyPrice,
                                // 'total_value' => $remainingBalance,
                                'wallet_deducted' => $wtotal,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy13',
                                'is_success' => 1,
                                'is_wallet' => 1,
                            ]);
                            $payments = DB::table('order_remedies')
                                ->where('id', $payment3->astro_remedy_id)
                                ->update([
                                    'status' => 1,
                                    'updated_at' => now(),
                                ]);
                            $payment = $payment3;
                            $payment->order_id = $payment3->payment_id;
                            $payment->amount = $payment3->value;
                            $payment->current_date_time = "";
                            $payment->gst_amount = 0;
                            $payment->total_amount = $payment3->total_value;
                            $payment->wallet_deducted = 0;
                        } else {
                            $payment = PaymentSuccess::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $request->user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'order_id' => $o_id,
                                'amount' => round(max($a, 0), 2),
                                'price' => $remedyPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                'total_amount' => $walletDeducted + $a + $gstAmount,
                                'current_date_time' => now(),
                                'payment_type' => 'debit',
                                'remark' => 'Purchase of AT-Money via razorpay3',
                                'is_success' => 0,
                            ]);
                            $payment9 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => round(max($a, 0), 2),
                                'price' => $remedyPrice,
                                'gst_amount' => $gstAmount,
                                'wallet_deducted' => $walletDeducted,
                                // 'total_value' => $remainingBalance,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy11',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet8 = $this->amountAstrologer($astrologer_id);
                        if ($wallet8 > 0) {
                            $remainingBalance2 = $price + $wallet8;
                            $remainingBalance3 = $price - $wallet8;
                            $walletDeducted = $wallet8;
                            $wtotal = $price;
                            $gstAmountnew3 = $remainingBalance2 * $gstRate;
                            $gstAmount = round(max($gstAmountnew3, 0), 2);
                        } else {
                            $remainingBalance2 = $wallet8 ?? 0 + $price;
                            $walletDeducted = $wallet8 ?? 0;
                            $wtotal = $price;
                        }
                        if ($wallet > $remedyPrice) {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'value' => $wtotal,
                                'price' => $remedyPrice,
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy10',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment4 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'price' => $remedyPrice,
                                'value' => round(max($a, 0), 2),
                                // 'total_value' => $remainingBalance2,
                                'payment_id' => $o_id,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy9',
                                'is_success' => 0,
                            ]);
                        }
                    } else {
                        $totalPriceWithGST = $a + $gstAmount;
                        $payment = PaymentSuccess::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'user_id' => $request->user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'order_id' => $razorpayOrderId,
                            'amount' => round(max($a, 0), 2),
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            'total_amount' => $totalPriceWithGST,
                            'payment_type' => 'debit',
                            'current_date_time' => now(),
                            'is_success' => 0,
                            'remark' => 'Purchase of AT-Money via razorpay43',
                        ]);
                        $wallet6 = $this->amountUser($user_id);
                        if ($wallet6 > 0) {
                            $paymenta = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                // 'total_value' => $wallet6,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Booked Remedy', //direct
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment8 = Wallet::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'user_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'debit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                // 'wallet_deducted' => $price,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy7',
                                'is_success' => 0,
                            ]);
                        }
                        $wallet5 = $this->amountAstrologer($astrologer_id);
                        if ($wallet5 > 0) {
                            $payment6 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                // 'total_value' => $price + $wallet5,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy6',
                                'is_success' => 0,
                            ]);
                        } else {
                            $payment3 = WalletAstrologer::create([
                                'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                                'astro_remedy_id' => $astroRemedies->id,
                                'customer_d_id' => $user_id,
                                'user_info_id' => $user_info_id,
                                'astrologer_id' => $astrologer_id,
                                'remedy_id' => $astroRemedies->remedy_id,
                                'payment_type' => 'credit',
                                'value' => $price,
                                'price' => $remedyPrice,
                                'gst_amount' => $gstAmount,
                                'total_value' => 0,
                                'payment_id' => $payment->order_id ?? null,
                                'remark' => $astroRemedy->title,
                                'remark2' => 'Remedy5',
                                'is_success' => 0,
                            ]);
                        }
                    }
                } else {
                    // $gstAmount = round(max($gstAmountnew1, 0), 2);

                    $totalPriceWithGST = $a + $gstAmount;
                    // dd(    $totalPriceWithGST);
                    $payment = PaymentSuccess::create([
                        'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                        'astro_remedy_id' => $astroRemedies->id,
                        'user_id' => $request->user_id,
                        'user_info_id' => $user_info_id,
                        'astrologer_id' => $astrologer_id,
                        'remedy_id' => $astroRemedies->remedy_id,
                        'order_id' => $razorpayOrderId,
                        'amount' => round(max($a, 0), 2),
                        'price' => $remedyPrice,
                        'gst_amount' => $gstAmount,
                        'total_amount' => $totalPriceWithGST,
                        'payment_type' => 'debit',
                        'current_date_time' => now(),
                        'is_success' => 0,
                        'remark' => 'Purchase of AT-Money via razorpay direct',
                    ]);
                    $wallet6 = $this->amountUser($user_id);
                    if ($wallet6 > 0) {
                        $paymenta = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            'wallet_deducted' => $price,
                            // 'total_value' => $wallet6 - $price,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy4',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment8 = Wallet::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'user_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'debit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            // 'wallet_deducted' => $price,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy3',
                            'is_success' => 0,
                        ]);
                    }
                    $wallet5 = $this->amountAstrologer($astrologer_id);
                    if ($wallet5 > 0) {
                        $payment6 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'customer_d_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'credit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            // 'total_value' => $price + $wallet5,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy2',
                            'is_success' => 0,
                        ]);
                    } else {
                        $payment3 = WalletAstrologer::create([
                            'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                            'astro_remedy_id' => $astroRemedies->id,
                            'customer_d_id' => $user_id,
                            'user_info_id' => $user_info_id,
                            'astrologer_id' => $astrologer_id,
                            'remedy_id' => $astroRemedies->remedy_id,
                            'payment_type' => 'credit',
                            'value' => $price,
                            'price' => $remedyPrice,
                            'gst_amount' => $gstAmount,
                            'total_value' => 0,
                            'payment_id' => $payment->order_id ?? null,
                            'remark' => $astroRemedy->title,
                            'remark2' => 'Remedy1',
                            'is_success' => 0,
                        ]);
                    }
                }

                $payment = [
                    'suggested_astro_id' => $suggested_astro_id ?? $astrologer_id,
                    'astro_remedy_id' => $astroRemedies->id,
                    'user_id' => $payment->user_id,
                    'user_info_id' => $payment->user_info_id ?? "",
                    'astrologer_id' => $payment->astrologer_id,
                    'remedy_id' => $payment->remedy_id,
                    'order_id' => $payment->order_id,
                    'price' => $payment->price,
                    'value' => (string) $payment->amount,
                    'gst_amount' => (string) $payment->gst_amount,
                    'total_value' => (string) $payment->total_amount,
                    'payment_type' => $payment->payment_type,
                    'current_date_time' => $payment->current_date_time ?? "",
                    'is_success' => $payment->is_success,
                    'remark' => $payment->remark,
                    'remark2' => $payment->remark2,
                    'wallet_deducted' => $payment->wallet_deducted ?? "",
                    'created_at' => $payment->created_at ?? "",
                    'id' => $payment->id,
                    'RAZORPAY_KEY_ID' => $apiKey,
                    'RAZORPAY_KEY_SECRET' => $apiSecret,
                ];

                return response()->json([
                    'status' => true,
                    'payment' => $payment,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage(), 'line' => $e->getLine()]);
            }
        }
    }

    public function astrologerRemedyNew(Request $request)
    {
        $orderID = $request->input('order_id');
        $infoID = $request->input('user_info_id');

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
                    'user_info_id' => $infoID,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID,
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    'pooja_name' => $request->product_name,
                    'image' => $images_string ?? "",
                    'created_at' => now(),
                ];
                $orderPoojas = DB::table('order_poojas')->insertGetId($dataPooja);

                $AstrologerRemedyFetch = DB::table('order_poojas')
                    ->where('id', $orderPoojas)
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

                $dataRemedy = [
                    'user_id' => $request->user_id,
                    'astrologer_id' => $request->astrologer_id,
                    // 'poojas_id' =>  $request->pooja_id,
                    // 'pooja_time' => $request->pooja_time,
                    'user_info_id' => $infoID,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID,
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    'remedy_name' => $request->product_name,
                    'image' => $json_array,
                    'created_at' => now(),
                ];
                $AstrologerRemedy = DB::table('order_remedies')->insertGetId($dataRemedy);
                $AstrologerRemedyFetch = DB::table('order_remedies')
                    ->where('id', $AstrologerRemedy)
                    ->first();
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
                    'user_info_id' => $infoID,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID,
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    // 'product_name' => $request->product_name,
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
                // dd($product);
                if ($product == null) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Select Remedy is wrong',
                    ]);
                }

                $price = $product->price;

                $dataRemedy = [
                    'astrologer_id' => $request->astrologer_id,
                    'user_id' => $request->user_id,
                    'image' => $json_array ?? "",
                    'type' => $request->type . ' ' . $request->type2,
                    'category_id' => $request->category,
                    'user_info_id' => $infoID,
                    // 'remedy_name' => $request->product_name,
                    'remedy_id' => $request->product_name,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'description' => $request->description,
                    'price' => $price,
                    'order_id' => $orderID,
                    'created_at' => now(),
                ];
                $AstrologerRemedy = DB::table('order_remedies')->insertGetId($dataRemedy);
                $AstrologerRemedyFetch = DB::table('order_remedies')
                    ->where('id', $AstrologerRemedy)
                    ->first();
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
                    'user_info_id' => $infoID,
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
                    'remedy_id' => $AstrologerRemedy->id,
                    'price' => $request->price,
                    'user_info_id' => $infoID,
                    'suggested_astro_id' => $request->suggested_astro_id,
                    'order_id' => $orderID ?? '', // Ensure $orderID is defined or set a default
                    'type' => $request->type . ' ' . $request->type2,
                    'description' => $request->description,
                    'image' => $images_string ?? "", // Full list of images or empty JSON array
                    'category_id' => $request->category,
                    'created_at' => now(),
                ];

                $AstrologerRemedy1 = DB::table('order_remedies')->insertGetId($AstrologerRemedy12);
            } elseif ($request->suggested_type == 3) {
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

    public function paymentstatus(Request $request)
    {
        $events = PaymentSuccess::whereIn('payment_status', ['authorized', 'created', 'attempted'])
            ->where(['id' => 437])
            ->get();
        // dd($events);
        if ($events->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No payments found to process.',
            ]);
        }

        $updatedStatuses = []; // To store updated statuses
        // dd($events);
        foreach ($events as $event) {
            // Use the correct ID for Razorpay API
            $id = $event->transaction_id;
            $order = $event->order_id; // Assuming 'order_id' is the correct key to use for API calls

            if ($id) {
                $url = "https://api.razorpay.com/v1/payments/" . $id;
            } elseif ($order) {
                $url = "https://api.razorpay.com/v1/orders/" . $order;
            } else {
                // \Log::warning('Nothing Found');
                continue;
            }
            // dd( $url );
            // Replace :id with the actual payment ID in the Razorpay API URL
            // $url = "https://api.razorpay.com/v1/payments/" . $id;

            $apiKey = env('RAZORPAY_KEY_ID');
            $apiSecret = env('RAZORPAY_KEY_SECRET');

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_USERPWD, "$apiKey:$apiSecret");

            $response = curl_exec($ch);
            if (curl_errno($ch)) {
                // \Log::error('Razorpay API Error: ' . curl_error($ch) . ' for transaction_id: ' . $id);
                continue;
            }

            curl_close($ch);

            // Decode response
            $responseArray = json_decode($response, true);

            if (!isset($responseArray['id']) || !isset($responseArray['status'])) {
                // \Log::error('Invalid response from Razorpay for transaction_id: ' . $id, ['response' => $responseArray]);
                continue;
            }

            // Log the response for debugging
            // \Log::info('Razorpay Response: ', $responseArray);

            // Capture Razorpay response data
            $razorpayOrderId = $responseArray['id'];
            $paymentStatus = $responseArray['status'];
            // dd( $response, $paymentStatus );
            // Handle 'captured' status (authorized)
            if ($paymentStatus == 'captured') {
                $payment = PaymentSuccess::where('transaction_id', $razorpayOrderId)->first();
                if ($payment) {
                    // Update payment status
                    $payment->update([
                        'payment_status' => $paymentStatus,
                    ]);

                    // Update wallet status to success
                    // $wallet = Wallet::where('payment_id', $razorpayOrderId)->first();
                    // if ($wallet) {
                    //     $wallet->update(['is_success' => 1]);
                    //     Wallet::where('parent_id', $wallet->id)->update(['is_success' => 1]);
                    // }
                    $wallet = Wallet::where('payment_id', $razorpayOrderId)->first();
                    if ($wallet) {
                        // Fetch the latest record where is_success = 1 for the same user (descending order)
                        $latestSuccess = Wallet::where('is_success', 1)
                            ->where('user_id', $wallet->user_id) // Assuming wallets are associated with users via user_id
                            ->orderBy('id', 'desc')
                            ->first();

                        if ($latestSuccess) {
                            // Add the value of the new data to the total_value
                            $wallet->total_value = $latestSuccess->total_value + $wallet->value;

                            // Add cashback to the total_value if applicable
                            // if (!empty($wallet->cashback)) {
                            //     $wallet->total_value += $wallet->cashback;
                            // }
                        } else {
                            // No previous success records; initialize total_value
                            $wallet->total_value = $wallet->value;

                            // // Add cashback if applicable
                            // if (!empty($wallet->cashback)) {
                            //     $wallet->total_value += $wallet->cashback;
                            // }
                        }
                        $latestSuccess->update(['total_value' => $wallet->total_value]);
                        // Update the wallet record to mark as success
                        $wallet->update(['is_success' => 1]);

                        // Update all child records of the wallet to is_success = 1
                        Wallet::where('parent_id', $wallet->id)->update(['is_success' => 1]);
                    }

                    // Add to updated statuses array
                    $updatedStatuses[] = [
                        'transaction_id' => $razorpayOrderId,
                        'payment_status' => $paymentStatus,
                        'message' => 'Processed captured (authorized) payment.',
                    ];
                } else {
                    // \Log::warning("Payment record not found for order_id: $razorpayOrderId");
                }
            } elseif ($paymentStatus == 'paid') {
                // Handle 'created' status

                $payment = PaymentSuccess::where('order_id', $razorpayOrderId)->first();
                // dd( $payment);
                if ($payment) {
                    // Update payment status
                    $payment->update([
                        'payment_status' => $paymentStatus,
                    ]);

                    $wallet = Wallet::where('payment_id', $razorpayOrderId)->first();
                    if ($wallet) {
                        // Fetch the latest record where is_success = 1 for the same user (descending order)
                        $latestSuccess = Wallet::where('is_success', 1)
                            ->where('user_id', $wallet->user_id) // Assuming wallets are associated with users via user_id
                            ->orderBy('id', 'desc')
                            ->first();

                        if ($latestSuccess) {
                            // Add the value of the new data to the total_value
                            $wallet->total_value = $latestSuccess->total_value + $wallet->value;

                            // Add cashback to the total_value if applicable
                            // if (!empty($wallet->cashback)) {
                            //     $wallet->total_value += $wallet->cashback;
                            // }
                        } else {
                            // No previous success records; initialize total_value
                            $wallet->total_value = $wallet->value;

                            // // Add cashback if applicable
                            // if (!empty($wallet->cashback)) {
                            //     $wallet->total_value += $wallet->cashback;
                            // }
                        }
                        $latestSuccess->update(['total_value' => $wallet->total_value]);
                        // Update the wallet record to mark as success
                        $wallet->update(['is_success' => 1]);

                        // Update all child records of the wallet to is_success = 1
                        Wallet::where('parent_id', $wallet->id)->update(['is_success' => 1]);
                    }
                    // Add to updated statuses array
                    $updatedStatuses[] = [
                        'transaction_id' => $razorpayOrderId,
                        'payment_status' => $paymentStatus,
                        'message' => 'Processed created (Paid) payment.',
                    ];
                } else {
                    // \Log::warning("Payment record not found for order_id: $razorpayOrderId");
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment status updated successfully',
            'payment_status' => $updatedStatuses,
        ]);
    }

    public function walletAmountCustomer(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('user_id');

                // Check if user_id is provided
                if (!$id) {
                    return response()->json([
                        'status' => false,
                        'message' => 'User ID is required.',
                    ]);
                }

                $user = User::find($id);

                // Check if user exists
                if (!$user) {
                    return response()->json([
                        'status' => false,
                        'message' => 'User not found.',
                    ]);
                }

                $totalAval = 0;

                // Fetch all credit and debit transactions
                $credits = Wallet::where('user_id', $id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');

                $debits = Wallet::where('user_id', $id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));
                // dd(  $credits , $debits,);
                // Calculate the total wallet balance
                $totalAval = $credits - $debits;
                if ($totalAval < 0) {
                    $totalAval = 0;
                }

                // $totalAval = $wallet ? max($wallet->total_value, 0) : 0;

                return response()->json([
                    'status' => true,
                    'walletBalance' => round($totalAval, 2),
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }

        return response()->json(['status' => false, 'message' => 'Invalid request method.']);
    }

    public function walletTransaction(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('user_id');
                $totalAval = 0;
                $credits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');

                // Sum of debit values (including wallet_deduction)
                $debits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));

                // $debits2 = Wallet::where('user_id', $user_id)
                // ->where('payment_type', 'debit')
                // ->where('is_success', 1)
                // ->whereNot('wallet_deducted')
                // ->sum(DB::raw('value'));
                // Calculate total wallet balance
                $totalAval = $credits - $debits;
                // dd( $debits2, $credits,  $debits,$totalAval);
                if ($totalAval < 0) {
                    $totalAval = 0;
                }
                // Fetch credit and debit transaction details
                $wallets = Wallet::leftJoin('payment_successes', 'wallets.payment_id', '=', 'payment_successes.order_id')
                    ->where('wallets.user_id', $user_id)
                    ->where('wallets.is_success', 1)
                    ->orderBy('wallets.id', 'DESC')
                    ->select('wallets.*', 'payment_successes.order_id')
                    ->get();
                $walletList = [];
                // dd( $wallets);
                foreach ($wallets as $wallet) {
                    $walletItem = [
                        'id' => $wallet->id,
                        'user_id' => $wallet->user_id,
                        'payment_id' => $wallet->payment_id,
                        'amount' => $wallet->value,
                        'balance' => $wallet->total_value,
                        'created_at' => $wallet->created_at,
                        'payment_type' => $wallet->payment_type,
                        'remark' => $wallet->remark,
                        'is_success' => $wallet->is_success,
                        'gst_amount' => number_format($wallet->gst_amount, 2, '.', ''),
                    ];

                    if (!empty($wallet->cashback)) {
                        $walletItem['cashback'] = $wallet->cashback;
                    }
                    $walletItem['invoice'] = '';
                    if (!empty($wallet->order_id != null)) {
                        $walletItem['invoice'] = url('/') . '/api/invoice?order_id=' . $wallet->payment_id;
                    }

                    $walletList[] = $walletItem;
                }

                return response()->json([
                    'status' => true,
                    'walletBalance' => (string) round($totalAval, 2),
                    'walletList' => $walletList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function paymentRemedyOrderStatus(Request $request)
    {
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
        }

        $wallet8->update($order);
        $is_approved = DB::table('order_remedies')
            ->where('id', $wallet8->astro_remedy_id)
            ->update($order2);

        return response()->json(['success' => true, 'message' => 'Payment status updated successfully!']);
    }

    public function giftTransaction(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('user_id');
                $astrologer_id = $request->input('astrologer_id');
                $gift_id = $request->input('gift_id');

                // Validate Gift Existence
                $gift = Gift::find($gift_id);
                if (!$gift) {
                    return response()->json(['status' => false, 'message' => 'Gift not found']);
                }

                // Validate Astrologer Existence
                $user = User::find($astrologer_id);
                if (!$user) {
                    return response()->json(['status' => false, 'message' => 'User not found']);
                }

                $giftPrice = $gift->price;
                $randomNumber = Str::random(10);

                $credits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'credit')
                    ->where('is_success', 1)
                    ->sum('value');
                $debits = Wallet::where('user_id', $user_id)
                    ->where('payment_type', 'debit')
                    ->where('is_success', 1)
                    ->sum(DB::raw('wallet_deducted'));
                // Calculate Wallet Balance

                $walletBalance = max($credits - $debits, 0);
                // dd($credits,  $debits ,$walletBalance);

                // Check if wallet balance is sufficient
                if ($walletBalance == 0 || $walletBalance < $giftPrice) {
                    return response()->json(['status' => false, 'message' => 'Insufficient balance']);
                }

                // Deduct the gift price from the wallet balance
                // $newTotalValue = $walletBalance - $giftPrice;

                // Debit Transaction (User Paying for the Gift)
                $payment = Wallet::create([
                    'user_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'gift_id' => $gift->id,
                    'payment_type' => 'debit',
                    'value' => $giftPrice,
                    'wallet_deducted' => $giftPrice,
                    // 'total_value' => $newTotalValue, // Updated wallet balance
                    'payment_id' => 'DONATION-' . $randomNumber,
                    'is_success' => 1,
                    'remark' => 'Donation of ' . $gift->title . ' to ' . $user->name . ' at astrologer\'s profile',
                ]);

                // Commission Calculation
                $percentAstrologer = (float) env('PERCENT_ASTROLOGER', 20); // default 20%
                $percentSuggestedAstrologer = (float) env('PERCENT_SUGGESTED_ASTROLOGER', 30); // default 30%

                $astrologerAmount = ($giftPrice * $percentAstrologer) / 100;
                $suggestedAstrologerAmount = ($giftPrice * $percentSuggestedAstrologer) / 100;

                $totalAstrologerAmount = $astrologerAmount + $suggestedAstrologerAmount;

                // Credit Transaction (Astrologer Receiving the Gift)
                $payment4 = Wallet::create([
                    'customer_d_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'gift_id' => $gift->id,
                    'payment_type' => 'credit',
                    'value' => $totalAstrologerAmount,

                    // 'total_value' => $newTotalValue + $totalAstrologerAmount, // Updated wallet balance after credit
                    'payment_id' => 'DONATION-' . $randomNumber,
                    'remark' => 'Donation of ' . $gift->title . ' received from ' . $user->name . '.',
                    'is_success' => 1,
                ]);

                return response()->json([
                    'status' => true,
                    'message' => 'Payment successful',
                    'payment' => $payment,
                ]);
            } catch (\Exception $e) {
                // \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    // public function giftTransaction(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         // $checklive = Wallet::where('user_id', $request->user_id)->orderBy('id', 'DESC')->first();
    //         // if ($checklive->total_value == '0') {
    //         //     return response()->json(['status' => false, 'message' => 'Insufficient Amount of User.']);
    //         // }
    //         try {
    //             $user_id = $request->input('user_id');
    //             $astrologer_id = $request->input('astrologer_id');
    //             $gift_id = $request->input('gift_id');

    //             $gift = Gift::find($gift_id);
    //             if (!$gift) {
    //                 return response()->json(['status' => false, 'message' => 'Gift not found']);
    //             }

    //             // Retrieve user's wallet
    //             $wallet = Wallet::where('user_id', $user_id)->where('is_success', 1)->orderBy('id', 'DESC')->first();
    //             // dd(   $wallet);
    //             if (!$wallet || $wallet->is_success == 0) {
    //                 return response()->json(['status' => false, 'message' => 'User wallet not found']);
    //             }

    //             // Retrieve user information
    //             $user = User::find($astrologer_id);
    //             if (!$user) {
    //                 return response()->json(['status' => false, 'message' => 'User not found']);
    //             }

    //             if ($gift->price > $wallet->total_value) {
    //                 return response()->json(['status' => false, 'message' => 'Insufficient balance']);
    //             }
    //             // Calculate payment
    //             $giftPrice = $gift->price;
    //             $newTotalValue = $wallet->total_value - $giftPrice;

    //             // Ensure sufficient balance
    //             if ($newTotalValue < 0) {
    //                 return response()->json(['status' => false, 'message' => 'Insufficient balance']);
    //             }
    //             $randomNumber = Str::random(10);
    //             // Create payment record
    //             $payment = Wallet::create([
    //                 'user_id' => $user_id,
    //                 'astrologer_id' => $astrologer_id,
    //                 'gift_id' => $gift->id,
    //                 'payment_type' => 'debit',
    //                 'value' => $giftPrice,
    //                 'total_value' => $newTotalValue,
    //                 'payment_id' => 'DONATION-' . $randomNumber,
    //                 'is_success' => 1,
    //                 'remark' => 'Donation of ' . $gift->title . ' to ' . $user->name . ' at astrologer\'s profile',
    //             ]);

    //             $walletgit = Wallet::where('astrologer_id', $astrologer_id)->where('payment_type', 'credit')->where('is_success', 1)->orderBy('id', 'DESC')->first();

    //             if (isset($walletgit)) {
    //                 $remainingBalance2 = $giftPrice + $walletgit->total_value;
    //             } else {
    //                 $remainingBalance2 = $giftPrice;
    //             }

    //             $payment4 = Wallet::create([
    //                 'customer_d_id' => $user_id,
    //                 'astrologer_id' => $astrologer_id,
    //                 'gift_id' => $gift->id,
    //                 'payment_type' => 'credit',
    //                 'value' => $giftPrice,
    //                 'total_value' => $remainingBalance2,
    //                 'payment_id' => 'DONATION-' . $randomNumber,
    //                 'remark' => 'Donation of ' . $gift->title . ' received from ' . $user->name . '.',
    //                 'is_success' => 1,
    //             ]);
    //             return response()->json([
    //                 'status' => true,
    //                 'message' => 'Payment successful',
    //                 'payment' => $payment,
    //             ]);
    //         } catch (\Exception $e) {
    //             // Log the exception for debugging
    //             // \Log::error('Exception: ' . $e->getMessage());

    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     } else {
    //         return response()->json(['status' => false, 'message' => 'Invalid request method']);
    //     }
    // }

    public function orderHistoryList1(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $userId = $request->input('user_id');
                $users = Communication::where('accept_by_astrologer', 1)
                    ->where('accept_by_customer', 1)
                    ->select('communications.*')
                    ->with([
                        'user' => function ($query) {
                            $query->select('id', 'name', 'label', 'avatar');
                        },
                        'user.astrologer' => function ($query) {
                            $query->select('id', 'user_id', 'primary_skill_id', 'all_skill_id', 'language_id', 'experience_year', 'price', 'discount_price', 'bio', 'free_chat', 'order_count', 'is_online');
                        },
                        'user.astrologer.gallery' => function ($query) {
                            $query->select('astrologer_id', 'image');
                        },
                    ])
                    ->where('user_id', $userId)
                    // ->inRandomOrder()
                    ->get();
                foreach ($users as $item) {
                    if (!empty($item->avatar) && file_exists(public_path('uploads/astrologer/' . $item->avatar))) {
                        $item->avatar = url('uploads/astrologer/' . $item->avatar);
                    }
                }
                return response()->json([
                    'status' => true,
                    'orderHistory' => $users,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }



    public function orderHistoryListNew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                // Validate the input
                $request->validate([
                    'user_id' => 'required',
                ]);

                $userId = $request->input('user_id');

                // Fetch communications with related user and astrologer details
                 $communications = Communication::where('accept_by_astrologer', 1)
                    ->where('accept_by_customer', 1)
                    ->where('order_count', 1)
                    ->where('user_id', $userId)
                    ->with([
                        'user:id,name,label,avatar,is_online as is_online_astrologer',
                        'user.astrologer:id,user_id,primary_skill_id,all_skill_id,language_id,experience_year,bio,free_chat,order_count,is_online,chat_price,chat_discount_price,call_price,call_discount_price,video_price,video_discount_price,display_name',
                        'user.astrologer.gallery:astrologer_id,image',
                    ])
                    ->orderBy('created_at', 'desc')
                    ->get();

                $filteredCommunications = [];

                foreach ($communications as $communication) {
                    if (isset($communication->user->astrologer)) {
                        $communication->user->astrologer->free_chat = $communication->user->astrologer->free_chat ?? 0;

                        // Check if the communication's astrologer_id is different from others for the same user_id
                        $isDuplicate = false;
                        foreach ($filteredCommunications as $filtered) {
                            if ($filtered->user_id == $communication->user_id && $filtered->astrologer_id == $communication->astrologer_id) {
                                $isDuplicate = true;
                                break;
                            }
                        }

                        if (!$isDuplicate) {
                            // Fetch the most recent message related to the communication
                            $message = ChMessage::where(function ($query) use ($communication) {
                                $query
                                    ->where('from_id', $communication->user_id)
                                    ->where('to_id', $communication->astrologer_id)
                                    ->where('chat_info_id', $communication->info_id);
                            })
                                ->orWhere(function ($query) use ($communication) {
                                    $query
                                        ->where('from_id', $communication->astrologer_id)
                                        ->where('to_id', $communication->user_id)
                                        ->where('chat_info_id', $communication->info_id);
                                })
                                ->orderBy('created_at', 'DESC')
                                ->first(); // Get the first message, not a collection

                            $messageData = [
                                'body' => "",
                                'attachment' => "",
                            ];
                            if ($message) {
                                // Decode the attachment data
                                $data = json_decode($message->attachment, true);
                                $attachment = $data['new_name'] ?? '';

                                // Check if the attachment file exists and modify the URL
                                if ($attachment != null && file_exists(public_path('storage/attachments/' . $attachment))) {
                                    $attachment = url('storage/attachments/' . $attachment);
                                } else {
                                    $attachment = $message->attachment;
                                }

                                // Prepare only the needed data
                                $messageData = [
                                    'body' => $message->body ?? "",
                                    'attachment' => $attachment ?? "",
                                ];
                            }

                            $reviews = DB::table('reviews')
                                ->where('customer_id', $userId)
                                ->where('info_id', $communication->info_id)
                                ->first();
                            $new_rev = $reviews ? $reviews : new \stdClass();
                            $communication->review = $new_rev;
                            $communication->messages = $messageData;
                            $communication->user->name = $communication->user->astrologer->display_name ?? $communication->user->name;
                            $communication->user->astrologer->display_name = $communication->user->astrologer->display_name ?? $communication->user->name;
                            $filteredCommunications[] = $communication;
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'orderHistory' => $filteredCommunications,
                ]);
            } catch (ValidationException $e) {
                // Log validation errors
                // \Log::error('Validation Error: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Validation Error: ' . $e->getMessage()]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage() . ' - ' . $e->getLine()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function orderHistoryList(Request $request)
{
    if ($request->isMethod('post')) {
        try {
            $request->validate([
                'user_id' => 'required',
            ]);

            $userId = $request->input('user_id');

            $communications = Communication::where('accept_by_astrologer', 1)
                ->where('accept_by_customer', 1)
                ->where('order_count', 1)
                ->where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->with([
                    'customer',
                    'review',
                    'latestMessages',
                ])
                ->get();
            $filtered = [];

            foreach ($communications as $comm) {
                // prevent duplicate astrologer for same user
                if (collect($filtered)->contains(fn($item) => $item['astrologer_id'] == $comm->astrologer_id)) {
                    continue;
                }

                // format message
                $msg = [
                    'body' => '',
                    'attachment' => '',
                ];
                if ($comm->latestMessages) {
                    $attachment = '';
                    $data = json_decode($comm->latestMessages->attachment, true);
                    $file = $data['new_name'] ?? '';

                    if ($file && file_exists(public_path("storage/attachments/$file"))) {
                        $attachment = url("storage/attachments/$file");
                    } else {
                        $attachment = $comm->latestMessages->attachment;
                    }

                    $msg = [
                        'body' => $comm->latestMessages->body ?? '',
                        'attachment' => $attachment ?? '',
                    ];
                }

                $filtered[] = [
                    'id' => $comm->id,
                    'info_id' => $comm->info_id,
                    'order_id' => $comm->order_id,
                    'user_id' => $comm->user_id,
                    'astrologer_id' => $comm->astrologer_id,
                    'type' => $comm->type,
                    'start_time' => optional($comm->start_time)->toIso8601String(),
                    'end_time' => optional($comm->end_time)->toIso8601String(),
                    'created_at' => $comm->created_at->toIso8601String(),
                    'review' => [
                        'id' => $comm->review->id ?? null,
                        'rate' => $comm->review->rate ?? null,
                        'description' => $comm->review->description ?? null,
                    ],
                    'messages' => $msg,
                    'user' => [
                        'name' => $comm->user->display_name ?? $comm->user->name,
                        'avatar' => $comm->user->avatar,
                    ],
                ];
            }

            return response()->json([
                'status' => true,
                'orderHistory' => $filtered,
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validation Error: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    return response()->json(['status' => false, 'message' => 'Invalid request method']);
}

//    public function orderHistoryList(Request $request)
// {
//     if ($request->isMethod('post')) {
//         try {
//             // Validate the input
//             $request->validate([
//                 'user_id' => 'required',
//             ]);

//             $userId = $request->input('user_id');

//             // Fetch communications with related user and astrologer details
//             $communications = Communication::where('accept_by_astrologer', 1)
//                 ->where('accept_by_customer', 1)
//                 ->where('order_count', 1)
//                 ->where('user_id', $userId)
//                 ->with([
//                     'user:id,name,label,avatar,is_online',
//                     'user.astrologer:id,user_id,is_online,display_name',
//                 ])
//                 ->orderBy('created_at', 'desc')
//                 ->get();

//             $filteredCommunications = [];

//             foreach ($communications as $communication) {
//                 if (isset($communication->user->astrologer)) {
//                     $communication->user->astrologer->free_chat = $communication->user->astrologer->free_chat ?? 0;

//                     // Check if the communication's astrologer_id is different from others for the same user_id
//                     $isDuplicate = false;
//                     foreach ($filteredCommunications as $filtered) {
//                         if ($filtered->user_id == $communication->user_id && $filtered->astrologer_id == $communication->astrologer_id) {
//                             $isDuplicate = true;
//                             break;
//                         }
//                     }

//                     if (!$isDuplicate) {
//                         // Fetch the most recent message related to the communication
                        // $message = ChMessage::where(function ($query) use ($communication) {
                        //     $query
                        //         ->where('from_id', $communication->user_id)
                        //         ->where('to_id', $communication->astrologer_id)
                        //         ->where('chat_info_id', $communication->info_id);
                        // })
                        //     ->orWhere(function ($query) use ($communication) {
                        //         $query
                        //             ->where('from_id', $communication->astrologer_id)
                        //             ->where('to_id', $communication->user_id)
                        //             ->where('chat_info_id', $communication->info_id);
                        //     })
                        //     ->orderBy('created_at', 'DESC')
                        //     ->first();

//                         $messageData = [
//                             'body' => "",
//                             'attachment' => "",
//                         ];

//                         if ($message) {
//                             $data = json_decode($message->attachment, true);
//                             $attachment = $data['new_name'] ?? '';

//                             if ($attachment && file_exists(public_path('storage/attachments/' . $attachment))) {
//                                 $attachment = url('storage/attachments/' . $attachment);
//                             } else {
//                                 $attachment = $message->attachment;
//                             }

//                             $messageData = [
//                                 'body' => $message->body ?? "",
//                                 'attachment' => $attachment ?? "",
//                             ];
//                         }

//                         $review = DB::table('reviews')
//                             ->where('customer_id', $userId)
//                             ->where('info_id', $communication->info_id)
//                             ->first();

//                         // Set custom names
//                         $communication->user->name = $communication->user->astrologer->display_name ?? $communication->user->name;

//                         $filteredCommunications[] = [
//                             'id' => $communication->id,
//                             'info_id' => $communication->info_id,
//                             'order_id' => $communication->order_id,
//                             'user_id' => $communication->user_id,
//                             'astrologer_id' => $communication->astrologer_id,
//                             'type' => $communication->type,
//                             'start_time' => optional($communication->start_time)->toIso8601String(),
//                             'end_time' => optional($communication->end_time)->toIso8601String(),
//                             'created_at' => $communication->created_at->toIso8601String(),
//                             'review' => [
//                                 'id' => $review->id ?? null,
//                                 'rate' => $review->rate ?? null,
//                                 'description' => $review->description ?? null,
//                             ],
//                             'messages' => $messageData,
//                             'user' => [
//                                 'name' => $communication->user->name,
//                                 'avatar' => $communication->user->avatar,
//                             ],
//                         ];
//                     }
//                 }
//             }

//             return response()->json([
//                 'status' => true,
//                 'orderHistory' => $filteredCommunications,
//             ]);
//         } catch (ValidationException $e) {
//             return response()->json(['status' => false, 'message' => 'Validation Error: ' . $e->getMessage()]);
//         } catch (\Exception $e) {
//             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage() . ' - ' . $e->getLine()]);
//         }
//     } else {
//         return response()->json(['status' => false, 'message' => 'Invalid request method']);
//     }
// }


    public function paymentHistoryList(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $userId = $request->input('user_id');
                // $payment = PaymentSuccess::where('user_id',$userId)->where('is_success',1)->get();
                $payment = PaymentSuccess::where('user_id', $userId)->get();
                return response()->json(['status' => true, 'paymentList' => $payment]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function WaitChatList1(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $userId = $request->input('user_id');

                // Step 1: Fetch the first communication ID associated with the user
                $communicationId = Communication::where('user_id', $userId)
                    ->whereNot('order_count', 1)
                    ->orderBy('created_at', 'DESC')
                    ->pluck('astrologer_id')
                    ->first();

                // Step 2: Fetch the user (astrologer) based on the communication ID
                $user = User::where('id', $communicationId)
                    ->where('status', 1)
                    ->where('user_type', 1)
                    ->where('interview_status', 4)
                    ->where('approved', 1)
                    ->where('is_complete', 1)
                    ->select('id', 'name', 'label', 'avatar', 'display_name')
                    ->withTrashed()
                    ->with([
                        'astrologer' => function ($query) {
                            $query
                                ->select(
                                    'id',
                                    'user_id',
                                    'primary_skill_id',
                                    'all_skill_id',
                                    'language_id',
                                    'experience_year',
                                    'bio',
                                    'free_chat',
                                    'order_count',
                                    'is_online',
                                    'chat_price',
                                    'chat_discount_price',
                                    'call_price',
                                    'call_discount_price',
                                    'video_price',
                                    'video_discount_price',
                                    'display_name'
                                )
                                ->with([
                                    'gallery' => function ($query) {
                                        $query->select('astrologer_id', 'image');
                                    },
                                ]);
                        },
                    ])
                    ->first();

                if ($user) {
                    // Step 3: Fetch the latest chat request for this user and astrologer
                    $chatRequest = Communication::join('user_infos', 'user_infos.id', '=', 'communications.info_id')
                        ->leftJoin('connect_lists', 'connect_lists.communication_id', '=', 'communications.id')
                        ->where('communications.user_id', $userId)
                        ->where('order_count', '!=', 1)
                        ->select(
                            'communications.*',
                            'connect_lists.channel_name',
                            'connect_lists.connect_token',
                            'user_infos.dob',
                            'user_infos.dob_place',
                            'user_infos.dob_time',
                            'user_infos.rashi',
                            'user_infos.gender',
                            'user_infos.last_name',
                            'user_infos.not_exact_dob_time',
                            'user_infos.lat',
                            'user_infos.lon',
                            'user_infos.first_name'
                        )
                        ->orderBy('communications.id', 'DESC')
                        ->first();

                    if ($chatRequest) {
                        $astrologer = $user->astrologer;
                        $user->name = $user->astrologer->display_name ?? $user->astrologer->name;
                        $astrologer->wait_time = $chatRequest->wait_time;
                        $astrologer->duration_time = $chatRequest->duration_time;
                        $astrologer->start_time = $chatRequest->start_time ?? "";
                        $astrologer->end_time = $chatRequest->end_time ?? "";
                        $astrologer->type = $chatRequest->type; // Ensure this field is not null
                        $astrologer->accept_by_astrologer = $chatRequest->accept_by_astrologer;
                        $astrologer->accept_by_customer = $chatRequest->accept_by_customer;
                        $astrologer->chatRequestId = $chatRequest->id;
                        $astrologer->status = $chatRequest->order_count;
                        $astrologer->dob = $chatRequest->dob ?? "";
                        $astrologer->dob_place = $chatRequest->dob_place;
                        $astrologer->dob_time = $chatRequest->dob_time;
                        $astrologer->info_id = (string) $chatRequest->info_id;
                        $astrologer->lat = (string) $chatRequest->lat;
                        $astrologer->lon = (string) $chatRequest->lon;
                        $astrologer->rashi = $chatRequest->rashi ?? "";
                        $astrologer->chat_price = $astrologer->video_discount_price ??   $astrologer->chat_price;
                        $astrologer->call_price = $astrologer->chat_discount_price ?? $astrologer->call_price;
                        $astrologer->video_price = $astrologer->call_discount_price ?? $astrologer->video_price;
                        // Token and channel can be set if needed based on conditions
                        $astrologer->token = $chatRequest->order_count == '2' && in_array($chatRequest->type, ['call', 'video']) ? ($chatRequest ? $chatRequest->connect_token : "") : "";
                        $astrologer->channel = $chatRequest->order_count == '2' && in_array($chatRequest->type, ['call', 'video']) ? ($chatRequest ? $chatRequest->channel_name : "") : "";

                        $freeChat = FreeChatPrice::first();
                        $user->astrologer->free_chat_price = $freeChat->price ?? 0;
                        // Fetch and associate skill names for the astrologer
                        $user->astrologer->primary_skill_name = Skill::whereIn('id', explode(',', $user->astrologer->primary_skill_id))
                            ->pluck('skill')
                            ->implode(',');
                        $user->astrologer->all_skill_name = Skill::whereIn('id', explode(',', $user->astrologer->all_skill_id))
                            ->pluck('skill')
                            ->implode(',');
                        $user->astrologer->language_name = Language::whereIn('id', explode(',', $user->astrologer->language_id))
                            ->pluck('language')
                            ->implode(',');
                    }

                    return response()->json(['status' => true, 'users' => $user]);
                } else {
                    return response()->json(['status' => false, 'users' => (object) []]);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Operation failed. Please try again later.',
                    'cause' => $e->getMessage(),
                ]);
            }
        }

        return response()->json(['status' => false, 'message' => 'Invalid request method']);
    }

    public function customerRemedyListNew(Request $request)
    {
        $user_id = $request->input('user_id');

        $user_ids1 = DB::table('order_remedies')
            ->join('users', 'users.id', '=', 'order_remedies.astrologer_id')
            ->select('order_remedies.*', 'users.name as astrologerName')
            ->where('user_id', $user_id)
            ->where('order_remedies.status', 0)
            ->whereNotNull('order_remedies.user_id')
            ->orderBy('order_remedies.id', 'DESC')
            ->get();

        $response = []; // Array to hold the formatted response

        foreach ($user_ids1 as $user_ids) {
            // Convert stdClass object to an array
            $user_ids = (array) $user_ids;

            // Initialize the product item
            $productItem = [];

            // Get category name
            $category = Category::find($user_ids['category_id'] ?? null);
            $user_ids['categoryName'] = $category ? $category->name : null;

            // Get suggested astrologer details
            if (!empty($user_ids['suggested_astro_id'])) {
                $suggested_astro = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $user_ids['suggested_astro_id'])
                    ->select('users.name', 'astrologers.display_name')
                    ->first();

                $user_ids['performBy'] = $suggested_astro ? $suggested_astro->display_name ?? $suggested_astro->name : null;
            } else {
                $user_ids['performBy'] = null;
            }

            // Get product details
            $product = Product::find($user_ids['remedy_id'] ?? null);
            $firstImage = null; // Initialize variable for the first image

            if ($product) {
                $productItem['product_name'] = $product->title;
                $productItem['product_price'] = number_format($product->price, 2, '.', '');

                // Handle product images
                if ($product->image) {
                    $images = json_decode($product->image);
                    if (is_array($images) && !empty($images)) {
                        // Get the first image if exists
                        $firstImage = $images[0];
                        if ($firstImage && file_exists(public_path('uploads/product/' . $firstImage))) {
                            $firstImage = url('uploads/product/' . $firstImage);
                        }
                    }
                }
            }

            // Populate productItem with additional fields
            $productItem = [
                'id' => $user_ids['id'],
                'order_id' => $user_ids['order_id'] ?? "",
                'user_id' => $user_ids['user_id'] ?? "",
                'user_info_id' => $user_ids['user_info_id'] ?? "",
                'astrologer_id' => $user_ids['astrologer_id'] ?? "",
                'suggested_astro_id' => $user_ids['suggested_astro_id'] ?? "",
                'product_id' => $user_ids['product_id'] ?? "",
                'remedy_id' => $user_ids['remedy_id'] ?? "",
                'pooja_id' => $user_ids['pooja_id'] ?? "",
                'transaction_id' => $user_ids['payment_id'] ?? "",
                'amount' => $user_ids['price'] ?? "",
                'gst_amount' => "",
                'wallet_deducted' => "",
                'total_amount' => "",
                'is_success' => $user_ids['is_success'] ?? "",
                'payment_type' => $user_ids['payment_type'] ?? "",
                'remark' => $user_ids['remark'] ?? "",
                'type' => $user_ids['type'] ?? "",
                'current_date_time' => now(),
                'created_at' => $user_ids['created_at'],
                'updated_at' => $user_ids['updated_at'],
                'product_title' => $productItem['product_name'] ?? $user_ids['remedy_name'],
                'product_image' => $firstImage, // Return only the first image
                'suggested_astro_name' => $user_ids['performBy'],
                'category_name' => $user_ids['categoryName'],
            ];

            // Add the product item to the response array
            $response[] = $productItem;
        }

        return response()->json([
            'status' => true,
            'customer' => $response,
        ]);
    }

    public function customerPoojaListNew(Request $request)
    {
        $user_id = $request->input('user_id');

        $user_ids1 = DB::table('order_poojas')
            ->join('users', 'users.id', '=', 'order_poojas.astrologer_id')
            ->select('order_poojas.*', 'users.name as astrologerName')
            ->where('customer_id', $user_id)
            ->where('order_poojas.status', 0)
            ->whereNotNull('order_poojas.customer_id')
            ->whereNotNull('order_poojas.type')
            ->orderBy('order_poojas.id', 'DESC')
            ->get();

        $response = []; // Array to hold the formatted response

        foreach ($user_ids1 as $user_ids) {
            // Convert stdClass object to an array to allow modification
            $user_ids = (array) $user_ids;

            // Initialize the product item
            $productItem = [];

            // Get category name
            $category = Category::find($user_ids['category_id'] ?? null);
            $user_ids['categoryName'] = $category ? $category->name : null;

            // Get suggested astrologer details
            $user_ids['performBy'] = null;
            if (!empty($user_ids['suggested_astro_id'])) {
                $suggested_astro = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('users.id', $user_ids['suggested_astro_id'])
                    ->select('users.name', 'astrologers.display_name')
                    ->first();

                $user_ids['performBy'] = $suggested_astro ? $suggested_astro->display_name ?? $suggested_astro->name : null;
            }

            // Get product details
            $product = ProductPooja::find($user_ids['poojas_id'] ?? null);
            $firstImage = null; // Initialize variable for the first image

            if ($product) {
                $productItem['product_name'] = $product->title ?? "";

                // Handle product images
                if (!empty($product->image)) {
                    $images = explode(',', $product->image);
                    if (!empty($images) && is_array($images)) {
                        $firstImage = $images[0]; // Get the first image
                        if ($firstImage && file_exists(public_path('uploads/product_pooja/' . $firstImage))) {
                            $firstImage = url('uploads/product_pooja/' . $firstImage);
                        } else {
                            $firstImage = null; // Ensure null if the file does not exist
                        }
                    }
                }
            }

            // Populate productItem with additional fields
            $productItem = [
                'id' => $user_ids['id'],
                'order_id' => $user_ids['order_id'] ?? "",
                'user_id' => $user_ids['user_id'] ?? "",
                'user_info_id' => $user_ids['user_info_id'] ?? "",
                'astrologer_id' => $user_ids['astrologer_id'] ?? "",
                'suggested_astro_id' => $user_ids['suggested_astro_id'] ?? "",
                'product_id' => $user_ids['product_id'] ?? "",
                'pooja_id' => $user_ids['poojas_id'] ?? "",
                'transaction_id' => $user_ids['payment_id'] ?? "",
                'amount' => $user_ids['price'] ?? "",
                'gst_amount' => "",
                'wallet_deducted' => "",
                'total_amount' => "",
                'is_success' => $user_ids['is_success'] ?? "",
                'payment_type' => $user_ids['payment_type'] ?? "",
                'remark' => $user_ids['remark'] ?? "",
                'type' => $user_ids['type'] ?? "",
                'current_date_time' => now(),
                'created_at' => $user_ids['created_at'],
                'updated_at' => $user_ids['updated_at'],
                'product_title' => $productItem['product_name'] ?? '',
                'product_image' => $firstImage, // Return only the first image
                'suggested_astro_name' => $user_ids['performBy'],
                'category_name' => $user_ids['categoryName'],
            ];

            // Add the product item to the response array
            $response[] = $productItem;
        }

        return response()->json([
            'status' => true,
            'customer' => $response,
        ]);
    }

    public function panditDetail(Request $request)
    {
        $astrologer_id = $request->input('astrologer_id');
        $query = User::where('users.status', 1)
            ->where('users.user_type', 1)
            ->where('users.id', $astrologer_id)
            ->where('users.interview_status', 4)
            ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
            ->leftJoin('reviews', 'users.id', '=', 'reviews.astrologer_id')
            ->select(
                'users.id',
                'users.name',
                'users.display_name',
                'users.label',
                'users.avatar',
                DB::raw('ROUND(AVG(reviews.rate), 2) as rating'),
                DB::raw('COALESCE(NULLIF(users.display_name, ""), users.name) as name') // Priority logic for final_name
            )
            ->groupBy('users.id')
            ->with([
                'astrologer' => function ($query) {
                    $query->select('id', 'user_id', 'gender', 'bio');
                },
            ]);

        $users = $query->get();

        return response()->json([
            'status' => true,
            'astrologers' => $users,
        ]);
    }
    public function customerRemedyPurchasedListNew(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('user_id');

                // Retrieve Wallet objects for the given user_id and conditions
                $wallets = Wallet::leftjoin('order_remedies', 'order_remedies.id', '=', 'wallets.astro_remedy_id')
                    ->select('order_remedies.order_id', 'order_remedies.category_id', 'order_remedies.status', 'wallets.*')
                    ->where('wallets.user_id', $user_id)
                    ->where('wallets.is_success', 1)
                    ->whereNotNull('wallets.remedy_id') // Ensure we are only fetching non-null product IDs
                    ->orderBy('wallets.id', 'DESC')
                    ->get();
                $productList = [];

                foreach ($wallets as $wallet) {
                    // Retrieve associated product details
                    $product = Product::where('status', 1)
                        ->where('id', $wallet->remedy_id)
                        ->first();

                    $category = Category::find($wallet->category_id);
                    // dd($category);
                    $wallet->categoryName = $category ? $category->name : null;

                    // Initialize variable for the first image
                    $firstImage = null;
                    if ($product && $product->image) {
                        $images = json_decode($product->image);
                        if (is_array($images) && !empty($images)) {
                            // Get the first image if exists
                            $firstImage = $images[0];
                            if ($firstImage && file_exists(public_path('uploads/product/' . $firstImage))) {
                                $firstImage = url('uploads/product/' . $firstImage);
                            }
                        }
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
                        'remedy_order_id' => $wallet->astro_remedy_id ?? "",
                        'product_price' => (string) $product ? number_format($product->price, 2, '.', '') : "0",
                        'astrologer_id' => "",
                        'suggested_astro_id' => $wallet->astrologer_id ?? "",
                        'remedy_id' => $wallet->remedy_id ?? "",
                        'pooja_id' => $wallet->pooja_id ?? "",
                        'transaction_id' => $wallet->payment_id ?? "",
                        'amount' => $wallet->value,
                        'gst_amount' => number_format($wallet->gst_amount, 2, '.', ''),
                        'wallet_deducted' => number_format($wallet->wallet_deducted, 2, '.', ''),
                        'total_amount' => number_format($wallet->value + $wallet->gst_amount, 2, '.', ''),
                        'is_success' => $wallet->is_success,
                        'order_status' => $wallet->status ?? 0,
                        'payment_status' => $wallet->payment_status ?? "",
                        'payment_type' => $wallet->payment_type,
                        'remark' => $wallet->remark,
                        'current_date_time' => now(),
                        'created_at' => $wallet->created_at,
                        'updated_at' => $wallet->updated_at,
                        'product_title' => $product ? $product->title : '',
                        'product_image' => $firstImage, // Return only the first image
                        'suggested_astro_name' => $astrologer_name,
                        'category_name' => $wallet->categoryName ?? 'NA',
                    ];

                    $productList[] = $productItem;
                }

                return response()->json([
                    'status' => true,
                    'productList' => $productList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }

        // Return a failure response if not a POST request
        return response()->json(['status' => false, 'message' => 'Invalid request method.']);
    }

    public function AstroMallOrderNew(Request $request)
    {
        // Call the AstroMallOrder function to get product list
        $astroMallOrderResponse = $this->customerRemedyPurchasedListNew($request);
        $productList = $astroMallOrderResponse->getData()->productList; // Extract product list from the response

        // Call the customerRemedyList function to get remedy list
        $customerRemedyResponse = $this->customerRemedyListNew($request);
        $customerRemedyList = $customerRemedyResponse->getData()->customer; // Extract customer remedy list from the response

        // Merge the two lists into a single array
        $mergedList = array_merge($productList, $customerRemedyList);

        // Return the merged list in the response
        return response()->json([
            'status' => true,
            'productList' => $mergedList,
        ]);
    }

    public function AstroMallOrder(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('user_id');

                // Retrieve Wallet objects for the given user_id and conditions
                $wallets = Wallet::where('user_id', $user_id)
                    ->where('is_success', 1)
                    ->where('product_id', '!=', null)
                    ->orderBy('id', 'DESC')
                    ->get();

                $productList = [];

                foreach ($wallets as $wallet) {
                    // Retrieve associated product details
                    $product = Product::where('status', 1)
                        ->where('id', $wallet->product_id)
                        ->first();

                    $product_image_urls = '';
                    if ($product) {
                        $product_images = json_decode($product->image, true);
                        if ($product_images && is_array($product_images)) {
                            foreach ($product_images as $pi) {
                                if ($pi && file_exists(public_path('uploads/product/' . $pi))) {
                                    $product_image_urls = url('uploads/product/' . $pi); // Assuming single image as per your requirement
                                    break;
                                }
                            }
                        }
                    }

                    // Retrieve astrologer (user) details
                    $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->select('astrologers.display_name')
                        ->where('users.id', $wallet->astrologer_id)
                        ->first();

                    // Creating a custom response structure
                    $productItem = [
                        'id' => $wallet->id,
                        'order_id' => $wallet->payment_id, // Assuming payment_id as order_id
                        'user_id' => $wallet->user_id,
                        'product_price' => null, // Add actual price if needed
                        'astrologer_id' => $wallet->astrologer_id,
                        'product_id' => $wallet->product_id,
                        'pooja_id' => $wallet->pooja_id,
                        'transaction_id' => $wallet->payment_id, // Assuming payment_id is also transaction_id
                        'amount' => $wallet->value,
                        'gst_amount' => number_format($wallet->gst_amount, 2, '.', ''),
                        'wallet_deducted' => number_format($wallet->wallet_deducted, 2, '.', ''),
                        'total_amount' => number_format($wallet->value + $wallet->gst_amount, 2, '.', ''), // Assuming total amount calculation
                        'is_success' => $wallet->is_success,
                        'payment_type' => $wallet->payment_type,
                        'remark' => $wallet->remark,
                        'current_date_time' => now(), // Current server time
                        'created_at' => $wallet->created_at,
                        'updated_at' => $wallet->updated_at,
                        'product_title' => $product ? $product->title : '',
                        'product_image' => $product_image_urls,
                        'astrologer_name' => $astrologer->display_name ? $astrologer->name : "",
                    ];

                    $productList[] = $productItem;
                }

                return response()->json([
                    'status' => true,
                    'productList' => $productList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }

    public function astrologerPaymentHistoryList(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('astrologer_id');
                $wallets = Wallet::where('astrologer_id', $user_id)
                    ->whereNotNull('customer_d_id')
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->select('wallets.*')
                    ->get();

                $walletList = [];

                foreach ($wallets as $wallet) {
                    $walletItem = [
                        'id' => $wallet->id,
                        'user_id' => $wallet->customer_d_id,
                        'astrologer_id' => $wallet->astrologer_id,
                        'amount' => $wallet->value,
                        'balance' => $wallet->total_value,
                        'created_at' => $wallet->created_at,
                        'payment_type' => $wallet->payment_type,
                        'remark' => $wallet->remark,
                        'is_success' => $wallet->is_success,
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
                $monday = strtotime('monday this week');
                $sunday = strtotime('sunday this week');

                // Convert timestamps to MySQL date format
                $startOfWeek = date('Y-m-d H:i:s', $monday);
                $endOfWeek = date('Y-m-d H:i:s', $sunday);

                // Query to get earnings from astrologers within the current week and rank them
                $earningsByAstrologer = DB::table('wallets')
                    ->select('astrologer_id', DB::raw('SUM(value) as earnings'))
                    ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                    ->whereNotNull('customer_d_id')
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

                $earningsByAstrologerList = [];
                // You can then iterate over $earningsByAstrologer to display or use the data
                foreach ($earningsByAstrologer as $key => $earning) {
                    $earningsByAstrologer1 = [
                        'astrologerId' => $earning->astrologer_id,
                        'earnings' => $earning->earnings,
                        'rank' => $key + 1,
                    ];

                    if ($user_id == $earning->astrologer_id) {
                        // dd($earningsByAstrologer2);
                        $earningsByAstrologer2->rank = $key + 1;
                    } else {
                        //  dd($earningsByAstrologer2);
                        $earningsByAstrologer2 = [
                            'astrologerId' => "",
                            'earnings' => "",
                            'rank' => "",
                        ];
                    }

                    $earningsByAstrologerList[] = $earningsByAstrologer1;
                }

                return response()->json([
                    'status' => true,
                    'currentRankAstrologer' => $earningsByAstrologer2 ?? (object) [],
                    'earningsByAstrologer' => $earningsByAstrologerList,
                ]);
            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        }
    }
    //1rs deduction by astrologer
    public function AstrologerDeductionTransaction(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $user_id = $request->input('user_id');
                $astrologer_id = $request->input('astrologer_id');
                $user = User::find($astrologer_id);
                if (!$user) {
                    return response()->json(['status' => false, 'message' => 'User not found']);
                }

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
                Astrologer::where('user_id', $astrologer_id)->increment('missed_call');
                $payment = Wallet::create([
                    'customer_d_id' => $user_id,
                    'astrologer_id' => $astrologer_id,
                    'payment_type' => 'debit',
                    'value' => 1,
                    'total_value' => $remainingBalance2,
                    'payment_id' => 'Not Attended -' . $randomNumber,
                    'remark' => 'Not Attended Call/Chat/Video',
                    'is_success' => 1,
                    'is_miss_call' => 1,
                ]);
                return response()->json([
                    'status' => true,
                    'message' => 'Payment successful',
                    'payment' => $payment,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }

    public function AstrologerWithdrawalAmount(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $amount = $request->input('amount');
                $astrologer_id = $request->input('astrologer_id');
                $user = User::find($astrologer_id);
                if (!$user) {
                    return response()->json(['status' => false, 'message' => 'User not found']);
                }

                $astrologerbank_id = AstrologerBankDetail::where('astrologer_id', $astrologer_id)
                    ->where('status', 1)
                    ->orderBy('id', 'DESC')
                    ->first();
                $randomNumber = Str::random(10);

                $walletgit = Wallet::where('astrologer_id', $astrologer_id)
                    ->where('is_success', 1)
                    ->orderBy('id', 'DESC')
                    ->first();

                if (isset($walletgit)) {
                    $remainingBalance2 = $walletgit->total_value - $amount;
                } else {
                    $remainingBalance2 = $amount;
                }
                $payment = Wallet::create([
                    'astrologer_id' => $astrologer_id,
                    'payment_type' => 'debit',
                    'value' => $amount,
                    'astrologer_withdrawal_id' => $astrologerbank_id->id,
                    'total_value' => $remainingBalance2,
                    'payment_id' => 'AW -' . $randomNumber,
                    'remark' => 'Astrolgoer' . $user->name . '.',
                    'is_success' => 1,
                ]);
                return response()->json([
                    'status' => true,
                    'message' => 'Payment successful',
                    'payment' => $payment,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }
    // public function walletAmountCustomer(Request $request)
    // {
    //     if ($request->isMethod('post')) {
    //         try {
    //             $id = $request->input('user_id');

    //             // Check if user_id is provided
    //             if (!$id) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'User ID is required.'
    //                 ]);
    //             }

    //             $user = User::find($id);

    //             // Check if user exists
    //             if (!$user) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'User not found.'
    //                 ]);
    //             }

    //             $wallet = Wallet::where('user_id', $id)
    //                 ->where('is_success', 1)
    //                 ->orderBy('id', 'desc')
    //                 ->first();

    //             // $totalAval = $wallet->total_value ?? 0;
    //             $totalAval = $wallet ? max($wallet->total_value, 0) : 0;

    //             return response()->json([
    //                 'status' => true,
    //                 'walletBalance' => (int) $totalAval,
    //             ]);
    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    //         }
    //     }

    //     return response()->json(['status' => false, 'message' => 'Invalid request method.']);
    // }

    public function astrologerOrderPoojaBook(Request $request)
    {
        if ($request->isMethod('post')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'astrologer_id' => 'required|integer|exists:users,id',
                ],
                [
                    'astrologer_id.required' => 'Astrologer ID is required.',
                    'astrologer_id.integer' => 'Astrologer ID must be an integer.',
                    'astrologer_id.exists' => 'Astrologer ID does not exist in the users table.',
                ]
            );

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                ]);
            }

            try {
                $user_id = $request->input('astrologer_id');

                $wallets2 = Wallet::where('astrologer_id', $user_id)
                    ->where('is_success', 1)
                    ->where('pooja_id', '!=', '')
                    ->where('payment_type', 'debit')
                    ->whereNotNull('wallets.product_id')
                    ->orderBy('id', 'DESC')
                    ->get();
                // dd($wallets2);
                $wallets = Wallet::join('order_poojas', 'wallets.order_pooja_id', '=', 'order_poojas.id')
                    ->leftJoin('connect_lists', 'order_poojas.poojas_id', '=', 'connect_lists.pooja_id')
                    // ->leftJoin('user_infos', 'wallets.user_id', '=', 'user_infos.user_id')
                    ->where('wallets.astrologer_id', $user_id)
                    ->where('wallets.is_success', 1)
                    ->where('wallets.payment_type', 'debit')
                    ->where(function ($query) {
                        $query->where('wallets.pooja_id', '!=', '');
                    })

                    ->orderBy('wallets.id', 'DESC')
                    ->select(
                        'wallets.*',
                        'connect_lists.connect_token',
                        'connect_lists.channel_name',
                        'order_poojas.is_approved',
                        // 'user_infos.lat',
                        // 'user_infos.lon',
                        // 'user_infos.dob',
                        // 'user_infos.dob_time',
                        // 'user_infos.first_name',
                        // 'user_infos.last_name',
                        'order_poojas.user_info_id',
                        'order_poojas.id as order_pooja_id',
                        'order_poojas.start_time',
                        'order_poojas.end_time',
                        'order_poojas.status',
                        'wallets.created_at as order_date'
                    )
                    ->get();
                // dd(  $wallets);
                //  var_dump($wallets); die;
                // Merge and process the records
                $orders = $wallets2
                    ->merge($wallets)
                    ->sortByDesc('id')
                    ->values();
                $orders2 = [];
                // Process the orders
                foreach ($orders as &$order) {
                    // if($order->id = '7301'){
                    //     dd($order);
                    // }
                    $check = 0;
                    if (isset($order->product_id) && $order->product_id != '' && $order->product_id != '0') {
                        // Product related processing
                        $product = Product::where('status', 1)
                            ->where('id', $order->product_id)
                            ->first();

                        if ($product) {
                            $product_images = json_decode($product->image, true);
                            $product_image_urls = [];
                            if ($product_images && is_array($product_images)) {
                                foreach ($product_images as $pi) {
                                    if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                                        $product_image_urls = url('uploads/product/' . $pi);
                                    }
                                }
                            }
                            $order['product_name'] = $product->title;
                            $order['product_id'] = (string) $product->id ?? "";
                            $order['quantity'] = 1;
                            $order['remark2'] = $product->remark2 ?? "";
                            $order['product_time'] = "";
                            $order['product_price'] = $product->product_price ?? "";
                            $order['type'] = 'product';
                            $order['product_image'] = $product_image_urls;
                            $order['is_approved'] = $order['is_approved'] ?? "";
                            $order['order_status'] = "";
                            unset($order['gift_id']);
                            unset($order['created_at']);
                            unset($order['updated_at']);
                            unset($order['customer_d_id']);
                            unset($order['astrologer_withdrawal_id']);
                            unset($order['invoice']);
                            unset($order['parent_id']);
                            $order['astro_product_id'] = $order['astro_product_id'] ?? "";
                            $order['connect_token'] = $order['connect_token'] ?? "";
                            $order['channel_name'] = $order['channel_name'] ?? "";
                            $order['order_pooja_id'] = (string) $order['order_pooja_id'] ?? "";

                            $check = 1;
                        }
                    }

                    if (isset($order->pooja_id) && $order->pooja_id != '' && $order->pooja_id != '0') {
                        // Pooja related processing
                        $pooja = ProductPooja::where('id', $order->pooja_id)->first();

                        if ($pooja) {
                            $order['product_price'] = "";
                            $order['product_id'] = (string) $pooja->id ?? "";
                            $order['product_name'] = $pooja->title;
                            $order['product_image'] = url('uploads/product_pooja/' . $pooja->image);
                            $order['product_time'] = $pooja->time ?? "";
                            $order['order_status'] = "";
                            $order['remark2'] = $pooja->remark2 ?? "";
                            $order['is_approved'] = $order['is_approved'] ?? "";
                            $order['suggested_type'] = $pooja->type ?? "";
                            $order['type'] = 'pooja';
                            $order['connect_token'] = $order['connect_token'] ?? "";
                            $order['channel_name'] = $order['channel_name'] ?? "";
                            $order['astro_product_id'] = "";
                            $order['order_pooja_id'] = (string) $order['order_pooja_id'] ?? "";
                            $order['end_time'] = $order['end_time'] ?? "";
                            $order['start_time'] = $order['start_time'] ?? "";
                            unset($order['pooja_id']);
                            unset($order['gift_id']);
                            unset($order['created_at']);
                            unset($order['updated_at']);
                            unset($order['customer_d_id']);
                            unset($order['astrologer_withdrawal_id']);
                            unset($order['invoice']);
                            unset($order['parent_id']);

                            $check = 1;
                        }
                    }
                    // $user = User::where('id', $order->user_id)->withTrashed()->with('customer')->first();
                    // if ($user) {
                    //     $order['avatar'] = $user->avatar;
                    //     $order['customer_name'] = $user->name;
                    //     $order['dob'] = $user->customer->dob;
                    //     $order['tob'] = $user->customer->dob_time;
                    //     $order['pob'] = $user->customer->dob_place;
                    //     $order['gender'] = $user->customer->gender;
                    // }

                    if ($order['user_info_id']) {
                        $user = DB::table('user_infos')
                            ->where('id', $order['user_info_id'])
                            ->first();
                        if ($user) {
                            // $order['avatar'] = $user->avatar;
                            $order['customerName'] = $user->first_name . $user->last_name;
                            $order['dob'] = $user->dob;
                            $order['dob_time'] = $user->dob_time;
                            $order['dob_place'] = $user->dob_place;
                            $order['lat'] = $user->lat;
                            $order['lon'] = $user->lon;
                            $order['not_exact_dob_time'] = $user->not_exact_dob_time;
                        }
                    } else {
                        $user = User::where('id', $order['user_id'])
                            ->withTrashed()
                            ->with('customer')
                            ->first();
                        if ($user) {
                            $order['avatar'] = $user->avatar;
                            $order['customerName'] = $user->name;
                            $order['dob'] = $user->customer->dob;
                            $order['dob_time'] = $user->customer->dob_time;
                            $order['dob_place'] = $user->customer->dob_place;
                            $order['lat'] = $user->customer->lat ?? "";
                            $order['lon'] = $user->customer->lon ?? "";
                        }
                    }

                    if ($check == 1) {
                        $orders2[] = $order;
                    }
                }

                return response()->json([
                    'status' => true,
                    'orderList' => $orders2,
                ]);
            } catch (\Exception $e) {
                // \Log::error('Error in astrologerOrderPoojaBook: ' . $e->getMessage());

                return response()->json([
                    'status' => false,
                    'message' => 'Exception: ' . $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'status' => false,
            'message' => 'Invalid request method.',
        ]);
    }

    public function customerOrderPoojaBook(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $id = $request->input('user_id');

                // Check if user_id is provided
                if (empty($id)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'User ID is required.',
                    ]);
                }

                $user = User::find($id);

                // Check if user exists
                if (!$user) {
                    return response()->json([
                        'status' => false,
                        'message' => 'User not found.',
                    ]);
                }

                // $orderPooja = Wallet::leftJoin('product_poojas', 'wallets.pooja_id', '=', 'product_poojas.id')
                //     ->leftJoin('users', 'wallets.astrologer_id', '=', 'users.id')
                //     ->leftJoin('order_poojas', 'wallets.order_pooja_id', '=', 'order_poojas.id')
                //     ->leftJoin('connect_lists', 'order_poojas.poojas_id', '=', 'connect_lists.pooja_id')
                //     ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
                //     ->where('wallets.is_success', 1)
                //     ->where('wallets.user_id', $id)
                //     ->whereNotNull('wallets.pooja_id')
                //     ->where('wallets.payment_type', 'debit')
                //     ->select(
                //         'wallets.*',
                //         'product_poojas.title as product_name',
                //         'product_poojas.image',
                //         'users.name',
                //         'users.avatar',
                //         'astrologers.user_id',
                //         'astrologers.display_name',
                //         'order_poojas.status as order_pooja_status',
                //         'order_poojas.id as order_pooja_id',
                //         'product_poojas.time as pooja_time',
                //         'product_poojas.id as pooja_id',
                //         'connect_lists.connect_token',
                //         'connect_lists.channel_name',
                //         'wallets.created_at as order_date'
                //     )
                //     ->get()
                //     ->map(function ($item) {
                //         $item = $item->toArray();

                //         // Fields to replace null values with an empty string
                //         $fieldsToReplace = ['connect_token', 'channel_name', 'order_pooja_id', 'start_time', 'end_time'];

                //         // Loop through the specified fields and replace null with an empty string
                //         foreach ($fieldsToReplace as $field) {
                //             if (!isset($item[$field]) || is_null($item[$field])) {
                //                 $item[$field] = $item[$field] ?? "";;
                //             }
                //         }

                //         // Filter out any other null fields (not in $fieldsToReplace)
                //         $item = array_filter($item, function ($value, $key) use ($fieldsToReplace) {
                //             return !is_null($value) || in_array($key, $fieldsToReplace);
                //         }, ARRAY_FILTER_USE_BOTH);

                //         // Update paths for avatar and image fields
                //         $item['name'] = $item['display_name'] ?? $item['name'];
                //         $item['order_pooja_id'] = (string) $item['order_pooja_id'] ?? "";
                //         $item['avatar'] = url('uploads/astrologer/' . $item['avatar']);
                //         $item['image'] = url('uploads/product_pooja/' . $item['image']) ?? "";
                //         unset($item['created_at']);
                //         unset($item['updated_at']);
                //         unset($item['display_name']);
                //         return $item;
                //     });

                // return response()->json([
                //     'status' => true,
                //     'poojaList' => $orderPooja,
                // ]);
                // $orderPooja = Wallet::Join('product_poojas', 'wallets.pooja_id', '=', 'product_poojas.id')->select('product_poojas.*')->get();
                // dd( $orderPooja );

                $orderPooja = Wallet::LeftJoin('product_poojas', 'wallets.pooja_id', '=', 'product_poojas.id')
                    ->leftJoin('users', 'wallets.astrologer_id', '=', 'users.id')
                    ->leftJoin('order_poojas', 'wallets.order_pooja_id', '=', 'order_poojas.id')
                    ->leftJoin('connect_lists', 'order_poojas.poojas_id', '=', 'connect_lists.pooja_id')
                    ->leftJoin('astrologers', 'users.id', '=', 'astrologers.user_id')
                    ->where('wallets.is_success', 1)
                    ->where('wallets.user_id', $id)
                    ->whereNotNull('wallets.pooja_id')
                    ->where('wallets.payment_type', 'debit')
                    ->select(
                        'wallets.*',
                        'product_poojas.title as product_name',
                        'product_poojas.image',
                        'users.name',
                        'users.avatar',
                        'astrologers.user_id',
                        'astrologers.display_name',
                        'order_poojas.status as order_pooja_status',
                        'order_poojas.id as order_pooja_id',
                        'order_poojas.user_info_id',
                        'product_poojas.time as pooja_time',
                        'product_poojas.id as pooja_id',
                        'connect_lists.connect_token',
                        'connect_lists.channel_name',
                        'wallets.created_at as order_date'
                    )
                    ->orderBy('id', 'DESC')
                    ->get()

                    ->map(function ($item) {
                        $item = $item->toArray();

                        // Fields to replace null values with an empty string
                        $fieldsToReplace = ['connect_token', 'channel_name', 'order_pooja_id', 'start_time', 'end_time', 'image', 'avatar'];

                        foreach ($fieldsToReplace as $field) {
                            if (!isset($item[$field]) || is_null($item[$field])) {
                                $item[$field] = "";
                            }
                        }

                        // Update paths for avatar and image fields safely
                        $item['name'] = $item['display_name'] ?? $item['name'];
                        $item['product_name'] = $item['product_name'] ?? "";
                        $item['pooja_id'] = $item['pooja_id'] ?? 0;
                        $item['order_pooja_id'] = (string) ($item['order_pooja_id'] ?? "");
                        $item['avatar'] = $item['avatar'] ? url('uploads/astrologer/' . $item['avatar']) : "";
                        $item['image'] = $item['image'] ? url('uploads/product_pooja/' . $item['image']) : "";

                        unset($item['created_at'], $item['updated_at'], $item['display_name']);
                        return $item;
                    });

                return response()->json([
                    'status' => true,
                    'poojaList' => $orderPooja,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging purposes
                // \Log::error('Error in orderPoojaBook: ' . $e->getMessage());

                return response()->json([
                    'status' => false,
                    'message' => 'Exception: ' . $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'status' => false,
            'message' => 'Invalid request method.',
        ]);
    }

    public function astrologerOrderPoojaBook2(Request $request)
    {
        if ($request->isMethod('post')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'user_id' => 'required|integer|exists:users,id',
                ],
                [
                    'user_id.required' => 'User ID is required.',
                    'user_id.integer' => 'User ID must be an integer.',
                    'user_id.exists' => 'User ID does not exist in the users table.',
                ]
            );

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                ]);
            }

            try {
                $user_id = $request->input('user_id');

                // Retrieve PaymentSuccess records
                // $order_ids = PaymentSuccess::where('astrologer_id', $user_id)
                //                            ->where('product_id', '!=', '')
                //                            ->pluck('order_id');

                $wallets2 = Wallet::where('user_id', $user_id)
                    ->where('is_success', 1)
                    ->where('pooja_id', '!=', '')
                    ->where('payment_type', 'debit')
                    // ->whereNotIn('payment_id', $order_ids)
                    ->orderBy('id', 'DESC')
                    ->get();
                $wallets = Wallet::join('order_poojas', 'wallets.order_pooja_id', '=', 'order_poojas.id')
                    // ->leftjoin('connect_lists', 'order_poojas.id', '=', 'connect_lists.order_pooja_id')
                    ->leftJoin('connect_lists', 'order_poojas.poojas_id', '=', 'connect_lists.pooja_id')
                    ->where('wallets.user_id', $user_id)
                    ->where('wallets.is_success', 1)
                    ->where('wallets.payment_type', 'debit')
                    ->where(function ($query) {
                        $query->where('wallets.pooja_id', '!=', '');
                        //   ->orWhere('wallets.pooja_id', '!=', '');
                    })

                    ->orderBy('wallets.id', 'DESC')
                    ->select(
                        'wallets.*',
                        'connect_lists.connect_token',
                        'connect_lists.channel_name',
                        'order_poojas.id as order_pooja_id',
                        'order_poojas.start_time',
                        'order_poojas.end_time',
                        'order_poojas.type as suggested_type',
                        'order_poojas.status',
                        'wallets.created_at as order_date'
                    )
                    ->get();
                // dd(  $wallets);
                //  var_dump($wallets); die;
                // Merge and process the records
                $orders = $wallets2
                    ->merge($wallets)
                    ->sortByDesc('id')
                    ->values();

                // Process the orders
                foreach ($orders as &$order) {
                    if (isset($order->product_id) && $order->product_id != '' && $order->product_id != '0') {
                        // Product related processing
                        $product = Product::where('status', 1)
                            ->where('id', $order->product_id)
                            ->first();

                        if ($product) {
                            $product_images = json_decode($product->image, true);
                            $product_image_urls = [];
                            if ($product_images && is_array($product_images)) {
                                foreach ($product_images as $pi) {
                                    if ($pi != null && file_exists(public_path() . '/uploads/product/' . $pi)) {
                                        $product_image_urls = url('uploads/product/' . $pi);
                                    }
                                }
                            }
                            $order['product_name'] = $product->title;
                            $order['product_id'] = (string) $product->id;
                            $order['quantity'] = 1;
                            $order['product_time'] = "";
                            $order['type'] = 'product';
                            $order['product_image'] = $product_image_urls;
                            $order['order_status'] = "";
                            unset($order['gift_id']);
                            unset($order['created_at']);
                            unset($order['updated_at']);
                            unset($order['customer_d_id']);
                            unset($order['astrologer_withdrawal_id']);
                            unset($order['invoice']);
                            unset($order['parent_id']);
                            $order['connect_token'] = $order['connect_token'] ?? "";
                            $order['channel_name'] = $order['channel_name'] ?? "";
                            $order['order_pooja_id'] = (string) $order['order_pooja_id'] ?? "";
                        }
                    }

                    if (isset($order->pooja_id) && $order->pooja_id != '' && $order->pooja_id != '0') {
                        // Pooja related processing
                        $pooja = ProductPooja::where('id', $order->pooja_id)->first();
                        if ($pooja) {
                            $order['product_id'] = (string) $order->pooja_id;
                            $order['product_name'] = $pooja->title;
                            $order['product_image'] = url('uploads/product_pooja/' . $pooja->image);
                            $order['product_time'] = $pooja->time;
                            $order['order_status'] = "";
                            $order['suggested_type'] = $order['suggested_type'] ?? "";
                            $order['type'] = 'pooja';
                            $order['connect_token'] = $order['connect_token'] ?? "";
                            $order['channel_name'] = $order['channel_name'] ?? "";
                            $order['order_pooja_id'] = (string) $order['order_pooja_id'] ?? "";
                            $order['end_time'] = $order['end_time'] ?? "";
                            $order['start_time'] = $order['start_time'] ?? "";
                            unset($order['pooja_id']);
                            unset($order['gift_id']);
                            unset($order['created_at']);
                            unset($order['updated_at']);
                            unset($order['customer_d_id']);
                            unset($order['astrologer_withdrawal_id']);
                            unset($order['invoice']);
                            unset($order['parent_id']);
                        }
                    }

                    $user = User::where('id', $order->user_id)
                        ->with('customer')
                        ->first();
                    if ($user) {
                        $order['avatar'] = $user->avatar;
                        $order['customer_name'] = $user->name;
                        $order['dob'] = $user->customer->dob;
                        $order['tob'] = $user->customer->dob_time;
                        $order['pob'] = $user->customer->dob_place;
                        $order['gender'] = $user->customer->gender;
                    }
                    // $order = array_filter($order->toArray(), function ($value) {
                    //     return !is_null($value);
                    // });
                }

                return response()->json([
                    'status' => true,
                    'orderList' => $orders,
                ]);
            } catch (\Exception $e) {
                // \Log::error('Error in astrologerOrderPoojaBook: ' . $e->getMessage());

                return response()->json([
                    'status' => false,
                    'message' => 'Exception: ' . $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'status' => false,
            'message' => 'Invalid request method.',
        ]);
    }

    public function refundRequest(Request $request)
    {
        if ($request->isMethod('post')) {
            try {
                $customer_id = $request->input('customer_id');
                $astrologer_id = $request->input('astrologer_id');
                $payment_id = $request->input('payment_id');
                $order_id = $request->input('order_id');
                $amount = $request->input('amount');
                $remark = $request->input('remark');
                $wallet = Wallet::where('user_id', $customer_id)
                    ->where('is_success', 1)
                    ->where('astrologer_id', $astrologer_id)
                    ->where('payment_id', $payment_id)
                    ->where('payment_type', 'debit')
                    ->first();

                $refund = Refund::create([
                    'customer_id' => $customer_id,
                    'astrologer_id' => $astrologer_id,
                    'amount' => $amount,
                    'order_id' => $order_id,
                    'payment_id' => $payment_id,
                    'is_success' => 0,
                    'remark' => $remark,
                ]);

                return response()->json([
                    'status' => true,
                    'message' => 'Refund Request successful',
                    'refund' => $refund,
                ]);
            } catch (\Exception $e) {
                // Log the exception for debugging
                // \Log::error('Exception: ' . $e->getMessage());

                return response()->json(['status' => false, 'message' => 'Exception: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['status' => false, 'message' => 'Invalid request method']);
        }
    }
//                 public function as(Request $request)
     
// {
//     $yesterday = Carbon::yesterday()->format('Y-m-d');
//     Log::info("Running OnlineTimeAstrologer command for date: $yesterday");

//     $activeSessions = AstrologerOnlineTime::where('days', $yesterday)
//         ->where('astrologer_id', 1521)
//         ->whereNotNull('created_at')
//         ->get();

//     $processed = [];

//     if ($activeSessions->isEmpty()) {
//         Log::info("No active sessions found for astrologer_id: 1521 on $yesterday");
//     }

//     foreach ($activeSessions as $session) {
//         $start = Carbon::parse($session->created_at);
//         $end = Carbon::yesterday()->endOfDay(); 
//         $diffInSeconds = $start->diffInSeconds($end);
//         $existingTime = $session->total_time ?? 0;

//         // Update current session
//         $session->total_time = $existingTime + $diffInSeconds;
//         $session->created_at = null;
//         $session->updated_at = $end;
//         $session->save();

//         Log::info("Updated session", [
//             'astrologer_id' => $session->astrologer_id,
//             'session_id' => $session->id,
//             'added_seconds' => $diffInSeconds,
//             'new_total_time' => $session->total_time,
//         ]);

//         // Create new session for today
//         $newStart = now()->startOfDay();
//         $newDay = $newStart->format('Y-m-d');

//         $newEntry = AstrologerOnlineTime::create([
//             'astrologer_id' => $session->astrologer_id,
//             'days' => $newDay,
//             'type' => $session->type,
//             'started_at' => $newStart,
//             'total_time' => 0,
//             'created_at' => $newStart,
//             'updated_at' => null,
//         ]);

//         Log::info("Created new session for next day", [
//             'astrologer_id' => $session->astrologer_id,
//             'new_day' => $newDay,
//             'type' => $session->type,
//             'session_id' => $newEntry->id,
//         ]);

//         $processed[] = [
//             'astrologer_id' => $session->astrologer_id,
//             'old_session_seconds' => $diffInSeconds,
//             'new_day' => $newDay,
//             'type' => $session->type,
//         ];
//     }

//     Log::info("Completed processing sessions", [
//         'total_processed' => count($processed),
//     ]);

//     return response()->json([
//         'message' => 'Sessions processed successfully.',
//         'processed_count' => count($processed),
//         'processed_data' => $processed,
//     ]);
// }
    public function as(Request $request)

    {
       
        // $month = date('m', strtotime('-1 month'));
        // $year = date('Y', strtotime('-1 month'));
        //    $month = date('m');
        // $year = date('Y');
        $month =05; // Expecting 2-digit format like '04'
        $year = 2025;   // Expecting 4-digit year like '2025'
        $startOfMonth = date('Y-m-01 00:00:00', strtotime("$year-$month-01"));
        $endOfMonth = date('Y-m-t 23:59:59', strtotime("$year-$month-01"));
 
        $creditWithdrawals = DB::table('wallets')
            ->join('users', 'wallets.astrologer_id', '=', 'users.id')
            ->where('users.user_type', 1)
            //    ->where('users.id', 1521)
            ->where('users.interview_status', 4)
            ->where('wallets.payment_type', 'credit')
            ->where('wallets.is_success', 1)
            ->whereBetween('wallets.created_at', [$startOfMonth, $endOfMonth])
            ->groupBy('wallets.astrologer_id', 'users.name', 'wallets.payment_type')
            ->havingRaw('COUNT(wallets.id) > 1')
            ->select('wallets.astrologer_id', 'users.name', 'wallets.payment_type', DB::raw('SUM(wallets.value) as total_credit_value'), DB::raw('COUNT(wallets.id) as transaction_count'))
            ->distinct()
            ->get();

        $debitWithdrawals = DB::table('wallets')
            ->join('users', 'wallets.astrologer_id', '=', 'users.id')
            ->where('users.user_type', 1)
            //    ->where('users.id', 1521)
            ->where('users.interview_status', 4)
            ->whereNull('wallets.astrologer_withdrawal_id')
            ->where('wallets.payment_type', 'debit')
            ->where('wallets.is_success', 1)
            ->whereBetween('wallets.created_at', [$startOfMonth, $endOfMonth])
            ->groupBy('users.name', 'wallets.astrologer_id', 'wallets.payment_type')
            ->havingRaw('COUNT(wallets.id) >= 1')
            ->select(
                'wallets.astrologer_id',
                'users.name',
                'wallets.payment_type',
                DB::raw('SUM(CASE WHEN wallets.is_penalty = 1 THEN wallets.value ELSE 0 END) as total_penalty_value'),
                DB::raw('SUM(CASE WHEN wallets.is_miss_call = 1 THEN wallets.value ELSE 0 END) as total_miss_call_value'),
                // DB::raw('SUM(CASE WHEN wallets.is_withdrawal = 1 THEN wallets.value ELSE 0 END) as total_is_withdrawal')
            )
            ->distinct()
            ->get();
            $result = [];
            foreach ($creditWithdrawals as $credit) {
            $debit = $debitWithdrawals->firstWhere('astrologer_id', $credit->astrologer_id);

            $totalPenaltyValue = $debit->total_penalty_value ?? 0;
            $totalMissCallValue = $debit->total_miss_call_value ?? 0;
            $totalWithdrawalValue = $debit->total_is_withdrawal ?? 0;
            $totalDebitValue = $totalPenaltyValue + $totalMissCallValue + $totalWithdrawalValue;

            $totalValue = $credit->total_credit_value - $totalDebitValue;
            $payAvailableBalance = round($totalValue ?? 0, 2);

            if ($payAvailableBalance > 0) {
                    $pgsCharge = round($payAvailableBalance * 0.025, 2);
                    $payPgsCharge = round($payAvailableBalance - $pgsCharge, 2);
                    $tdsCharge = round($payPgsCharge * 0.1, 2);
                    $payTdsCharge = round($payPgsCharge - $tdsCharge, 2);
                    $finalPay = round(max($payTdsCharge, 0), 2);
            } else {
                $pgsCharge = 0;
                $tdsCharge = 0;
                $finalPay = 0;
                $payAvailableBalance = 0;
            }
            MonthWithdrawal::create([
                'astrologer_id' => $credit->astrologer_id,
                'value' => $finalPay,
                'pg_charge' => $pgsCharge,
                'tds_charge' => $tdsCharge,
                'total_value' => $payAvailableBalance,
                'created_at' => "2025-06-01 16:49:48",
                'updated_at' => "2025-06-01 16:49:48",
            ]);
            $result[] = [
                'astrologer_id' => $credit->astrologer_id,
                'name' => $credit->display_name ?? $credit->name,
                'total_credit_value' => $credit->total_credit_value,
                'total_debit_value' => $totalDebitValue,
                'available_balance' => $payAvailableBalance,
                'pg_charge' => $pgsCharge,
                'tds_charge' => $tdsCharge,
                'final_pay' => $finalPay,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Month withdrawals calculated and saved successfully.',
            'data' => $result,
        ]);
//         $year = 2025;
// $astrologerId = 47;
// $result = [];

// for ($month = 1; $month <= 12; $month++) {
//     $monthFormatted = str_pad($month, 2, '0', STR_PAD_LEFT);

//     $startOfMonth = "$year-$monthFormatted-01 00:00:00";
//     $endOfMonth = date('Y-m-t 23:59:59', strtotime($startOfMonth));

//     $creditWithdrawals = DB::table('wallets')
//         ->join('users', 'wallets.astrologer_id', '=', 'users.id')
//         ->where('users.user_type', 1)
//         ->where('users.id', $astrologerId)
//         ->where('users.interview_status', 4)
//         ->where('wallets.payment_type', 'credit')
//         ->where('wallets.is_success', 1)
//         ->whereBetween('wallets.created_at', [$startOfMonth, $endOfMonth])
//         ->groupBy('wallets.astrologer_id', 'users.name', 'wallets.payment_type')
//         ->havingRaw('COUNT(wallets.id) > 1')
//         ->select(
//             'wallets.astrologer_id',
//             'users.name',
//             'wallets.payment_type',
//             DB::raw('SUM(wallets.value) as total_credit_value'),
//             DB::raw('COUNT(wallets.id) as transaction_count')
//         )
//         ->first();

//     $debitWithdrawals = DB::table('wallets')
//         ->join('users', 'wallets.astrologer_id', '=', 'users.id')
//         ->where('users.user_type', 1)
//         ->where('users.id', $astrologerId)
//         ->where('users.interview_status', 4)
//         ->whereNull('wallets.astrologer_withdrawal_id')
//         ->where('wallets.payment_type', 'debit')
//         ->where('wallets.is_success', 1)
//         ->whereBetween('wallets.created_at', [$startOfMonth, $endOfMonth])
//         ->groupBy('users.name', 'wallets.astrologer_id', 'wallets.payment_type')
//         ->havingRaw('COUNT(wallets.id) >= 1')
//         ->select(
//             'wallets.astrologer_id',
//             'users.name',
//             'wallets.payment_type',
//             DB::raw('SUM(CASE WHEN wallets.is_penalty = 1 THEN wallets.value ELSE 0 END) as total_penalty_value'),
//             DB::raw('SUM(CASE WHEN wallets.is_miss_call = 1 THEN wallets.value ELSE 0 END) as total_miss_call_value'),
//             // DB::raw('SUM(CASE WHEN wallets.is_withdrawal = 1 THEN wallets.value ELSE 0 END) as total_is_withdrawal')
//         )
//         ->first();

//     if ($creditWithdrawals) {
//         $totalPenaltyValue = $debitWithdrawals->total_penalty_value ?? 0;
//         $totalMissCallValue = $debitWithdrawals->total_miss_call_value ?? 0;
//         $totalWithdrawalValue = $debitWithdrawals->total_is_withdrawal ?? 0;
//         $totalDebitValue = $totalPenaltyValue + $totalMissCallValue + $totalWithdrawalValue;

//         $totalValue = $creditWithdrawals->total_credit_value - $totalDebitValue;
//         $payAvailableBalance = round($totalValue ?? 0, 2);

//         if ($payAvailableBalance > 0) {
//             $pgsCharge = round($payAvailableBalance * 0.025, 2);
//             $payPgsCharge = round($payAvailableBalance - $pgsCharge, 2);
//             $tdsCharge = round($payPgsCharge * 0.1, 2);
//             $payTdsCharge = round($payPgsCharge - $tdsCharge, 2);
//             $finalPay = round(max($payTdsCharge, 0), 2);
//         } else {
//             $pgsCharge = 0;
//             $tdsCharge = 0;
//             $finalPay = 0;
//             $payAvailableBalance = 0;
//         }

//         $result[] = [
//             'month' => $monthFormatted,
//             'year' => $year,
//             'astrologer_id' => $creditWithdrawals->astrologer_id,
//             'name' => $creditWithdrawals->name,
//             'total_credit_value' => $creditWithdrawals->total_credit_value,
//             'total_debit_value' => $totalDebitValue,
//             'available_balance' => $payAvailableBalance,
//             'pg_charge' => $pgsCharge,
//             'tds_charge' => $tdsCharge,
//             'final_pay' => $finalPay,
//         ];
//     }
// }

// return response()->json([
//     'success' => true,
//     'message' => 'All 12 months withdrawal calculations for 2025',
//     'data' => $result,
// ]);

    }

//       public function as3(Request $request)
// {
//     $today = '2025-05-14'; // ✅ Fix this as a string

//     $activeSessions = AstrologerOnlineTime::where('days', $today)
//         ->whereNotNull('created_at')
//         ->get();

//     $processed = [];

//     foreach ($activeSessions as $session) {
//         $start = Carbon::parse($session->created_at);
//         $end = now();
//         $diffInSeconds = $start->diffInSeconds($end);
//         $existingTime = $session->total_time ?? 0;

//         $session->total_time = $existingTime + $diffInSeconds;
//         $session->created_at = null;
//         $session->updated_at = now();
//         $session->save();

//         // Save new entry for next day
//         $newEntry =[
//             'astrologer_id' => $session->astrologer_id,
//             'days' => date('Y-m-d', strtotime('+1 day')),
//             'type' => $session->type,
//             'started_at' => now()->addDay()->startOfDay(),
//             'total_time' => 0,
//             'created_at' => now()->addDay()->startOfDay(),
//             'updated_at' => null,
//         ];

//         $processed[] = [
//             'astrologer_id' => $session->astrologer_id,
//             'old_session_seconds' => $diffInSeconds,
//             'new_day' => $newEntry->days,
//             'type' => $session->type,
//         ];
//     }

//     return response()->json([
//         'message' => 'Sessions processed successfully.',
//         'processed_count' => count($processed),
//          'data' => $newEntry,
//         'data' => $processed,
//     ]);
// }

//     public function as(Request $request)
// {
//     $startOfMonth = date('Y-m-01 00:00:00', strtotime($request->start));
//     $endOfMonth = date('Y-m-t 23:59:59', strtotime($request->end));

//     $credit = DB::table('wallets')
//         ->join('users', 'wallets.astrologer_id', '=', 'users.id')
//         ->where('users.user_type', 1)
//         ->where('users.id', 1853)
//         ->where('users.interview_status', 4)
//         ->where('wallets.payment_type', 'credit')
//         ->where('wallets.is_success', 1)
//         ->whereBetween('wallets.created_at', [$startOfMonth, $endOfMonth])
//         ->groupBy('wallets.astrologer_id', 'users.name', 'wallets.payment_type')
//         ->havingRaw('COUNT(wallets.id) > 1')
//         ->select(
//             'wallets.astrologer_id',
//             'users.name',
//             'wallets.payment_type',
//             DB::raw('SUM(wallets.value) as total_credit_value'),
//             DB::raw('COUNT(wallets.id) as transaction_count')
//         )
//         ->first();

//     if (!$credit) {
//         return response()->json([
//             'success' => false,
//             'message' => 'No credit transactions found.',
//             'data' => []
//         ]);
//     }

//     $debit = DB::table('wallets')
//         ->join('users', 'wallets.astrologer_id', '=', 'users.id')
//         ->where('users.user_type', 1)
//         ->where('users.id', 1853)
//         ->where('users.interview_status', 4)
//         ->whereNull('wallets.astrologer_withdrawal_id')
//         ->where('wallets.payment_type', 'debit')
//         ->where('wallets.is_success', 1)
//         ->whereBetween('wallets.created_at', [$startOfMonth, $endOfMonth])
//         ->groupBy('users.name', 'wallets.astrologer_id', 'wallets.payment_type')
//         ->havingRaw('COUNT(wallets.id) >= 1')
//         ->select(
//             'wallets.astrologer_id',
//             'users.name',
//             'wallets.payment_type',
//             DB::raw('SUM(CASE WHEN wallets.is_penalty = 1 THEN wallets.value ELSE 0 END) as total_penalty_value'),
//             DB::raw('SUM(CASE WHEN wallets.is_miss_call = 1 THEN wallets.value ELSE 0 END) as total_miss_call_value'),
//             DB::raw('SUM(CASE WHEN wallets.is_withdrawal = 1 THEN wallets.value ELSE 0 END) as total_is_withdrawal')
//         )
//         ->first();

//     $totalPenaltyValue = $debit->total_penalty_value ?? 0;
//     $totalMissCallValue = $debit->total_miss_call_value ?? 0;
//     $totalWithdrawalValue = $debit->total_is_withdrawal ?? 0;
//     $totalDebitValue = $totalPenaltyValue + $totalMissCallValue + $totalWithdrawalValue;

//     $totalValue = $credit->total_credit_value - $totalDebitValue;
//     $payAvailableBalance = round($totalValue ?? 0, 2);

//     $pgsCharge = round($payAvailableBalance * 0.025, 2);
//     $payPgsCharge = round($payAvailableBalance - $pgsCharge, 2);

//     $tdsCharge = round($payPgsCharge * 0.1, 2);
//     $payTdsCharge = round($payPgsCharge - $tdsCharge, 2);

//     $finalPay = round(max($payTdsCharge, 0), 2);

//     MonthWithdrawal::create([
//         'astrologer_id' => $credit->astrologer_id,
//         'value' => $finalPay,
//         'pg_charge' => $pgsCharge,
//         'tds_charge' => $tdsCharge,
//         'total_value' => $payAvailableBalance,
//     ]);

//     return response()->json([
//         'success' => true,
//         'message' => 'Month withdrawal calculated and saved successfully.',
//         'data' => [
//             'astrologer_id' => $credit->astrologer_id,
//             'name' => $credit->name,
//             'total_credit_value' => $credit->total_credit_value,
//             'total_debit_value' => $totalDebitValue,
//             'available_balance' => $payAvailableBalance,
//             'pg_charge' => $pgsCharge,
//             'tds_charge' => $tdsCharge,
//             'final_pay' => $finalPay,
//         ],
//     ]);
// }

}
