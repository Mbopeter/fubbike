<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Idempotent payment webhook/gateway event log (excludes raw card data).
 */
class PaymentTransaction extends Model
{
    protected $fillable = [
        'payment_id',
        'event_type',
        'provider_event_id',
        'amount',
        'status',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payload' => 'array',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
