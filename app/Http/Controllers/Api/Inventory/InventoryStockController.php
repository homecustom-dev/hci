<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use Illuminate\Http\Request;

class InventoryStockController extends Controller
{
    /**
     * Daftar saldo stok.
     */
    public function index(Request $request)
    {
        $query = InventoryStock::query()
            ->with([
                'product',
                'location.area',
                'location.branch',
            ]);

        // Pencarian barang
        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('product', function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        // Filter produk
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->integer('product_id'));
        }

        // Filter kategori
        if ($request->filled('category')) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('category', $request->category);
            });
        }

        // Filter lokasi
        if ($request->filled('location_id')) {
            $query->where(
                'inventory_location_id',
                $request->integer('location_id')
            );
        }

        // Filter tipe lokasi
        if ($request->filled('location_type')) {
            $query->whereHas('location', function ($q) use ($request) {
                $q->where('location_type', $request->location_type);
            });
        }

        // Filter area
        if ($request->filled('area_id')) {
            $query->whereHas('location', function ($q) use ($request) {
                $q->where('area_id', $request->integer('area_id'));
            });
        }

        // Filter cabang
        if ($request->filled('branch_id')) {
            $query->whereHas('location', function ($q) use ($request) {
                $q->where('branch_id', $request->integer('branch_id'));
            });
        }

        // Filter stok menipis
        if ($request->boolean('low_stock')) {
            $query->whereHas('product', function ($q) {
                $q->whereColumn(
                    'inventory_stocks.quantity',
                    '<=',
                    'inventory_products.minimum_stock'
                );
            });
        }

        // Filter stok habis
        if ($request->boolean('out_of_stock')) {
            $query->where('quantity', 0);
        }

        $stocks = $query
            ->orderBy('inventory_location_id')
            ->orderBy('product_id')
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'success' => true,
            'message' => 'Saldo stok berhasil diambil.',
            'data' => $stocks,
        ]);
    }

    /**
     * Ringkasan persediaan.
     */
    public function summary(Request $request)
    {
        $query = InventoryStock::query()
            ->with([
                'product',
                'location.area',
                'location.branch',
            ]);

        if ($request->filled('location_id')) {
            $query->where(
                'inventory_location_id',
                $request->integer('location_id')
            );
        }

        if ($request->filled('location_type')) {
            $query->whereHas('location', function ($q) use ($request) {
                $q->where('location_type', $request->location_type);
            });
        }

        if ($request->filled('area_id')) {
            $query->whereHas('location', function ($q) use ($request) {
                $q->where('area_id', $request->integer('area_id'));
            });
        }

        if ($request->filled('branch_id')) {
            $query->whereHas('location', function ($q) use ($request) {
                $q->where('branch_id', $request->integer('branch_id'));
            });
        }

        $stocks = $query->get();

        $totalProducts = $stocks
            ->where('quantity', '>', 0)
            ->pluck('product_id')
            ->unique()
            ->count();

        $totalQuantity = (int) $stocks->sum('quantity');

        $lowStock = $stocks->filter(function ($stock) {
            return $stock->product &&
                $stock->quantity <= $stock->product->minimum_stock;
        })->values();

        $outOfStock = $stocks
            ->where('quantity', 0)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan persediaan berhasil diambil.',
            'data' => [
                'total_products_with_stock' => $totalProducts,
                'total_quantity' => $totalQuantity,
                'low_stock_count' => $lowStock->count(),
                'out_of_stock_count' => $outOfStock->count(),

                'low_stock_items' => $lowStock->map(function ($stock) {
                    return [
                        'product_id' => $stock->product_id,
                        'product_code' => $stock->product->code,
                        'product_name' => $stock->product->name,
                        'location_id' => $stock->inventory_location_id,
                        'location_name' => $stock->location->name,
                        'quantity' => $stock->quantity,
                        'minimum_stock' => $stock->product->minimum_stock,
                        'unit' => $stock->product->unit,
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Daftar lokasi persediaan aktif.
     */
    public function locations(Request $request)
    {
        $query = InventoryLocation::query()
            ->with(['area', 'branch'])
            ->where('is_active', true);

        if ($request->filled('location_type')) {
            $query->where('location_type', $request->location_type);
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->integer('area_id'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar lokasi berhasil diambil.',
            'data' => $query->orderBy('name')->get(),
        ]);
    }
}
