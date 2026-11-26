<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryScheme extends Model
{
    use HasFactory;

    protected $table = 'salary_schemes';

    protected $fillable = [
        'position_id',
        'employment_status',
        'basic_salary',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
    ];

    protected $appends = [
        'total_allowances',
        'total_salary',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function allowances(): HasMany
    {
        return $this->hasMany(
            SalarySchemeAllowance::class,
            'salary_scheme_id'
        );
    }

    public function getTotalAllowancesAttribute(): float
    {
        return (float) $this->allowances->sum('amount');
    }

    public function getTotalSalaryAttribute(): float
    {
        return (float) $this->basic_salary
            + $this->total_allowances;
    }
}