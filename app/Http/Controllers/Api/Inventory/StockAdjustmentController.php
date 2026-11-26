<?php

namespace App\Http\Controllers\Api\Inventory;
use App\Models\InventoryProduct;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Http\Controllers\Controller;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $adjustments = StockAdjustment::query()
            ->with([
                'location',
                'stockOpname',
                'createdBy',
                'postedBy',
                'items.product',
            ])
            ->when($request->filled('location_id'), function ($query) use ($request) {
                $query->where(
                    'inventory_location_id',
                    $request->integer('location_id')
                );
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('adjustment_date', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('adjustment_date', '<=', $request->date_to);
            })
            ->latest('adjustment_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Riwayat penyesuaian stok berhasil diambil.',
            'data' => $adjustments,
        ]);
    }

    public function show(StockAdjustment $stockAdjustment)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail penyesuaian stok berhasil diambil.',
            'data' => $stockAdjustment->load([
                'location.area',
                'location.branch',
                'stockOpname',
                'createdBy',
                'postedBy',
                'items.product',
            ]),
        ]);
    }






}