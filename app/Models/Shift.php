<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'start_time',
        'end_time',
        'late_tolerance',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'late_tolerance' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}