# 03 — User Journeys & System Flow Diagrams

This document illustrates the core end-to-end user journeys and backend/frontend interactions required for the **ApexTrail** reconstruction, with detailed inline explanations for every diagram.

---

## 1. Vehicle Discovery & Measurement-Suitability Journey

**Purpose:** Unlike standard apparel e-commerce, buying a petrol or electric off-road vehicle requires verifying **engine/motor class**, **physical rider dimensions** (seat height, leg reach, weight limit), **assembly expectations**, and **stock/pre-order state** before adding to cart.

```mermaid
flowchart TD
    %% Entry points from homepage, mega menu, or search
    A["Visitor lands on Homepage or Search"] --> B{"Browsing Vehicles or Deals?"}
    B -- "Category / Mega Menu" --> C["Category Page (e.g., Dirt & Pit Bikes)"]
    B -- "Clearance" --> D["Warehouse Deals (Shows Condition Notes)"]
    B -- "Keyword / SKU" --> E["Search Results Page"]

    %% Narrowing down via URL-synced filters
    C --> F["Apply Faceted Filters (Power Type, Brand, Price, Stock)"]
    D --> F
    E --> F

    %% Product evaluation on PDP
    F --> G["Open Product Detail Page (PDP)"]
    G --> H["Inspect Gallery, Specs & Rider Suitability Guide"]
    H --> I{"Select Variant (Color / Engine / Battery)"}
    I --> J{"Check Stock Availability"}

    J -- "In Stock or Pre-Order Allowed" --> K["Select Quantity & Click Add to Cart"]
    J -- "Out of Stock" --> L["Disable Add to Cart / Offer Wishlist Save"]

    K --> M["POST /api/v1/cart/items (Server Validates Variant & Stock)"]
    M --> N["Open Mini-Cart Drawer with Server-Calculated Subtotal"]
```

### Step-by-Step Walkthrough
1. **Multi-Channel Discovery:** Shoppers enter via Mega Menu department links, Search Autocomplete, or dedicated `Sale` / `Warehouse Deals` landing pages.
2. **Shareable Filtering:** Selecting filters (`?power=electric&min_price=300&sort=price_asc`) updates URL search parameters and queries `GET /api/v1/products`.
3. **Suitability & Variant Validation:** On the PDP, selecting a variant dynamically resolves its specific `product_variant_id`, SKU, image, `prices` row, and `inventory` balance.
4. **Authoritative Cart Addition:** Even if the UI shows "In Stock", `POST /api/v1/cart/items` re-verifies `quantity_on_hand - quantity_reserved` (or `allow_preorder`) on the Laravel backend before mutating `cart_items`.

---

## 2. Nested Spare-Parts Compatibility Journey

**Purpose:** Customers repairing a pit bike, quad, or scooter often know their **vehicle model** or **mechanical system** (e.g., Brakes, Engines, Electrical) rather than a part SKU. The system must support both **3-level taxonomy browsing** and **vehicle-model compatibility filtering**.

```mermaid
flowchart LR
    %% Users can enter either by mechanical system or by vehicle model
    A["Customer Needs Replacement Part"] --> B{"Entry Method"}

    B -- "By Mechanical Group" --> C["Mega Menu: Spare Parts -> Group (e.g., Brakes) -> Subtype (e.g., Pads)"]
    B -- "By Vehicle Model" --> D["Spare Parts Hub: Select Vehicle Model"]
    B -- "Direct Part Search" --> E["Header Search (Part Name or SKU)"]

    C --> F["GET /api/v1/products?category=brake-pads"]
    D --> G["GET /api/v1/products?compatible_with=apex-125-pit"]
    E --> H["GET /api/v1/products?q=brake+pads"]

    F --> I["Optional Cross-Filter by Vehicle Model"]
    G --> I
    H --> I

    I --> J["Open Part PDP -> Verify 'Fits These Vehicles' & Specs"]
    J --> K["Add Compatible Variant to Cart"]
```

### Key Architectural Notes
- **3-Level Category Self-Join:** `categories.parent_id` models `Spare Parts (L1) -> Brakes (L2) -> Brake Pads (L3)` cleanly without rigid separate tables per depth.
- **Fitment Junction (`product_compatibilities`):** Links `vehicle_product_id` to `part_product_id` with `fitment_notes` (e.g., `"Front caliper only — 2024+ models"`), enabling two-way discovery: vehicle PDPs list compatible spare parts, and spare-part PDPs list compatible vehicles.

---

## 3. Guest Cart, Login Merge & Transactional Checkout Sequence

**Purpose:** Ensure zero price tampering, zero overselling during concurrent checkouts, and deterministic order settlement via server-verified Stripe webhooks.

