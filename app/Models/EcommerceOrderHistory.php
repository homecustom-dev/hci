<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcommerceOrderHistory extends Model
{
    use HasFactory;

    protected $table = 'ecommerce_order_histories';

    protected $fillable = [
        'ecommerce_order_id',
        'ecommerce_order_item_id',
        'activity_type_id',
        'user_id',
        'previous_status',
        'new_status',
        'description',
        'cancel_reason',
        'cancel_note',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceOrder::class,
            'ecommerce_order_id'
        );
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceOrderItem::class,
            'ecommerce_order_item_id'
        );
    }

    public function activityType(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceOrderActivityType::class,
            'activity_type_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }
}