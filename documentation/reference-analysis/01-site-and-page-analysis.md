# 01 — Site Structure & Page-by-Page Analysis

This document analyzes all 14 required areas inspired by `https://www.funbikes.co.uk/`, mapping each page or module to its **Purpose**, **Visible Components**, **Interactions**, **Data Requirements**, **Backend Requirements**, and **Database Requirements**.

---

## 1. Homepage Structure (`/`)

### Purpose
Serve as the primary merchandising storefront entry point: establish trust for high-ticket off-road vehicles, surface seasonal offers and dispatch notices, route visitors quickly to vehicle categories or spare parts, and showcase featured/best-selling products and brands.

### Visible Components
- **Top Announcement Bar:** Dispatch cutoffs, finance availability notice, seasonal promotions, and quick support/delivery links.
- **Sticky Header & Navigation:** Brand logo (`ApexTrail`), predictive search bar, account/wishlist/cart icons, primary category bar + mega menu.
- **Hero Banner Carousel:** Full-width promotional slides (e.g., new electric pit bike range, seasonal sale, warehouse clearance) with primary CTAs.
- **Trust & Value Strip:** UK dispatch/delivery highlights, warranty support, technical spares availability, flexible payment/finance messaging.
- **Category Showcase Grid:** Visual cards for core departments (Dirt & Pit Bikes, Quad Bikes, Scooters, Electric Bikes, First Rides, Buggies & Karts, Helmets & Clothing, Garden & Outdoor, Spare Parts).
- **Featured Products & Best Sellers Carousels/Grids:** Product cards displaying image, title, regular/sale price, savings badge, stock status, and quick actions.
- **Special Offers / Warehouse Deals Spotlight:** Promotional split banners highlighting clearance/open-box deals and gift cards.
- **Brand Strip:** Original/partner brand logo bar linking to brand-filtered collections.
- **Site Footer:** Multi-column navigation, support phone/hours, newsletter signup, legal/FCA-style disclaimers (adapted to original demo text), and payment method badges.

### Interactions
- Carousel slide navigation (next/prev, dots, keyboard/swipe).
- Clicking category tiles or mega-menu items navigates to filtered category routes.
- Typing in search triggers debounced autocomplete suggestions.
- Clicking "Add to Cart" or "Wishlist" on product cards updates cart drawer / saved state.

### Data Requirements
- Active store announcements and hero banners (`title`, `subtitle`, `cta_url`, `image_url`, `sort_order`).
- Top-level active categories with thumbnail images.
- Featured (`is_featured`), best-selling (`is_best_seller`), and discounted product summaries (with default variant price, primary image, and stock status).
- Featured brand logos and slugs.

### Backend Requirements
- `GET /api/v1/storefront/bootstrap` (cached public settings, mega-menu tree, announcement bar).
- `GET /api/v1/products?featured=1`, `GET /api/v1/products?best_seller=1`, `GET /api/v1/brands?featured=1`.
- Redis/application response caching with cache invalidation on admin product/category updates.

### Database Requirements
- `store_settings`, `categories` (`is_active`, `show_in_mega_menu`, `sort_order`), `brands` (`is_featured`, `is_active`), `products` (`is_featured`, `is_best_seller`, `status`), `product_variants`, `product_images`, `prices`, `inventory`.

---

## 2. Header and Navigation

### Purpose
Provide persistent global access to search, product discovery, customer authentication, wishlist, and shopping cart across every page.

### Visible Components
- **Top Utility Strip:** Delivery/support links (`Delivery Info`, `Support & Guides`, `Track Order`).
- **Main Header Bar:** Brand logo, full-width search bar with submit button, `Account` link/dropdown, `Wishlist` icon with badge count, `Cart` icon with item count and formatted subtotal.
- **Primary Horizontal Nav Bar (Desktop):** Top-level department triggers (`Dirt & Pit Bikes`, `Quad Bikes`, `Scooters`, `Electric Bikes`, `First Rides`, `Buggies & Karts`, `Spare Parts`, `Helmets & Clothing`, `Garden & Outdoor`, `Brands`, `Sale`, `Warehouse Deals`, `Gift Cards`).

