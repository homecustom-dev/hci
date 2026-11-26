<?php

namespace App\Services\Payroll;

use App\Models\AttendanceRecord;
use App\Models\PayrollDeduction;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\PayrollSetting;
use Illuminate\Support\Facades\DB;

class AttendanceDeductionService
{
    public function generate(PayrollPeriod $payrollPeriod): array
    {
        $created = 0;
        $skipped = 0;
        $totalAmount = 0;

        $workingDays = PayrollSetting::getValue(
            'WORKING_DAYS',
            26
        );

        $lateDeduction = PayrollSetting::getValue(
            'LATE_DEDUCTION',
            5000
        );

        $permissionPercent = PayrollSetting::getValue(
            'PERMISSION_DEDUCTION',
            100
        );

        $sickWithoutDoctorPercent = PayrollSetting::getValue(
            'SICK_WITHOUT_DOCTOR',
            100
        );

        $sickWithDoctorPercent = PayrollSetting::getValue(
            'SICK_WITH_DOCTOR',
            50
        );

        $absentDeductionPercent = PayrollSetting::getValue(
            'ABSENT_DEDUCTION',
            100
        );

        $absentPenalty = PayrollSetting::getValue(
            'ABSENT_PENALTY',
            25000
        );

        $records = AttendanceRecord::query()
            ->with([
                'employee',
                'workSchedule.shift',
            ])
            ->whereBetween('attendance_date', [
                $payrollPeriod->period_start,
                $payrollPeriod->period_end,
            ])
            ->whereIn('status', [
                'late',
                'izin',
                'sick',
                'alpa',
            ])
            ->get();

        foreach ($records as $record) {
            if (!$record->employee) {
                continue;
            }

            $payrollItem = PayrollItem::query()
                ->where('payroll_period_id', $payrollPeriod->id)
                ->where('employee_id', $record->employee_id)
                ->first();

            if (!$payrollItem) {
                continue;
            }

            $code = 'ABS-' . $record->id;

            $alreadyExists = PayrollDeduction::query()
                ->where('payroll_period_id', $payrollPeriod->id)
                ->where('employee_id', $record->employee_id)
                ->where('code', $code)
                ->exists();

            if ($alreadyExists) {
                $skipped++;
                continue;
            }

            $grossSalary = (float) $payrollItem->gross_salary;

            $dailySalary = $workingDays > 0
                ? $grossSalary / $workingDays
                : 0;

            $amount = 0;
            $name = '';

            switch ($record->status) {
                case 'late':
                    $amount = $lateDeduction;
                    $name = 'Potongan terlambat';
                    break;

                case 'izin':
                    $amount = $dailySalary *
                        ($permissionPercent / 100);

                    $name = 'Potongan izin';
                    break;

                case 'sick':
                    $hasDoctorNote = $this->hasDoctorNote(
                        $record
                    );

                    $percentage = $hasDoctorNote
                        ? $sickWithDoctorPercent
                        : $sickWithoutDoctorPercent;

                    $amount = $dailySalary *
                        ($percentage / 100);

                    $name = $hasDoctorNote
                        ? 'Potongan sakit dengan surat dokter'
                        : 'Potongan sakit tanpa surat dokter';

                    break;

                case 'alpa':
                    $amount = (
                        $dailySalary *
                        ($absentDeductionPercent / 100)
                    ) + $absentPenalty;

                    $name = 'Potongan alpa + denda';
                    break;
            }

            if ($amount <= 0) {
                continue;
            }

            DB::transaction(function () use (
                $record,
                $payrollPeriod,
                $code,
                $name,
                $amount
            ) {
                PayrollDeduction::create([
                    'payroll_period_id' => $payrollPeriod->id,
                    'employee_id' => $record->employee_id,
                    'type' => 'absensi',
                    'code' => $code,
                    'name' => $name,
                    'amount' => $amount,
                    'description' =>
                        'Potongan otomatis berdasarkan data absensi tanggal ' .
                        $record->attendance_date,
                    'status' => 'pending',
                    'created_by' => auth()->id(),
                ]);
            });

            $created++;
            $totalAmount += $amount;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'total_amount' => $totalAmount,
        ];
    }

    protected function hasDoctorNote(
        AttendanceRecord $record
    ): bool {
        /*
         * Surat dokter berasal dari AttendanceRequest,
         * bukan dari AttendanceRecord.
         *
         * Kita cari pengajuan sakit yang sudah approved
         * untuk employee dan tanggal yang sama.
         */

        $request = $record->employee
            ->attendanceRequests()
            ->whereDate(
                'request_date',
                $record->attendance_date
            )
            ->where('type', 'sick')
            ->where('status', 'approved')
            ->latest()
            ->first();

        if (!$request) {
            return false;
        }

        return !empty($request->doctor_note_path);
    }
}