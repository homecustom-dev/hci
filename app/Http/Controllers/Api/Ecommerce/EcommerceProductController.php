<?php

namespace App\Http\Controllers\Api\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcommerceProduct;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EcommerceProductController extends Controller
{
    public function index(Request $request)
    {
        $query = EcommerceProduct::with('category')
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('sku', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('marketplace')) {
            $query->where(
                'marketplace',
                $request->marketplace
            );
        }

        if ($request->filled('category_id')) {
            $query->where(
                'category_id',
                $request->category_id
            );
        }

        if ($request->has('status') && $request->status !== '') {
            $query->where(
                'status',
                filter_var(
                    $request->status,
                    FILTER_VALIDATE_BOOLEAN
                )
            );
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => [
                'nullable',
                'integer',
                'exists:ecommerce_product_categories,id',
            ],

            'store_id' => [
                'nullable',
                'integer',
            ],

            'marketplace' => [
                'nullable',
                'string',
                'in:shopee,tiktok_shop,tokopedia,lazada',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'sku' => [
                'nullable',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'status' => [
                'nullable',
                'boolean',
            ],
        ]);

        $product = EcommerceProduct::create([
            'category_id' => $validated['category_id'] ?? null,
            'store_id' => $validated['store_id'] ?? null,
            'marketplace' => $validated['marketplace'] ?? null,
            'name' => trim($validated['name']),
            'sku' => isset($validated['sku'])
                ? trim($validated['sku'])
                : null,
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? true,
        ]);

        $product->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product,
        ], 201);
    }

    public function show(EcommerceProduct $product)
    {
        $product->load('category');

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    public function update(Request $request, EcommerceProduct $product)
    {
        $validated = $request->validate([
            'category_id' => [
                'nullable',
                'integer',
                'exists:ecommerce_product_categories,id',
            ],

            'store_id' => [
                'nullable',
                'integer',
            ],

            'marketplace' => [
                'nullable',
                'string',
                'in:shopee,tiktok_shop,tokopedia,lazada',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'sku' => [
                'nullable',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'status' => [
                'nullable',
                'boolean',
            ],
        ]);

        $product->update([
            'category_id' => $validated['category_id'] ?? null,
            'store_id' => $validated['store_id'] ?? null,
            'marketplace' => $validated['marketplace'] ?? null,
            'name' => trim($validated['name']),
            'sku' => isset($validated['sku'])
                ? trim($validated['sku'])
                : null,
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? true,
        ]);

        $product->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data' => $product,
        ]);
    }

    public function destroy(EcommerceProduct $product)
    {
        if ($product->orderItems()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak dapat dihapus karena sudah digunakan pada pesanan.',
            ], 422);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus.',
        ]);
    }
}