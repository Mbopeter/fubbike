<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Available delivery option (parcel, palletized vehicle freight, or showroom collection).
 */
class ShippingMethod extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'carrier_type',
        'base_rate',
        'free_threshold',
        'estimated_days_min',
        'estimated_days_max',
        'requires_signature',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_rate' => 'decimal:2',
            'free_threshold' => 'decimal:2',
            'estimated_days_min' => 'integer',
            'estimated_days_max' => 'integer',
            'requires_signature' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
