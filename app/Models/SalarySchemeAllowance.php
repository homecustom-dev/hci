<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalarySchemeAllowance extends Model
{
    use HasFactory;

    protected $fillable = [
        'salary_scheme_id',
        'allowance_id',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function salaryScheme(): BelongsTo
    {
        return $this->belongsTo(SalaryScheme::class);
    }

    public function allowance(): BelongsTo
    {
        return $this->belongsTo(Allowance::class);
    }
}