```mermaid
sequenceDiagram
    autonumber
    actor Customer
    participant Next as "Next.js Frontend"
    participant API as "Laravel API (/api/v1)"
    participant DB as "MySQL 8 (InnoDB)"
    participant Stripe as "Stripe API & Webhooks"

    %% Phase A: Guest Cart & Optional Login Merge
    Customer->>Next: Add items & open /checkout
    Next->>API: POST /api/v1/cart/items (with guest_token cookie)
    API->>DB: Verify variant active & stock available
    API-->>Next: Server-computed CartResource (prices from DB)

    opt Customer logs in before paying
        Customer->>Next: Submit /login credentials
        Next->>API: GET /sanctum/csrf-cookie & POST /api/v1/auth/login
        API-->>Next: Sanctum HTTP-only session cookie
        Next->>API: POST /api/v1/cart/merge (guest_token -> user_id)
        API->>DB: Merge cart_items inside DB transaction
    end

    %% Phase B: Server Quote & Transactional Order Creation
    Customer->>Next: Select shipping address & delivery method
    Next->>API: POST /api/v1/checkout/calculate
    API->>DB: Read cart, coupon, shipping_methods, prices
    API-->>Next: Authoritative subtotal, discount, shipping, tax, grand_total

    Customer->>Next: Click "Pay & Place Order"
    Next->>API: POST /api/v1/checkout (address, shipping_method_id)

    Note over API,DB: Critical Transaction Boundary (ACID)
    API->>DB: BEGIN TRANSACTION
    API->>DB: SELECT inventory FOR UPDATE (row lock on each variant)
    alt Insufficient Stock
        API->>DB: ROLLBACK
        API-->>Next: 422 Unprocessable Entity (stock error)
    else Stock Available
        API->>DB: Increment quantity_reserved & log stock_movements (reservation)
        API->>DB: Insert orders (status=pending_payment) & order_items snapshots
        API->>Stripe: Create PaymentIntent (amount = server grand_total)
        API->>DB: Insert payments (status=pending, provider_payment_id)
        API->>DB: COMMIT
        API-->>Next: Return order_number + Stripe client_secret
    end

    %% Phase C: Payment Confirmation & Idempotent Webhook
    Next->>Stripe: confirmPayment(client_secret) in browser
    Stripe-->>Next: Redirect to /checkout/confirmation/{orderNumber}
    Stripe->>API: POST /api/v1/webhooks/stripe (signed payload)
    API->>API: Verify Stripe-Signature HMAC
    API->>DB: BEGIN TRANSACTION (check provider_event_id idempotency)
    API->>DB: Insert payment_transactions, mark payment=succeeded, order=paid
    API->>DB: Convert reserved stock -> deduct quantity_on_hand + log sale movement
    API->>DB: Clear user/guest cart & COMMIT
```

### Critical Security & Integrity Controls Explained
1. **Price & Total Authority:** Next.js never sends item prices, discount amounts, or totals to `/checkout`. Laravel reads active `prices`, `coupons`, and `shipping_methods` directly from MySQL.
2. **Row-Level Locking (`FOR UPDATE`):** Prevents two customers from purchasing the last unit of a dirt bike simultaneously.
3. **Idempotent Webhooks:** `payment_transactions.provider_event_id` has a `UNIQUE` constraint so retried Stripe webhook deliveries cannot double-deduct stock or duplicate transaction logs.

---

## 4. Customer Account, Tracking & Support Journey

```mermaid
flowchart TD
    A["Customer Visits /account or /orders/track"] --> B{"Authenticated?"}
    B -- "No (Guest)" --> C["/orders/track: Enter Order Number + Email"]
    C --> D["POST /api/v1/orders/track -> Masked Status & Shipment Timeline"]
    B -- "Yes (Sanctum Cookie)" --> E["/account Dashboard"]

    E --> F["Orders: View History, Invoice Snapshot & Tracking"]
    E --> G["Addresses: Add / Edit / Set Default Shipping Address"]
    E --> H["Wishlist: Monitor Stock/Price & Move to Cart"]
    E --> I["Profile & Security: Update Info or Change Password"]
    E --> J["Support Inquiry Form (Order Issue / Spares / Warranty)"]
```

---

## 5. Admin Catalog, Inventory & Fulfillment Flow

```mermaid
flowchart TD
    A["Admin Logs In (/admin/login)"] --> B["Middleware: Sanctum + Admin Role Check"]
    B -- "Unauthorized / Customer Role" --> C["403 Forbidden + Audit Log"]
    B -- "Authorized Staff" --> D["Admin Console"]

    D --> E["Catalog Management: Products, Variants, Specs, Compatibilities"]
    D --> F["Inventory Control: Adjustment + Reason -> stock_movements Ledger"]
    D --> G["Order Fulfillment: Pack -> Add Tracking -> Mark Dispatched -> Notify Customer"]
    D --> H["Governance: View Immutable audit_logs & Payment Transactions"]
```

### Governance Rules Shown Above
- Every inventory change (restock, damage write-off, manual correction) creates an immutable `stock_movements` record showing `quantity_change`, `balance_after`, `user_id`, and `notes`.
- Every admin mutation (price change, order cancellation, role modification) records `old_values` and `new_values` in `audit_logs`.
