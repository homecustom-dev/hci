<?php

namespace App\Models;
use App\Models\InventoryProduct;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustmentItem extends Model
{
    protected $fillable = [
        'stock_adjustment_id',
        'product_id',
        'system_quantity',
        'physical_quantity',
        'difference',
    ];

    protected function casts(): array
    {
        return [
            'stock_adjustment_id' => 'integer',
            'product_id' => 'integer',
            'system_quantity' => 'integer',
            'physical_quantity' => 'integer',
            'difference' => 'integer',
        ];
    }

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(
            StockAdjustment::class,
            'stock_adjustment_id'
        );
    }

    public function product(): BelongsTo
{
    return $this->belongsTo(InventoryProduct::class, 'product_id');
}
}