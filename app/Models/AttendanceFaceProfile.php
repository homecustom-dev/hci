<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceFaceProfile extends Model
{
protected $fillable = [
    'employee_id',
    'reference_photo_path',
    'face_embedding',
    'enrolled_at',
    'is_active',
    'consented_at',
    'consent_version',
];

    protected $hidden = [
        'face_embedding',
        'reference_photo_path',
    ];

protected function casts(): array
{
    return [
        'face_embedding' => 'encrypted:array',
        'enrolled_at' => 'datetime',
        'consented_at' => 'datetime',
        'is_active' => 'boolean',
    ];
}

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
