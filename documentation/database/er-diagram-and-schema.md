# Step 4: MySQL 8 Database Architecture & ER Diagram

> **Database Engine Target:** MySQL 8.0+ (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`)  
> **Project:** ApexTrail Off-Road Vehicles & Spare Parts E-Commerce Reconstruction  
> **Financial Precision Rule:** Every monetary column uses `DECIMAL(12, 2)`. Floating-point types (`FLOAT` / `DOUBLE`) are never used for prices, discounts, shipping rates, taxes, or payment amounts.

---

## 1. Entity-Relationship Diagram (ER Diagram)

```mermaid
erDiagram
    users ||--o{ role_user : "assigned via"
    roles ||--o{ role_user : "maps to"
    roles ||--o{ permission_role : "grants"
    permissions ||--o{ permission_role : "belongs to"

    users ||--o{ shipping_addresses : "saves"
    users ||--o{ carts : "owns"
    users ||--o{ wishlists : "bookmarks"
    users ||--o{ orders : "places"
    users ||--o{ reviews : "authors"
    users ||--o{ stock_movements : "records"
    users ||--o{ audit_logs : "performs"
    users ||--o{ store_settings : "updates"

    categories ||--o{ categories : "parent_id -> id"
    categories ||--o{ products : "categorizes"
    brands ||--o{ products : "manufactures"

    products ||--o{ product_images : "displays"
    products ||--o{ product_variants : "has SKUs"
    products ||--o{ prices : "base pricing"
    products ||--o{ discount_product : "included in"
    products ||--o{ wishlists : "saved in"
    products ||--o{ reviews : "reviewed on"
    products ||--o{ product_compatibilities : "vehicle -> parts"

    discounts ||--o{ discount_product : "applies to"

    product_variants ||--|| inventory : "stocked in"
    product_variants ||--o{ stock_movements : "ledger"
    product_variants ||--o{ prices : "variant override"
    product_variants ||--o{ product_images : "variant gallery"
    product_variants ||--o{ cart_items : "in cart"
    product_variants ||--o{ order_items : "purchased as"

    carts ||--o{ cart_items : "contains"
    coupons ||--o{ carts : "applied to"
    coupons ||--o{ orders : "redeemed on"

    shipping_methods ||--o{ orders : "selected for"
    orders ||--o{ order_items : "line snapshots"
    orders ||--o{ payments : "paid by"
    orders ||--o{ shipments : "fulfilled by"
    orders ||--o{ reviews : "verifies purchase"

    payments ||--o{ payment_transactions : "gateway events"
```

---

## 2. Table-by-Table Specification & Relationship Explanations

### 2.1 Identity, Roles & Permissions (RBAC)
| Table | Purpose | Key Columns & Constraints | Relationships & Cascade Rules |
| :--- | :--- | :--- | :--- |
| **`users`** | Registered customers and staff/admin users | `id`, `name`, `email` (unique), `phone`, `password`, `is_active`, `last_login_at`, `timestamps`, `softDeletes` | Parent of `shipping_addresses`, `carts`, `wishlists`, `orders`, `reviews`, `audit_logs`. Soft-deleted to preserve order/audit history. |
| **`roles`** | Named access groups (`super_admin`, `store_manager`, `inventory_clerk`, `support_agent`, `customer`) | `id`, `name`, `slug` (unique), `description`, `timestamps` | Many-to-many with `users` (`role_user`) and `permissions` (`permission_role`). |
| **`permissions`** | Granular capability keys (e.g., `products.manage`, `inventory.adjust`, `orders.refund`) | `id`, `name`, `slug` (unique), `module` (indexed), `description`, `timestamps` | Many-to-many with `roles` via `permission_role`. |
| **`role_user`** | Pivot linking users to roles | `role_id`, `user_id`, composite primary `(role_id, user_id)` | Both FKs `cascadeOnDelete()`. |
| **`permission_role`** | Pivot linking permissions to roles | `permission_id`, `role_id`, composite primary `(permission_id, role_id)` | Both FKs `cascadeOnDelete()`. |

### 2.2 Catalog, Categories, Brands & Spare-Parts Fitment
| Table | Purpose | Key Columns & Constraints | Relationships & Cascade Rules |
| :--- | :--- | :--- | :--- |
| **`categories`** | Hierarchical vehicle, gear, and 3-level spare-parts taxonomy | `id`, `parent_id` (nullable self-FK), `name`, `slug` (unique), `type` (`vehicle`, `spare_part`, `gear`, `general`), `sort_order`, `is_active`, `show_in_mega_menu`, `timestamps`, `softDeletes` | Self-referencing `parent_id -> categories.id` (`nullOnDelete()`). One-to-many with `products`. |
| **`brands`** | Original/portfolio manufacturers (e.g., *ApexTrail*, *VoltCub*, *TorqueLine*, *MudGuard*) | `id`, `name`, `slug` (unique), `logo_path`, `is_featured`, `is_active`, `timestamps`, `softDeletes` | One-to-many with `products`. |
| **`products`** | Core catalog items (vehicles, spare parts, protective gear, gift cards) | `id`, `category_id`, `brand_id`, `name`, `slug` (unique), `sku` (unique), `product_type`, `condition` (`new`, `warehouse_deal`, `refurbished`), `condition_notes`, `short_description`, `description`, `specifications` (JSON), `suitability_notes` (JSON), `assembly_required`, `is_featured`, `is_best_seller`, `status`, `timestamps`, `softDeletes` | `category_id` (`restrictOnDelete()`), `brand_id` (`nullOnDelete()`). `FULLTEXT` index on `(name, short_description)` for MySQL 8 search. |
| **`product_images`** | Gallery assets for products and specific variants | `id`, `product_id`, `product_variant_id` (nullable), `path`, `alt_text`, `sort_order`, `is_primary`, `timestamps` | `product_id` (`cascadeOnDelete()`), `product_variant_id` (`nullOnDelete()`). |
| **`product_variants`** | Buyable SKU configurations (color, engine cc, helmet size, voltage) | `id`, `product_id`, `sku` (unique), `name`, `attributes` (JSON), `weight_kg` (`DECIMAL(8,2)`), `is_default`, `is_active`, `timestamps`, `softDeletes` | `product_id` (`cascadeOnDelete()`). Parent of `inventory`, `stock_movements`, `cart_items`, `order_items`. |
| **`product_compatibilities`** | Maps replacement spare parts to compatible vehicle models | `id`, `vehicle_product_id`, `part_product_id`, `fitment_notes`, unique `(vehicle_product_id, part_product_id)`, `timestamps` | Both FKs reference `products.id` (`cascadeOnDelete()`). |

### 2.3 Inventory, Stock Movements, Pricing, Discounts & Coupons
| Table | Purpose | Key Columns & Constraints | Relationships & Cascade Rules |
| :--- | :--- | :--- | :--- |
| **`inventory`** | Current stock state per buyable variant | `id`, `product_variant_id` (unique FK), `quantity_on_hand`, `quantity_reserved`, `low_stock_threshold`, `allow_preorder`, `preorder_eta`, `warehouse_location`, `timestamps` | 1-to-1 with `product_variants` (`cascadeOnDelete()`). Locked with `FOR UPDATE` during checkout. |
| **`stock_movements`** | Immutable audit ledger of every inventory change | `id`, `product_variant_id`, `user_id` (nullable), `movement_type` (`restock`, `sale`, `reservation`, `release`, `adjustment`, `return`), `quantity_change`, `balance_after`, `reference_type`, `reference_id`, `notes`, `timestamps` | `product_variant_id` (`restrictOnDelete()`), `user_id` (`nullOnDelete()`). |
| **`prices`** | Time-windowed regular, sale, and cost pricing (`DECIMAL(12,2)`) | `id`, `product_id`, `product_variant_id` (nullable), `currency` (`GBP`), `regular_price`, `sale_price` (nullable), `cost_price` (nullable), `starts_at`, `ends_at`, `is_active`, `timestamps` | `product_id` (`cascadeOnDelete()`), `product_variant_id` (`cascadeOnDelete()`). |
| **`discounts`** | Promotional rules (`percentage` / `fixed`) | `id`, `name`, `code` (nullable unique), `type`, `value` (`DECIMAL(12,2)`), `priority`, `starts_at`, `ends_at`, `is_active`, `timestamps`, `softDeletes` | Many-to-many with `products` via `discount_product`. |
| **`discount_product`** | Pivot targeting specific products for a discount campaign | `discount_id`, `product_id`, composite primary `(discount_id, product_id)` | Both FKs `cascadeOnDelete()`. |
| **`coupons`** | Customer-entered checkout promo codes | `id`, `code` (unique), `description`, `type`, `value` (`DECIMAL(12,2)`), `min_order_amount` (`DECIMAL(12,2)`), `max_uses`, `max_uses_per_user`, `used_count`, `starts_at`, `ends_at`, `is_active`, `timestamps`, `softDeletes` | Referenced optionally by `carts` and `orders` (`nullOnDelete()`). |

### 2.4 Shopping Carts, Wishlists & Reviews
| Table | Purpose | Key Columns & Constraints | Relationships & Cascade Rules |
| :--- | :--- | :--- | :--- |
| **`carts`** | Persistent shopping session for guests (`guest_token`) or users | `id`, `user_id` (nullable), `guest_token` (nullable unique), `coupon_id` (nullable), `currency`, `expires_at`, `timestamps` | `user_id` (`cascadeOnDelete()`), `coupon_id` (`nullOnDelete()`). |
| **`cart_items`** | Line items inside a cart | `id`, `cart_id`, `product_variant_id`, `quantity`, unique `(cart_id, product_variant_id)`, `timestamps` | `cart_id` (`cascadeOnDelete()`), `product_variant_id` (`cascadeOnDelete()`). |
| **`wishlists`** | Customer saved products | `id`, `user_id`, `product_id`, unique `(user_id, product_id)`, `timestamps` | Both FKs `cascadeOnDelete()`. |
| **`reviews`** | Moderated customer reviews & verified purchase ratings | `id`, `product_id`, `user_id`, `order_id` (nullable), `rating` (tinyInt 1–5), `title`, `body`, `is_verified_purchase`, `status` (`pending`, `approved`, `rejected`), `timestamps` | `product_id` & `user_id` (`cascadeOnDelete()`), `order_id` (`nullOnDelete()`). |

### 2.5 Orders, Payments, Shipping & Governance
| Table | Purpose | Key Columns & Constraints | Relationships & Cascade Rules |
| :--- | :--- | :--- | :--- |
| **`shipping_addresses`** | Customer saved address book | `id`, `user_id`, `label`, `recipient_name`, `phone`, `address_line_1`, `address_line_2`, `city`, `county`, `postal_code`, `country_code`, `is_default`, `timestamps` | `user_id` (`cascadeOnDelete()`). |
| **`shipping_methods`** | Parcel, palletized vehicle freight, and showroom collection tiers | `id`, `name`, `code` (unique), `carrier_type`, `base_rate` (`DECIMAL(12,2)`), `free_threshold` (`DECIMAL(12,2)` nullable), `estimated_days_min`, `estimated_days_max`, `requires_signature`, `is_active`, `timestamps` | Referenced by `orders` (`restrictOnDelete()`). |
| **`orders`** | Authoritative order header & immutable address snapshots | `id`, `order_number` (unique), `user_id` (nullable), `customer_email`, `status`, `payment_status`, `shipping_method_id`, `coupon_id` (nullable), `shipping_address_snapshot` (JSON), `billing_address_snapshot` (JSON), `subtotal`, `discount_total`, `shipping_total`, `tax_total`, `grand_total` (all `DECIMAL(12,2)`), `customer_notes`, `placed_at`, `timestamps`, `softDeletes` | `user_id` (`nullOnDelete()`), `shipping_method_id` (`restrictOnDelete()`), `coupon_id` (`nullOnDelete()`). |
| **`order_items`** | Immutable line-item price/SKU snapshot at checkout | `id`, `order_id`, `product_id`, `product_variant_id`, `product_name`, `variant_name`, `sku`, `quantity`, `unit_price`, `discount_amount`, `line_total` (all `DECIMAL(12,2)`), `timestamps` | `order_id` (`cascadeOnDelete()`), `product_id` & `product_variant_id` (`restrictOnDelete()`). |
| **`payments`** | Payment intent & settlement status per order | `id`, `order_id`, `provider`, `provider_payment_id` (unique), `amount` (`DECIMAL(12,2)`), `currency`, `status`, `paid_at`, `timestamps` | `order_id` (`cascadeOnDelete()`). |
| **`payment_transactions`** | Idempotent gateway/webhook event log | `id`, `payment_id`, `event_type`, `provider_event_id` (unique), `amount` (`DECIMAL(12,2)`), `status`, `payload` (JSON sanitized), `timestamps` | `payment_id` (`cascadeOnDelete()`). |
| **`shipments`** | Carrier tracking and delivery timestamps | `id`, `order_id`, `carrier_name`, `tracking_number` (indexed), `tracking_url`, `status`, `dispatched_at`, `delivered_at`, `timestamps` | `order_id` (`cascadeOnDelete()`). |
| **`audit_logs`** | Immutable administrative & security audit trail | `id`, `user_id` (nullable), `action`, `auditable_type`, `auditable_id`, `old_values` (JSON), `new_values` (JSON), `ip_address`, `user_agent`, `timestamps` | `user_id` (`nullOnDelete()`). Indexed on `(auditable_type, auditable_id)` and `action`. |
| **`store_settings`** | Key-value operational configuration | `id`, `group`, `key` (unique), `value` (JSON), `is_public`, `updated_by` (nullable FK -> users), `timestamps` | `updated_by` (`nullOnDelete()`). |
