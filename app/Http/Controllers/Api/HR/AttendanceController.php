<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\AttendanceFaceProfile;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

class AttendanceController extends Controller
{
    /**
     * CHECK IN
     */
    public function checkIn(Request $request)
    {
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'message' => 'Akun Anda belum terhubung dengan data karyawan.',
            ], 403);
        }

        $settings = AttendanceSetting::first();

        $requireFace = $settings?->require_face_verification ?? true;

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'photo' => $requireFace
                ? ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120']
                : ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $today = now()->toDateString();

        $existing = AttendanceRecord::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($existing && $existing->check_in_at) {
            return response()->json([
                'message' => 'Anda sudah melakukan check-in hari ini.',
                'data' => $existing,
            ], 409);
        }

        // Verifikasi wajah
        if ($requireFace) {
            $faceError = $this->verifyFace($employee, $request);

            if ($faceError) {
                return $faceError;
            }
        }

        // Validasi akurasi GPS
        if (
            $settings?->require_gps
            && isset($validated['accuracy'])
            && $validated['accuracy'] > 100
        ) {
            return response()->json([
                'message' => 'Akurasi GPS terlalu rendah. Silakan periksa lokasi kembali.',
            ], 422);
        }

        // Cari lokasi absensi terdekat sesuai penempatan
        $location = $this->resolveNearestEmployeeLocation(
            $employee,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        if (!$location) {
            return response()->json([
                'message' => 'Lokasi absensi untuk penempatan Anda belum tersedia atau tidak aktif.',
            ], 422);
        }

        $distance = $this->calculateDistance(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) $location->latitude,
            (float) $location->longitude
        );

        if (
            $distance > (int) $location->radius_meters
            && !($settings?->allow_outside_geofence ?? false)
        ) {
            return response()->json([
                'message' => 'Anda berada di luar jangkauan lokasi absensi.',
                'data' => [
                    'distance_meters' => $distance,
                    'allowed_radius_meters' => (int) $location->radius_meters,
                ],
            ], 422);
        }

        // Simpan foto bukti secara private
        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')
                ->store('attendance/check-in', 'local');
        }

        $workStart = $settings?->work_start_time ?? '08:00:00';
        $tolerance = $settings?->late_tolerance_minutes ?? 0;

        $workStartAt = now()->startOfDay()
            ->setTimeFromTimeString($workStart)
            ->addMinutes($tolerance);

        $status = now()->greaterThan($workStartAt)
            ? 'late'
            : 'present';

        try {
            $record = DB::transaction(function () use (
                $employee,
                $location,
                $validated,
                $distance,
                $photoPath,
                $today,
                $status,
                $existing
            ) {
                $data = [
                    'employee_id' => $employee->id,
                    'attendance_date' => $today,
                    'location_type' => $location->type,
                    'location_id' => $location->id,
                    'check_in_at' => now(),
                    'check_in_latitude' => $validated['latitude'],
                    'check_in_longitude' => $validated['longitude'],
                    'check_in_accuracy_meters' => $validated['accuracy'] ?? null,
                    'check_in_distance_meters' => $distance,
                    'check_in_photo_path' => $photoPath,
                    'status' => $status,
                ];

                if ($existing) {
                    $existing->update($data);

                    return $existing->fresh();
                }

                return AttendanceRecord::create($data);
            });
        } catch (\Throwable $e) {
            Log::error('HCI check-in gagal', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Check-in gagal diproses. Silakan coba kembali.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Check-in berhasil. Wajah dan lokasi telah diverifikasi.',
            'data' => $record,
        ], 201);
    }

    /**
     * CHECK OUT
     */
    public function checkOut(Request $request)
    {
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'message' => 'Akun Anda belum terhubung dengan data karyawan.',
            ], 403);
        }

        $settings = AttendanceSetting::first();

        $requireFace = $settings?->require_face_verification ?? true;

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'photo' => $requireFace
                ? ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120']
                : ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $today = now()->toDateString();

        $record = AttendanceRecord::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if (!$record || !$record->check_in_at) {
            return response()->json([
                'message' => 'Anda belum melakukan check-in hari ini.',
            ], 422);
        }

        if ($record->check_out_at) {
            return response()->json([
                'message' => 'Anda sudah melakukan check-out hari ini.',
                'data' => $record,
            ], 409);
        }

        // Verifikasi wajah
        if ($requireFace) {
            $faceError = $this->verifyFace($employee, $request);

            if ($faceError) {
                return $faceError;
            }
        }

        if (
            $settings?->require_gps
            && isset($validated['accuracy'])
            && $validated['accuracy'] > 100
        ) {
            return response()->json([
                'message' => 'Akurasi GPS terlalu rendah. Silakan periksa lokasi kembali.',
            ], 422);
        }

        // Gunakan lokasi yang sama dengan check-in
        $location = $this->findRecordedLocation($record);

        if (!$location) {
            return response()->json([
                'message' => 'Lokasi absensi tidak ditemukan atau sudah tidak aktif.',
            ], 422);
        }

        $distance = $this->calculateDistance(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) $location->latitude,
            (float) $location->longitude
        );

        if (
            $distance > (int) $location->radius_meters
            && !($settings?->allow_outside_geofence ?? false)
        ) {
            return response()->json([
                'message' => 'Anda berada di luar jangkauan lokasi absensi.',
                'data' => [
                    'distance_meters' => $distance,
                    'allowed_radius_meters' => (int) $location->radius_meters,
                ],
            ], 422);
        }

        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')
                ->store('attendance/check-out', 'local');
        }

        try {
            $record->update([
                'check_out_at' => now(),
                'check_out_latitude' => $validated['latitude'],
                'check_out_longitude' => $validated['longitude'],
                'check_out_accuracy_meters' => $validated['accuracy'] ?? null,
                'check_out_distance_meters' => $distance,
                'check_out_photo_path' => $photoPath,
            ]);
        } catch (\Throwable $e) {
            Log::error('HCI check-out gagal', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Check-out gagal diproses. Silakan coba kembali.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Check-out berhasil. Wajah dan lokasi telah diverifikasi.',
            'data' => $record->fresh(),
        ]);
    }

    /**
     * VERIFIKASI WAJAH MELALUI PYTHON DEEPFACE
     */
    private function verifyFace($employee, Request $request): ?JsonResponse
    {
        $profile = AttendanceFaceProfile::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->first();

        if (!$profile || !$profile->face_embedding) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum mendaftarkan wajah. Silakan lakukan pendaftaran wajah terlebih dahulu.',
                'code' => 'FACE_NOT_REGISTERED',
            ], 422);
        }

        if (!$request->hasFile('photo')) {
            return response()->json([
                'success' => false,
                'message' => 'Foto wajah wajib dikirim.',
            ], 422);
        }

        try {
            $photo = $request->file('photo');

            $response = Http::timeout(90)
                ->acceptJson()
                ->attach(
                    'file',
                    file_get_contents($photo->getRealPath()),
                    $photo->getClientOriginalName()
                )
                ->post('http://127.0.0.1:8001/verify-face', [
                    'reference_embedding' => json_encode(
                        $profile->face_embedding
                    ),
                ]);

            if (!$response->successful()) {
                Log::warning('HCI face service returned an error', [
                    'employee_id' => $employee->id,
                    'status' => $response->status(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Layanan verifikasi wajah gagal memproses foto. Silakan coba kembali.',
                    'code' => 'FACE_SERVICE_ERROR',
                ], 503);
            }

            $result = $response->json();

            if (!is_array($result) || !($result['verified'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wajah tidak cocok dengan data karyawan. Silakan coba kembali.',
                    'code' => 'FACE_NOT_MATCHED',
                ], 422);
            }

            return null;

        } catch (ConnectionException $e) {
            Log::error('HCI face service tidak dapat dihubungi', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Layanan verifikasi wajah tidak aktif. Silakan hubungi admin.',
                'code' => 'FACE_SERVICE_UNAVAILABLE',
            ], 503);

        } catch (\Throwable $e) {
            Log::error('HCI face verification error', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat verifikasi wajah.',
            ], 500);
        }
    }

    /**
     * ABSENSI HARI INI
     */
    public function today(Request $request)
    {
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'message' => 'Data karyawan tidak ditemukan.',
            ], 403);
        }

        $record = AttendanceRecord::where('employee_id', $employee->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        return response()->json([
            'message' => 'Data absensi hari ini berhasil diambil.',
            'data' => $record,
        ]);
    }

    /**
     * RIWAYAT ABSENSI
     */
    public function history(Request $request)
    {
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'message' => 'Data karyawan tidak ditemukan.',
            ], 403);
        }

        $records = AttendanceRecord::where('employee_id', $employee->id)
            ->orderByDesc('attendance_date')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'message' => 'Riwayat absensi berhasil diambil.',
            'data' => $records,
        ]);
    }

    /**
     * CARI LOKASI ABSENSI TERDEKAT
     */
    private function resolveNearestEmployeeLocation(
        $employee,
        float $latitude,
        float $longitude
    ): ?object {
        $candidates = collect();

        // Prioritas titik absensi cabang
        if ($employee->branch_id) {
            $branchLocations = DB::table('branch_attendance_locations')
                ->join(
                    'branches',
                    'branches.id',
                    '=',
                    'branch_attendance_locations.branch_id'
                )
                ->where('branch_attendance_locations.branch_id', $employee->branch_id)
                ->where('branch_attendance_locations.is_active', true)
                ->where('branches.is_active', true)
                ->select([
                    'branch_attendance_locations.id',
                    'branch_attendance_locations.label',
                    'branch_attendance_locations.latitude',
                    'branch_attendance_locations.longitude',
                    'branch_attendance_locations.radius_meters',
                    'branches.name as location_name',
                ])
                ->get()
                ->map(function ($location) {
                    $location->type = 'branch';
                    return $location;
                });

            $candidates = $candidates->merge($branchLocations);
        }

        // Jika tidak ada lokasi cabang aktif, gunakan lokasi area
        if ($candidates->isEmpty() && $employee->area_id) {
            $areaLocations = DB::table('area_attendance_locations')
                ->join(
                    'areas',
                    'areas.id',
                    '=',
                    'area_attendance_locations.area_id'
                )
                ->where('area_attendance_locations.area_id', $employee->area_id)
                ->where('area_attendance_locations.is_active', true)
                ->select([
                    'area_attendance_locations.id',
                    'area_attendance_locations.label',
                    'area_attendance_locations.latitude',
                    'area_attendance_locations.longitude',
                    'area_attendance_locations.radius_meters',
                    'areas.name as location_name',
                ])
                ->get()
                ->map(function ($location) {
                    $location->type = 'area';
                    return $location;
                });

            $candidates = $candidates->merge($areaLocations);
        }

        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates
            ->map(function ($location) use ($latitude, $longitude) {
                $location->distance_meters = $this->calculateDistance(
                    $latitude,
                    $longitude,
                    (float) $location->latitude,
                    (float) $location->longitude
                );

                return $location;
            })
            ->sortBy('distance_meters')
            ->first();
    }

    /**
     * AMBIL LOKASI YANG DIGUNAKAN SAAT CHECK-IN
     */
    private function findRecordedLocation(
        AttendanceRecord $record
    ): ?object {
        $table = $record->location_type === 'branch'
            ? 'branch_attendance_locations'
            : 'area_attendance_locations';

        return DB::table($table)
            ->where('id', $record->location_id)
            ->where('is_active', true)
            ->first();
    }

    /**
     * HITUNG JARAK GPS DENGAN HAVERSINE
     */
    private function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): int {
        $earthRadius = 6371000;

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta / 2) ** 2
            + cos($latFrom)
            * cos($latTo)
            * sin($lonDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    /**
     * DETEKSI LOKASI ABSENSI KARYAWAN
     */
    public function validateLocation(Request $request)
    {
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Akun belum terhubung dengan data karyawan.',
            ], 403);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $nearest = $this->resolveNearestEmployeeLocation(
            $employee,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        if (!$nearest) {
            return response()->json([
                'success' => false,
                'detected' => false,
                'within_radius' => false,
                'message' => 'Belum ada lokasi absensi aktif untuk penempatan Anda.',
            ], 422);
        }

        $distance = $nearest->distance_meters;
        $radius = (int) $nearest->radius_meters;

        $withinRadius = $distance <= $radius;

        return response()->json([
            'success' => true,
            'detected' => true,
            'within_radius' => $withinRadius,
            'message' => $withinRadius
                ? 'Lokasi absensi berhasil terdeteksi. Anda berada dalam jangkauan.'
                : 'Lokasi terdeteksi, tetapi Anda berada di luar jangkauan absensi.',
            'data' => [
                'location_type' => $nearest->type,
                'location_id' => $nearest->id,
                'location_name' => $nearest->location_name,
                'label' => $nearest->label,
                'distance_meters' => $distance,
                'radius_meters' => $radius,
                'latitude' => (float) $nearest->latitude,
                'longitude' => (float) $nearest->longitude,
                'gps_accuracy_meters' => $validated['accuracy'] ?? null,
            ],
        ]);
    }
}
