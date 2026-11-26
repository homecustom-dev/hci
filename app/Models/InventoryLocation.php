<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLocation extends Model
{
    protected $fillable = [
        'location_type',
        'area_id',
        'branch_id',
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'area_id' => 'integer',
            'branch_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(
            InventoryStock::class,
            'inventory_location_id'
        );
    }

    public function outgoingTransactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'source_location_id'
        );
    }

    public function incomingTransactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'destination_location_id'
        );
    }
}
