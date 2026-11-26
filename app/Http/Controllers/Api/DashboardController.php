<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $areaId = $user->area_id ?? null;

        // TOTAL KARYAWAN
        $employeeQuery = Schema::hasTable('employees')
            ? DB::table('employees')
            : null;

        if ($employeeQuery && $areaId) {
            if (Schema::hasColumn('employees', 'area_id')) {
                $employeeQuery->where('area_id', $areaId);
            } elseif (
                Schema::hasColumn('employees', 'branch_id')
                && Schema::hasTable('branches')
            ) {
                $employeeQuery->whereIn(
                    'branch_id',
                    DB::table('branches')
                        ->where('area_id', $areaId)
                        ->select('id')
                );
            }
        }

        $totalEmployees = $employeeQuery
            ? $employeeQuery->count()
            : 0;

        // TOTAL CABANG
        $branchQuery = Schema::hasTable('branches')
            ? DB::table('branches')
            : null;

        if ($branchQuery && $areaId && Schema::hasColumn('branches', 'area_id')) {
            $branchQuery->where('area_id', $areaId);
        }

        $totalBranches = $branchQuery
            ? $branchQuery->count()
            : 0;

        // TOTAL AREA
        $areaQuery = Schema::hasTable('areas')
            ? DB::table('areas')
            : null;

        if ($areaQuery && $areaId) {
            $areaQuery->where('id', $areaId);
        }

        $totalAreas = $areaQuery
            ? $areaQuery->count()
            : 0;

        // PENGELUARAN BULAN INI
        $totalExpense = 0;

        if (
            Schema::hasTable('finance_transactions')
            && Schema::hasColumns('finance_transactions', [
                'type',
                'amount',
                'transaction_date',
            ])
        ) {
            $expenseQuery = DB::table('finance_transactions')
                ->where('type', 'expense')
                ->whereMonth('transaction_date', now()->month)
                ->whereYear('transaction_date', now()->year);

            if (Schema::hasColumn('finance_transactions', 'status')) {
                $expenseQuery->where('status', 'posted');
            }

            if (
                $areaId
                && Schema::hasColumn('finance_transactions', 'area_id')
            ) {
                $expenseQuery->where('area_id', $areaId);
            }

            $totalExpense = (float) $expenseQuery->sum('amount');
        }

        // AKTIVITAS TRANSAKSI TERBARU
        $activities = [];

        if (
            Schema::hasTable('finance_transactions')
            && Schema::hasColumns('finance_transactions', [
                'id',
                'type',
                'amount',
                'transaction_date',
            ])
        ) {
            $activityQuery = DB::table('finance_transactions')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(5);

            if (
                $areaId
                && Schema::hasColumn('finance_transactions', 'area_id')
            ) {
                $activityQuery->where('area_id', $areaId);
            }

            $columns = [
                'id',
                'type',
                'amount',
                'transaction_date',
            ];

            if (Schema::hasColumn('finance_transactions', 'description')) {
                $columns[] = 'description';
            }

            if (Schema::hasColumn('finance_transactions', 'status')) {
                $columns[] = 'status';
            }

            $activities = $activityQuery
                ->get($columns)
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->description ?? 'Transaksi Finance',
                    'description' => ucfirst($item->type)
                        . ' - Rp '
                        . number_format((float) $item->amount, 0, ',', '.'),
                    'time' => $item->transaction_date,
                    'status' => $item->status ?? null,
                ])
                ->values();
        }

        return response()->json([
            'message' => 'Dashboard berhasil dimuat.',
            'data' => [
                'statistics' => [
                    'total_employees' => $totalEmployees,
                    'total_branches' => $totalBranches,
                    'total_areas' => $totalAreas,
                    'total_expense' => $totalExpense,
                ],
                'activities' => $activities,
            ],
        ]);
    }
}
