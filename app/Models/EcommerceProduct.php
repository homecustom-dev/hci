<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcommerceProduct extends Model
{
    protected $table = 'ecommerce_products';

    protected $fillable = [
        'category_id',
        'store_id',
        'marketplace',
        'name',
        'sku',
        'description',
        'status',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'store_id' => 'integer',
        'status' => 'boolean',
    ];

    /**
     * Relasi ke Master Kategori Produk
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceProductCategory::class,
            'category_id'
        );
    }

    /**
     * Relasi ke Item Pesanan
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(
            EcommerceOrderItem::class,
            'product_id'
        );
    }
}
