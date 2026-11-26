<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceRecordController extends Controller
{
    /**
     * DATA ABSENSI
     */
    public function index(Request $request): JsonResponse
    {
        $query = AttendanceRecord::query()
            ->with([
                'employee.position',
                'employee.area',
                'employee.branch',
                'workSchedule.shift',
                'approvedBy',
            ]);

        /*
        |--------------------------------------------------------------------------
        | SEARCH KARYAWAN
        |--------------------------------------------------------------------------
        */
        if ($request->filled('search')) {
            $search = trim(
                $request->string('search')->toString()
            );

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where(function ($employeeQuery) use ($search) {
                    $employeeQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere(
                            'employee_number',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'employee_code',
                            'like',
                            "%{$search}%"
                        );
                });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER EMPLOYEE
        |--------------------------------------------------------------------------
        */
        if ($request->filled('employee_id')) {
            $query->where(
                'employee_id',
                $request->integer('employee_id')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER STATUS
        |--------------------------------------------------------------------------
        */
        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->string('status')->toString()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER LOCATION TYPE
        |--------------------------------------------------------------------------
        */
        if ($request->filled('location_type')) {
            $query->where(
                'location_type',
                $request->string('location_type')->toString()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER LOCATION ID
        |--------------------------------------------------------------------------
        */
        if ($request->filled('location_id')) {
            $query->where(
                'location_id',
                $request->integer('location_id')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER TANGGAL
        |--------------------------------------------------------------------------
        */
        if ($request->filled('date')) {
            $query->whereDate(
                'attendance_date',
                $request->input('date')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER RANGE
        |--------------------------------------------------------------------------
        */
        if ($request->filled('start_date')) {
            $query->whereDate(
                'attendance_date',
                '>=',
                $request->input('start_date')
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'attendance_date',
                '<=',
                $request->input('end_date')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | SORT
        |--------------------------------------------------------------------------
        */
        $query
            ->orderByDesc('attendance_date')
            ->orderByDesc('check_in_at')
            ->orderByDesc('id');

        /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */
        $perPage = min(
            max(
                $request->integer('per_page', 15),
                1
            ),
            100
        );

        return response()->json(
            $query->paginate($perPage)
        );
    }

    /**
     * DETAIL ABSENSI
     */
    public function show(
        AttendanceRecord $attendance
    ): JsonResponse {
        $attendance->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'workSchedule.shift',
            'approvedBy',
        ]);

        return response()->json(
            $attendance
        );
    }

    /**
     * TAMBAH ABSENSI
     *
     * Untuk input manual, nantinya sebaiknya
     * menggunakan modul Koreksi Absensi.
     */
    public function store(
        Request $request
    ): JsonResponse {
        $validated = $this->validateAttendance(
            $request
        );

        /*
        |--------------------------------------------------------------------------
        | CEK DUPLIKAT
        |--------------------------------------------------------------------------
        */
        $exists = AttendanceRecord::query()
            ->where(
                'employee_id',
                $validated['employee_id']
            )
            ->whereDate(
                'attendance_date',
                $validated['attendance_date']
            )
            ->exists();

        if ($exists) {
            return response()->json([
                'message' =>
                    'Absensi karyawan pada tanggal tersebut sudah ada.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | HITUNG STATUS TERLAMBAT
        |--------------------------------------------------------------------------
        */
        $validated = $this->calculateLateStatus(
            $validated
        );

        $attendance = AttendanceRecord::create(
            $validated
        );

        $attendance->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'workSchedule.shift',
            'approvedBy',
        ]);

        return response()->json(
            $attendance,
            201
        );
    }

    /**
     * UPDATE ABSENSI
     */
    public function update(
        Request $request,
        AttendanceRecord $attendance
    ): JsonResponse {
        $validated = $this->validateAttendance(
            $request,
            $attendance->id
        );

        /*
        |--------------------------------------------------------------------------
        | CEK DUPLIKAT
        |--------------------------------------------------------------------------
        */
        $exists = AttendanceRecord::query()
            ->where(
                'employee_id',
                $validated['employee_id']
            )
            ->whereDate(
                'attendance_date',
                $validated['attendance_date']
            )
            ->where(
                'id',
                '!=',
                $attendance->id
            )
            ->exists();

        if ($exists) {
            return response()->json([
                'message' =>
                    'Absensi karyawan pada tanggal tersebut sudah ada.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | HITUNG STATUS TERLAMBAT
        |--------------------------------------------------------------------------
        */
        $validated = $this->calculateLateStatus(
            $validated
        );

        $attendance->update(
            $validated
        );

        $attendance->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'workSchedule.shift',
            'approvedBy',
        ]);

        return response()->json(
            $attendance
        );
    }

    /**
     * HAPUS ABSENSI
     */
    public function destroy(
        AttendanceRecord $attendance
    ): JsonResponse {
        $attendance->delete();

        return response()->json([
            'message' =>
                'Data absensi berhasil dihapus.',
        ]);
    }

    /**
     * VALIDASI ABSENSI
     */
    private function validateAttendance(
        Request $request,
        ?int $attendanceId = null
    ): array {
        return $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
            ],

            'work_schedule_id' => [
                'nullable',
                'exists:work_schedules,id',
            ],

            'attendance_date' => [
                'required',
                'date',
            ],

            'location_type' => [
                'required',
                Rule::in([
                    'area',
                    'branch',
                ]),
            ],

            'location_id' => [
                'required',
                'integer',
            ],

            'check_in_at' => [
                'nullable',
                'date',
            ],

            'check_in_latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],

            'check_in_longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],

            'check_in_accuracy_meters' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'check_in_distance_meters' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'check_in_photo_path' => [
                'nullable',
                'string',
                'max:500',
            ],

            'check_out_at' => [
                'nullable',
                'date',
            ],

            'check_out_latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],

            'check_out_longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],

            'check_out_accuracy_meters' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'check_out_distance_meters' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'check_out_photo_path' => [
                'nullable',
                'string',
                'max:500',
            ],

            'status' => [
                'required',
                Rule::in([
                    'present',
                    'late',
                    'izin',
                    'sick',
                    'wfh',
                    'dinas',
                    'cuti',
                    'alpa',
                    'holiday',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'approved_by' => [
                'nullable',
                'exists:users,id',
            ],

            'approved_at' => [
                'nullable',
                'date',
            ],
        ]);
    }

    /**
     * HITUNG STATUS TERLAMBAT
     */
    private function calculateLateStatus(
        array $data
    ): array {
        if (
            empty($data['check_in_at']) ||
            empty($data['work_schedule_id'])
        ) {
            return $data;
        }

        if (
            !in_array(
                $data['status'] ?? null,
                [
                    'present',
                    'late',
                ],
                true
            )
        ) {
            return $data;
        }

        $schedule = WorkSchedule::query()
            ->with('shift')
            ->find(
                $data['work_schedule_id']
            );

        if (
            !$schedule ||
            !$schedule->shift ||
            !$schedule->shift->start_time
        ) {
            return $data;
        }

        try {
            $attendanceDate = Carbon::parse(
                $data['attendance_date']
            );

            $checkIn = Carbon::parse(
                $data['check_in_at']
            );

            $shiftStart = Carbon::parse(
                $attendanceDate->format('Y-m-d')
                . ' '
                . $schedule->shift->start_time
            );

            if ($checkIn->greaterThan($shiftStart)) {
                $data['status'] = 'late';
            } else {
                $data['status'] = 'present';
            }
        } catch (\Throwable $e) {
            // Biarkan data tersimpan jika parsing waktu gagal.
        }

        return $data;
    }
}