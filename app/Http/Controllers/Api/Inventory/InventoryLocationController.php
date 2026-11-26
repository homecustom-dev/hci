<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Branch;
use App\Models\InventoryLocation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryLocationController extends Controller
{
    /**
     * Daftar master lokasi gudang.
     */
    public function index(Request $request)
    {
        $locations = InventoryLocation::query()
            ->with(['area:id,code,name', 'branch:id,area_id,code,name'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('location_type'), function ($query) use ($request) {
                $query->where('location_type', $request->location_type);
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where(
                    'is_active',
                    filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)
                );
            })
            ->when($request->filled('area_id'), function ($query) use ($request) {
                $query->where('area_id', $request->integer('area_id'));
            })
            ->orderByRaw("
                CASE location_type
                    WHEN 'central' THEN 1
                    WHEN 'area' THEN 2
                    WHEN 'branch' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Master lokasi berhasil diambil.',
            'data' => $locations,
        ]);
    }

    /**
     * Menambahkan lokasi gudang.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'location_type' => [
                'required',
                Rule::in(['central', 'area', 'branch']),
            ],
            'area_id' => [
                'nullable',
                'integer',
                'exists:areas,id',
            ],
            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],
            'code' => [
                'required',
                'string',
                'max:30',
                'unique:inventory_locations,code',
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $areaId = null;
        $branchId = null;

        if ($validated['location_type'] === 'central') {
            $this->ensureCentralLocationAvailable();

        } elseif ($validated['location_type'] === 'area') {
            if (empty($validated['area_id']) || !empty($validated['branch_id'])) {
                throw ValidationException::withMessages([
                    'area_id' => [
                        'Gudang area wajib memilih area dan tidak boleh memilih cabang.',
                    ],
                ]);
            }

            $areaId = $validated['area_id'];

        } elseif ($validated['location_type'] === 'branch') {
            if (empty($validated['branch_id'])) {
                throw ValidationException::withMessages([
                    'branch_id' => [
                        'Lokasi cabang wajib memilih cabang.',
                    ],
                ]);
            }

            $branch = Branch::findOrFail($validated['branch_id']);

            $branchId = $branch->id;
            $areaId = $branch->area_id;
        }

        $location = InventoryLocation::create([
            'location_type' => $validated['location_type'],
            'area_id' => $areaId,
            'branch_id' => $branchId,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lokasi gudang berhasil ditambahkan.',
            'data' => $location->load(['area', 'branch']),
        ], 201);
    }

    /**
     * Detail lokasi gudang.
     */
    public function show(InventoryLocation $location)
    {
        $location->load(['area', 'branch']);

        return response()->json([
            'success' => true,
            'message' => 'Detail lokasi berhasil diambil.',
            'data' => $location,
        ]);
    }

    /**
     * Mengubah lokasi gudang.
     */
    public function update(Request $request, InventoryLocation $location)
    {
        $validated = $request->validate([
            'location_type' => [
                'sometimes',
                'required',
                Rule::in(['central', 'area', 'branch']),
            ],
            'area_id' => [
                'nullable',
                'integer',
                'exists:areas,id',
            ],
            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('inventory_locations', 'code')->ignore($location->id),
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $type = $validated['location_type'] ?? $location->location_type;
        $areaId = null;
        $branchId = null;

        if ($type === 'central') {
            $this->ensureCentralLocationAvailable($location->id);

        } elseif ($type === 'area') {
            $areaId = $validated['area_id'] ?? $location->area_id;

            if (!$areaId || !empty($validated['branch_id'])) {
                throw ValidationException::withMessages([
                    'area_id' => [
                        'Gudang area wajib memilih area dan tidak boleh memilih cabang.',
                    ],
                ]);
            }

        } elseif ($type === 'branch') {
            $branchId = $validated['branch_id'] ?? $location->branch_id;

            if (!$branchId) {
                throw ValidationException::withMessages([
                    'branch_id' => [
                        'Lokasi cabang wajib memilih cabang.',
                    ],
                ]);
            }

            $branch = Branch::findOrFail($branchId);

            $branchId = $branch->id;
            $areaId = $branch->area_id;
        }

        $location->update([
            ...$validated,
            'location_type' => $type,
            'area_id' => $areaId,
            'branch_id' => $branchId,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lokasi gudang berhasil diperbarui.',
            'data' => $location->fresh()->load(['area', 'branch']),
        ]);
    }

    /**
     * Menonaktifkan lokasi gudang.
     * Riwayat dan saldo stok tidak dihapus.
     */
    public function destroy(InventoryLocation $location)
    {
        $location->update([
            'is_active' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lokasi gudang berhasil dinonaktifkan.',
            'data' => $location->fresh(),
        ]);
    }

    /**
     * Memastikan hanya ada satu Gudang Pusat.
     */
    private function ensureCentralLocationAvailable(?int $ignoreId = null): void
    {
        $exists = InventoryLocation::query()
            ->where('location_type', 'central')
            ->when($ignoreId, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'location_type' => [
                    'Gudang Pusat sudah terdaftar. Sistem hanya menggunakan satu Gudang Pusat.',
                ],
            ]);
        }
    }
}
