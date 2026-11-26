<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class PayrollPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'period_start',
        'period_end',
        'payroll_date',
        'status',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'payroll_date' => 'date',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'processing' => 'Sedang Diproses',
            'completed' => 'Selesai',
            'locked' => 'Dikunci',
            default => ucfirst($this->status),
        };
    }
    public function items(): HasMany
{
    return $this->hasMany(PayrollItem::class);
}
public function deductions(): HasMany
{
    return $this->hasMany(PayrollDeduction::class);
}
}