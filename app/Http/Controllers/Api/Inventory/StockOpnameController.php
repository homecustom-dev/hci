<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\InventoryProduct;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\StockAdjustment;




class StockOpnameController extends Controller
{
    /**
     * Daftar stock opname.
     */
public function index(Request $request)
{
    $query = StockOpname::query()
        ->with([
            'location',
            'createdBy',
            'approvedBy',
        ])
        ->withCount('items');

    if ($request->filled('location_id')) {
        $query->where(
            'inventory_location_id',
            $request->location_id
        );
    }

    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    $data = $query
        ->orderByDesc('opname_date')
        ->orderByDesc('id')
        ->paginate($request->integer('per_page', 15));

    return response()->json([
        'success' => true,
        'data' => $data,
    ]);
}

    /**
     * Membuat draft opname.
     * Snapshot saldo seluruh produk aktif pada lokasi yang dipilih.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'inventory_location_id' => [
                'required',
                'integer',
                'exists:inventory_locations,id',
            ],
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $opname = DB::transaction(function () use ($validated) {
            $location = InventoryLocation::query()
                ->whereKey($validated['inventory_location_id'])
                ->where('is_active', true)
                ->first();

            if (!$location) {
                throw ValidationException::withMessages([
                    'inventory_location_id' => [
                        'Lokasi tidak ditemukan atau tidak aktif.',
                    ],
                ]);
            }

            $products = InventoryProduct::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            if ($products->isEmpty()) {
                throw ValidationException::withMessages([
                    'products' => ['Belum ada produk aktif untuk dihitung.'],
                ]);
            }

            $opname = StockOpname::create([
                'opname_number' => $this->generateNumber(),
                'inventory_location_id' => $location->id,
                'opname_date' => $validated['opname_date'],
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $stocks = InventoryStock::query()
                ->where('inventory_location_id', $location->id)
                ->get()
                ->keyBy('product_id');

            foreach ($products as $product) {
                $systemQuantity = (int) (
                    $stocks->get($product->id)?->quantity ?? 0
                );

                $opname->items()->create([
                    'product_id' => $product->id,
                    'system_quantity' => $systemQuantity,
                    'physical_quantity' => $systemQuantity,
                    'difference' => 0,
                ]);
            }

            return $opname;
        });

        return response()->json([
            'success' => true,
            'message' => 'Draft stock opname berhasil dibuat.',
            'data' => $opname->load(['location', 'items.product']),
        ], 201);
    }

    /**
     * Detail opname.
     */
    public function show(StockOpname $stockOpname)
    {
        return response()->json([
            'success' => true,
            'data' => $stockOpname->load([
                'location.area',
                'location.branch',
                'items.product',
                'createdBy',
                'submittedBy',
                'approvedBy',
            ]),
        ]);
    }

