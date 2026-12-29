<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a customer email subscribed to storefront marketing updates.
 */
class NewsletterSubscriber extends Model
{
    protected $fillable = [
        'email',
        'status',
        'source',
        'subscribed_at',
    ];

    protected function casts(): array
    {
        return [
            'subscribed_at' => 'datetime',
        ];
    }
}