### Interactions
- Hover/focus/click opens category mega-menu panel with keyboard `Escape` and arrow-key support.
- Cart icon opens slide-over mini-cart drawer without leaving the current page.
- Account menu adapts between `Sign In / Register` (guest) and `My Account / Orders / Logout` (authenticated).

### Data Requirements
- Category tree (depth up to 3 levels for spare parts).
- Featured brands list for the `Brands` menu column.
- Current cart item count and server-calculated subtotal; authenticated user summary and wishlist count.

### Backend Requirements
- Public cached menu endpoint (`GET /api/v1/categories?tree=1`).
- `GET /api/v1/auth/me` (Sanctum session check) and `GET /api/v1/cart` (guest token cookie or authenticated user).

### Database Requirements
- `categories` (self-referencing `parent_id`), `brands`, `carts`, `cart_items`, `wishlists`, `users`.

---

## 3. Mega Menu and Nested Spare-Parts Navigation

### Purpose
Enable shoppers to jump directly to specific vehicle subtypes (e.g., 50cc vs. 125cc pit bikes, electric vs. petrol quads) and navigate a deep mechanical spare-parts hierarchy without getting lost.

### Visible Components
- **Department Mega-Menu Panel:** Multi-column flyout showing Level 2 subcategories, quick links (e.g., by engine/power type), and a featured promo card.
- **Nested Spare-Parts Sub-Navigation:**
  - **Wheels:** Tyres, Inner Tubes, Rims, Wheel Bearings, Axles & Spacers, Dust Seals, Rim Locks, Chains, Rear Sprockets, Chain Adjusters/Guides.
  - **Brakes:** Complete Brake Systems, Brake Pads, Calipers, Brake Discs, Master Cylinders.
  - **Engines:** Complete Engines, Carburettors, Engine Parts, Gaskets & Seals, Air/Fuel Filters, Fuel Lines, Manifolds, Engine Covers, Oil Coolers.
  - **Suspension:** Forks, Shock Absorbers, Swing Arms, Swing Arm Bearings/Bolts/Spacers, Fork Seals.
  - **Electrical:** Wiring Looms, CDIs, Spark Plugs, Coils, Batteries, Relays & Solenoids, Rectifiers, Kill Switches, Ignition Barrels, Stator Plates.
  - **Controls:** Throttles, Cables, Levers, Handlebars, Grips, Switchgear.
  - **Body Parts:** Plastics Kits, Seats, Fuel Tanks, Mudguards, Number Boards, Bash Plates.
  - **Exhaust Systems:** Complete Exhausts, Mufflers, Clamps, Heat Shields.
  - **Service Items:** Oils & Lubricants, Spark Plugs, Filters, Tune-Up Kits.
- **Dedicated `/spare-parts` Landing Page:** Visual grid of the 9 major mechanical groups plus a "Find Parts by Vehicle Model" selector.

### Interactions
- Hovering/focusing a primary spare-parts group reveals Level 3 component links.
- Selecting a vehicle model in the parts finder filters spare parts via `product_compatibilities`.

### Data Requirements
- Hierarchical category nodes (`id`, `parent_id`, `name`, `slug`, `type`, `icon/image`).
- List of active vehicle products for the "Filter by Vehicle Model" compatibility picker.

### Backend Requirements
- `GET /api/v1/categories/spare-parts/tree` returning nested children.
- `GET /api/v1/products?type=spare_part&compatible_with={vehicle_slug}`.

### Database Requirements
- `categories` (`parent_id` indexed, `type = 'spare_part'`), `product_compatibilities` (`vehicle_product_id`, `part_product_id`, `fitment_notes`).

---

## 4. Category Pages (`/categories/[...slug]`)

### Purpose
Present a curated department landing experience (e.g., `Dirt & Pit Bikes`, `Quad Bikes`, `Warehouse Deals`, `Sale`) with educational/safety context, subcategory shortcuts, and product discovery.

### Visible Components
- **Breadcrumb Trail:** `Home > Department > Subcategory`.
- **Category Hero/Header:** Category title, introductory copy, safety/suitability callout (where applicable for vehicles), and condition explanation (for `Warehouse Deals`).
- **Subcategory Visual Chips/Cards:** Quick jump links to child categories.
- **Embedded Product Listing Section:** Faceted filters, sort dropdown, and paginated product grid (see Section 5).

