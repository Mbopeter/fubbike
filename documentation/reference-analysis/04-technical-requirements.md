# 04 — Technical Requirements Document (TRD)

## 1. Architecture & Separation of Concerns

```
+-------------------------------------------------------------------+
|  Next.js 15+ Frontend (TypeScript + Tailwind CSS)                 |
|  - SSR / SEO pages, responsive UI, Zod client validation          |
|  - Communicates ONLY via Laravel REST API (/api/v1/*)             |
|  - Proxies/shares same-site origin for Sanctum HTTP-only cookies  |
+---------------------------------+---------------------------------+
                                  | HTTPS / JSON (REST + OpenAPI)
                                  v
+-------------------------------------------------------------------+
|  Laravel Backend (PHP 8.2+, REST API)                             |
|  - Sanctum SPA Auth, Form Requests, Policies, Services, Resources |
|  - Rate Limiting, Audit Logging, Transactional Checkout           |
|  - Queue Workers (emails, notifications, async tasks via Redis)   |
+---------------------------------+---------------------------------+
                                  | PDO (Prepared Statements)
                                  v
+-------------------------------------------------------------------+
|  MySQL 8 Database (InnoDB) + Redis (Cache / Sessions / Queues)    |
|  - Normalized 28+ table schema, FKs, indexes, DECIMAL financials  |
+-------------------------------------------------------------------+
```

### Architectural Rules
- **Decoupled Monorepo:** `frontend/`, `backend/`, and `documentation/` remain strictly independent. Frontend code never imports backend files or connects directly to MySQL.
- **Thin Controllers, Fat Services:** Laravel Controllers delegate validation to `FormRequest` classes, authorization to `Policy` classes, business logic to `App\Services\*`, and serialization to `JsonResource` classes.
- **Original Branding & Assets:** Storefront operates under the original brand **ApexTrail** (`support@apextrail.example` for dev seeds) with original copy and original/generated/licensed visuals.

---

## 2. Functional Requirements Summary

| ID | Domain | Requirement |
| :--- | :--- | :--- |
| **FR-01** | Catalog & Categories | Support unlimited/nested category trees (`categories.parent_id`), 3-level spare-parts taxonomy, brands, product conditions (`new`, `warehouse_deal`, `refurbished`), variants, multi-image galleries, JSON specs, and rider suitability guides. |
| **FR-02** | Spare Parts Fitment | Support many-to-many vehicle-to-part compatibility (`product_compatibilities`) with optional fitment notes so shoppers can filter spare parts by vehicle model. |
| **FR-03** | Search & Filtering | Support keyword search across product names, SKUs, and variant SKUs, plus faceted filters (category, brand, price range, power/engine type, condition, stock status) and multi-option sorting. |
| **FR-04** | Cart & Coupons | Support persistent guest carts (HTTP-only guest token) and authenticated user carts, automatic cart merge on login, coupon code validation (min spend, date range, usage caps), and live stock validation. |
| **FR-05** | Checkout & Payments | Support guest and authenticated checkout, saved addresses, parcel vs. palletized freight vs. collection shipping methods, Stripe PaymentIntent integration, and server-verified webhook confirmation. |
| **FR-06** | Inventory Integrity | Track `quantity_on_hand` and `quantity_reserved` per variant, support `allow_preorder` with ETA, lock inventory rows during checkout (`lockForUpdate`), and record every change in `stock_movements`. |
| **FR-07** | Customer Portal | Provide registration, login, logout, password reset, profile updates, address book CRUD, order history/detail/tracking, wishlist, and notifications. |
| **FR-08** | Admin Dashboard | Provide RBAC-protected admin analytics, product/category/brand/inventory/order/customer/discount/coupon/payment management, sales & stock reports, store settings, and audit log viewer. |

---

## 3. Database Requirements (MySQL 8)

1. **Engine & Charset:** InnoDB engine, `utf8mb4` / `utf8mb4_unicode_ci` across all tables.
2. **Financial Data Types:** All monetary values (`regular_price`, `sale_price`, `cost_price`, `base_rate`, `subtotal`, `discount_total`, `shipping_total`, `tax_total`, `grand_total`, `unit_price`, `line_total`, `amount`) MUST use `DECIMAL(12, 2)` — floating-point types (`FLOAT`, `DOUBLE`) are strictly prohibited.
3. **Referential Integrity:**
   - Explicit foreign key constraints on all relational links.
   - `restrictOnDelete()` on financial/historical links (`orders`, `order_items`, `payments`) so deleting a catalog item cannot corrupt historical accounting records.
   - `cascadeOnDelete()` only on tightly owned dependents (`product_images`, `cart_items`, `wishlists`, pivot tables).
