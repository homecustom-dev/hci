<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_record_id',
        'employee_id',
        'work_schedule_id',
        'attendance_date',
        'correction_type',
        'check_in_at',
        'check_out_at',
        'status',
        'location_type',
        'location_id',
        'reason',
        'attachment_path',
        'approval_status',
        'requested_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getCorrectionTypeLabelAttribute(): string
    {
        return match ($this->correction_type) {
            'manual' => 'Input Absensi Manual',
            'check_in' => 'Koreksi Check-In',
            'check_out' => 'Koreksi Check-Out',
            'change' => 'Perubahan Absensi',
            default => ucfirst($this->correction_type),
        };
    }

    public function getApprovalStatusLabelAttribute(): string
    {
        return match ($this->approval_status) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => ucfirst($this->approval_status),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'present' => 'Hadir',
            'late' => 'Terlambat',
            'izin' => 'Izin',
            'sick' => 'Sakit',
            'wfh' => 'WFH',
            'dinas' => 'Dinas',
            'cuti' => 'Cuti',
            'alpa' => 'Alpa',
            'holiday' => 'Libur',
            default => ucfirst($this->status),
        };
    }
}