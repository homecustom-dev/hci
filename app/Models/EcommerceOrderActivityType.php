<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcommerceOrderActivityType extends Model
{
    use HasFactory;

    protected $table = 'ecommerce_order_activity_types';

    protected $fillable = [
        'code',
        'activity',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'code' => 'integer',
        'is_active' => 'boolean',
    ];

    public function histories(): HasMany
    {
        return $this->hasMany(
            EcommerceOrderHistory::class,
            'activity_type_id'
        );
    }
}