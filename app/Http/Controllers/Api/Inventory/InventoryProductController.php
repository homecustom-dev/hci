<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryProduct;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryProductController extends Controller
{
    /**
     * Menampilkan daftar master barang inventory.
     */
    public function index(Request $request)
    {
        $query = InventoryProduct::query();

        // Pencarian
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter kategori
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Filter status aktif
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $products = $query
            ->orderBy('name')
            ->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'message' => 'Data master barang berhasil diambil.',
            'data' => $products,
        ]);
    }

    /**
     * Menyimpan master barang baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'unique:inventory_products,code',
            ],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'unit' => ['required', 'string', 'max:50'],
            'minimum_stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $product = InventoryProduct::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Master barang berhasil ditambahkan.',
            'data' => $product,
        ], 201);
    }

    /**
     * Menampilkan detail master barang.
     */
    public function show(InventoryProduct $product)
    {
        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    /**
     * Memperbarui master barang.
     */
    public function update(Request $request, InventoryProduct $product)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('inventory_products', 'code')
                    ->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'unit' => ['required', 'string', 'max:50'],
            'minimum_stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Master barang berhasil diperbarui.',
            'data' => $product->fresh(),
        ]);
    }

    /**
     * Menghapus master barang.
     */
    public function destroy(InventoryProduct $product)
    {
        if ($product->stocks()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Barang tidak dapat dihapus karena sudah memiliki data stok.',
            ], 422);
        }

        if ($product->transactionItems()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Barang tidak dapat dihapus karena sudah digunakan dalam transaksi inventory.',
            ], 422);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Master barang berhasil dihapus.',
        ]);
    }
}
