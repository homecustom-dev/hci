<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isOwner = $user->hasRole('owner');
        $areaId = $user->area_id;

        // Master produk aktif.
        $productQuery = Product::query()
            ->where('is_active', true);

        // Stok hanya dari lokasi aktif dan produk aktif.
        $stockQuery = InventoryStock::query()
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->whereHas('location', function ($query) {
                $query->where('is_active', true);
            });

        // Transaksi hanya dari lokasi yang boleh dilihat pengguna.
        $transactionQuery = InventoryTransaction::query();

        if (!$isOwner) {
            $stockQuery->whereHas('location', function ($query) use ($areaId) {
                $query->where('location_type', 'central')
                    ->orWhere('area_id', $areaId);
            });

            $transactionQuery->where(function ($query) use ($areaId) {
                $query->whereHas('sourceLocation', function ($location) use ($areaId) {
                    $location->where('location_type', 'central')
                        ->orWhere('area_id', $areaId);
                })->orWhereHas('destinationLocation', function ($location) use ($areaId) {
                    $location->where('location_type', 'central')
                        ->orWhere('area_id', $areaId);
                });
            });
        }

        // Total jenis barang aktif.
        $totalProducts = $productQuery->count();

        // Total kuantitas stok gudang pusat.
        $centralStock = (clone $stockQuery)
            ->whereHas('location', function ($query) {
                $query->where('location_type', 'central');
            })
            ->sum('quantity');

        // Total kuantitas stok seluruh cabang.
        $branchStock = (clone $stockQuery)
            ->whereHas('location', function ($query) {
                $query->where('location_type', 'branch');
            })
            ->sum('quantity');

        // Daftar stok di bawah batas minimum.
        $lowStockItems = (clone $stockQuery)
            ->with(['product', 'location'])
            ->get()
            ->filter(function ($stock) {
                return $stock->quantity < $stock->product->minimum_stock;
            })
            ->map(function ($stock) {
                return [
                    'id' => $stock->id,
                    'code' => $stock->product->code,
                    'name' => $stock->product->name,
                    'unit' => $stock->product->unit,
                    'quantity' => $stock->quantity,
                    'minimum_stock' => $stock->product->minimum_stock,
                    'location_name' => $stock->location->name,
                ];
            })
            ->values();

        // Transaksi yang sudah diposting hari ini.
        $today = now()->toDateString();

        $incomingToday = $this->getTodayQuantity(
            clone $transactionQuery,
            'incoming',
            $today
        );

        $outgoingToday = $this->getTodayQuantity(
            clone $transactionQuery,
            'outgoing',
            $today
        );

        // Riwayat transaksi terbaru.
        $recentTransactions = (clone $transactionQuery)
            ->with([
                'sourceLocation',
                'destinationLocation',
                'items',
            ])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function ($transaction) {
                $location = $transaction->destinationLocation
                    ?? $transaction->sourceLocation;

                return [
                    'id' => $transaction->id,
                    'transaction_number' => $transaction->transaction_number,
                    'transaction_type' => $transaction->type,
                    'location_name' => $location?->name ?? '-',
                    'transaction_date' => $transaction->transaction_date,
                    'total_items' => $transaction->items->sum('quantity'),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Dashboard inventory berhasil diambil.',
            'data' => [
                'total_products' => $totalProducts,
                'central_stock' => $centralStock,
                'branch_stock' => $branchStock,
                'low_stock_count' => $lowStockItems->count(),
                'incoming_today' => $incomingToday,
                'outgoing_today' => $outgoingToday,
                'low_stock_items' => $lowStockItems,
                'recent_transactions' => $recentTransactions,
            ],
        ]);
    }

    /**
     * Menghitung total kuantitas barang masuk/keluar
     * yang sudah diposting pada hari ini.
     */
    private function getTodayQuantity($query, string $type, string $today): int
    {
        return (int) $query
            ->where('type', $type)
            ->where('status', 'posted')
            ->whereDate('transaction_date', $today)
            ->join(
                'inventory_transaction_items',
                'inventory_transactions.id',
                '=',
                'inventory_transaction_items.inventory_transaction_id'
            )
            ->sum('inventory_transaction_items.quantity');
    }
}
