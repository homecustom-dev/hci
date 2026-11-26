<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollSetting extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'value',
        'value_type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function getValue(
        string $code,
        float|int|null $default = null
    ): float {
        $setting = static::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$setting) {
            return (float) ($default ?? 0);
        }

        return (float) $setting->value;
    }

    public static function getValueByCode(
        string $code,
        float|int|null $default = null
    ): float {
        return static::getValue($code, $default);
    }
}