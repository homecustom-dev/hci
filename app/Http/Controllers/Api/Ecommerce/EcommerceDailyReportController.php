<?php

namespace App\Http\Controllers\Api\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcommerceDailyReport;
use App\Models\EcommerceStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EcommerceDailyReportController extends Controller
{
    private function accessibleStores(Request $request)
    {
        $query = EcommerceStore::query();

        if (! $request->user()->hasRole('owner')) {
            $query->whereHas('branch', function ($branchQuery) use ($request) {
                $branchQuery->where(
                    'area_id',
                    $request->user()->area_id
                );
            });
        }

        return $query;
    }

    private function authorizeReport(
        Request $request,
        EcommerceDailyReport $report
    ): void {
        abort_unless(
            $this->accessibleStores($request)
                ->whereKey($report->ecommerce_store_id)
                ->exists(),
            403,
            'Anda tidak memiliki akses ke laporan ini.'
        );
    }

    public function index(Request $request)
    {
        $query = EcommerceDailyReport::query()
            ->with([
                'store:id,branch_id,platform,store_name',
                'store.branch:id,area_id,code,name',
            ])
            ->whereIn(
                'ecommerce_store_id',
                $this->accessibleStores($request)->select('id')
            );

        if ($request->filled('store_id')) {
            $query->where('ecommerce_store_id', $request->store_id);
        }

        if ($request->filled('branch_id')) {
            $query->whereHas('store.branch', function ($branchQuery) use ($request) {
                $branchQuery->where('id', $request->branch_id);
            });
        }

        if ($request->filled('platform')) {
            $query->whereHas('store', function ($storeQuery) use ($request) {
                $storeQuery->where('platform', $request->platform);
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('report_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('report_date', '<=', $request->date_to);
        }

        $reports = $query
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        $reports->getCollection()->transform(function ($report) {
            $report->setAttribute('roas', $report->roas);
            $report->setAttribute('ctr', $report->ctr);

            return $report;
        });

        return response()->json([
            'data' => $reports,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ecommerce_store_id' => [
                'required',
                'integer',
                Rule::exists('ecommerce_stores', 'id'),
            ],
            'report_date' => [
                'required',
                'date',
            ],
            'total_revenue' => [
                'required',
                'numeric',
                'min:0',
            ],
            'ads_revenue' => [
                'required',
                'numeric',
                'min:0',
            ],
            'ad_spend' => [
                'required',
                'numeric',
                'min:0',
            ],
            'orders_count' => [
                'required',
                'integer',
                'min:0',
            ],
            'items_sold' => [
                'required',
                'integer',
                'min:0',
            ],
            'completed_orders' => [
                'required',
                'integer',
                'min:0',
            ],
            'cancelled_orders' => [
                'required',
                'integer',
                'min:0',
            ],
            'ad_impressions' => [
                'required',
                'integer',
                'min:0',
            ],
            'ad_clicks' => [
                'required',
                'integer',
                'min:0',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        abort_unless(
            $this->accessibleStores($request)
                ->whereKey($validated['ecommerce_store_id'])
                ->exists(),
            403,
            'Anda tidak memiliki akses ke toko tersebut.'
        );

        $alreadyExists = EcommerceDailyReport::query()
            ->where('ecommerce_store_id', $validated['ecommerce_store_id'])
            ->whereDate('report_date', $validated['report_date'])
            ->exists();

        if ($alreadyExists) {
            return response()->json([
                'message' => 'Laporan untuk toko dan tanggal tersebut sudah ada. Silakan edit laporan yang sudah dibuat.',
            ], 422);
        }

        $report = EcommerceDailyReport::create($validated);

        $report->load([
            'store:id,branch_id,platform,store_name',
            'store.branch:id,area_id,code,name',
        ]);

        $report->setAttribute('roas', $report->roas);
        $report->setAttribute('ctr', $report->ctr);

        return response()->json([
            'message' => 'Laporan e-commerce berhasil ditambahkan.',
            'data' => $report,
        ], 201);
    }

    public function show(
        Request $request,
        EcommerceDailyReport $ecommerceDailyReport
    ) {
        $this->authorizeReport($request, $ecommerceDailyReport);

        $ecommerceDailyReport->load([
            'store:id,branch_id,platform,store_name',
            'store.branch:id,area_id,code,name',
        ]);

        $ecommerceDailyReport->setAttribute(
            'roas',
            $ecommerceDailyReport->roas
        );

        $ecommerceDailyReport->setAttribute(
            'ctr',
            $ecommerceDailyReport->ctr
        );

        return response()->json([
            'data' => $ecommerceDailyReport,
        ]);
    }

    public function update(
        Request $request,
        EcommerceDailyReport $ecommerceDailyReport
    ) {
        $this->authorizeReport($request, $ecommerceDailyReport);

        $validated = $request->validate([
            'ecommerce_store_id' => [
                'required',
                'integer',
                Rule::exists('ecommerce_stores', 'id'),
            ],
            'report_date' => [
                'required',
                'date',
            ],
            'total_revenue' => [
                'required',
                'numeric',
                'min:0',
            ],
            'ads_revenue' => [
                'required',
                'numeric',
                'min:0',
            ],
            'ad_spend' => [
                'required',
                'numeric',
                'min:0',
            ],
            'orders_count' => [
                'required',
                'integer',
                'min:0',
            ],
            'items_sold' => [
                'required',
                'integer',
                'min:0',
            ],
            'completed_orders' => [
                'required',
                'integer',
                'min:0',
            ],
            'cancelled_orders' => [
                'required',
                'integer',
                'min:0',
            ],
            'ad_impressions' => [
                'required',
                'integer',
                'min:0',
            ],
            'ad_clicks' => [
                'required',
                'integer',
                'min:0',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        abort_unless(
            $this->accessibleStores($request)
                ->whereKey($validated['ecommerce_store_id'])
                ->exists(),
            403,
            'Anda tidak memiliki akses ke toko tersebut.'
        );

        $duplicate = EcommerceDailyReport::query()
            ->where('ecommerce_store_id', $validated['ecommerce_store_id'])
            ->whereDate('report_date', $validated['report_date'])
            ->where('id', '!=', $ecommerceDailyReport->id)
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'Toko sudah memiliki laporan pada tanggal tersebut.',
            ], 422);
        }

        $ecommerceDailyReport->update($validated);

        $ecommerceDailyReport->load([
            'store:id,branch_id,platform,store_name',
            'store.branch:id,area_id,code,name',
        ]);

        $ecommerceDailyReport->setAttribute(
            'roas',
            $ecommerceDailyReport->roas
        );

        $ecommerceDailyReport->setAttribute(
            'ctr',
            $ecommerceDailyReport->ctr
        );

        return response()->json([
            'message' => 'Laporan e-commerce berhasil diperbarui.',
            'data' => $ecommerceDailyReport,
        ]);
    }

    public function destroy(
        Request $request,
        EcommerceDailyReport $ecommerceDailyReport
    ) {
        $this->authorizeReport($request, $ecommerceDailyReport);

        $ecommerceDailyReport->delete();

        return response()->json([
            'message' => 'Laporan e-commerce berhasil dihapus.',
        ]);
    }
}