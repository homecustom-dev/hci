<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AttendanceCorrectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AttendanceCorrection::with([
            'employee.position',
            'employee.area',
            'employee.branch',
            'workSchedule.shift',
            'requestedBy',
            'approvedBy',
            'attendanceRecord',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('approval_status')) {
            $query->where(
                'approval_status',
                $request->approval_status
            );
        }

        if ($request->filled('correction_type')) {
            $query->where(
                'correction_type',
                $request->correction_type
            );
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate(
                'attendance_date',
                $request->date
            );
        }

        if ($request->filled('start_date')) {
            $query->whereDate(
                'attendance_date',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'attendance_date',
                '<=',
                $request->end_date
            );
        }

        $perPage = min(
            (int) ($request->per_page ?? 20),
            100
        );

        $data = $query
            ->latest('attendance_date')
            ->latest('id')
            ->paginate($perPage);

        return response()->json($data);
    }

    public function show(
        AttendanceCorrection $attendanceCorrection
    ): JsonResponse {
        $attendanceCorrection->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'workSchedule.shift',
            'requestedBy',
            'approvedBy',
            'attendanceRecord',
        ]);

        return response()->json($attendanceCorrection);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'work_schedule_id' => [
                'nullable',
                'integer',
                'exists:work_schedules,id',
            ],

            'attendance_date' => [
                'required',
                'date',
            ],

            'correction_type' => [
                'required',
                Rule::in([
                    'manual',
                    'check_in',
                    'check_out',
                    'change',
                ]),
            ],

            'check_in_at' => [
                'nullable',
                'date',
            ],

            'check_out_at' => [
                'nullable',
                'date',
                'after_or_equal:check_in_at',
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

            'location_type' => [
                'nullable',
                'string',
                'max:20',
            ],

            'location_id' => [
                'nullable',
                'integer',
            ],

            'reason' => [
                'required',
                'string',
                'min:3',
            ],

            'attachment' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf',
            ],
        ]);

        $exists = AttendanceCorrection::where(
            'employee_id',
            $validated['employee_id']
        )
            ->whereDate(
                'attendance_date',
                $validated['attendance_date']
            )
            ->where('approval_status', 'pending')
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Pengajuan koreksi untuk karyawan dan tanggal tersebut masih menunggu persetujuan.',
            ], 422);
        }

        if ($request->hasFile('attachment')) {
            $validated['attachment_path'] =
                $request->file('attachment')
                    ->store('attendance-corrections', 'public');
        }

        unset($validated['attachment']);

        $validated['requested_by'] =
            auth()->id();

        $validated['approval_status'] =
            'pending';

        $correction = AttendanceCorrection::create(
            $validated
        );

        $correction->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'workSchedule.shift',
            'requestedBy',
        ]);

        return response()->json([
            'message' => 'Pengajuan koreksi absensi berhasil dibuat dan menunggu persetujuan.',
            'data' => $correction,
        ], 201);
    }

    public function update(
        Request $request,
        AttendanceCorrection $attendanceCorrection
    ): JsonResponse {
        if (
            $attendanceCorrection->approval_status !== 'pending'
        ) {
            return response()->json([
                'message' => 'Pengajuan yang sudah diproses tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'work_schedule_id' => [
                'nullable',
                'integer',
                'exists:work_schedules,id',
            ],

            'attendance_date' => [
                'required',
                'date',
            ],

            'correction_type' => [
                'required',
                Rule::in([
                    'manual',
                    'check_in',
                    'check_out',
                    'change',
                ]),
            ],

            'check_in_at' => [
                'nullable',
                'date',
            ],

            'check_out_at' => [
                'nullable',
                'date',
                'after_or_equal:check_in_at',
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

            'location_type' => [
                'nullable',
                'string',
                'max:20',
            ],

            'location_id' => [
                'nullable',
                'integer',
            ],

            'reason' => [
                'required',
                'string',
                'min:3',
            ],

            'attachment' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf',
            ],
        ]);

        if ($request->hasFile('attachment')) {
            if ($attendanceCorrection->attachment_path) {
                Storage::disk('public')->delete(
                    $attendanceCorrection->attachment_path
                );
            }

            $validated['attachment_path'] =
                $request->file('attachment')
                    ->store('attendance-corrections', 'public');
        }

        unset($validated['attachment']);

        $attendanceCorrection->update(
            $validated
        );

        $attendanceCorrection->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'workSchedule.shift',
            'requestedBy',
        ]);

        return response()->json([
            'message' => 'Pengajuan koreksi berhasil diperbarui.',
            'data' => $attendanceCorrection,
        ]);
    }

