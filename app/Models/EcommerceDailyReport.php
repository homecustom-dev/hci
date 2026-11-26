<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcommerceDailyReport extends Model
{
    protected $fillable = [
        'ecommerce_store_id',
        'report_date',
        'total_revenue',
        'ads_revenue',
        'ad_spend',
        'orders_count',
        'items_sold',
        'completed_orders',
        'cancelled_orders',
        'ad_impressions',
        'ad_clicks',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'total_revenue' => 'decimal:2',
            'ads_revenue' => 'decimal:2',
            'ad_spend' => 'decimal:2',
            'orders_count' => 'integer',
            'items_sold' => 'integer',
            'completed_orders' => 'integer',
            'cancelled_orders' => 'integer',
            'ad_impressions' => 'integer',
            'ad_clicks' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(
            EcommerceStore::class,
            'ecommerce_store_id'
        );
    }

    public function getRoasAttribute(): float
    {
        $spend = (float) $this->ad_spend;

        return $spend > 0
            ? round((float) $this->ads_revenue / $spend, 2)
            : 0;
    }

    public function getCtrAttribute(): float
    {
        $impressions = (int) $this->ad_impressions;

        return $impressions > 0
            ? round(((int) $this->ad_clicks / $impressions) * 100, 2)
            : 0;
    }
}