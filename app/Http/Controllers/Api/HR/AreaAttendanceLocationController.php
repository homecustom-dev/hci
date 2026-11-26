<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AreaAttendanceLocationController extends Controller
{
    /**
     * Daftar lokasi absensi Area.
     *
     * Endpoint: GET /api/attendance/area-locations
     */
    public function index(Request $request)
    {
        $query = DB::table('area_attendance_locations as locations')
            ->join('areas', 'areas.id', '=', 'locations.area_id')
            ->select([
                'locations.id',
                'locations.area_id',
                'locations.label',
                'locations.latitude',
                'locations.longitude',
                'locations.radius_meters',
                'locations.is_active',
                'locations.created_at',
                'locations.updated_at',
                'areas.name as area_name',
                'areas.code as area_code',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder->where('locations.label', 'like', "%{$search}%")
                    ->orWhere('areas.name', 'like', "%{$search}%")
                    ->orWhere('areas.code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('locations.is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('locations.is_active', false);
            }
        }

        $locations = $query
            ->orderBy('areas.name')
            ->orderBy('locations.label')
            ->paginate($request->integer('per_page', 10));

        return response()->json([
            'message' => 'Data lokasi absensi Area berhasil diambil.',
            'data' => $locations,
        ]);
    }

    /**
     * Tambah lokasi absensi Area.
     *
     * Endpoint: POST /api/attendance/area-locations
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'area_id' => [
                'required',
                'integer',
                Rule::exists('areas', 'id'),
            ],
            'label' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:1000'],
        ]);

        $locationId = DB::table('area_attendance_locations')->insertGetId([
            'area_id' => $validated['area_id'],
            'label' => $validated['label'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'radius_meters' => $validated['radius_meters'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $location = $this->findLocation($locationId);

        return response()->json([
            'message' => 'Lokasi absensi Area berhasil ditambahkan.',
            'data' => $location,
        ], 201);
    }

    /**
     * Perbarui lokasi absensi Area.
     *
     * Endpoint: PUT /api/attendance/area-locations/{location}
     */
    public function update(Request $request, int $location)
    {
        $existing = DB::table('area_attendance_locations')
            ->where('id', $location)
            ->first();

        if (!$existing) {
            return response()->json([
                'message' => 'Lokasi absensi Area tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'area_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('areas', 'id'),
            ],
            'label' => ['sometimes', 'required', 'string', 'max:150'],
            'latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['sometimes', 'required', 'integer', 'min:10', 'max:1000'],
        ]);

        if (!empty($validated)) {
            $validated['updated_at'] = now();

            DB::table('area_attendance_locations')
                ->where('id', $location)
                ->update($validated);
        }

        return response()->json([
            'message' => 'Lokasi absensi Area berhasil diperbarui.',
            'data' => $this->findLocation($location),
        ]);
    }

    /**
     * Aktif/nonaktifkan lokasi absensi Area.
     *
     * Endpoint: PATCH /api/attendance/area-locations/{location}/toggle-status
     */
    public function toggleStatus(int $location)
    {
        $existing = DB::table('area_attendance_locations')
            ->where('id', $location)
            ->first();

        if (!$existing) {
            return response()->json([
                'message' => 'Lokasi absensi Area tidak ditemukan.',
            ], 404);
        }

        $newStatus = !$existing->is_active;

        DB::table('area_attendance_locations')
            ->where('id', $location)
            ->update([
                'is_active' => $newStatus,
                'updated_at' => now(),
            ]);

        return response()->json([
            'message' => $newStatus
                ? 'Lokasi absensi Area berhasil diaktifkan.'
                : 'Lokasi absensi Area berhasil dinonaktifkan.',
            'data' => $this->findLocation($location),
        ]);
    }

    /**
     * Ambil satu lokasi beserta nama Area.
     */
    private function findLocation(int $locationId): ?object
    {
        return DB::table('area_attendance_locations as locations')
            ->join('areas', 'areas.id', '=', 'locations.area_id')
            ->where('locations.id', $locationId)
            ->select([
                'locations.id',
                'locations.area_id',
                'locations.label',
                'locations.latitude',
                'locations.longitude',
                'locations.radius_meters',
                'locations.is_active',
                'locations.created_at',
                'locations.updated_at',
                'areas.name as area_name',
                'areas.code as area_code',
            ])
            ->first();
    }
}
