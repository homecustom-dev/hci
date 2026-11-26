<?php

namespace App\Http\Controllers\Api\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcommerceProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EcommerceProductCategoryController extends Controller
{
    /**
     * GET /api/ecommerce/product-categories
     */
    public function index(Request $request)
    {
        $query = EcommerceProductCategory::query()
            ->withCount('products')
            ->orderBy('name');

        // Search nama / kode
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('code', 'ilike', "%{$search}%");
            });
        }

        // Filter status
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

    /**
     * POST /api/ecommerce/product-categories
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                'unique:ecommerce_product_categories,code',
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

        $category = EcommerceProductCategory::create([
            'name' => strtoupper(
                trim($validated['name'])
            ),

            'code' => strtoupper(
                trim($validated['code'])
            ),

            'description' =>
                $validated['description'] ?? null,

            'status' =>
                $validated['status'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category,
        ], 201);
    }

    /**
     * GET /api/ecommerce/product-categories/{category}
     */
    public function show(
        EcommerceProductCategory $category
    ) {
        $category->loadCount('products');

        return response()->json([
            'success' => true,
            'data' => $category,
        ]);
    }

    /**
     * PUT /api/ecommerce/product-categories/{category}
     */
    public function update(
        Request $request,
        EcommerceProductCategory $category
    ) {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'code' => [
                'required',
                'string',
                'max:50',

                // Abaikan kode milik kategori yang sedang diedit
                Rule::unique(
                    'ecommerce_product_categories',
                    'code'
                )->ignore($category->id),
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

        $category->update([
            'name' => strtoupper(
                trim($validated['name'])
            ),

            'code' => strtoupper(
                trim($validated['code'])
            ),

            'description' =>
                $validated['description'] ?? null,

            'status' =>
                $validated['status'] ?? true,
        ]);

        $category->refresh();

        $category->loadCount('products');

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $category,
        ]);
    }

    /**
     * DELETE /api/ecommerce/product-categories/{category}
     */
    public function destroy(EcommerceProductCategory $category)
{
    try {
        $category->products()->update([
            'category_id' => null,
        ]);

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus.',
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal menghapus kategori.',
            'error' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile(),
        ], 500);
    }
}
}