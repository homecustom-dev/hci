<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcommerceOrderItem extends Model
{
    protected $fillable = [
        'ecommerce_order_id',
        'product_id',
        'product_category_id',
        'product_name',
        'product_sku',
        'qty',
        'price',
        'total_price',
        'design_status',
        'production_status',
        'notes',

        'design_image_path',
        'pin_size_mm',
        'design_data',
        'designed_at',
    ];

    protected $casts = [
        'ecommerce_order_id' => 'integer',
        'product_id' => 'integer',
        'product_category_id' => 'integer',
        'qty' => 'integer',
        'price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'pin_size_mm' => 'integer',
        'design_data' => 'array',
        'designed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceOrder::class,
            'ecommerce_order_id'
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceProduct::class,
            'product_id'
        );
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceProductCategory::class,
            'product_category_id'
        );
    }

    /**
     * Satu item pesanan dapat memiliki banyak desain PIN.
     */
    public function designs(): HasMany
    {
        return $this->hasMany(
            EcommerceOrderItemDesign::class,
            'ecommerce_order_item_id'
        )->orderBy('design_number');
    }
}