    /**
     * Memasukkan hasil hitung fisik.
     */
    public function updateItem(
        Request $request,
        StockOpname $stockOpname,
        StockOpnameItem $item
    ) {
        $validated = $request->validate([
            'physical_quantity' => [
                'required',
                'integer',
                'min:0',
            ],
            'notes' => ['nullable', 'string'],
        ]);

        if ($stockOpname->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => ['Hasil hanya dapat diubah selama status draft.'],
            ]);
        }

        if ($item->stock_opname_id !== $stockOpname->id) {
            abort(404);
        }

        $item->update([
            'physical_quantity' => $validated['physical_quantity'],
            'difference' => $validated['physical_quantity']
                - $item->system_quantity,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Hasil hitung fisik berhasil disimpan.',
            'data' => $item->fresh()->load('product'),
        ]);
    }

    /**
     * Mengajukan hasil opname.
     */
    public function submit(StockOpname $stockOpname)
    {
        DB::transaction(function () use ($stockOpname) {
            $opname = StockOpname::query()
                ->whereKey($stockOpname->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($opname->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => ['Hanya draft yang dapat diajukan.'],
                ]);
            }

            if (!$opname->items()->exists()) {
                throw ValidationException::withMessages([
                    'items' => ['Tidak ada rincian produk untuk diajukan.'],
                ]);
            }

            $opname->update([
                'status' => 'submitted',
                'submitted_by' => auth()->id(),
                'submitted_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Stock opname berhasil diajukan untuk persetujuan.',
            'data' => $stockOpname->fresh()->load('items.product'),
        ]);
    }

    /**
     * Menyetujui opname dan menyesuaikan saldo stok.
     */
public function approve(Request $request, StockOpname $stockOpname)
{
    $validated = $request->validate([
        'approval_notes' => ['nullable', 'string'],
    ]);

    $adjustment = DB::transaction(function () use (
        $stockOpname,
        $validated
    ) {
        $opname = StockOpname::query()
            ->whereKey($stockOpname->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($opname->status !== 'submitted') {
            throw ValidationException::withMessages([
                'status' => ['Hanya opname yang diajukan dapat disetujui.'],
            ]);
        }

        $items = $opname->items()
            ->orderBy('product_id')
            ->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => ['Tidak ada rincian opname.'],
            ]);
        }

        // Kunci produk secara berurutan untuk mengurangi risiko deadlock.
        foreach ($items as $item) {
            $product = InventoryProduct::query()
                ->whereKey($item->product_id)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                throw ValidationException::withMessages([
                    'items' => ['Produk opname tidak ditemukan.'],
                ]);
            }
        }

        $adjustment = StockAdjustment::create([
            'adjustment_number' => $this->generateAdjustmentNumber(),
            'stock_opname_id' => $opname->id,
            'inventory_location_id' => $opname->inventory_location_id,
            'adjustment_date' => $opname->opname_date,
            'created_by' => auth()->id(),
        ]);

        foreach ($items as $item) {
            $stock = InventoryStock::query()
                ->where('product_id', $item->product_id)
                ->where(
                    'inventory_location_id',
                    $opname->inventory_location_id
                )
                ->lockForUpdate()
                ->first();

            $currentQuantity = (int) ($stock?->quantity ?? 0);

            // Saldo harus sama dengan snapshot saat opname dibuat.
            if ($currentQuantity !== $item->system_quantity) {
                throw ValidationException::withMessages([
                    'stock' => [
                        "Saldo produk ID {$item->product_id} telah berubah. " .
                        "Periksa ulang opname sebelum menyetujui.",
                    ],
                ]);
            }

            $difference = (int) $item->physical_quantity
                - $currentQuantity;

            $adjustment->items()->create([
                'product_id' => $item->product_id,
                'system_quantity' => $currentQuantity,
                'physical_quantity' => $item->physical_quantity,
                'difference' => $difference,
            ]);

            if (!$stock) {
                $stock = InventoryStock::create([
                    'product_id' => $item->product_id,
                    'inventory_location_id' => $opname->inventory_location_id,
                    'quantity' => 0,
                ]);
            }

            if ($difference !== 0) {
                $stock->update([
                    'quantity' => $item->physical_quantity,
                ]);
            }
        }

        $adjustment->update([
            'posted_at' => now(),
            'posted_by' => auth()->id(),
        ]);

        $opname->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $validated['approval_notes'] ?? null,
        ]);

        return $adjustment;
    });

    return response()->json([
        'success' => true,
        'message' => 'Stock opname disetujui dan penyesuaian stok berhasil diposting.',
        'data' => [
            'stock_opname' => $stockOpname->fresh()->load('items.product'),
            'adjustment' => $adjustment->load([
                'location',
                'items.product',
                'postedBy',
            ]),
        ],
    ]);




}
private function generateAdjustmentNumber(): string
{
    do {
        $number = 'ADJ-' . now()->format('YmdHis') .
            '-' . Str::upper(Str::random(5));
    } while (
        StockAdjustment::where('adjustment_number', $number)->exists()
    );

    return $number;
}
    /**
     * Menolak hasil opname.
     */
    public function reject(Request $request, StockOpname $stockOpname)
    {
        $validated = $request->validate([
            'approval_notes' => ['required', 'string'],
        ]);

        $updated = StockOpname::query()
            ->whereKey($stockOpname->id)
            ->where('status', 'submitted')
            ->update([
                'status' => 'rejected',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'],
                'updated_at' => now(),
            ]);

        if (!$updated) {
            throw ValidationException::withMessages([
                'status' => ['Hanya opname yang diajukan dapat ditolak.'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan stock opname ditolak.',
            'data' => $stockOpname->fresh(),
        ]);
    }

    /**
     * Nomor opname otomatis.
     */
    private function generateNumber(): string
    {
        do {
            $number = 'SO-' . now()->format('YmdHis') .
                '-' . Str::upper(Str::random(5));
        } while (
            StockOpname::where('opname_number', $number)->exists()
        );

        return $number;
    }
}