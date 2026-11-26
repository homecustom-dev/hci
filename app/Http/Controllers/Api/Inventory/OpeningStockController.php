<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class OpeningStockController extends Controller
{
    /**
     * Daftar transaksi stok awal.
     */
    public function index(Request $request)
    {
        $query = InventoryTransaction::with([
            'destinationLocation.area',
            'destinationLocation.branch.area',
            'items.product',
            'createdBy',
            'postedBy',
        ])
            ->where('is_opening_stock', true)
            ->where('type', 'incoming')
            ->latest();

        if ($request->filled('location_id')) {
            $query->where(
                'destination_location_id',
                $request->location_id
            );
        }

        if ($request->filled('date_from')) {
            $query->whereDate(
                'transaction_date',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'transaction_date',
                '<=',
                $request->date_to
            );
        }

        $transactions = $query->paginate(
            $request->integer('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'message' => 'Data stok awal berhasil diambil.',
            'data' => $transactions,
        ]);
    }

    /**
     * Membuat dan langsung memposting stok awal.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'location_id' => [
                'required',
                'integer',
                'exists:inventory_locations,id',
            ],

            'transaction_date' => [
                'required',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id',
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:0',
            ],

            'items.*.unit_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        try {
            $transaction = DB::transaction(function () use ($validated) {

                /*
                 * 1. Ambil dan kunci lokasi persediaan.
                 */
                $location = InventoryLocation::query()
                    ->whereKey($validated['location_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$location->is_active) {
                    throw ValidationException::withMessages([
                        'location_id' => [
                            'Lokasi persediaan sudah tidak aktif.',
                        ],
                    ]);
                }

                /*
                 * 2. Pastikan stok awal belum pernah dibuat.
                 */
                $alreadyExists = InventoryTransaction::query()
                    ->where('is_opening_stock', true)
                    ->where(
                        'destination_location_id',
                        $location->id
                    )
                    ->where('status', 'posted')
                    ->exists();

                if ($alreadyExists) {
                    throw ValidationException::withMessages([
                        'location_id' => [
                            'Stok awal untuk lokasi ini sudah pernah dibuat.',
                        ],
                    ]);
                }

                /*
                 * 3. Periksa seluruh produk.
                 */
                $productIds = collect($validated['items'])
                    ->pluck('product_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values();

                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($products->count() !== $productIds->count()) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Ada produk yang tidak aktif atau tidak ditemukan. Periksa kembali produk yang dipilih.',
                        ],
                    ]);
                }

                /*
                 * 4. Buat transaksi stok awal.
                 */
                $transaction = InventoryTransaction::create([
                    'transaction_number' => $this->generateOpeningNumber(),

                    'type' => 'incoming',

                    'is_opening_stock' => true,

                    'status' => 'posted',

                    'source_location_id' => null,

                    'destination_location_id' => $location->id,

                    'transaction_date' => $validated['transaction_date'],

                    'reference_number' => null,

                    'notes' => $validated['notes'] ?? 'Input stok awal',

                    'created_by' => auth()->id(),

                    'posted_by' => auth()->id(),

                    'posted_at' => now(),
                ]);

                /*
                 * 5. Simpan detail dan tambahkan stok.
                 */
                foreach ($validated['items'] as $item) {

                    $productId = (int) $item['product_id'];

                    $quantity = (int) $item['quantity'];

                    $unitCost = $item['unit_cost'] ?? 0;

                    InventoryTransactionItem::create([
                        'inventory_transaction_id' => $transaction->id,

                        'product_id' => $productId,

                        'quantity' => $quantity,

                        'unit_cost' => $unitCost,

                        'notes' => null,
                    ]);

                    /*
                     * Cari stok berdasarkan produk dan lokasi.
                     */
                    $stock = InventoryStock::query()
                        ->where('product_id', $productId)
                        ->where(
                            'inventory_location_id',
                            $location->id
                        )
                        ->lockForUpdate()
                        ->first();

                    /*
                     * Jika belum ada, buat stok baru.
                     */
                    if (!$stock) {
                        $stock = InventoryStock::create([
                            'product_id' => $productId,
                            'inventory_location_id' => $location->id,
                            'quantity' => 0,
                        ]);
                    }

                    /*
                     * Tambahkan jumlah stok.
                     */
                    $stock->increment('quantity', $quantity);
                }

                return $transaction;
            }, 3);

            /*
             * 6. Ambil kembali transaksi beserta relasinya.
             */
            $transaction->load([
                'destinationLocation.area',
                'destinationLocation.branch.area',
                'items.product',
                'createdBy',
                'postedBy',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Stok awal berhasil disimpan dan diposting.',
                'data' => $transaction,
            ], 201);

        } catch (ValidationException $exception) {
            throw $exception;

        } catch (QueryException $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi bentrok atau kesalahan database saat menyimpan stok awal.',
                'error' => config('app.debug')
                    ? $exception->getMessage()
                    : null,
            ], 500);

        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan stok awal.',
                'error' => config('app.debug')
                    ? $exception->getMessage()
                    : null,
            ], 500);
        }
    }

    /**
     * Membuat nomor transaksi stok awal.
     */
    private function generateOpeningNumber(): string
    {
        do {
            $number = 'SA-'
                . now()->format('YmdHis')
                . '-'
                . strtoupper(
                    substr(bin2hex(random_bytes(4)), 0, 5)
                );

        } while (
            InventoryTransaction::where(
                'transaction_number',
                $number
            )->exists()
        );

        return $number;
    }
}
