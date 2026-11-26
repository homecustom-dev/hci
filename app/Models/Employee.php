<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceRequest;


class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_number',
        'name',
        'email',
        'phone',
        'identity_number',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'position_id',
        'area_id',
        'branch_id',
        'join_date',
        'end_date',
        'employment_status',
        'photo_path',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'join_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

public function placementHistories(): HasMany
{
    return $this->hasMany(EmployeePlacementHistory::class);
}
    public function activePlacement()
{
    return $this->hasOne(EmployeePlacementHistory::class)
        ->whereNull('end_date')
        ->latestOfMany('start_date');
}
    public function positionHistories(): HasMany
{
    return $this->hasMany(
        EmployeePositionHistory::class,
        'employee_id'
    )->orderByDesc('start_date');
}

    public function salaryHistories(): HasMany
    {
        return $this->hasMany(EmployeeSalaryHistory::class);
    }

    public function latestSalary(): HasOne
    {
        return $this->hasOne(EmployeeSalaryHistory::class)
            ->ofMany('effective_date', 'max');
    }

    public function latestPlacement(): HasOne
    {
        return $this->hasOne(EmployeePlacementHistory::class)
            ->ofMany('start_date', 'max');
    }


    public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}
public function attendanceRecords(): HasMany
{
    return $this->hasMany(AttendanceRecord::class);
}
public function attendanceRequests(): HasMany
{
    return $this->hasMany(AttendanceRequest::class);
}
public function payrollItems(): HasMany
{
    return $this->hasMany(PayrollItem::class);
}

public function payrollDeductions(): HasMany
{
    return $this->hasMany(PayrollDeduction::class);
}

}
