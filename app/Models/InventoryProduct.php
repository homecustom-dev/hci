<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryProduct extends Model
{
    protected $table = 'inventory_products';

    protected $fillable = [
        'code',
        'name',
        'category',
        'description',
        'unit',
        'minimum_stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'minimum_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class, 'product_id');
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(
            InventoryTransactionItem::class,
            'product_id'
        );
    }
}