### Interactions
- Clicking subcategory chips updates URL query/path cleanly and refreshes product grid.
- Expanding/collapsing category SEO/guidance description on mobile.

### Data Requirements
- Category metadata (`name`, `slug`, `description`, `banner_image`, `children`, `parent_chain`).
- Initial filtered product page and available filter facets for that category scope.

### Backend Requirements
- `GET /api/v1/categories/{slug}` returning category details, breadcrumb ancestors, direct children, and aggregate product counts.

### Database Requirements
- `categories` (unique `slug`, indexed `parent_id`), `products` (`category_id`, `status`).

---

## 5. Product Listing Pages (PLP)

### Purpose
Allow users to browse, compare, filter, and sort products cleanly across vehicles, gear, clearance items, and spare parts.

### Visible Components
- **Filter Sidebar (Desktop) / Filter Drawer (Mobile):** Brand checkboxes, Price range (min/max), Stock availability (`In Stock`, `Pre-Order`), Power/Engine type (`Petrol`, `Electric`, `49cc`, `110cc`, `125cc`, etc.), Condition (`New`, `Warehouse Deal`), and Compatibility (for parts).
- **Results Toolbar:** Total item count, active filter removable chips (`Clear All`), Sort dropdown (`Popularity / Best Selling`, `Price: Low to High`, `Price: High to Low`, `Name: A–Z`, `Name: Z–A`, `Latest First`, `Biggest Saving`), Grid/List view toggle.
- **Product Card Grid:** Product image (with secondary hover image if available), badges (`Sale -20%`, `Warehouse Deal`, `Pre-Order`), brand label, product title, rating summary, price + strikethrough RRP, stock badge, and `View Details` / `Quick Add` button.
- **Pagination Bar:** Numbered pages or URL-synced page controls (`?page=2`).

### Interactions
- Selecting any filter or sort option updates URL search parameters (`?brand=apex&min_price=200&sort=price_asc&page=1`) for shareable/bookmarkable state.
- Clicking `Quick Add` adds default variant to cart (or navigates to PDP if variant selection is required).

### Data Requirements
- Paginated `products` list with default variant SKU, active regular/sale prices, discount percentage, primary image, review rating average/count, and computed stock state.
- Dynamic facet counts scoped to the current query.

### Backend Requirements
- `GET /api/v1/products` supporting query validation via `ProductFilterRequest` (whitelisted `sort` columns to prevent SQL injection, bounded `per_page`, sanitized numeric ranges).
- Indexed query builder joining `prices` and `inventory` cleanly without N+1 queries.

### Database Requirements
- Indexes on `products(category_id, status)`, `products(brand_id, status)`, `products(condition)`, `prices(product_id, is_active, regular_price, sale_price)`, `inventory(product_variant_id, quantity_on_hand)`.

---

## 6. Product Detail Pages (`/products/[slug]`)

### Purpose
Provide complete technical, safety, pricing, and compatibility confidence so a customer can evaluate a vehicle or spare part and add the exact right variant to their cart.

### Visible Components
- **Breadcrumbs.**
- **Interactive Media Gallery:** Main high-res image viewer, thumbnail strip, zoom/lightbox modal, optional video/assembly preview link.
- **Purchase Panel:**
  - Brand link, Product title, SKU, average star rating & review count.
  - Price display (current price, RRP strikethrough, savings amount/%).
  - **Finance Estimate Widget:** Illustrative monthly installment calculator (clearly labeled as estimate/example in demo mode).
  - **Stock & Dispatch Status:** `In Stock — Fast Dispatch`, `Low Stock (X remaining)`, `Pre-Order (Est. ETA)`, or `Out of Stock`.
  - **Warehouse Deal Condition Box (if applicable):** Explains exact cosmetic/open-box reason for reduction.
  - **Variant Selector:** Color swatches, size pills, or engine/voltage options updating SKU, image, price, and stock dynamically.
  - **Quantity Stepper + Primary CTAs:** `Add to Cart`, `Save to Wishlist`.
