<?php

namespace App\Http\Controllers\Api\Organization;

use App\Http\Controllers\Controller;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AreaController extends Controller
{
    /**
     * List area
     */
    public function index(Request $request)
    {
        $query = Area::query()
            ->withCount('branches');

        // Owner bisa melihat semua area.
        // User selain owner hanya melihat area miliknya.
        if (! $request->user()->hasRole('owner')) {
            $query->whereKey($request->user()->area_id);
        }

        // Search kode / nama
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->status === 'active'
            );
        }

        return response()->json([
            'data' => $query
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    /**
     * Create area
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                'unique:areas,code',
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        /*
         * Pastikan is_active disimpan sebagai boolean.
         *
         * Laravel $request->boolean() akan menghasilkan:
         * "true"  -> true
         * "false" -> false
         * 1       -> true
         * 0       -> false
         */
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        } else {
            $validated['is_active'] = true;
        }

        $area = Area::create($validated);

        return response()->json([
            'message' => 'Area berhasil ditambahkan.',
            'data' => $area,
        ], 201);
    }

    /**
     * Detail area
     */
    public function show(Area $area)
    {
        return response()->json([
            'data' => $area->loadCount('branches'),
        ]);
    }

    /**
     * Update area
     */
    public function update(Request $request, Area $area)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('areas', 'code')
                    ->ignore($area->id),
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $area->update($validated);

        return response()->json([
            'message' => 'Area berhasil diperbarui.',
            'data' => $area->fresh(),
        ]);
    }

    /**
     * Delete area
     */
    public function destroy(Area $area)
    {
        // Tidak boleh hapus jika masih memiliki cabang
        if ($area->branches()->exists()) {
            return response()->json([
                'message' => 'Area tidak dapat dihapus karena masih memiliki cabang.',
            ], 422);
        }

        // Tidak boleh hapus jika masih memiliki user
        if ($area->users()->exists()) {
            return response()->json([
                'message' => 'Area tidak dapat dihapus karena masih memiliki user.',
            ], 422);
        }

        // Tidak boleh hapus jika masih memiliki employee
        if ($area->employees()->exists()) {
            return response()->json([
                'message' => 'Area tidak dapat dihapus karena masih memiliki karyawan.',
            ], 422);
        }

        $area->delete();

        return response()->json([
            'message' => 'Area berhasil dihapus.',
        ]);
    }
}