<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\MonthWithdrawal;
use App\Models\Wallet;
use App\Models\Performance;

class AstrologerPaymentByAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:AstrologerPaymentByAdmin';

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
        //  $month = date('m');
        //  $year = date('Y');
        $month = date('m', strtotime('-1 month'));
        $year = date('Y', strtotime('-1 month'));
        $startOfMonth = date('Y-m-01 00:00:00', strtotime("$year-$month-01"));
        $endOfMonth = date('Y-m-t 23:59:59', strtotime("$year-$month-01"));

        $creditWithdrawals = DB::table('wallets')
            ->join('users', 'wallets.astrologer_id', '=', 'users.id')
            ->where('users.user_type', 1)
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
                DB::raw('SUM(CASE WHEN wallets.is_withdrawal = 1 THEN wallets.value ELSE 0 END) as total_is_withdrawal')
            )
            ->distinct()
            ->get();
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
            ]);
        }


        // foreach ($creditWithdrawals as $credit) {
        //     $debit = $debitWithdrawals->firstWhere('astrologer_id', $credit->astrologer_id);

        //     $totalPenaltyValue = $debit->total_penalty_value ?? 0;
        //     $totalMissCallValue = $debit->total_miss_call_value ?? 0;
        //     $totalWithdrawalValue = $debit->total_is_withdrawal ?? 0;
        //     $totalDebitValue = $totalPenaltyValue + $totalMissCallValue + $totalWithdrawalValue;

        //     $totalValue = $credit->total_credit_value - $totalDebitValue;
        //     $payAvailableBalance = round($totalValue ?? 0, 2);
        //     //  $payAvailableBalance = round(($totalValue ?? 0) / 2, 2);

        //     $pgsCharge = round($payAvailableBalance * 0.025, 2);
        //     $payPgsCharge = round($payAvailableBalance - $pgsCharge, 2);

        //     $tdsCharge = round($payPgsCharge * 0.1, 2);
        //     $payTdsCharge = round($payPgsCharge - $tdsCharge, 2);

        //     // Ensure that the available balance is non-negative
        //     $finalPay = round(max($payTdsCharge, 0), 2);

        //     MonthWithdrawal::create([
        //         'astrologer_id' => $credit->astrologer_id,
        //         'value' => $finalPay,
        //         'pg_charge' => $pgsCharge,
        //         'tds_charge' => $tdsCharge,
        //         'total_value' => $payAvailableBalance,
        //     ]);
        // }
    }
}
