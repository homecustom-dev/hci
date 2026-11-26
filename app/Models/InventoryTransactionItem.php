<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransactionItem extends Model
{
    protected $fillable = [
        'inventory_transaction_id',
        'product_id',
        'quantity',
        'unit_cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'inventory_transaction_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(
            InventoryTransaction::class,
            'inventory_transaction_id'
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(
            InventoryProduct::class,
            'product_id'
        );
    }
}