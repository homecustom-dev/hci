<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchAttendanceLocation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchAttendanceLocationController extends Controller
{
    /**
     * Memastikan user memiliki hak pengaturan lokasi.
     */
    private function authorizeManager(): void
    {
        $user = auth()->user();

        abort_unless(
            $user->hasAnyRole([
                'owner',
                'hrd_pusat',
                'admin_pusat',
                'admin_assistant_area',
            ]),
            403,
            'Anda tidak memiliki akses pengaturan lokasi absensi.'
        );

        if ($user->hasRole('admin_assistant_area')) {
            abort_if(
                !$user->area_id,
                403,
                'Akun belum memiliki area.'
            );
        }
    }

    /**
     * Query cabang yang boleh dikelola user.
     */
    private function accessibleBranchesQuery()
    {
        $user = auth()->user();

        $query = Branch::query();

        if ($user->hasAnyRole([
            'owner',
            'hrd_pusat',
            'admin_pusat',
        ])) {
            return $query;
        }

        if ($user->hasRole('admin_assistant_area')) {
            abort_if(
                !$user->area_id,
                403,
                'Akun belum memiliki area.'
            );

            return $query->where('area_id', $user->area_id);
        }

        abort(403, 'Akses cabang tidak diizinkan.');
    }

    /**
     * DAFTAR LOKASI ABSENSI
     */
    public function index()
    {
        $this->authorizeManager();

        $locations = BranchAttendanceLocation::query()
            ->with([
                'branch:id,area_id,code,name,address,is_active',
                'branch.area:id,code,name',
            ])
            ->whereHas('branch', function ($query) {
                $query->whereIn(
                    'id',
                    $this->accessibleBranchesQuery()->select('id')
                );
            })
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Data lokasi absensi berhasil diambil.',
            'data' => $locations,
        ]);
    }

    /**
     * TAMBAH LOKASI ABSENSI
     */
    public function store(Request $request)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'branch_id' => [
                'required',
                'integer',
                'exists:branches,id',
                'unique:branch_attendance_locations,branch_id',
            ],

            'label' => [
                'nullable',
                'string',
                'max:100',
            ],

            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'radius_meters' => [
                'required',
                'integer',
                'min:30',
                'max:1000',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $branch = $this->accessibleBranchesQuery()
            ->whereKey($validated['branch_id'])
            ->where('is_active', true)
            ->first();

        abort_unless(
            $branch,
            403,
            'Cabang tidak ditemukan, tidak aktif, atau bukan wilayah Anda.'
        );

        $location = BranchAttendanceLocation::create($validated);

        return response()->json([
            'message' => 'Lokasi absensi berhasil ditambahkan.',
            'data' => $location->load('branch.area'),
        ], 201);
    }

    /**
     * UPDATE LOKASI ABSENSI
     */
    public function update(
        Request $request,
        BranchAttendanceLocation $location
    ) {
        $this->authorizeManager();

        $this->accessibleBranchesQuery()
            ->whereKey($location->branch_id)
            ->firstOrFail();

        $validated = $request->validate([
            'label' => [
                'nullable',
                'string',
                'max:100',
            ],

            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'radius_meters' => [
                'required',
                'integer',
                'min:30',
                'max:1000',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $location->update($validated);

        return response()->json([
            'message' => 'Lokasi absensi berhasil diperbarui.',
            'data' => $location->fresh()->load('branch.area'),
        ]);
    }

    /**
     * AKTIF / NONAKTIF LOKASI
     */
    public function toggleStatus(
        BranchAttendanceLocation $location
    ) {
        $this->authorizeManager();

        $this->accessibleBranchesQuery()
            ->whereKey($location->branch_id)
            ->firstOrFail();

        $location->update([
            'is_active' => !$location->is_active,
        ]);

        return response()->json([
            'message' => 'Status lokasi absensi berhasil diperbarui.',
            'data' => $location->fresh(),
        ]);
    }
}