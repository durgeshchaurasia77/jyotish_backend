<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\LiveCommunication;
use App\Models\User;
use App\Models\Wallet;
use Str;
use DateTime;
class LiveEndCallChat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:LiveEndCallChat';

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
        // Fetch events with null end_time
        $events = LiveCommunication::whereNull('end_time')->get();


        foreach ($events as $event) {
            try {
                // Parse start_time as DateTime
                $startTime = new \DateTime($event->start_time);
                $currentTime = new \DateTime();

                // Calculate the elapsed time in minutes
                $elapsedTimeInMinutes = ($currentTime->getTimestamp() - $startTime->getTimestamp()) / 60;

                // Ensure `start_time` and `duration_time` are valid and elapsed time exceeds the duration
                if (!empty($event->start_time) && !empty($event->duration_time) && $elapsedTimeInMinutes > $event->duration_time) {
                    $durationInMinutes = (int) $event->duration_time; // Ensure it's an integer (in minutes)
                    $durationInSeconds = $durationInMinutes * 60; // Convert minutes to seconds

                    // Calculate end_time by adding duration to start_time
                    $endTime = clone $startTime;
                    $endTime->modify("+{$durationInSeconds} seconds");

                    // Calculate total price
                    $totalPrice = $durationInMinutes * $event->total_price; // Assuming price per minute

                    // Update the event with calculated duration and end_time
                    LiveCommunication::where('id', $event->id)->update([
                        'duration_time' => $durationInMinutes,
                        'end_time' => $endTime->format('Y-m-d H:i:s'),
                        'order_count' => 1,
                        'total_price' => $totalPrice,
                    ]);

                    $communication = LiveCommunication::where('id', $event->id)->first();
                    //  dd($communication);

                    $astrologer = User::join('astrologers', 'users.id', '=', 'astrologers.user_id')
                        ->where('users.id', $communication->astrologer_id)
                        ->select('users.*', 'astrologers.commision_percentage')
                        ->first();
                    $customer = User::where('id', $communication->user_id)->first();
                    $wallet = Wallet::where('user_id', $communication->user_id)
                        ->orderBy('id', 'DESC')
                        ->first();
                    // Calculate payment

                    $price = $communication->total_price;
                    $price2 = ($price * $astrologer->commision_percentage ?? 50) / 100;
                    $userInfoId = $communication->info_id;
                    $newTotalValue = ($wallet->total_value ?? 0) - $price;
                    $randomNumber = Str::random(10);
                    // Create payment record
                    $payment = Wallet::create([
                        'user_id' => $customer->id,
                        'astrologer_id' => $astrologer->id,
                        'payment_type' => 'debit',
                        'value' => $price,
                        'user_info_id' => $userInfoId,
                        'is_success' => 1,
                        'wallet_deducted' => $price,
                        'payment_id' => ucwords(str_replace('-', ' ', $communication->type)) . $randomNumber . '-' . ($wallet->id ?? $customer->id) . '',

                          "remark" =>
                               ucwords(str_replace('-', ' ', $communication->type)). " with " . $astrologer->display_name ??
                                $astrologer->name .
                                    " for " .
                                    $communication->duration_time .
                                    " minutes",
                    ]);

                    $payment2 = Wallet::create([
                        'customer_d_id' => $customer->id,
                        'astrologer_id' => $astrologer->id,
                        'payment_type' => 'credit',
                        'value' => $price2,
                        'user_info_id' => $userInfoId,
                        'wallet_deducted' => $price2,
                        'is_success' => 1,
                        // 'total_value' => $newTotalValue2,
                        'payment_id' => $payment->payment_id,
                                                    "remark" =>
                              ucwords(str_replace('-', ' ', $communication->type)). " with " .
                                $customer->name .
                                " for " .
                                $communication->duration_time .
                                " minutes",
                    ]);

                    User::where('id', $customer->id)->update([
                        'is_flag_free' => 1,
                    ]);
                }
            } catch (\Exception $e) {
                // Log any exceptions for debugging
                //  // \Log::error("Error updating event ID {$event->id}: " . $e->getMessage());
                continue;
            }
        }

        // Optional: Logging
        //  // \Log::info('Updated events ID: ' . $events->id);
    }
}
