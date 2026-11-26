<?php

namespace App\Models;
use App\Models\EcommerceOrderHistory;
use App\Models\EcommerceOrderActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcommerceOrder extends Model
{
    protected $fillable = [
        'order_number',
        'marketplace',
        'store_name',
        'customer_name',
        'customer_phone',
        'customer_address',
        'courier',
        'resi',
        'resi_pdf_path',
'resi_pdf_page',
        'order_status',
        'production_status',
        'notes',
        'ordered_at',
        'imported_at',

    ];

    protected $casts = [
        'ordered_at' => 'datetime',
        'imported_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(
            EcommerceOrderItem::class,
            'ecommerce_order_id'
        );
    }
/**
 * Order activity history
 */
public function histories(): HasMany
{
    return $this->hasMany(
        EcommerceOrderHistory::class,
        'ecommerce_order_id'
    )->latest();
}

/**
 * Create order activity history
 */
public function addHistory(
    int $activityTypeId,
    string $newStatus,
    ?string $previousStatus = null,
    ?string $description = null,
    ?string $cancelReason = null,
    ?string $cancelNote = null,
    ?int $itemId = null
): EcommerceOrderHistory {
    return $this->histories()->create([
        'ecommerce_order_item_id' => $itemId,
        'activity_type_id' => $activityTypeId,
        'user_id' => auth()->id(),
        'previous_status' => $previousStatus,
        'new_status' => $newStatus,
        'description' => $description,
        'cancel_reason' => $cancelReason,
        'cancel_note' => $cancelNote,
    ]);
}
}