- **Tabbed / Accordion Information Sections:**
  - **Description:** Rich overview and key highlights.
  - **Technical Specifications Table:** Engine/motor watts, transmission, max speed, dimensions, wheel size, brakes, weight limit.
  - **Rider Suitability & Assembly Guide:** Seat height, seat-to-footrest measurement guidance, mechanical assembly notes, safety equipment reminder.
  - **Warranty & Delivery:** Standard cover summary and courier/freight notes.
- **Cross-Sell Sections:** `Compatible Spare Parts` (for vehicles) or `Fits These Vehicles` (for parts), plus `Related Products` and `Customer Reviews` (with verified purchase badges).

### Interactions
- Clicking a variant updates selected `product_variant_id`, swaps gallery image, updates price/stock, and disables `Add to Cart` if out of stock (unless `allow_preorder = true`).
- Submitting quantity + Add to Cart triggers optimistic loading state -> API validation -> opens Mini-Cart Drawer.
- Verified customers can submit a rating/review.

### Data Requirements
- Full product record, all active variants with per-variant inventory and pricing, ordered images, technical specs JSON, suitability JSON, compatible products list, related products, paginated reviews.

### Backend Requirements
- `GET /api/v1/products/{slug}` (returns 404 if `draft`/`archived`).
- `GET /api/v1/products/{slug}/reviews` & `POST /api/v1/products/{slug}/reviews` (auth + verified purchase check).
- `POST /api/v1/cart/items` validates variant availability before persisting.

### Database Requirements
- `products`, `product_variants`, `product_images`, `prices`, `inventory`, `product_compatibilities`, `reviews` (`is_verified_purchase`, `status`).

---

## 7. Search and Filtering (`/search`)

### Purpose
Help users quickly locate exact models, SKUs, or spare parts (e.g., `"125cc carburettor"`, `"brake pads"`, `"electric quad"`) using keyword matching and faceted narrowing.

### Visible Components
- **Header Search Autocomplete Dropdown:** Instant grouped matches (Top Matching Products with thumbnails/prices, Matching Categories, Matching Brands) + "View all results for '...'" link.
- **Search Results Page:** Query header (`Showing results for "..."`), suggested spelling/category chips, full PLP Filter Sidebar + Sort Bar + Product Grid, and an informative Empty State with popular categories when zero results match.

### Interactions
- Debounced (250–300ms) search input fetches suggestions without blocking typing.
- Pressing `Enter` navigates to `/search?q=...`.
- Combining keyword search with sidebar filters preserves `q` in the URL.

### Data Requirements
- Indexed searchable fields: `products.name`, `products.sku`, `product_variants.sku`, `products.short_description`, `brands.name`, `categories.name`.

### Backend Requirements
- `GET /api/v1/search/suggestions?q=...` (throttled, returns top 6 products + 4 categories).
- `GET /api/v1/products?q=...` using parameterized MySQL `FULLTEXT` or safe `LIKE` bindings (zero raw SQL interpolation).

### Database Requirements
- MySQL `FULLTEXT` index on `products(name, short_description)` and standard B-tree indexes on `products(sku)` and `product_variants(sku)`.

---

## 8. Shopping Cart (`/cart` & Mini-Cart Drawer)

### Purpose
Let customers review selected items, adjust quantities, apply promotional coupons, estimate shipping, and verify stock before entering checkout.

### Visible Components
- **Slide-Over Mini-Cart Drawer:** Triggered from header or Add-to-Cart; shows items, quantities, remove buttons, live subtotal, and `View Cart` / `Proceed to Checkout` buttons.
- **Full Cart Page (`/cart`):**
  - Item list (image, product + variant name, SKU, unit price, stock warning if quantity exceeds available stock, quantity stepper, remove button, line total).
  - Coupon code input + applied coupon pill with remove action.
  - Shipping estimate selector/preview (Parcel vs. Freight/Collection).
  - Order Summary Card: Subtotal, Discount, Estimated Shipping, VAT/Tax breakdown (if configured), Grand Total.

### Interactions
- Changing quantity updates via API; backend clamps or returns a clear validation error if requested quantity exceeds available stock (`quantity_on_hand - quantity_reserved`).
- Applying invalid/expired coupon displays inline user-friendly error.
- Logging in automatically merges guest cart items into the user's persistent cart (`POST /api/v1/cart/merge`).

