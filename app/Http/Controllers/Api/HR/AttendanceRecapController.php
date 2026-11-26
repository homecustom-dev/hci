<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceRecapController extends Controller
{
    /**
     * Rekap absensi per karyawan.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'area_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'status' => [
                'nullable',
                'in:present,late,izin,sick,wfh,dinas,cuti,alpa,holiday',
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $startDate = $validated['start_date'] ?? now()->startOfMonth()->toDateString();
        $endDate = $validated['end_date'] ?? now()->endOfMonth()->toDateString();

        $query = AttendanceRecord::query()
            ->with([
                'employee.position',
                'employee.area',
                'employee.branch',
            ])
            ->whereBetween('attendance_date', [
                $startDate,
                $endDate,
            ]);

        if (!empty($validated['employee_id'])) {
            $query->where('employee_id', $validated['employee_id']);
        }

        if (!empty($validated['area_id'])) {
            $query->whereHas('employee', function ($q) use ($validated) {
                $q->where('area_id', $validated['area_id']);
            });
        }

        if (!empty($validated['branch_id'])) {
            $query->whereHas('employee', function ($q) use ($validated) {
                $q->where('branch_id', $validated['branch_id']);
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where(function ($employeeQuery) use ($search) {
                    $employeeQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere(
                            'employee_number',
                            'like',
                            "%{$search}%"
                        );
                });
            });
        }

        $records = $query
            ->orderBy('attendance_date')
            ->orderBy('employee_id')
            ->get();

        /*
         * Statistik keseluruhan periode.
         */
        $stats = [
            'total_records' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'late' => $records->where('status', 'late')->count(),
            'izin' => $records->where('status', 'izin')->count(),
            'sick' => $records->where('status', 'sick')->count(),
            'wfh' => $records->where('status', 'wfh')->count(),
            'dinas' => $records->where('status', 'dinas')->count(),
            'cuti' => $records->where('status', 'cuti')->count(),
            'alpa' => $records->where('status', 'alpa')->count(),
            'holiday' => $records->where('status', 'holiday')->count(),
        ];

        /*
         * Rekap per karyawan.
         */
        $grouped = $records->groupBy('employee_id');

        $recap = $grouped->map(function ($employeeRecords) {
            $employee = $employeeRecords->first()->employee;

            return [
                'employee_id' => $employee?->id,
                'employee_number' => $employee?->employee_number,
                'employee_name' => $employee?->name,

                'position' => $employee?->position?->name,

                'area' => $employee?->area?->name,
                'area_id' => $employee?->area_id,

                'branch' => $employee?->branch?->name,
                'branch_id' => $employee?->branch_id,

                'present' => $employeeRecords
                    ->where('status', 'present')
                    ->count(),

                'late' => $employeeRecords
                    ->where('status', 'late')
                    ->count(),

                'izin' => $employeeRecords
                    ->where('status', 'izin')
                    ->count(),

                'sick' => $employeeRecords
                    ->where('status', 'sick')
                    ->count(),

                'wfh' => $employeeRecords
                    ->where('status', 'wfh')
                    ->count(),

                'dinas' => $employeeRecords
                    ->where('status', 'dinas')
                    ->count(),

                'cuti' => $employeeRecords
                    ->where('status', 'cuti')
                    ->count(),

                'alpa' => $employeeRecords
                    ->where('status', 'alpa')
                    ->count(),

                'holiday' => $employeeRecords
                    ->where('status', 'holiday')
                    ->count(),

                'total' => $employeeRecords->count(),
            ];
        })->values();

        return response()->json([
            'message' => 'Rekap absensi berhasil dimuat.',
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'stats' => $stats,
            'data' => $recap,
        ]);
    }

    /**
     * Detail absensi seorang karyawan dalam periode tertentu.
     */
    public function employeeDetail(
        Request $request,
        Employee $employee
    ): JsonResponse {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $startDate = $validated['start_date']
            ?? now()->startOfMonth()->toDateString();

        $endDate = $validated['end_date']
            ?? now()->endOfMonth()->toDateString();

        $records = AttendanceRecord::query()
            ->with([
                'workSchedule.shift',
            ])
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [
                $startDate,
                $endDate,
            ])
            ->orderBy('attendance_date')
            ->get();

        $employee->load([
            'position',
            'area',
            'branch',
        ]);

        return response()->json([
            'message' => 'Detail rekap absensi berhasil dimuat.',
            'employee' => $employee,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'summary' => [
                'total' => $records->count(),
                'present' => $records->where('status', 'present')->count(),
                'late' => $records->where('status', 'late')->count(),
                'izin' => $records->where('status', 'izin')->count(),
                'sick' => $records->where('status', 'sick')->count(),
                'wfh' => $records->where('status', 'wfh')->count(),
                'dinas' => $records->where('status', 'dinas')->count(),
                'cuti' => $records->where('status', 'cuti')->count(),
                'alpa' => $records->where('status', 'alpa')->count(),
                'holiday' => $records->where('status', 'holiday')->count(),
            ],
            'data' => $records,
        ]);
    }
}