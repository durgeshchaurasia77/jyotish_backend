<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Communication;
use App\Models\Performance;

class FindAstrologerRating extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:FindAstrologerRating';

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
        // die();
        // Get the date 7 days ago from today
        $astrologers = DB::table('users')
            ->where('user_type', 1)
            ->where('is_complete', 1)
            ->where('approved', 1)
            ->where('interview_status', 4)
            ->get();
        foreach ($astrologers as $astrologer) {
            $astrologerId = $astrologer->id;

            // poretentionRate

            $date90DaysAgo = now()->subDays(90);
            $date10DaysAgo = now()->subDays(10);

            $communicationsPO = Communication::where('astrologer_id', $astrologerId)
                ->where('order_count', 1)
                ->where('is_freechat', 1)
                ->where('created_at', '>=', $date90DaysAgo)
                ->select('user_id')
                ->groupBy('user_id')
                ->get()
                ->toArray();
            $communicationsPo = Communication::where('astrologer_id', $astrologerId)
                ->where('order_count', 1)
                ->where('is_freechat', 0)
                ->where('created_at', '>=', $date90DaysAgo)
                ->select('user_id')
                ->groupBy('user_id')
                ->get()
                ->toArray();
            $poretainedUsers = 0;
            foreach ($communicationsPo as $userId) {
                if (in_array($userId, $communicationsPO)) {
                    $poretainedUsers += 1;
                }
            }
            $totalUsers = count($communicationsPO);
            $poretentionRate = $totalUsers > 0 ? ($poretainedUsers / $totalUsers) * 100 : 0;

            // retentionRate
            // Get retention rates for all astrologers
            $astrologers = DB::table('communications')
                ->select('astrologer_id', DB::raw('COUNT(DISTINCT user_id) as total_users'))
                ->where('order_count', 1)
                ->where('is_freechat', 0)
                ->where('total_price', '!=', 0)
                ->where('created_at', '>=', $date90DaysAgo)
                ->groupBy('astrologer_id')
                ->get();

            $astrologerRetentionRates = $astrologers->map(function ($astrologer) use ($date90DaysAgo, $date10DaysAgo) {
                $communications90Days = Communication::where('astrologer_id', $astrologer->astrologer_id)
                    ->where('order_count', 1)
                    ->where('is_freechat', 0)
                    ->where('total_price', '!=', 0)
                    ->where('created_at', '>=', $date90DaysAgo)
                    ->select('user_id')
                    ->groupBy('user_id')
                    ->pluck('user_id')
                    ->toArray();

                $communications10Days = Communication::where('astrologer_id', $astrologer->astrologer_id)
                    ->where('order_count', 1)
                    ->where('is_freechat', 0)
                    ->where('total_price', '!=', 0)
                    ->where('created_at', '>=', $date10DaysAgo)
                    ->select('user_id')
                    ->groupBy('user_id')
                    ->pluck('user_id')
                    ->toArray();

                $retainedUsers = count(array_intersect($communications90Days, $communications10Days));
                $totalUsers = count($communications90Days);
                $retentionRate = $totalUsers > 0 ? ($retainedUsers / $totalUsers) * 100 : 0;

                return [
                    'astrologer_id' => $astrologer->astrologer_id,
                    'retention_rate' => $retentionRate,
                ];
            });

            $sortedAstrologers = $astrologerRetentionRates->sortByDesc('retention_rate')->values();

            $specificAstrologerId = $astrologerId; // The specific astrologer ID you're interested in
            $specificAstrologer = $sortedAstrologers->firstWhere('astrologer_id', $specificAstrologerId);

            // Check if specific astrologer has a retention rate
            if ($specificAstrologer && isset($specificAstrologer['retention_rate'])) {
                $specificAstrologerRetentionRate = number_format($specificAstrologer['retention_rate'], 2);
                $specificAstrologerRank =
                    $sortedAstrologers->search(function ($astrologer) use ($specificAstrologerId) {
                        return $astrologer['astrologer_id'] == $specificAstrologerId;
                    }) + 1;
            } else {
                $specificAstrologerRetentionRate = "";
                $specificAstrologerRank = "";
            }

            ///averageAvailability [Chat,Call]

            $date7DaysAgo = Carbon::now()->subDays(7);
            $communications = Communication::where('astrologer_id', $astrologerId)
                ->where('order_count', 1)
                ->where('created_at', '>=', $date7DaysAgo)
                ->orderBy('created_at', 'desc')
                ->get(['astrologer_id', 'type', 'created_at', 'duration_time', 'order_id']);

            // Initialize an array to store the total duration and count for each type
            $totals = [
                'chat' => ['duration' => 0, 'count' => 0, 'dingdong' => ''],
                'call' => ['duration' => 0, 'count' => 0, 'dingdong' => ''],
                'video' => ['duration' => 0, 'count' => 0, 'dingdong' => ''],
            ];

            // Process the data
            foreach ($communications as $communication) {
                $type = strtolower($communication->type); // Convert type to lowercase for consistency
                $duration = $communication->duration_time;
                $dingdong = $communication->order_id;
                // Add the duration to the corresponding type and increment the count
                if (isset($totals[$type])) {
                    $totals[$type]['duration'] += $duration / 60;
                    $totals[$type]['count'] += 1;
                    // $totals[$type]['dingdong'] .= ($totals[$type]['dingdong'] === '' ? '' : ', ') . $dingdong;
                }
            }

            // Calculate the average duration for each type
            $averages = [
                'averageChatAvailability' => 0,
                'averageCallAvailability' => 0,
                'averageVideoAvailability' => 0,
            ];
            foreach ($totals as $type => $data) {
                if ($data['count'] > 0) {
                    if ($type == 'chat') {
                        $averages['averageChatAvailability'] = number_format($data['duration'] / $data['count'], 2);
                    } elseif ($type == 'call') {
                        $averages['averageCallAvailability'] = number_format($data['duration'] / $data['count'], 2);
                    } elseif ($type == 'video') {
                        $averages['averageVideoAvailability'] = number_format($data['duration'] / $data['count'], 2);
                    }
                }
            }

            // averageRating{Call ,chat} ,label

            $currentDate = Carbon::now();
            $startDate = $currentDate->copy()->subDays(90);
            $ratings = DB::table('reviews')
                ->where('astrologer_id', $astrologerId)
                ->where('created_at', '>=', $startDate)
                ->pluck('rate');

            // Calculate average rating for the astrologer
            $averagePoRating = number_format($ratings->avg(), 2);

            // Fetch average ratings for all astrologers for ranking
            $allAstrologersAverageRatings = DB::table('reviews')
                ->select('astrologer_id', DB::raw('AVG(rate) as average_rating'))
                ->where('created_at', '>=', $startDate)
                ->groupBy('astrologer_id')
                ->orderBy('average_rating', 'desc')
                ->get();

            // Sort the astrologers by their average rating in descending order
            // $sortedRatings = $allAstrologersAverageRatings->sortByDesc('average_rating')->values();

            // Find the rank of the requested astrologer
            $PoRatingRank = collect($allAstrologersAverageRatings)->search(function ($astrologer) use ($astrologerId) {
                return $astrologer->astrologer_id == $astrologerId;
            });

            $PoRatingRank = $PoRatingRank !== false ? $PoRatingRank + 1 : null;

            $averagePoRating =
                collect($allAstrologersAverageRatings)
                    ->where('astrologer_id', $astrologerId)
                    ->first()->average_rating ?? null;
            // Determine the label based on the average rating
            $labels = DB::table('astrologer_choices')
                ->get()
                ->keyBy('id');
            $label = null;

            if ($averagePoRating >= 4.5) {
                $label = $labels->get(4)->value; // 'Top Choice'
            } elseif ($averagePoRating >= 4.0) {
                $label = $labels->get(3)->value; // 'Must Try'
            } elseif ($averagePoRating >= 1.0) {
                $label = $labels->get(2)->value; // 'Fair'
            } else {
                $label = $labels->get(1)->value;
            } // 'Fair'

            // Update the label in the users table for the astrologer
            DB::table('users')
                ->where('id', $astrologerId)
                ->update(['label' => $label]);

            $last90Days = now()->subDays(90);

            $latestRatingsCall = DB::table('reviews')
                ->select('astrologer_id', DB::raw('MAX(created_at) as latest_rating_date'), DB::raw('SUM(rate) as total_rating'), DB::raw('COUNT(rate) as rating_count'), DB::raw('SUM(rate) / COUNT(rate) as average_rating'))
                ->where('created_at', '>=', $last90Days)
                ->where('type', 'call')
                ->groupBy('astrologer_id')
                ->get();

            // Rank astrologers based on their average ratings by chat type
            $rankedAstrologersCall = $latestRatingsCall
                ->sortByDesc('average_rating')
                ->values()
                ->all();

            // Find the rank and average rating of the requested astrologer_id for Call type
            $rankCall = collect($rankedAstrologersCall)->search(function ($astrologer) use ($astrologerId) {
                return $astrologer->astrologer_id == $astrologerId;
            });

            $rankCall = $rankCall !== false ? $rankCall + 1 : null;

            $averageRatingCall =
                collect($latestRatingsCall)
                    ->where('astrologer_id', $astrologerId)
                    ->first()->average_rating ?? null;

            $latestRatingsChat = DB::table('reviews')
                ->select('astrologer_id', DB::raw('MAX(created_at) as latest_rating_date'), DB::raw('SUM(rate) as total_rating'), DB::raw('COUNT(rate) as rating_count'), DB::raw('SUM(rate) / COUNT(rate) as average_rating'))
                ->where('created_at', '>=', $last90Days)
                ->where('type', 'chat')
                ->groupBy('astrologer_id')
                ->get();

            // Rank astrologers based on their average ratings by chat type
            $rankedAstrologersChat = $latestRatingsChat
                ->sortByDesc('average_rating')
                ->values()
                ->all();

            // Find the rank and average rating of the requested astrologer_id for chat type
            $rankChat = collect($rankedAstrologersChat)->search(function ($astrologer) use ($astrologerId) {
                return $astrologer->astrologer_id == $astrologerId;
            });

            $rankChat = $rankChat !== false ? $rankChat + 1 : null;

            $averageRatingChat =
                collect($latestRatingsChat)
                    ->where('astrologer_id', $astrologerId)
                    ->first()->average_rating ?? null;

            // dd($rankChat, $averageRatingChat);

            $latestRatingsVideo = DB::table('reviews')
                ->select('astrologer_id', DB::raw('MAX(created_at) as latest_rating_date'))
                ->where('created_at', '>=', $last90Days)
                ->where('type', 'video')
                ->groupBy('astrologer_id');

            // Step 2: Fetch the actual ratings using the latest dates with a join for Video type
            $filteredRatingsVideo = DB::table('reviews as r1')
                ->joinSub($latestRatingsVideo, 'latest', function ($join) {
                    $join
                        ->on('r1.astrologer_id', '=', 'latest.astrologer_id')
                        // ->on('r1.info_id', '=', 'latest.info_id')
                        ->on('r1.created_at', '=', 'latest.latest_rating_date');
                })
                ->get();

            // Step 3: Calculate the average rating for each astrologer by Video type
            $averageRatingsVideo = $filteredRatingsVideo->groupBy('astrologer_id')->map(function ($ratings) {
                return [
                    'astrologer_id' => $ratings->first()->astrologer_id,
                    'average_rating' => number_format($ratings->avg('rate'), 2),
                    'count' => $ratings->count(),
                ];
            });

            // Step 4: Rank astrologers based on their average ratings by Video type
            $rankedAstrologersVideo = $averageRatingsVideo
                ->sortByDesc('average_rating')
                ->values()
                ->all();

            // Find the rank and average rating of the requested astrologer_id for Video type
            $rankVideo = collect($rankedAstrologersVideo)->search(function ($astrologer) use ($astrologerId) {
                return $astrologer['astrologer_id'] == $astrologerId;
            });

            $rankVideo = $rankVideo !== false ? $rankVideo + 1 : null;

            $averageRatingVideo = $averageRatingsVideo->where('astrologer_id', $astrologerId)->first()['average_rating'] ?? null;

            $startDate = Carbon::now()->subDays(90);

            // Example: Retrieve all unique customers who communicated in the last 90 days

            $uniqueCustomers = Communication::where('created_at', '>=', $startDate)
                ->where('order_count', 1)
                ->where('astrologer_id', $astrologerId)
                ->groupBy('user_id')
                ->pluck('user_id')
                ->toArray();
            // dd($uniqueCustomers);
            // Count the number of unique customers
            $numberOfCustomers = count($uniqueCustomers);

            // Example: Retrieve total talktime for all customers in the last 90 days
            $totalTalktime = Communication::where('created_at', '>=', $startDate)
                ->where('order_count', 1)
                ->where('astrologer_id', $astrologerId)
                ->sum('duration_time');

            // Calculate average user taktime (customer repeat frequency)
            $averageTalktime = $numberOfCustomers > 0 ? number_format($totalTalktime / $numberOfCustomers, 2) : 0;

            // Example: Calculate rank based on average talktime
            $rank = Communication::selectRaw('astrologer_id, AVG(duration_time) AS avg_talktime')
                ->where('order_count', 1)
                ->where('created_at', '>=', $startDate)
                ->groupBy('astrologer_id')
                ->orderByDesc('avg_talktime')
                ->pluck('astrologer_id')
                ->search($astrologerId);

            // Adjust rank to be 1-based
            $rank = $rank !== false ? $rank + 1 : null;
            // Calculate the date 90 days ago from today
            $startDate = Carbon::now()->subDays(90);

            $totalPOCustomerIDs = Communication::where('created_at', '>=', $startDate)
                ->where('is_freechat', 1)
                ->where('astrologer_id', $astrologerId)
                ->groupBy('user_id')
                ->pluck('user_id');

            $totalPOCustomers = $totalPOCustomerIDs->count();

            // Retrieve the customers with paid transactions who are part of total PO customers
            $customersWithPaidPOCustomers = Communication::where('created_at', '>=', $startDate)
                ->where('total_price', '>', 0)
                ->where('astrologer_id', $astrologerId)
                ->whereIn('user_id', $totalPOCustomerIDs)
                ->groupBy('user_id')
                ->pluck('user_id')
                ->count();

            // Calculate Po Self Conversion
            $poSelfConversion = $totalPOCustomers > 0 ? ($customersWithPaidPOCustomers / $totalPOCustomers) * 100 : 0;
            $rankedAstrologers = Communication::where('created_at', '>=', $startDate)
                ->where('total_price', '>', 0)
                ->groupBy('astrologer_id')
                ->select('astrologer_id', DB::raw('SUM(total_price) as total_paid'))
                ->orderBy('total_paid', 'desc')
                ->get();

            // Add rank to each astrologer
            $rankedAstrologers = $rankedAstrologers->map(function ($item, $key) {
                $item->rank = $key + 1;
                return $item;
            });

            // Find the rank of the specific astrologer
            $astrologerRank = $rankedAstrologers->where('astrologer_id', $astrologerId)->first();

            $matchThese = [
                'astrologer_id' => (string) $astrologerId,
            ];
            $updateValues = [
                'astrologer_id' => (string) $astrologerId,
                'average_chat_availability' => (string) (float) $averages['averageChatAvailability'] ?? "",
                'average_call_availability' => (string) (float) $averages['averageCallAvailability'] ?? "",
                'average_video_availability' => (string) (float) $averages['averageVideoAvailability'] ?? "",
                'label' => (string) $label ?? "",
                'rank_call' => (string) $rankCall ?? "",
                'average_rating_call' => (string) number_format($averageRatingCall, 2) ?? "",
                'rank_chat' => (string) $rankChat ?? "",
                'average_rating_chat' => (string) number_format($averageRatingChat, 2) ?? "",
                'po_retention_rate' => (string) $poretentionRate ?? "",
                'rank_video' => (string) $rankVideo ?? "",
                'average_rating_video' => (string) $averageRatingVideo ?? "",
                'po_rating' => (string) number_format($averagePoRating, 2) ?? "",
                'po_rating_rank' => (string) $PoRatingRank ?? "",
                'repeat_frequency' => (string) $averageTalktime ?? "",
                'rank_repeat_frequency' => (string) $rank ?? "",
                'retention_rate' => (float) $specificAstrologerRetentionRate ?? "",
                'astrologer_retention_rank' => (string) $specificAstrologerRank ?? "",
                'po_self_conversion' => (string) $poSelfConversion ?? "",
                'astrologer_po_rank' => $astrologerRank->rank ?? 0,
                // 'number_of_customers' => (string)$numberOfCustomers,
                // 'total_talktime' =>(string) $totalTalktime,
                // 'total_po_customers' => (string)$totalPOCustomers,
                // 'customers_with_paid_po_customers' => (string)$customersWithPaidPOCustomers,"
            ];

            $dashboard = Performance::updateOrCreate($matchThese, $updateValues);
        }
    }
}
