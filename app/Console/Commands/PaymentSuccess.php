<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Wallet;
use App\Models\AstroProduct;
use App\Models\PaymentSuccess as Payment;
use DateTime;
class PaymentSuccess extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:PaymentSuccess';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */

    public function handle()
    {
        // Fetch all payments with status 'authorized' or 'created'
        $events = Payment::whereIn('payment_status', ['authorized', 'created', 'attempted', 'failed'])
            ->orderBy('id', 'desc')
            ->get();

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
                $payment = Payment::where('transaction_id', $razorpayOrderId)->first();
                if ($payment) {
                    // Update payment status
                    $payment->update([
                        'is_success' => 1,
                        'payment_status' => $paymentStatus,
                    ]);

                    $wallet = Wallet::where('payment_id', $razorpayOrderId)->first();

                    $astro_product_id = $wallet->astro_product_id ?? "";
                    $order_pooja_id = $wallet->order_pooja_id ?? "";
                    $remedy_order_id = $wallet->astro_remedy_id ?? "";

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

                    if ($wallet) {
                        // Fetch the latest record where is_success = 1 for the same user (descending order)
                        // $latestSuccess = Wallet::where('is_success', 1)
                        //     ->where('user_id', $wallet->user_id) // Assuming wallets are associated with users via user_id
                        //     ->orderBy('id', 'desc')
                        //     ->first();

                        // if ($latestSuccess) {
                        //     // Add the value of the new data to the total_value
                        //     $wallet->total_value = $latestSuccess->total_value + $wallet->value;
                        // } else {
                        //     // No previous success records; initialize total_value
                        //     $wallet->total_value = $wallet->value;
                        // }
                        // $latestSuccess->update(['total_value' => $wallet->total_value]);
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

                $payment = Payment::where('order_id', $razorpayOrderId)->first();
                // dd( $payment);
                if ($payment) {
                    // Update payment status
                    $payment->update([
                        'is_success' => 1,
                        'payment_status' => $paymentStatus,
                    ]);

                    $wallet = Wallet::where('payment_id', $razorpayOrderId)->first();

                    $astro_product_id = $wallet->astro_product_id ?? "";
                    $order_pooja_id = $wallet->order_pooja_id ?? "";
                    $remedy_order_id = $wallet->astro_remedy_id ?? "";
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

                    if ($wallet) {
                        // Fetch the latest record where is_success = 1 for the same user (descending order)
                        // $latestSuccess = Wallet::where('is_success', 1)
                        //     ->where('user_id', $wallet->user_id) // Assuming wallets are associated with users via user_id
                        //     ->orderBy('id', 'desc')
                        //     ->first();

                        // if ($latestSuccess) {
                        //     // Add the value of the new data to the total_value
                        //     $wallet->total_value = $latestSuccess->total_value + $wallet->value;
                        // } else {
                        //     // No previous success records; initialize total_value
                        //     $wallet->total_value = $wallet->value;

                        //     // // Add cashback if applicable
                        //     // if (!empty($wallet->cashback)) {
                        //     //     $wallet->total_value += $wallet->cashback;
                        //     // }
                        // }
                        // $latestSuccess->update(['total_value' => $wallet->total_value]);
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
            } elseif ($paymentStatus == 'failed' || $paymentStatus == 'attempted') {
                // Handle 'created' status

                $payment = Payment::where('order_id', $razorpayOrderId)->first();
                // dd( $payment);
                if ($payment) {
                    // Update payment status
                    $payment->update([
                        'is_success' => 2,
                        'payment_status' => $paymentStatus,
                    ]);

                    $wallet = Wallet::where('payment_id', $razorpayOrderId)->first();
                    if ($wallet) {
                        // // Fetch the latest record where is_success = 1 for the same user (descending order)
                        // $latestSuccess = Wallet::where('is_success', 1)
                        //     ->where('user_id', $wallet->user_id) // Assuming wallets are associated with users via user_id
                        //     ->orderBy('id', 'desc')
                        //     ->first();

                        // if ($latestSuccess!=null) {
                        //     $a= $latestSuccess->total_value ?? 0;
                        //     $b=  $wallet->value ?? 0;
                        //     $wallet->total_value = $a + $b;

                        // } else {
                        //     $wallet->total_value = $b ;
                        // }
                        // $latestSuccess->update(['total_value' => $wallet->total_value]);
                        // Update the wallet record to mark as success
                        $wallet->update(['is_success' => 2]);

                        // Update all child records of the wallet to is_success = 1
                        Wallet::where('parent_id', $wallet->id)->update(['is_success' => 2]);
                    }
                    // Add to updated statuses array
                    $updatedStatuses[] = [
                        'transaction_id' => $razorpayOrderId,
                        'payment_status' => $paymentStatus,
                        'message' => 'Processed created (Failed) payment.',
                    ];
                } else {
                    // \Log::warning("Payment record not found for order_id: $razorpayOrderId");
                }
            }
        }
        // Output results to the console
        $this->info('Payment statuses updated successfully.');
        $this->info('Updated Statuses:');
        foreach ($updatedStatuses as $status) {
            $this->line("Transaction ID: {$status['transaction_id']}, Status: {$status['payment_status']}");
        }
    }
}
