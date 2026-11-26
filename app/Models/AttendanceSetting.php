<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = [
        'name',
        'work_start_time',
        'work_end_time',
        'check_in_start_time',
        'check_out_end_time',
        'late_tolerance_minutes',
        'require_gps',
        'require_face_verification',
        'allow_outside_geofence',
        'default_geofence_radius_meters',
    ];

    protected function casts(): array
    {
        return [
            'require_gps' => 'boolean',
            'require_face_verification' => 'boolean',
            'allow_outside_geofence' => 'boolean',
            'late_tolerance_minutes' => 'integer',
            'default_geofence_radius_meters' => 'integer',
        ];
    }
}
