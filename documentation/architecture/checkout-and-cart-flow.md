# Shopping Cart & Checkout Architecture (`Step 12`)

This document explains how the ApexTrail (`funbikes-rebuild`) shopping cart and checkout workflow operates across Next.js (`frontend/`) and Laravel (`backend/`), focusing on database persistence, server-authoritative pricing, inventory locking, and duplicate-order prevention.

---

## 1. End-to-End Checkout Sequence

```mermaid
sequenceDiagram
    autonumber
    actor Customer
    participant Next as "Next.js App Router (CartContext / CheckoutClient)"
    participant API as "Laravel REST API (/api/v1)"
    participant Calc as "PricingCalculatorService (Integer Pence)"
    participant DB as "Relational DB (Carts, Inventory, Orders)"

    Customer->>Next: Click "Add to Basket" (product_variant_id, quantity)
    Next->>API: POST /api/v1/cart/items (with cookie + X-Cart-Token)
    API->>DB: Resolve/create Cart by user_id or guest_token
    API->>DB: Validate active variant + stock ceiling
    API->>Calc: Recalculate subtotal, coupon discount, VAT (20%)
    API-->>Next: HTTP 200 ServerCart JSON + Set-Cookie apextrail_cart_token

    Customer->>Next: Open /cart, apply promo code "TRAIL10DEMO"
    Next->>API: POST /api/v1/cart/coupon { code: "TRAIL10DEMO" }
    API->>DB: Validate coupon window, active flag, max_uses, min_order_amount
    API->>Calc: Compute discount_pence (never trusted from client)
    API-->>Next: Updated ServerCart JSON

    Customer->>Next: Navigate to /checkout & choose delivery method
    Next->>API: POST /api/v1/checkout/calculate { shipping_method_id }
    API->>Calc: Compute shipping (base_rate vs free_threshold) + VAT + grand_total
    Note over API,Calc: Blocks "parcel" carrier if cart contains a vehicle
    API-->>Next: CheckoutQuote JSON (or HTTP 422 Alert)

    Customer->>Next: Submit form ("Place Order") with UUID idempotency_key
    Next->>API: POST /api/v1/checkout (throttle:strict + PlaceOrderRequest)
    API->>DB: DB::transaction()
    API->>DB: Check existing Order by idempotency_key (lockForUpdate)
    API->>DB: Lock Inventory rows (lockForUpdate) & verify stock
    API->>DB: Create Order + immutable OrderItem snapshots
    API->>DB: Increment Inventory.quantity_reserved & write StockMovement + AuditLog
    API->>DB: Clear CartItems & detach Coupon
    API-->>Next: HTTP 201 OrderResource (AT-YYYY-XXXXXX)
    Next->>Customer: Redirect to /checkout/confirmation/{order_number}
```

---

## 2. Core Components & Responsibilities

### A. Persistent Shopping Cart (`CartService`, `CartController`, `CartContext`)
- **Dual-Mode Cart Resolution:**
  - **Authenticated customers:** `CartService::resolveCart()` resolves the active `carts` row owned by `user_id`.
  - **Guests:** If no user is authenticated, `CartService` looks up a `guest_token` from the HTTP-only cookie (`apextrail_cart_token`) or the `X-Cart-Token` request header (stored by `frontend/src/lib/commerce-api.ts` in `localStorage` under `apextrail_cart_token_v1` for cross-origin SPA compatibility).
- **Cart Merge on Sign-In:** Authenticated users can call `POST /api/v1/cart/merge` to fold guest `cart_items` into their account cart without losing saved quantities.
- **Unavailable Item & Stock Handling:**
  - `AddToCartRequest` and `UpdateCartItemRequest` enforce integer bounds (`min: 1`, `max: 99`).
  - Updating quantity to `<= 0` cleanly removes the line item, or rejecting invalid excess stock returns HTTP `422`.
  - Every `GET /api/v1/cart` re-evaluates each `CartItem` against live `Product.status`, `ProductVariant.is_active`, and `Inventory.availableQuantity()`. If stock falls below the requested quantity after an item was added, `is_available: false` and `unavailable_reason` are returned so the frontend displays a `Stock Update Required` warning and disables `Proceed to Checkout`.

