<?php

namespace App\Http\Controllers\Api\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceCategoryController extends Controller
{
    /**
     * Menampilkan daftar kategori Finance.
     */
    public function index(Request $request)
    {
        $request->validate([
            'type' => [
                'nullable',
                Rule::in(['income', 'expense']),
            ],

            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'active_only' => [
                'nullable',
                'boolean',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $query = FinanceCategory::query()
            ->orderBy('type')
            ->orderBy('name');

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('code', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        $perPage = $request->integer('per_page', 20);

        return response()->json([
            'success' => true,
            'message' => 'Data kategori berhasil dimuat.',
            'data' => $query->paginate($perPage),
        ]);
    }

    /**
     * Khusus dropdown kategori pengeluaran.
     *
     * Mengembalikan ARRAY langsung,
     * bukan paginator.
     */
    public function expenseOptions()
    {
        $categories = FinanceCategory::query()
            ->where('type', 'expense')
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'type',
                'is_active',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori pengeluaran berhasil dimuat.',
            'data' => $categories,
        ]);
    }

    /**
     * Menambahkan kategori baru.
     */
    public function store(Request $request)
    {
        abort_unless(
            $request->user()?->can('finance.create'),
            403,
            'Anda tidak memiliki akses menambahkan kategori.'
        );

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9_-]+$/',
                'unique:finance_categories,code',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'type' => [
                'required',
                Rule::in(['income', 'expense']),
            ],

            'description' => [
                'nullable',
                'string',
            ],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['name'] = trim($data['name']);

        $data['description'] = isset($data['description'])
            ? trim($data['description'])
            : null;

        $data['is_active'] = true;

        $category = FinanceCategory::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category,
        ], 201);
    }

    /**
     * Menampilkan detail kategori.
     */
    public function show(FinanceCategory $financeCategory)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail kategori berhasil dimuat.',
            'data' => $financeCategory,
        ]);
    }

    /**
     * Mengubah kategori.
     */
    public function update(
        Request $request,
        FinanceCategory $financeCategory
    ) {
        abort_unless(
            $request->user()?->can('finance.update'),
            403,
            'Anda tidak memiliki akses mengubah kategori.'
        );

        $data = $request->validate([
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('finance_categories', 'code')
                    ->ignore($financeCategory->id),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'type' => [
                'sometimes',
                'required',
                Rule::in(['income', 'expense']),
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ]);

        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        if (isset($data['name'])) {
            $data['name'] = trim($data['name']);
        }

        if (array_key_exists('description', $data)) {
            $data['description'] = $data['description']
                ? trim($data['description'])
                : null;
        }

        $financeCategory->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $financeCategory->fresh(),
        ]);
    }

    /**
     * Mengaktifkan / menonaktifkan kategori.
     */
    public function toggleStatus(
        Request $request,
        FinanceCategory $financeCategory
    ) {
        abort_unless(
            $request->user()?->can('finance.update'),
            403,
            'Anda tidak memiliki akses mengubah status kategori.'
        );

        $financeCategory->update([
            'is_active' => !$financeCategory->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => $financeCategory->is_active
                ? 'Kategori berhasil diaktifkan.'
                : 'Kategori berhasil dinonaktifkan.',
            'data' => $financeCategory->fresh(),
        ]);
    }

    /**
     * Menghapus kategori.
     */
    public function destroy(
        Request $request,
        FinanceCategory $financeCategory
    ) {
        abort_unless(
            $request->user()?->can('finance.delete'),
            403,
            'Anda tidak memiliki akses menghapus kategori.'
        );

        if ($financeCategory->transactions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori sudah digunakan dalam transaksi. Nonaktifkan kategori jika tidak digunakan lagi.',
            ], 422);
        }

        $financeCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }
}