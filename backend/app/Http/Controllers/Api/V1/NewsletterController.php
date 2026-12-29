<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Handles storefront newsletter subscriptions securely with email validation
 * and idempotent upsert behavior.
 */
class NewsletterController extends ApiController
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'source' => ['nullable', 'string', 'max:60'],
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));

        $subscriber = NewsletterSubscriber::query()->updateOrCreate(
            ['email' => $normalizedEmail],
            [
                'status' => 'subscribed',
                'source' => $validated['source'] ?? 'footer',
                'subscribed_at' => now(),
            ]
        );

        return $this->success(
            data: [
                'email' => $subscriber->email,
                'status' => $subscriber->status,
            ],
            message: 'You are subscribed to ApexTrail stock alerts and offers.',
            status: 201
        );
    }
}