### B. Server-Authoritative Pricing (`PricingCalculatorService`)
- **Zero Client Price Trust:** The frontend never submits prices, coupon amounts, tax rates, or order totals. Both `/api/v1/cart` and `/api/v1/checkout*` accept only identifiers (`product_variant_id`, `shipping_method_id`, `code`, `quantity`).
- **Integer-Pence Arithmetic:** `PricingCalculatorService` converts database `DECIMAL(10,2)` amounts into integer pence (`toPence()` / `fromPence()`) to prevent IEEE-754 floating-point rounding drift.
- **Calculation Rules:**
  1. `subtotal_pence`: Sum of active `resolveActivePrice($variant)['effective_price'] * quantity` across available cart items.
  2. `discount_pence`: Calculated by `calculateCouponDiscountPence()` after verifying `is_active`, `starts_at`/`ends_at` window, `used_count < max_uses`, and `min_order_amount`.
  3. `shipping_pence`: Equals `0` when `shippingMethod.free_threshold !== null` and `(subtotal - discount) >= free_threshold`; otherwise `shippingMethod.base_rate`.
  4. `tax_pence`: Extracts included 20% UK VAT from VAT-inclusive retail totals using `round((grand_total_pence * 20) / 120)`.

### C. Shipping Rules & Order Placement (`CheckoutService`, `CheckoutController`)
- **Vehicle Freight Guard:** Before returning a quote (`calculateQuote`) or placing an order (`placeOrder`), `CheckoutService` checks `contains_vehicle`. Any cart containing a `product_type === 'vehicle'` item is blocked from using a `'parcel'` shipping method (`HTTP 422`), requiring Palletized Vehicle Delivery or Showroom Collection.
- **Idempotency & Duplicate Prevention:**
  - `CheckoutClient.tsx` generates a per-attempt UUID (`crypto.randomUUID()`) stored in state and refreshed only if the cart fingerprint changes.
  - `orders.idempotency_key` carries a unique database index (`2026_01_01_000009_add_idempotency_key_to_orders_table.php`).
  - Submitting the same `idempotency_key` twice returns the existing `OrderResource` (`HTTP 200`) rather than creating a second order or double-reserving stock.
- **ACID Transaction & Pessimistic Locking:**
  - `CheckoutService::placeOrder()` executes inside `DB::transaction()`.
  - Each `Inventory` row (and `Coupon` row if applied) is locked with `->lockForUpdate()` to eliminate race conditions between concurrent buyers.
  - Stock is reserved immediately via `Inventory::increment('quantity_reserved', ...)` alongside an immutable `StockMovement` record (`movement_type: 'reservation'`) and `AuditLogService` entry (`order.placed`).
  - `OrderItem` rows store point-in-time snapshots (`product_name`, `variant_name`, `sku`, `unit_price`, `line_total`) and `Order` stores `shipping_address_snapshot` / `billing_address_snapshot` so future catalog or address edits never alter historical orders.

### D. Order Confirmation Privacy (`CheckoutController::showOrder`)
- `GET /api/v1/orders/{orderNumber}` authorizes access only to the authenticated owner (`$order->user_id === $user->id`), an admin user, or a guest providing the matching `?email=` query parameter (strict case-insensitive comparison), returning `403` otherwise.

---

## 3. Verification Commands

Run backend tests (`BypassSandbox: true` on Windows due to AppContainer file ACL restrictions on `vendor/` and `storage/`):

```powershell
cd funbikes-rebuild\backend
php artisan migrate:fresh --seed --force
php artisan test
```

Run frontend static checks:

```powershell
cd funbikes-rebuild\frontend
npm.cmd run lint
npx.cmd tsc --noEmit
npm.cmd run build
```

Run full-stack Playwright E2E suite (requires backend on `127.0.0.1:8000` and built Next.js frontend on `localhost:3000`):

```powershell
cd funbikes-rebuild\frontend
npx.cmd playwright test tests/e2e/cart-and-checkout.spec.ts
```

