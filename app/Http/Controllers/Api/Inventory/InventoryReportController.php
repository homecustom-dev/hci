<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use App\Models\InventoryProduct;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use App\Models\StockAdjustment;

class InventoryReportController extends Controller
{
    /**
     * 1. Laporan saldo stok per lokasi.
     */
    public function stockSummary(Request $request)
    {
        $query = InventoryStock::query()
            ->with(['product', 'location.area', 'location.branch']);

        if ($request->filled('location_id')) {
            $query->where(
                'inventory_location_id',
                $request->integer('location_id')
            );
        }

        if ($request->filled('area_id')) {
            $areaId = $request->integer('area_id');

            $query->whereHas('location', function ($q) use ($areaId) {
                $q->where('area_id', $areaId);
            });
        }

        if ($request->filled('branch_id')) {
            $branchId = $request->integer('branch_id');

            $query->whereHas('location', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->integer('product_id'));
        }

        $stocks = $query
            ->orderBy('inventory_location_id')
            ->orderBy('product_id')
            ->get();

        $data = $stocks->map(function ($stock) {
            $product = $stock->product;
            $location = $stock->location;

            return [
                'product_id' => $product->id,
                'product_code' => $product->code,
                'product_name' => $product->name,
                'category' => $product->category,
                'unit' => $product->unit,
                'minimum_stock' => $product->minimum_stock,
                'location_id' => $location->id,
                'location_type' => $location->location_type,
                'location_name' => $location->name,
                'area_name' => $location->area?->name
                    ?? $location->branch?->area?->name,
                'quantity' => (int) $stock->quantity,
                'stock_status' => $stock->quantity <= 0
                    ? 'out_of_stock'
                    : ($stock->quantity <= $product->minimum_stock
                        ? 'low_stock'
                        : 'normal'),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Laporan saldo stok berhasil diambil.',
            'data' => [
                'total_records' => $data->count(),
                'total_quantity' => (int) $data->sum('quantity'),
                'items' => $data->values(),
            ],
        ]);
    }

    /**
     * 2. Kartu stok satu produk pada satu lokasi.
     *
     * Mutasi keluar dihitung saat pengiriman diposting.
     * Mutasi masuk dihitung saat penerimaan dikonfirmasi.
     */
public function stockCard(Request $request)
{
    $validated = $request->validate([
'product_id' => ['required', 'exists:inventory_products,id'],
        'location_id' => ['required', 'exists:inventory_locations,id'],
        'date_from' => ['nullable', 'date'],
        'date_to' => ['nullable', 'date'],
    ]);

    $productId = (int) $validated['product_id'];
    $locationId = (int) $validated['location_id'];

    $dateFrom = $validated['date_from'] ?? null;
    $dateTo = $validated['date_to'] ?? null;

    if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
        return response()->json([
            'message' => 'Tanggal awal tidak boleh melebihi tanggal akhir.',
        ], 422);
    }

    $events = collect();

    /*
    |--------------------------------------------------------------------------
    | 1. Ambil transaksi yang sudah diposting
    |--------------------------------------------------------------------------
    */

    $transactions = InventoryTransaction::query()
        ->with([
            'items' => function ($query) use ($productId) {
                $query->where('product_id', $productId);
            },
        ])
        ->where('status', 'posted')
        ->whereHas('items', function ($query) use ($productId) {
            $query->where('product_id', $productId);
        })
        ->where(function ($query) use ($locationId) {
            $query->where('source_location_id', $locationId)
                ->orWhere('destination_location_id', $locationId);
        })
        ->get();

    foreach ($transactions as $transaction) {
        $item = $transaction->items->first();

        if (!$item) {
            continue;
        }

        $quantity = (int) $item->quantity;
        $eventDate = null;
        $incoming = 0;
        $outgoing = 0;
        $description = '';

if ($transaction->type === 'incoming') {
    // Pastikan transaksi masuk ke lokasi yang sedang diperiksa
    if ((int) $transaction->destination_location_id !== $locationId) {
        continue;
    }

    // Tanggal transaksi
    $eventDate = $transaction->transaction_date;

    // Jumlah barang masuk
    $incoming = $quantity;

    // Bedakan stok awal dengan barang masuk biasa
    $description = $transaction->is_opening_stock
        ? 'Stok Awal'
        : 'Barang masuk';
} elseif ($transaction->type === 'outgoing') {
            if ((int) $transaction->source_location_id !== $locationId) {
                continue;
            }

            $eventDate = $transaction->transaction_date;
            $outgoing = $quantity;
            $description = 'Barang keluar';
        } elseif ($transaction->type === 'transfer') {
            if ((int) $transaction->source_location_id === $locationId) {
                $eventDate = $transaction->transaction_date;
                $outgoing = $quantity;
                $description = 'Transfer keluar';
            } elseif (
                (int) $transaction->destination_location_id === $locationId
                && $transaction->is_received
                && $transaction->received_at
            ) {
                $eventDate = Carbon::parse($transaction->received_at)->toDateString();
                $incoming = $quantity;
                $description = 'Transfer masuk';
            } else {
                continue;
            }
        }

        if (!$eventDate) {
            continue;
        }

        $events->push([
            'date' => Carbon::parse($eventDate)->toDateString(),
            'sort_at' => Carbon::parse($eventDate)->timestamp,
            'number' => $transaction->transaction_number,
            'type' => $transaction->type,
            'description' => $description,
            'incoming' => $incoming,
            'outgoing' => $outgoing,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Ambil penyesuaian stok dari Stock Opname
    |--------------------------------------------------------------------------
    */

    $adjustments = StockAdjustment::query()
        ->with([
            'items' => function ($query) use ($productId) {
                $query->where('product_id', $productId);
            },
        ])
        ->where('inventory_location_id', $locationId)
        ->whereNotNull('posted_at')
        ->whereHas('items', function ($query) use ($productId) {
            $query->where('product_id', $productId);
        })
        ->get();

    foreach ($adjustments as $adjustment) {
        $item = $adjustment->items->first();

        if (!$item) {
            continue;
        }

        $difference = (int) $item->difference;

        if ($difference === 0) {
            continue;
        }

        $eventDate = Carbon::parse($adjustment->adjustment_date);

        $events->push([
            'date' => $eventDate->toDateString(),
            'sort_at' => $eventDate->timestamp,
            'number' => $adjustment->adjustment_number,
            'type' => 'adjustment',
            'description' => $difference > 0
                ? 'Penyesuaian stok masuk'
                : 'Penyesuaian stok keluar',
            'incoming' => max($difference, 0),
            'outgoing' => abs(min($difference, 0)),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Urutkan seluruh pergerakan stok
    |--------------------------------------------------------------------------
    */

    $events = $events
        ->sortBy([
            ['date', 'asc'],
            ['sort_at', 'asc'],
            ['number', 'asc'],
        ])
        ->values();

    /*
    |--------------------------------------------------------------------------
    | 4. Hitung saldo awal sebelum tanggal mulai
    |--------------------------------------------------------------------------
    */

    $openingBalance = 0;

    if ($dateFrom) {
        $openingEvents = $events->filter(function ($event) use ($dateFrom) {
            return $event['date'] < $dateFrom;
        });

        foreach ($openingEvents as $event) {
            $openingBalance += $event['incoming'];
            $openingBalance -= $event['outgoing'];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Ambil pergerakan dalam periode laporan
    |--------------------------------------------------------------------------
    */

    $periodEvents = $events->filter(function ($event) use ($dateFrom, $dateTo) {
        if ($dateFrom && $event['date'] < $dateFrom) {
            return false;
        }

        if ($dateTo && $event['date'] > $dateTo) {
            return false;
        }

        return true;
    })->values();

    /*
    |--------------------------------------------------------------------------
    | 6. Hitung saldo berjalan
    |--------------------------------------------------------------------------
    */

    $balance = $openingBalance;
    $totalIncoming = 0;
    $totalOutgoing = 0;
    $rows = [];

    foreach ($periodEvents as $event) {
        $totalIncoming += $event['incoming'];
        $totalOutgoing += $event['outgoing'];

        $balance += $event['incoming'];
        $balance -= $event['outgoing'];

        $rows[] = [
            'date' => $event['date'],
            'number' => $event['number'],
            'type' => $event['type'],
            'description' => $event['description'],
            'incoming' => $event['incoming'],
            'outgoing' => $event['outgoing'],
            'balance' => $balance,
        ];
    }

    return response()->json([
        'message' => 'Laporan kartu stok berhasil diambil.',
        'data' => [
            'product_id' => $productId,
            'location_id' => $locationId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'opening_balance' => $openingBalance,
            'total_incoming' => $totalIncoming,
            'total_outgoing' => $totalOutgoing,
            'ending_balance' => $balance,
            'rows' => $rows,
        ],
    ]);
}

    /**
     * 3. Rekap transaksi barang masuk, keluar, dan mutasi.
     */
    public function transactionReport(Request $request)
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'type' => ['nullable', 'in:incoming,outgoing,transfer'],
            'location_id' => ['nullable', 'integer', 'exists:inventory_locations,id'],
            'status' => ['nullable', 'in:draft,posted,cancelled'],
        ]);

        $transactions = InventoryTransaction::query()
            ->with([
                'sourceLocation',
                'destinationLocation',
                'createdBy',
                'postedBy',
                'receivedBy',
                'items.product',
            ])
            ->when(isset($validated['date_from']), function ($query) use ($validated) {
                $query->whereDate(
                    'transaction_date',
                    '>=',
                    $validated['date_from']
                );
            })
            ->when(isset($validated['date_to']), function ($query) use ($validated) {
                $query->whereDate(
                    'transaction_date',
                    '<=',
                    $validated['date_to']
                );
            })
            ->when(isset($validated['type']), function ($query) use ($validated) {
                $query->where('type', $validated['type']);
            })
            ->when(isset($validated['status']), function ($query) use ($validated) {
                $query->where('status', $validated['status']);
            })
            ->when(isset($validated['location_id']), function ($query) use ($validated) {
                $locationId = $validated['location_id'];

                $query->where(function ($q) use ($locationId) {
                    $q->where('source_location_id', $locationId)
                        ->orWhere('destination_location_id', $locationId);
                });
            })
            ->latest('transaction_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'success' => true,
            'message' => 'Laporan transaksi berhasil diambil.',
            'data' => $transactions,
        ]);
    }

    /**
     * 4. Laporan hasil stock opname.
     */
    public function stockOpnameReport(Request $request)
    {
        $opnames = StockOpname::query()
            ->with([
                'location.area',
                'location.branch',
                'createdBy',
                'submittedBy',
                'approvedBy',
                'items.product',
            ])
            ->when($request->filled('location_id'), function ($query) use ($request) {
                $query->where(
                    'inventory_location_id',
                    $request->integer('location_id')
                );
            })
            ->when($request->filled('area_id'), function ($query) use ($request) {
                $areaId = $request->integer('area_id');

                $query->whereHas('location', function ($q) use ($areaId) {
                    $q->where('area_id', $areaId);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('opname_date', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('opname_date', '<=', $request->date_to);
            })
            ->latest('opname_date')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Laporan stock opname berhasil diambil.',
            'data' => $opnames,
        ]);
    }
}