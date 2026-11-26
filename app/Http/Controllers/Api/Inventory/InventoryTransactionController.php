<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\InventoryProduct;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryTransactionController extends Controller
{
    /**
     * Daftar transaksi barang masuk.
     */
    public function incomingIndex(Request $request)
    {
        $transactions = InventoryTransaction::query()
            ->with([
                'destinationLocation',
                'createdBy',
                'postedBy',
                'items.product',
            ])
            ->where('type', 'incoming')
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('location_id'), function ($query) use ($request) {
                $query->where(
                    'destination_location_id',
                    $request->integer('location_id')
                );
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('transaction_date', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('transaction_date', '<=', $request->date_to);
            })
            ->latest('transaction_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Daftar barang masuk berhasil diambil.',
            'data' => $transactions,
        ]);
    }

    /**
     * Membuat draft barang masuk.
     */
    public function storeIncoming(Request $request)
    {
        $validated = $request->validate([
            'destination_location_id' => [
                'required',
                'integer',
                'exists:inventory_locations,id',
            ],
            'transaction_date' => [
                'required',
                'date',
            ],
            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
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
                'exists:inventory_products,id',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'items.*.unit_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'items.*.notes' => [
                'nullable',
                'string',
            ],
        ]);

        $location = InventoryLocation::query()
            ->whereKey($validated['destination_location_id'])
            ->where('is_active', true)
            ->first();

        if (!$location) {
            throw ValidationException::withMessages([
                'destination_location_id' => [
                    'Lokasi penerimaan tidak ditemukan atau tidak aktif.',
                ],
            ]);
        }

        $this->validateActiveProducts($validated['items']);

        $transaction = DB::transaction(function () use ($validated) {
            $transaction = InventoryTransaction::create([
                'transaction_number' => $this->generateTransactionNumber('BM'),
                'type' => 'incoming',
                'status' => 'draft',
                'source_location_id' => null,
                'destination_location_id' => $validated['destination_location_id'],
                'transaction_date' => $validated['transaction_date'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $transaction->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'] ?? null,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $transaction;
        });

        return response()->json([
            'success' => true,
            'message' => 'Draft barang masuk berhasil dibuat. Stok belum berubah.',
            'data' => $transaction->load([
                'destinationLocation',
                'createdBy',
                'items.product',
            ]),
        ], 201);
    }

    /**
     * Detail transaksi.
     */
    public function show(InventoryTransaction $transaction)
    {
        $transaction->load([
            'destinationLocation',
            'sourceLocation',
            'createdBy',
            'postedBy',
            'receivedBy',
            'items.product',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi berhasil diambil.',
            'data' => $transaction,
        ]);
    }

    /**
     * Posting barang masuk.
     * Stok bertambah setelah posting.
     */
    public function postIncoming(InventoryTransaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $transaction = InventoryTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->type !== 'incoming') {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'Transaksi ini bukan transaksi barang masuk.',
                    ],
                ]);
            }

            if ($transaction->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Hanya transaksi draft yang dapat diposting.',
                    ],
                ]);
            }

            $location = InventoryLocation::query()
                ->whereKey($transaction->destination_location_id)
                ->where('is_active', true)
                ->first();

            if (!$location) {
                throw ValidationException::withMessages([
                    'destination_location_id' => [
                        'Lokasi penerimaan tidak ditemukan atau tidak aktif.',
                    ],
                ]);
            }

            $items = $transaction->items()
                ->orderBy('product_id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => [
                        'Transaksi tidak memiliki rincian produk.',
                    ],
                ]);
            }

            foreach ($items as $item) {
                $product = InventoryProduct::query()
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Terdapat produk yang sudah tidak aktif.',
                        ],
                    ]);
                }

                $stock = InventoryStock::query()->firstOrCreate(
                    [
                        'product_id' => $item->product_id,
                        'inventory_location_id' => $transaction->destination_location_id,
                    ],
                    [
                        'quantity' => 0,
                    ]
                );

                $stock = InventoryStock::query()
                    ->whereKey($stock->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stock->increment('quantity', $item->quantity);
            }

            $transaction->update([
                'status' => 'posted',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Barang masuk berhasil diposting dan saldo stok telah diperbarui.',
            'data' => $transaction->fresh()->load([
                'destinationLocation',
                'postedBy',
                'items.product',
            ]),
        ]);
    }

    /**
     * Daftar transaksi barang keluar.
     */
    public function outgoingIndex(Request $request)
    {
        $transactions = InventoryTransaction::query()
            ->with([
                'sourceLocation',
                'createdBy',
                'postedBy',
                'items.product',
            ])
            ->where('type', 'outgoing')
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('location_id'), function ($query) use ($request) {
                $query->where(
                    'source_location_id',
                    $request->integer('location_id')
                );
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('transaction_date', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('transaction_date', '<=', $request->date_to);
            })
            ->latest('transaction_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Daftar barang keluar berhasil diambil.',
            'data' => $transactions,
        ]);
    }

    /**
     * Membuat draft barang keluar.
     */
    public function storeOutgoing(Request $request)
    {
        $validated = $request->validate([
            'source_location_id' => [
                'required',
                'integer',
                'exists:inventory_locations,id',
            ],
            'transaction_date' => [
                'required',
                'date',
            ],
            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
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
                'exists:inventory_products,id',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'items.*.notes' => [
                'nullable',
                'string',
            ],
        ]);

        $location = InventoryLocation::query()
            ->whereKey($validated['source_location_id'])
            ->where('is_active', true)
            ->first();

        if (!$location) {
            throw ValidationException::withMessages([
                'source_location_id' => [
                    'Lokasi pengeluaran tidak ditemukan atau tidak aktif.',
                ],
            ]);
        }

        $this->validateActiveProducts($validated['items']);

        $transaction = DB::transaction(function () use ($validated) {
            $transaction = InventoryTransaction::create([
                'transaction_number' => $this->generateTransactionNumber('BK'),
                'type' => 'outgoing',
                'status' => 'draft',
                'source_location_id' => $validated['source_location_id'],
                'destination_location_id' => null,
                'transaction_date' => $validated['transaction_date'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $transaction->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $transaction;
        });

        return response()->json([
            'success' => true,
            'message' => 'Draft barang keluar berhasil dibuat. Stok belum berubah.',
            'data' => $transaction->load([
                'sourceLocation',
                'createdBy',
                'items.product',
            ]),
        ], 201);
    }

    /**
     * Posting barang keluar.
     * Stok berkurang setelah posting.
     */
    public function postOutgoing(InventoryTransaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $transaction = InventoryTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->type !== 'outgoing') {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'Transaksi ini bukan transaksi barang keluar.',
                    ],
                ]);
            }

            if ($transaction->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Hanya transaksi draft yang dapat diposting.',
                    ],
                ]);
            }

            $location = InventoryLocation::query()
                ->whereKey($transaction->source_location_id)
                ->where('is_active', true)
                ->first();

            if (!$location) {
                throw ValidationException::withMessages([
                    'source_location_id' => [
                        'Lokasi pengeluaran tidak ditemukan atau tidak aktif.',
                    ],
                ]);
            }

            $items = $transaction->items()
                ->orderBy('product_id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => [
                        'Transaksi tidak memiliki rincian produk.',
                    ],
                ]);
            }

            foreach ($items as $item) {
                $product = InventoryProduct::query()
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Terdapat produk yang sudah tidak aktif.',
                        ],
                    ]);
                }

                $stock = InventoryStock::query()
                    ->where('product_id', $item->product_id)
                    ->where(
                        'inventory_location_id',
                        $transaction->source_location_id
                    )
                    ->lockForUpdate()
                    ->first();

                if (!$stock || $stock->quantity < $item->quantity) {
                    $available = $stock?->quantity ?? 0;

                    throw ValidationException::withMessages([
                        'items' => [
                            "Stok {$product->name} tidak mencukupi. " .
                            "Tersedia: {$available} {$product->unit}, " .
                            "diminta: {$item->quantity} {$product->unit}.",
                        ],
                    ]);
                }

                $stock->decrement('quantity', $item->quantity);
            }

            $transaction->update([
                'status' => 'posted',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Barang keluar berhasil diposting. Saldo stok telah dikurangi.',
            'data' => $transaction->fresh()->load([
                'sourceLocation',
                'postedBy',
                'items.product',
            ]),
        ]);
    }

    /**
     * Daftar transaksi mutasi.
     */
    public function transferIndex(Request $request)
    {
        $transactions = InventoryTransaction::query()
            ->with([
                'sourceLocation',
                'destinationLocation',
                'createdBy',
                'postedBy',
                'receivedBy',
                'items.product',
            ])
            ->where('type', 'transfer')
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('is_received'), function ($query) use ($request) {
                $query->where(
                    'is_received',
                    filter_var($request->is_received, FILTER_VALIDATE_BOOLEAN)
                );
            })
            ->when($request->filled('location_id'), function ($query) use ($request) {
                $locationId = $request->integer('location_id');

                $query->where(function ($q) use ($locationId) {
                    $q->where('source_location_id', $locationId)
                        ->orWhere('destination_location_id', $locationId);
                });
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('transaction_date', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('transaction_date', '<=', $request->date_to);
            })
            ->latest('transaction_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Daftar mutasi stok berhasil diambil.',
            'data' => $transactions,
        ]);
    }

    /**
     * Membuat draft mutasi stok.
     * Aturan:
     * Pusat -> Area
     * Pusat -> Cabang
     * Area -> Cabang
     */
    public function storeTransfer(Request $request)
    {
        $validated = $request->validate([
            'source_location_id' => [
                'required',
                'integer',
                'exists:inventory_locations,id',
            ],
            'destination_location_id' => [
                'required',
                'integer',
                'different:source_location_id',
                'exists:inventory_locations,id',
            ],
            'transaction_date' => [
                'required',
                'date',
            ],
            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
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
                'exists:inventory_products,id',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'items.*.notes' => [
                'nullable',
                'string',
            ],
        ]);

        $locations = InventoryLocation::query()
            ->whereIn('id', [
                $validated['source_location_id'],
                $validated['destination_location_id'],
            ])
            ->where('is_active', true)
            ->get();

        if ($locations->count() !== 2) {
            throw ValidationException::withMessages([
                'location' => [
                    'Lokasi asal atau tujuan tidak ditemukan atau tidak aktif.',
                ],
            ]);
        }

        $source = $locations->firstWhere(
            'id',
            (int) $validated['source_location_id']
        );

        $destination = $locations->firstWhere(
            'id',
            (int) $validated['destination_location_id']
        );

        $allowedTransfer =
            (
                $source->location_type === 'central'
                && in_array($destination->location_type, ['area', 'branch'], true)
            )
            ||
            (
                $source->location_type === 'area'
                && $destination->location_type === 'branch'
            );

        if (!$allowedTransfer) {
            throw ValidationException::withMessages([
                'destination_location_id' => [
                    'Arah mutasi tidak diperbolehkan. Mutasi hanya dapat dilakukan dari pusat ke area/cabang atau area ke cabang.',
                ],
            ]);
        }

        $this->validateActiveProducts($validated['items']);

        $transaction = DB::transaction(function () use ($validated) {
            $transaction = InventoryTransaction::create([
                'transaction_number' => $this->generateTransactionNumber('MT'),
                'type' => 'transfer',
                'status' => 'draft',
                'source_location_id' => $validated['source_location_id'],
                'destination_location_id' => $validated['destination_location_id'],
                'transaction_date' => $validated['transaction_date'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
                'is_received' => false,
            ]);

            foreach ($validated['items'] as $item) {
                $transaction->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $transaction;
        });

        return response()->json([
            'success' => true,
            'message' => 'Draft mutasi berhasil dibuat. Stok belum berubah.',
            'data' => $transaction->load([
                'sourceLocation',
                'destinationLocation',
                'createdBy',
                'items.product',
            ]),
        ], 201);
    }

    /**
     * Posting pengiriman mutasi.
     * Stok asal berkurang, stok tujuan belum bertambah.
     */
    public function dispatchTransfer(InventoryTransaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $transaction = InventoryTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->type !== 'transfer') {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'Transaksi ini bukan mutasi stok.',
                    ],
                ]);
            }

            if ($transaction->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Hanya draft mutasi yang dapat dikirim.',
                    ],
                ]);
            }

            $source = InventoryLocation::query()
                ->whereKey($transaction->source_location_id)
                ->where('is_active', true)
                ->first();

            $destination = InventoryLocation::query()
                ->whereKey($transaction->destination_location_id)
                ->where('is_active', true)
                ->first();

            if (!$source || !$destination) {
                throw ValidationException::withMessages([
                    'location' => [
                        'Lokasi asal atau tujuan tidak aktif.',
                    ],
                ]);
            }

            // Periksa kembali aturan arah mutasi saat pengiriman.
            $allowedTransfer =
                (
                    $source->location_type === 'central'
                    && in_array($destination->location_type, ['area', 'branch'], true)
                )
                ||
                (
                    $source->location_type === 'area'
                    && $destination->location_type === 'branch'
                );

            if (!$allowedTransfer) {
                throw ValidationException::withMessages([
                    'destination_location_id' => [
                        'Arah mutasi tidak diperbolehkan.',
                    ],
                ]);
            }

            $items = $transaction->items()
                ->orderBy('product_id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => [
                        'Mutasi tidak memiliki rincian produk.',
                    ],
                ]);
            }

            foreach ($items as $item) {
                $product = InventoryProduct::query()
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Terdapat produk yang sudah tidak aktif.',
                        ],
                    ]);
                }

                $stock = InventoryStock::query()
                    ->where('product_id', $item->product_id)
                    ->where(
                        'inventory_location_id',
                        $transaction->source_location_id
                    )
                    ->lockForUpdate()
                    ->first();

                if (!$stock || $stock->quantity < $item->quantity) {
                    $available = $stock?->quantity ?? 0;

                    throw ValidationException::withMessages([
                        'items' => [
                            "Stok {$product->name} tidak mencukupi. " .
                            "Tersedia {$available} {$product->unit}, " .
                            "diminta {$item->quantity} {$product->unit}.",
                        ],
                    ]);
                }

                $stock->decrement('quantity', $item->quantity);
            }

            $transaction->update([
                'status' => 'posted',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
                'is_received' => false,
                'received_by' => null,
                'received_at' => null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Pengiriman mutasi berhasil diposting. Menunggu konfirmasi penerimaan.',
            'data' => $transaction->fresh()->load([
                'sourceLocation',
                'destinationLocation',
                'postedBy',
                'items.product',
            ]),
        ]);
    }

    /**
     * Konfirmasi penerimaan mutasi.
     * Stok tujuan bertambah setelah dikonfirmasi.
     */
    public function receiveTransfer(InventoryTransaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $transaction = InventoryTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->type !== 'transfer') {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'Transaksi ini bukan mutasi stok.',
                    ],
                ]);
            }

            if ($transaction->status !== 'posted') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Mutasi harus dikirim terlebih dahulu.',
                    ],
                ]);
            }

            if ($transaction->is_received) {
                throw ValidationException::withMessages([
                    'is_received' => [
                        'Mutasi ini sudah dikonfirmasi diterima.',
                    ],
                ]);
            }

            $destination = InventoryLocation::query()
                ->whereKey($transaction->destination_location_id)
                ->where('is_active', true)
                ->first();

            if (!$destination) {
                throw ValidationException::withMessages([
                    'destination_location_id' => [
                        'Lokasi tujuan tidak ditemukan atau tidak aktif.',
                    ],
                ]);
            }

            $items = $transaction->items()
                ->orderBy('product_id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => [
                        'Mutasi tidak memiliki rincian produk.',
                    ],
                ]);
            }

            foreach ($items as $item) {
                $product = InventoryProduct::query()
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Produk pada mutasi tidak ditemukan.',
                        ],
                    ]);
                }

                $stock = InventoryStock::query()->firstOrCreate(
                    [
                        'product_id' => $item->product_id,
                        'inventory_location_id' => $transaction->destination_location_id,
                    ],
                    [
                        'quantity' => 0,
                    ]
                );

                $stock = InventoryStock::query()
                    ->whereKey($stock->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stock->increment('quantity', $item->quantity);
            }

            $transaction->update([
                'is_received' => true,
                'received_by' => auth()->id(),
                'received_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Penerimaan mutasi berhasil dikonfirmasi. Stok lokasi tujuan telah bertambah.',
            'data' => $transaction->fresh()->load([
                'sourceLocation',
                'destinationLocation',
                'postedBy',
                'receivedBy',
                'items.product',
            ]),
        ]);
    }

    /**
     * Validasi semua produk aktif.
     */
    private function validateActiveProducts(array $items): void
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->unique();

        $activeProducts = InventoryProduct::query()
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->count();

        if ($activeProducts !== $productIds->count()) {
            throw ValidationException::withMessages([
                'items' => [
                    'Terdapat produk yang tidak ditemukan atau sudah tidak aktif.',
                ],
            ]);
        }
    }

    /**
     * Membuat nomor transaksi unik.
     */
    private function generateTransactionNumber(string $prefix = 'BM'): string
    {
        do {
            $number = $prefix
                . '-'
                . now()->format('YmdHis')
                . '-'
                . Str::upper(Str::random(5));
        } while (
            InventoryTransaction::where('transaction_number', $number)->exists()
        );

        return $number;
    }
}
