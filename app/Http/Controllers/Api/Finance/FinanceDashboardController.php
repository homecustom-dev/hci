<?php

namespace App\Http\Controllers\Api\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use App\Models\FinanceTransaction;
use App\Models\Invoice;
use App\Models\CashAdvance;
use App\Models\Reimbursement;
use Illuminate\Http\Request;

class FinanceDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $currentYear = now()->year;
        $currentMonth = now()->month;

        /*
        |--------------------------------------------------------------------------
        | 1. Query Dasar Transaksi
        |--------------------------------------------------------------------------
        */

        $transactions = FinanceTransaction::query()
            ->where('status', 'posted');

        /*
         * Pembatasan data berdasarkan area.
         * Finance Area hanya melihat transaksi area miliknya.
         */
        if (
            $user &&
            $user->hasRole('finance_area') &&
            !empty($user->area_id)
        ) {
            $transactions->where('area_id', $user->area_id);
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Total Pemasukan Bulan Ini
        |--------------------------------------------------------------------------
        */

        $totalIncome = (clone $transactions)
            ->where('type', 'income')
            ->whereYear('transaction_date', $currentYear)
            ->whereMonth('transaction_date', $currentMonth)
            ->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | 3. Total Pengeluaran Bulan Ini
        |--------------------------------------------------------------------------
        */

        $totalExpense = (clone $transactions)
            ->where('type', 'expense')
            ->whereYear('transaction_date', $currentYear)
            ->whereMonth('transaction_date', $currentMonth)
            ->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | 4. Total Saldo
        |--------------------------------------------------------------------------
        | Saldo = saldo awal seluruh akun + seluruh pemasukan
        |         - seluruh pengeluaran yang sudah posted.
        */

        $accounts = FinanceAccount::query()
            ->where('is_active', true);

        if (
            $user &&
            $user->hasRole('finance_area') &&
            !empty($user->area_id)
        ) {
            $accounts->where('area_id', $user->area_id);
        }

        $openingBalance = (clone $accounts)
            ->sum('opening_balance');

        $allIncome = (clone $transactions)
            ->where('type', 'income')
            ->sum('amount');

        $allExpense = (clone $transactions)
            ->where('type', 'expense')
            ->sum('amount');

        $balance = $openingBalance + $allIncome - $allExpense;

        /*
        |--------------------------------------------------------------------------
        | 5. Grafik Transaksi Bulanan
        |--------------------------------------------------------------------------
        | Menggunakan MONTH() agar kompatibel dengan MariaDB / MySQL.
        */

        $monthlyTransactions = (clone $transactions)
            ->selectRaw('MONTH(transaction_date) AS month')
            ->selectRaw("
                SUM(
                    CASE
                        WHEN type = 'income' THEN amount
                        ELSE 0
                    END
                ) AS income
            ")
            ->selectRaw("
                SUM(
                    CASE
                        WHEN type = 'expense' THEN amount
                        ELSE 0
                    END
                ) AS expense
            ")
            ->whereYear('transaction_date', $currentYear)
            ->groupByRaw('MONTH(transaction_date)')
            ->orderByRaw('MONTH(transaction_date)')
            ->get()
            ->keyBy('month');

        $monthlyData = [];

        for ($month = 1; $month <= 12; $month++) {
            $data = $monthlyTransactions->get($month);

            $monthlyData[] = [
                'month' => $month,
                'income' => (float) ($data->income ?? 0),
                'expense' => (float) ($data->expense ?? 0),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Pengajuan Kasbon Menunggu Persetujuan
        |--------------------------------------------------------------------------
        */

        $pendingCashAdvances = CashAdvance::query()
            ->where('status', 'pending');

        if (
            $user &&
            $user->hasRole('finance_area') &&
            !empty($user->area_id)
        ) {
            $pendingCashAdvances->where('area_id', $user->area_id);
        }

        $pendingCashAdvanceCount = $pendingCashAdvances->count();

        /*
        |--------------------------------------------------------------------------
        | 7. Pengajuan Rembesan Menunggu Persetujuan
        |--------------------------------------------------------------------------
        */

        $pendingReimbursements = Reimbursement::query()
            ->where('status', 'pending');

        if (
            $user &&
            $user->hasRole('finance_area') &&
            !empty($user->area_id)
        ) {
            $pendingReimbursements->where('area_id', $user->area_id);
        }

        $pendingReimbursementCount = $pendingReimbursements->count();

        /*
        |--------------------------------------------------------------------------
        | 8. Invoice Belum Lunas
        |--------------------------------------------------------------------------
        */

        $unpaidInvoices = Invoice::query()
            ->whereNotIn('status', ['paid', 'cancelled']);

        if (
            $user &&
            $user->hasRole('finance_area') &&
            !empty($user->area_id)
        ) {
            $unpaidInvoices->where('area_id', $user->area_id);
        }

        $unpaidInvoiceCount = $unpaidInvoices->count();

        /*
        |--------------------------------------------------------------------------
        | 9. Transaksi Terbaru
        |--------------------------------------------------------------------------
        */

        $recentTransactions = (clone $transactions)
            ->with(['account', 'category'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'transaction_number' => $transaction->transaction_number,
                    'transaction_date' => $transaction->transaction_date,
                    'type' => $transaction->type,
                    'amount' => (float) $transaction->amount,
                    'description' => $transaction->description,
                    'reference_number' => $transaction->reference_number,
                    'status' => $transaction->status,
                    'account' => $transaction->account?->name,
                    'category' => $transaction->category?->name,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | 10. Response Dashboard
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,
            'message' => 'Dashboard finance berhasil dimuat.',
            'data' => [
                'total_income' => (float) $totalIncome,
                'total_expense' => (float) $totalExpense,
                'balance' => (float) $balance,

                'pending_cash_advances' => $pendingCashAdvanceCount,
                'pending_reimbursements' => $pendingReimbursementCount,
                'unpaid_invoices' => $unpaidInvoiceCount,

                'monthly_data' => $monthlyData,

                'recent_transactions' => $recentTransactions,
            ],
        ]);
    }
}