### Data Requirements
- Server-hydrated cart items joined with live `prices`, `inventory`, `product_variants`, and active `coupons`.
- **Security Rule:** Frontend never computes authoritative totals or submits prices; backend computes every penny from DB prices.

### Backend Requirements
- `GET /api/v1/cart`, `POST /api/v1/cart/items`, `PATCH /api/v1/cart/items/{id}`, `DELETE /api/v1/cart/items/{id}`, `POST /api/v1/cart/coupon`, `DELETE /api/v1/cart/coupon`, `POST /api/v1/cart/merge`.
- Dedicated `CartPricingService` + `CouponValidationService`.

### Database Requirements
- `carts` (`user_id`, `guest_token`, `coupon_id`, `expires_at`), `cart_items` (`cart_id`, `product_variant_id`, `quantity`), `coupons`, `discounts`, `prices`, `inventory`.

---

## 9. Checkout (`/checkout`, `/checkout/confirmation/[orderNumber]`)

### Purpose
Provide a secure, transparent, multi-step purchase flow supporting guest or logged-in checkout, delivery method selection (parcel vs. vehicle freight), payment processing, and verified order confirmation.

### Visible Components
- **Step 1 — Contact & Account:** Email input (or signed-in user summary + option to login without losing cart).
- **Step 2 — Shipping Address:** Saved address cards (for authenticated users) or validated UK/international address form (recipient, phone, line 1/2, city, county, postcode) + billing address same-as-shipping toggle.
- **Step 3 — Delivery Method:** Radio cards showing carrier type (`Standard Parcel`, `Palletized Vehicle Freight — Signature Required`, `Showroom Collection`), estimated days, and calculated shipping fee.
- **Step 4 — Payment:** Embedded Stripe Payment Element (card/wallet via Stripe test mode — card data never touches our Laravel server), order notes input, Terms & Safety/Assembly acknowledgement checkbox, `Pay & Place Order` CTA.
- **Sticky Order Summary:** Itemized lines, coupon discount, shipping, tax, grand total.
- **Confirmation Page:** Order number, payment confirmation state, shipping summary, estimated dispatch date, printable receipt, and tracking link.

### Interactions
- Changing address or shipping method triggers `POST /api/v1/checkout/calculate` to recalculate shipping and grand total server-side.
- Submitting checkout creates a `pending_payment` order inside a DB transaction, locks/reserves stock, creates a Stripe `PaymentIntent`, and confirms payment via Stripe SDK.
- Confirmation page polls/reads order status updated by verified Stripe webhooks.

### Data Requirements
- Validated address payload, selected `shipping_method_id`, active cart items, live stock availability, Stripe `client_secret`.

### Backend Requirements
- `POST /api/v1/checkout/calculate`
- `POST /api/v1/checkout` wrapped in `DB::transaction()` with `lockForUpdate()` on `inventory` rows; logs `stock_movements` (`reservation`) and creates `orders`, `order_items`, and `payments`.
- `POST /api/v1/webhooks/stripe` verifying `Stripe-Signature` header and handling `payment_intent.succeeded` / `payment_intent.payment_failed` idempotently via `provider_event_id`.

### Database Requirements
- `orders`, `order_items` (immutable snapshots), `shipping_addresses`, `shipping_methods`, `payments`, `payment_transactions`, `inventory`, `stock_movements`, `coupons` (`used_count` increment inside transaction).

---

## 10. Login and Registration (`/login`, `/register`, `/forgot-password`, `/reset-password`)

### Purpose
Authenticate customers and administrators securely while protecting against brute-force attacks, credential leakage, and session hijacking.

### Visible Components
- **Login Form:** Email, password (with show/hide toggle), "Remember me", "Forgot password?" link, submit button, redirect to previous page or `/account`.
- **Registration Form:** Full name, email, phone (optional), password + confirmation with strength/policy hints, terms acceptance, submit button.
- **Forgot / Reset Password Forms:** Email submission -> token-based reset URL -> new password form.

