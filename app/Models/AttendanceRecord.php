<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'work_schedule_id',

        'attendance_date',

        'location_type',
        'location_id',

        'check_in_at',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_accuracy_meters',
        'check_in_distance_meters',
        'check_in_photo_path',

        'check_out_at',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_accuracy_meters',
        'check_out_distance_meters',
        'check_out_photo_path',

        'status',
        'has_doctor_note',
        'notes',

        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'attendance_date' => 'date',

        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',

        'check_in_latitude' => 'decimal:7',
        'check_in_longitude' => 'decimal:7',
        'check_in_accuracy_meters' => 'decimal:2',

        'check_out_latitude' => 'decimal:7',
        'check_out_longitude' => 'decimal:7',
        'check_out_accuracy_meters' => 'decimal:2',
    'has_doctor_note' => 'boolean',

        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class
        );
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(
            WorkSchedule::class
        );
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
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