public function approve(
    AttendanceCorrection $attendanceCorrection
): JsonResponse {
    if ($attendanceCorrection->approval_status !== 'pending') {
        return response()->json([
            'message' => 'Pengajuan sudah diproses.',
        ], 422);
    }

    $approvedBy = auth()->id();

    DB::transaction(function () use (
        $attendanceCorrection,
        $approvedBy
    ) {
        /*
         * Buat atau update data absensi.
         */
        $attendance = AttendanceRecord::updateOrCreate(
            [
                'employee_id' => $attendanceCorrection->employee_id,
                'attendance_date' => $attendanceCorrection->attendance_date,
            ],
            [
                'work_schedule_id' => $attendanceCorrection->work_schedule_id,

                'location_type' => $attendanceCorrection->location_type,
                'location_id' => $attendanceCorrection->location_id,

                'check_in_at' => $attendanceCorrection->check_in_at,
                'check_out_at' => $attendanceCorrection->check_out_at,

                'status' => $attendanceCorrection->status,

                'notes' => $attendanceCorrection->reason,

                'approved_by' => $approvedBy,
                'approved_at' => now(),
            ]
        );

        /*
         * Ubah status pengajuan menjadi approved.
         */
        $attendanceCorrection->update([
            'attendance_record_id' => $attendance->id,

            'approval_status' => 'approved',

            'approved_by' => $approvedBy,

            'approved_at' => now(),
        ]);
    });

    /*
     * Ambil ulang data dari database.
     * Jadi response benar-benar berasal dari
     * data yang sudah tersimpan.
     */
    $attendanceCorrection->refresh();

    $attendanceCorrection->load([
        'employee.position',
        'employee.area',
        'employee.branch',
        'workSchedule.shift',
        'requestedBy',
        'approvedBy',
        'attendanceRecord',
    ]);

    return response()->json([
        'message' =>
            'Koreksi absensi disetujui dan sudah masuk ke Data Absensi.',

        'data' => $attendanceCorrection,
    ], 200);
}

    public function reject(
        Request $request,
        AttendanceCorrection $attendanceCorrection
    ): JsonResponse {
        if (
            $attendanceCorrection->approval_status !== 'pending'
        ) {
            return response()->json([
                'message' => 'Pengajuan sudah diproses.',
            ], 422);
        }

        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'min:3',
            ],
        ]);

        $attendanceCorrection->update([
            'approval_status' => 'rejected',
            'rejection_reason' =>
                $validated['rejection_reason'],
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Koreksi absensi ditolak.',
            'data' => $attendanceCorrection,
        ]);
    }

    public function destroy(
        AttendanceCorrection $attendanceCorrection
    ): JsonResponse {
        if (
            $attendanceCorrection->approval_status !== 'pending'
        ) {
            return response()->json([
                'message' => 'Pengajuan yang sudah diproses tidak dapat dihapus.',
            ], 422);
        }

        if ($attendanceCorrection->attachment_path) {
            Storage::disk('public')->delete(
                $attendanceCorrection->attachment_path
            );
        }

        $attendanceCorrection->delete();

        return response()->json([
            'message' => 'Pengajuan koreksi berhasil dihapus.',
        ]);
    }
}