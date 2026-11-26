<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcommerceOrderItemDesign extends Model
{
    protected $fillable = [
        'ecommerce_order_item_id',
        'design_number',
                'design_qty',
        'design_image_path',
        'pin_size_mm',
        'design_data',
        'status',
        'saved_at',
    ];

    protected $casts = [
        'ecommerce_order_item_id' => 'integer',
        'design_number' => 'integer',
                'design_qty' => 'integer',
        'pin_size_mm' => 'integer',
        'design_data' => 'array',
        'saved_at' => 'datetime',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceOrderItem::class,
            'ecommerce_order_item_id'
        );
    }
}