### Interactions
- Client-side validation (format, required fields, password match) paired with strict server-side Form Request errors.
- On login/register success, triggers Sanctum CSRF/session establishment + guest cart merge (`POST /api/v1/cart/merge`).

### Data Requirements
- User credentials, CSRF token (`/sanctum/csrf-cookie`), password reset token.

### Backend Requirements
- Laravel Sanctum SPA HTTP-only cookie authentication (`EnsureFrontendRequestsAreStateful`), `bcrypt`/`argon2id` hashing, rate-limited auth endpoints (`5 requests/min`), generic error messages on failed login (never reveal whether an email exists during password reset or login).

### Database Requirements
- `users`, `password_reset_tokens`, `sessions` / `personal_access_tokens`, `role_user`, `audit_logs` (login/failed-login/password-reset events).

---

## 11. Customer Account (`/account/*`)

### Purpose
Give registered customers a self-service portal to manage personal details, saved delivery addresses, order history, shipment tracking, saved wishlist items, and account notifications.

### Visible Components
- **Account Sidebar/Tabs Navigation:** `Dashboard`, `Orders`, `Addresses`, `Wishlist`, `Profile & Security`, `Notifications`, `Logout`.
- **Account Overview:** Recent orders summary, default shipping address card, saved items count.
- **Order History & Detail:** Filterable list of orders with status pills, itemized breakdown, payment status, downloadable/printable invoice view, shipment tracking number & carrier link, and "Buy Again" action.
- **Address Book:** Address cards with `Default` badge, Add/Edit modal, Delete confirmation.
- **Wishlist:** Saved product grid showing live price and stock status with `Move to Cart` and `Remove` actions.
- **Profile & Security:** Update name/phone/email and change password (requires current password).

### Interactions
- Protected routes redirect unauthenticated users to `/login?redirect=/account...`.
- Every CRUD action enforces ownership (`OrderPolicy`, `AddressPolicy`: `$user->id === $record->user_id`).

### Data Requirements
- Authenticated user profile, user's orders + items + shipments + payments, saved addresses, wishlisted products, user notifications.

### Backend Requirements
- `GET/PUT /api/v1/account/profile`, `PUT /api/v1/account/password`, `apiResource /api/v1/account/addresses`, `GET /api/v1/account/orders`, `GET /api/v1/account/orders/{orderNumber}`, `GET/POST/DELETE /api/v1/account/wishlist`, `GET/PATCH /api/v1/account/notifications`.

### Database Requirements
- `users`, `shipping_addresses`, `orders`, `order_items`, `shipments`, `payments`, `wishlists`, `notifications`.

---

## 12. Footer and Informational Pages

### Purpose
Provide regulatory transparency, pre-purchase reassurance (delivery, warranty, safety/assembly), customer support routing, and secondary site navigation.

### Visible Components
- **Footer Columns:**
  - *Shop Categories:* Dirt & Pit Bikes, Quad Bikes, Scooters, Electric Bikes, Spare Parts, Warehouse Deals.
  - *Customer Support:* Contact Us, Delivery Information, Warranty & Returns, Assembly & Safety Guides, Track Your Order.
  - *Company & Legal:* About Us, Showroom Info, Terms & Conditions, Privacy Policy, Cookie Policy, Finance Information.
  - *Contact & Newsletter:* Support hours, demo helpline, email newsletter signup form.
- **Informational Pages (`/delivery`, `/warranty`, `/support`, `/showroom`, `/finance`, `/terms`, `/privacy`):** Structured rich-content pages with FAQs, shipping tier tables, warranty claim steps, and support contact form.

### Interactions
- Support contact form submits categorized inquiries (`Sales`, `Spares & Parts`, `Technical Support`, `Order Issue`) with validation and rate limiting.
- Accordion FAQs on delivery and warranty pages.

### Data Requirements
- Public `store_settings` (support email, hours, address, social links), shipping methods table (for `/delivery`), static/CMS-backed policy content.

### Backend Requirements
- `GET /api/v1/shipping-methods` (for dynamic delivery rates table on `/delivery`).
- `POST /api/v1/support/inquiries` (throttled + sanitized input).

