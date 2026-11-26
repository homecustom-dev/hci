<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\InventoryProduct;

class InventoryStock extends Model
{
    protected $fillable = [
        'product_id',
        'inventory_location_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'inventory_location_id' => 'integer',
            'quantity' => 'integer',
        ];
    }

public function product()
{
    return $this->belongsTo(InventoryProduct::class, 'product_id');
}

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'inventory_location_id');
    }
}