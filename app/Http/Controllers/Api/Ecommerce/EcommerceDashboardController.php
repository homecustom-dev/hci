<?php

namespace App\Http\Controllers\Api\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcommerceDailyReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EcommerceDashboardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'platform' => ['nullable', 'in:shopee,tiktok_shop,tokopedia,lazada'],
        ]);

        $user = $request->user();

        $query = EcommerceDailyReport::query()
            ->join(
                'ecommerce_stores',
                'ecommerce_daily_reports.ecommerce_store_id',
                '=',
                'ecommerce_stores.id'
            )
            ->join(
                'branches',
                'ecommerce_stores.branch_id',
                '=',
                'branches.id'
            );

        // User non-owner hanya dapat melihat data area miliknya.
        // Owner dapat melihat seluruh cabang.
        if (!$user->hasRole('owner')) {
            $query->where('branches.area_id', $user->area_id);
        }

        if (!empty($validated['branch_id'])) {
            $query->where('branches.id', $validated['branch_id']);
        }

        if (!empty($validated['platform'])) {
            $query->where(
                'ecommerce_stores.platform',
                $validated['platform']
            );
        }

        if (!empty($validated['date_from'])) {
            $query->where(
                'ecommerce_daily_reports.report_date',
                '>=',
                $validated['date_from']
            );
        }

        if (!empty($validated['date_to'])) {
            $query->where(
                'ecommerce_daily_reports.report_date',
                '<=',
                $validated['date_to']
            );
        }

        $summary = (clone $query)
            ->selectRaw('
                COALESCE(SUM(ecommerce_daily_reports.total_revenue), 0) as total_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ads_revenue), 0) as ads_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ad_spend), 0) as ad_spend,
                COALESCE(SUM(ecommerce_daily_reports.orders_count), 0) as orders_count,
                COALESCE(SUM(ecommerce_daily_reports.items_sold), 0) as items_sold,
                COUNT(ecommerce_daily_reports.id) as report_count
            ')
            ->first();

        $adsRevenue = (float) $summary->ads_revenue;
        $adSpend = (float) $summary->ad_spend;

        $summary->roas = $adSpend > 0
            ? round($adsRevenue / $adSpend, 2)
            : 0;

        $byPlatform = (clone $query)
            ->selectRaw('
                ecommerce_stores.platform as platform,
                COALESCE(SUM(ecommerce_daily_reports.total_revenue), 0) as total_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ads_revenue), 0) as ads_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ad_spend), 0) as ad_spend,
                COALESCE(SUM(ecommerce_daily_reports.orders_count), 0) as orders_count
            ')
            ->groupBy('ecommerce_stores.platform')
            ->orderByDesc('total_revenue')
            ->get()
            ->map(function ($item) {
                $spend = (float) $item->ad_spend;

                $item->roas = $spend > 0
                    ? round((float) $item->ads_revenue / $spend, 2)
                    : 0;

                return $item;
            });

        $byBranch = (clone $query)
            ->selectRaw('
                branches.id as branch_id,
                branches.code as branch_code,
                branches.name as branch_name,
                COALESCE(SUM(ecommerce_daily_reports.total_revenue), 0) as total_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ads_revenue), 0) as ads_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ad_spend), 0) as ad_spend,
                COALESCE(SUM(ecommerce_daily_reports.orders_count), 0) as orders_count
            ')
            ->groupBy('branches.id', 'branches.code', 'branches.name')
            ->orderByDesc('total_revenue')
            ->get()
            ->map(function ($item) {
                $spend = (float) $item->ad_spend;

                $item->roas = $spend > 0
                    ? round((float) $item->ads_revenue / $spend, 2)
                    : 0;

                return $item;
            });

        $dailyTrend = (clone $query)
            ->selectRaw('
                ecommerce_daily_reports.report_date as report_date,
                COALESCE(SUM(ecommerce_daily_reports.total_revenue), 0) as total_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ads_revenue), 0) as ads_revenue,
                COALESCE(SUM(ecommerce_daily_reports.ad_spend), 0) as ad_spend
            ')
            ->groupBy('ecommerce_daily_reports.report_date')
            ->orderBy('ecommerce_daily_reports.report_date')
            ->get();

        return response()->json([
            'message' => 'Dashboard e-commerce berhasil dimuat.',
            'data' => [
                'summary' => $summary,
                'by_platform' => $byPlatform,
                'by_branch' => $byBranch,
                'daily_trend' => $dailyTrend,
            ],
        ]);
    }
}