### Database Requirements
- `store_settings`, `shipping_methods`, optional `support_inquiries` / `newsletter_subscribers` (planned in schema extension if enabled in Phase 2/3).

---

## 13. Admin Requirements (`/admin/*`)

### Purpose
Provide authorized staff with full operational control over catalog, spare-parts compatibility, pricing/discounts, inventory movements, order fulfillment, customer records, payment monitoring, reporting, and security auditing.

### Visible Components
- **Admin Shell:** Sidebar navigation, topbar with admin identity & role badge, quick search, notifications.
- **Dashboard Analytics:** Revenue KPIs, orders by status, low-stock alerts table, recent orders, recent audit events.
- **Product & Variant Manager:** Searchable product table, multi-tab product editor (General, Pricing, Variants, Images upload/reorder, Specs JSON builder, Suitability notes, Compatible Spare Parts linker).
- **Category & Brand Manager:** Tree editor for nested categories (including spare-parts 3-level hierarchy) and brand CRUD.
- **Inventory & Stock Ledger:** Per-variant stock levels, manual adjustment form (requires reason + movement type), immutable `stock_movements` history table.
- **Order & Fulfillment Console:** Status filter tabs, order detail view (customer, address, items, payment transactions), status transition actions, shipment tracking entry form, refund/cancel actions.
- **Discounts & Coupons Manager:** Date-bounded catalog discounts and coupon codes with usage tracking.
- **Customer & Role/RBAC Manager:** Customer lookup, role assignment (`super_admin`, `store_manager`, `support_agent`, `inventory_clerk`), permission matrix.
- **Payments, Reports & Audit Logs:** Payment transaction log viewer, exportable sales/inventory reports, immutable `audit_logs` filterable by actor/entity/date.
- **Store Settings:** Announcement banner text, tax/currency config, checkout/stock thresholds.

### Interactions
- Every admin route guarded by authentication + RBAC policy checks (returns `403 Forbidden` for customers).
- Destructive actions (delete, refund, cancel, role change) require confirmation modal and write an entry to `audit_logs`.

### Data Requirements
- Aggregated KPI queries, paginated admin tables, full relational joins for products/orders/payments/audits.

### Backend Requirements
- Dedicated `/api/v1/admin/*` route group protected by `auth:sanctum` + `EnsureUserHasAdminAccess` + Laravel Policies.
- Form Requests with strict image MIME/size validation (`image/jpeg`, `image/png`, `image/webp`, max size, sanitized filenames).
- Transactional inventory adjustments and order status transitions.

### Database Requirements
- `roles`, `permissions`, `role_user`, `permission_role`, `audit_logs`, `stock_movements`, `payments`, `payment_transactions`, `shipments`, `store_settings`, plus full catalog/order tables.

---

## 14. Responsive Behavior (Desktop, Tablet, Mobile)

### Purpose
Ensure frictionless shopping on mobile phones (common for parents browsing vehicles or riders checking spare parts in a garage) as well as tablets and wide desktop monitors.

### Breakpoint Strategy (Tailwind CSS)
- **Mobile (`< 768px`, default / `sm`):**
  - Single-row compact header: Hamburger menu toggle, centered logo, search toggle/bar below, cart badge.
  - Full-screen **Slide-Over Mobile Drawer** with drill-down accordion navigation for mega-menu and 3-level spare parts.
  - 2-column compact product grid (or 1-column on very narrow viewports); slide-over **Filter Drawer**; sticky bottom `Add to Cart` bar on Product Detail Pages.
  - Stacked single-column checkout with collapsible order summary accordion at top.
- **Tablet (`768px – 1023px`, `md`):**
  - 2-to-3 column product grids, expandable filter drawer or narrow sidebar, 2-column checkout layout.
- **Desktop (`>= 1024px`, `lg` / `xl`):**
  - Full multi-column mega-menu flyout on hover/click, persistent left filter sidebar on PLP, 3-to-4 column product grids, side-by-side gallery + purchase panel on PDP, sticky checkout order summary, full admin sidebar + wide data tables.
- **Accessibility & Touch Targets:** Minimum `44x44px` tap targets on mobile controls, `aria-expanded` / `aria-controls` on drawers and accordions, visible focus rings, and responsive `srcset` images.
