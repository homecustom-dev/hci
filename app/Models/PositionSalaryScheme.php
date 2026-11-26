<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PositionSalaryScheme extends Model
{
    protected $fillable = [
        'position_id',
        'employment_status',
        'basic_salary',
        'position_allowance',
        'transport_allowance',
        'phone_allowance',
    ];

    protected function casts(): array
    {
        return [
            'position_id' => 'integer',
            'basic_salary' => 'decimal:2',
            'position_allowance' => 'decimal:2',
            'transport_allowance' => 'decimal:2',
            'phone_allowance' => 'decimal:2',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
