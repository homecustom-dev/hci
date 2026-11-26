<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryTransaction extends Model
{
protected $fillable = [
    'transaction_number',
    'type',
    'status',
    'source_location_id',
    'destination_location_id',
    'transaction_date',
    'reference_number',
    'notes',
    'created_by',
    'posted_by',
    'posted_at',
    'is_received',
    'received_by',
    'received_at',
    'is_opening_stock',
];

protected function casts(): array
{
    return [
        'transaction_date' => 'date',
        'posted_at' => 'datetime',
        'received_at' => 'datetime',
        'is_received' => 'boolean',
        'source_location_id' => 'integer',
        'destination_location_id' => 'integer',
        'created_by' => 'integer',
        'posted_by' => 'integer',
        'received_by' => 'integer',
                'is_opening_stock' => 'boolean',

    ];
}

    public function sourceLocation(): BelongsTo
    {
        return $this->belongsTo(
            InventoryLocation::class,
            'source_location_id'
        );
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(
            InventoryLocation::class,
            'destination_location_id'
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            InventoryTransactionItem::class,
            'inventory_transaction_id'
        );
    }

    public function receivedBy(): BelongsTo
{
    return $this->belongsTo(User::class, 'received_by');
}

}