<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcommerceProductCategory extends Model
{
    protected $table = 'ecommerce_product_categories';

    protected $fillable = [
        'name',
        'code',
        'description',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(
            EcommerceProduct::class,
            'category_id'
        );
    }
    public function orderItems(): HasMany
    {
        return $this->hasMany(
            EcommerceOrderItem::class,
            'product_category_id'
        );
    }
}