4. **Indexing & Search:**
   - Unique indexes on `users.email`, `categories.slug`, `brands.slug`, `products.slug`, `products.sku`, `product_variants.sku`, `orders.order_number`, `coupons.code`, `payments.provider_payment_id`, `payment_transactions.provider_event_id`.
   - Composite indexes for hot queries: `products(status, category_id)`, `products(status, is_featured)`, `orders(user_id, created_at)`, `orders(status, placed_at)`, `audit_logs(auditable_type, auditable_id)`.
   - `FULLTEXT` index on `products(name, short_description)` for MySQL 8 keyword search.
5. **Migrations, Seeders & Factories:** All schema changes must go through versioned Laravel migrations; realistic, clearly labeled demo seeders provide vehicles, spare parts, brands, categories, shipping methods, and RBAC roles.

---

## 4. Security Requirements

| Control Area | Mandatory Implementation |
| :--- | :--- |
| **Authentication** | Laravel Sanctum SPA cookie-based auth (`HttpOnly`, `SameSite=Lax`, `Secure` in prod); password hashing via `bcrypt`/`argon2id` (`Hash::make`); automatic session regeneration on login/logout. |
| **Authorization** | RBAC (`roles`, `permissions`) + Laravel `Policy` classes checking resource ownership (e.g., customers can only view/modify their own orders, addresses, wishlists) and admin permissions. |
| **Input & SQL Injection** | Strict Laravel `FormRequest` validation on every endpoint; Eloquent/Query Builder parameter binding exclusively; whitelisted `sort` and `filter` keys. |
| **XSS & CSRF** | React automatic output escaping (no raw `dangerouslySetInnerHTML` on untrusted data); Sanctum CSRF cookie verification on stateful state-changing requests; strict Content-Security-Policy & security headers. |
| **Server-Side Authority** | Backend ignores any client-submitted prices, discounts, shipping rates, or payment statuses; all totals and stock checks are computed authoritatively on the server. |
| **Payment & Webhook Security** | Card details handled exclusively by Stripe Elements (PCI-DSS SAQ-A posture); `POST /api/v1/webhooks/stripe` verifies `Stripe-Signature` HMAC and stores sanitized transaction metadata only. |
| **File Upload Security** | Admin product image uploads validate extension + real MIME type (`mimes:jpg,jpeg,png,webp`), max size (e.g., 5MB), store with randomized UUID filenames outside `public/` execution paths. |
| **Rate Limiting & Error Handling** | Named Laravel rate limiters on auth, password reset, search, support form, and checkout; production error handler returns generic messages without stack traces, SQL, or `.env` secrets. |

---

## 5. Non-Functional, Testing & Documentation Requirements

1. **Responsive Design:** Mobile-first Tailwind CSS layout verified across `375px` (mobile), `768px` (tablet), and `1280px+` (desktop) viewports with keyboard-accessible mega-menu, drawers, and modals.
2. **Performance & Caching:** Public category tree and store settings cached via Redis (with fallback in dev); eager loading (`with(...)`) enforced to eliminate N+1 SQL queries; Next.js `<Image>` optimization for catalog thumbnails.
3. **Automated Testing:**
   - **Backend (Pest / PHPUnit):** Unit tests for pricing/discount/stock services; Feature tests for auth, RBAC, catalog filters, cart merge, concurrent/transactional checkout, Stripe webhook idempotency, and admin CRUD.
   - **Frontend (Playwright):** E2E tests covering homepage/mega-menu navigation, spare-parts compatibility filter, variant selection + add-to-cart, checkout flow, customer login/orders, and admin route protection.
4. **API & Code Documentation:**
   - Auto-generated OpenAPI/Swagger specification served for `/api/v1/*`.
   - PHPDoc on all Laravel Models (relationships), Controllers, FormRequests, Services, and Policies; JSDoc/TSDoc on TypeScript types, API clients, hooks, and major React components.
   - Step-by-step inline comments explaining complex business rules (pricing, stock locking, webhook idempotency).
