# Payment & Order Management Architecture (`Step 13`)

This document describes the end-to-end payment gateway integration, server-side verification, signed webhook processing, stock lifecycle, customer order history, and administrator fulfillment/refund workflows for the ApexTrail (`funbikes-rebuild`) platform.

---

## 1. Payment & Webhook Flow

```mermaid
sequenceDiagram
    autonumber
    actor Customer
    participant UI as "Next.js Checkout / Receipt"
    participant API as "Laravel API (/api/v1)"
    participant PaySvc as "PaymentService & StripeGateway"
    participant Stripe as "Stripe PaymentIntents API"
    participant DB as "Relational DB (Orders, Payments, Inventory)"

    Customer->>UI: Place order on /checkout
    UI->>API: POST /api/v1/checkout (with idempotency_key)
    API->>DB: Reserve inventory (quantity_reserved += qty) & create Order (pending_payment)
    API-->>UI: 201 OrderResource (AT-YYYY-XXXXXX)

    Customer->>UI: Initiate payment on confirmation/order page
    UI->>API: POST /api/v1/orders/{orderNumber}/payments
    Note over API: Rejects raw PAN/CVV (prohibited rules)
    API->>PaySvc: initiatePayment(Order)
    PaySvc->>Stripe: POST /payment_intents (amount_pence from DB grand_total)
    PaySvc->>DB: Insert Payment (pending) & PaymentTransaction
    API-->>UI: provider_payment_id + client_secret

    Customer->>UI: Submit tokenized card method (pm_...)
    UI->>API: POST /api/v1/orders/{orderNumber}/payments/verify
    API->>PaySvc: verifyOrderPayment(Order, pm_token)
    PaySvc->>Stripe: Confirm token + GET /payment_intents/{id} (server truth)
    alt Gateway returns succeeded & amount_received matches
        PaySvc->>DB: DB::transaction() -> Order=paid, Payment=succeeded
        PaySvc->>DB: Inventory.quantity_reserved -= qty, quantity_on_hand -= qty, StockMovement(sale)
        API-->>UI: OrderResource (payment_status: paid)
    else Gateway returns requires_payment_method / declined
        PaySvc->>DB: Payment=failed, Order.payment_status=failed (keeps hold for retry)
        API-->>UI: Updated OrderResource allowing retry
    end

    Stripe->>API: POST /api/v1/webhooks/stripe (Stripe-Signature HMAC-SHA256)
    API->>PaySvc: verifyWebhookSignature() + check provider_event_id lock
    alt Duplicate provider_event_id
        API-->>Stripe: 200 OK (duplicate: true, processed: false)
    else First-time event
        PaySvc->>DB: Settle order/refund idempotently & log AuditLog
        API-->>Stripe: 200 OK (processed: true)
    end
```

---

## 2. Security Guarantees

1. **Zero Raw Card Handling:** `InitiatePaymentRequest` and `VerifyPaymentRequest` explicitly prohibit `card_number`, `pan`, `cvv`, `cvc`, `expiry`, `card_expiry`, and `card` parameters (`HTTP 422`). Only tokenized `pm_...` references or Stripe `client_secret` flows are accepted.
2. **Never Trust Frontend Confirmation:** `VerifyPaymentRequest` rejects client-submitted `status`, `payment_status`, `paid`, or `amount`. `PaymentService::verifyOrderPayment()` always calls `StripeGateway::retrievePaymentIntent()` directly against the gateway and checks `amount_received >= expected_pence` and currency `GBP`.
3. **Signed Webhook Verification (`StripeGateway::verifyWebhookSignature`):**
   - Extracts `t` (Unix timestamp) and `v1` HMAC signatures from the `Stripe-Signature` header.
   - Rejects replayed payloads older than `STRIPE_WEBHOOK_TOLERANCE` (default 300s).
   - Verifies `hash_hmac('sha256', "{$t}.{$rawPayload}", $webhookSecret)` using timing-safe `hash_equals()`.
4. **Idempotency:**
   - Initiating payment twice for an unpaid order reuses the open `pending`/`requires_action` `Payment` when the total matches.
   - `payment_transactions.provider_event_id` carries a `UNIQUE` constraint and `processStripeWebhook()` checks it inside `DB::transaction()` with `lockForUpdate()`, making duplicate notifications no-ops.
5. **Authorization & RBAC:**
   - Public order confirmation and payment endpoints authorize either the authenticated order owner (`user_id === $user->id`), an admin, or matching guest `?email=` comparison.
   - Customer order history (`/api/v1/account/orders*`) requires `auth:sanctum` and strict user ownership.
   - Admin fulfillment, refunds, and payment monitoring (`/api/v1/admin/orders*`, `/api/v1/admin/payments`) enforce `admin.access` + `permission:orders.manage`, `permission:orders.refund`, and `permission:payments.view`.

---

## 3. Stock Lifecycle Across Order States

| Order Event | `quantity_reserved` | `quantity_on_hand` | `availableQuantity()` | `StockMovement.movement_type` |
| --- | --- | --- | --- | --- |
| Order placed (`pending_payment`) | `+qty` | unchanged | `-qty` | `reservation` |
| Payment verified (`paid`) | `-qty` | `-qty` | unchanged (remains committed) | `sale` |
| Payment failed (`failed`) | unchanged | unchanged | unchanged (kept for customer retry) | *(audit + payment_transaction logged)* |
| Unpaid order cancelled (`cancelled`) | `-qty` | unchanged | `+qty` | `release` |
| Full refund with restock (`refunded`) | unchanged | `+qty` | `+qty` | `return` |

---

## 4. Verification Commands

Backend formatting & automated test suite:

```powershell
cd funbikes-rebuild\backend
php vendor/bin/pint --test
php artisan migrate:fresh --seed --force
php artisan test
```

Frontend checks & Playwright end-to-end tests:

```powershell
cd funbikes-rebuild\frontend
npm.cmd run lint
npx.cmd tsc --noEmit
npm.cmd run build
npx.cmd playwright test --reporter=list
```
