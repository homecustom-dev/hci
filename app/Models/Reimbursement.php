<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reimbursement extends Model
{
    protected $table = 'reimbursements';

    protected $fillable = [
        'area_id',
        'employee_id',
        'reimbursement_number',
        'requested_by',
        'expense_date',
        'title',
        'description',
        'amount',
        'receipt_path',
        'status',
        'approved_by',
        'approved_at',
        'approval_note',
        'rejection_reason',
        'paid_by',
        'paid_at',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    // Karyawan yang mengajukan rembesan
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

    // Finance Area yang membayar
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

public function transaction(): HasOne
{
    return $this->hasOne(
        FinanceTransaction::class,
        'reimbursement_id'
    );
}
}
