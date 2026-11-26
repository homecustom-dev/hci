<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Employee;

class CashAdvance extends Model
{
    protected $table = 'cash_advances';

    protected $fillable = [
        'area_id',
        'employee_id',
        'request_number',
        'requested_by',
        'request_date',
        'amount',
        'purpose',
        'notes',
        'status',
        'approved_by',
        'approved_at',
        'approval_note',
        'rejection_reason',
        'disbursed_by',
        'disbursed_at',
        'settled_amount',
        'settled_at',
    ];

    protected $casts = [
        'request_date' => 'date',
        'approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'settled_at' => 'date',
        'amount' => 'decimal:2',
        'settled_amount' => 'decimal:2',
    ];

    // Karyawan yang mengajukan kasbon
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    // User yang mengajukan
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    // Owner atau Finance Pusat yang menyetujui
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Finance Area yang mencairkan
    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

public function transaction(): HasOne
{
    return $this->hasOne(
        FinanceTransaction::class,
        'cash_advance_id'
    );
}

}
