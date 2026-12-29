# 02 — Page Inventory & Component Inventory

This document catalogs every route/page and reusable frontend component required to reconstruct the storefront, customer portal, and admin dashboard using **Next.js (App Router) + TypeScript + Tailwind CSS**.

---

## 1. Complete Page Inventory

### 1.1 Public Storefront Pages
| Route | Page Name | Rendering Strategy | Auth Requirement | Primary Data Sources |
| :--- | :--- | :--- | :--- | :--- |
| `/` | Homepage | SSR / ISR + Client interactive drawers | Public | Bootstrap settings, featured categories, featured/best-seller products, brands |
| `/categories/[...slug]` | Category & Subcategory Landing | SSR (SEO metadata) + Client filter state | Public | Category node, breadcrumbs, children, filtered products |
| `/spare-parts` | Spare Parts Hub | SSR + Client vehicle compatibility picker | Public | Spare-part category tree, vehicle selector list, featured parts |
| `/spare-parts/[...slug]` | Nested Spare Parts Listing | SSR + Client filter/sort | Public | Spare-part subcategory, compatible vehicle filter, parts list |
| `/brands` | Brands Directory | SSR | Public | Active brands with product counts |
| `/brands/[slug]` | Brand Catalog Page | SSR + Client filter/sort | Public | Brand metadata, brand-filtered products |
| `/products/[slug]` | Product Detail Page (PDP) | SSR (dynamic SEO) + Client variant/cart | Public | Product, variants, images, specs, suitability, compatibility, reviews |
| `/search` | Search Results Page | Dynamic SSR (`searchParams`) | Public | Full-text search results, dynamic filter facets |
| `/sale` | Sale Deals Page | SSR + Client filter/sort | Public | Active discounted products (`sale_price < regular_price`) |
| `/warehouse-deals` | Warehouse & Open-Box Deals | SSR + Client filter/sort | Public | Products where `condition = 'warehouse_deal'` |
| `/gift-cards` | Digital Gift Cards | SSR + Client denomination selector | Public | Gift card product & variants |
| `/cart` | Shopping Cart | Client / Authenticated fetch | Public (Guest token / Auth) | Cart items, coupon, server-calculated totals |
| `/checkout` | Checkout Flow | Client (protected against empty cart) | Public (Guest or Auth) | Cart, saved addresses, shipping methods, Stripe PaymentIntent |
| `/checkout/confirmation/[orderNumber]` | Order Confirmation | Client / Server verify | Order owner / token | Verified order summary, payment status, dispatch estimate |
| `/orders/track` | Guest Order Tracking | Client form -> API lookup | Public (Order # + Email) | Order status, shipment tracking timeline |
| `/delivery` | Delivery & Freight Info | Static / SSR | Public | Active `shipping_methods`, delivery policy copy |
| `/warranty` | Warranty & Returns | Static / SSR | Public | Warranty policy & claim process |
| `/support` | Technical Support & Contact | Static + Client inquiry form | Public | Support categories, FAQ, contact submission |
| `/showroom`, `/finance`, `/terms`, `/privacy` | Informational & Legal Pages | Static / SSR | Public | Store settings & original legal/info copy |

### 1.2 Customer Authentication & Account Portal
| Route | Page Name | Rendering Strategy | Auth Requirement | Primary Data Sources |
| :--- | :--- | :--- | :--- | :--- |
| `/login` | Customer Login | Client form | Guest only (redirects if authed) | Sanctum CSRF + login API |
| `/register` | Customer Registration | Client form | Guest only | Sanctum CSRF + register API |
| `/forgot-password` | Request Password Reset | Client form | Guest only | Password reset email trigger |
| `/reset-password` | Reset Password | Client form (`token` + `email`) | Guest only | Password reset endpoint |
| `/account` | Account Overview | Client (Auth Guard) | `customer` / Auth | User summary, recent orders, default address |
| `/account/orders` | Order History | Client (Auth Guard) | `customer` / Auth | Paginated user orders |
| `/account/orders/[orderNumber]` | Order Detail & Invoice | Client (Auth Guard) | `customer` (Owner policy) | Order items, snapshots, payments, shipments |
| `/account/addresses` | Address Book | Client (Auth Guard) | `customer` (Owner policy) | User `shipping_addresses` |
| `/account/wishlist` | Saved Wishlist | Client (Auth Guard) | `customer` / Auth | User `wishlists` joined with live price/stock |
| `/account/profile` | Profile & Security | Client (Auth Guard) | `customer` / Auth | Profile edit & password change |
| `/account/notifications` | Account Notifications | Client (Auth Guard) | `customer` / Auth | User `notifications` |

### 1.3 Admin Dashboard Pages
| Route | Page Name | Auth / Permission Guard | Primary Purpose |
| :--- | :--- | :--- | :--- |
| `/admin/login` | Admin Sign In | Guest (Admin redirect) | Separate admin login entry |
| `/admin` | Admin Analytics Overview | `admin.access` | KPI cards, revenue chart, low-stock alerts, recent orders |
| `/admin/products` | Product Catalog List | `products.view` | Search, filter, status toggle, quick stock view |
| `/admin/products/new` & `/admin/products/[id]` | Product Editor | `products.manage` | General info, variants, images, specs, suitability, compatibilities |
| `/admin/categories` | Category Tree Manager | `categories.manage` | Nested parent/child management (vehicles & spare parts) |
| `/admin/brands` | Brand Manager | `brands.manage` | Brand CRUD and featured status |
| `/admin/inventory` | Inventory & Stock Movements | `inventory.manage` | Stock adjustments + immutable movement ledger |
| `/admin/orders` & `/admin/orders/[id]` | Order & Shipment Console | `orders.manage` | Status updates, tracking numbers, refunds/cancellations |
| `/admin/customers` | Customer Directory | `customers.view` | Customer accounts, order totals, active status |
| `/admin/discounts` | Discounts & Coupons | `discounts.manage` | Catalog discounts & promo code rules |
| `/admin/payments` | Payment Transactions | `payments.view` | Payment intents, webhook events, failure diagnostics |
| `/admin/reports` | Sales & Inventory Reports | `reports.view` | Date-range revenue, top SKUs, stock valuation |
| `/admin/audit-logs` | Audit Trail | `audit_logs.view` | Filterable immutable admin/security event log |
| `/admin/roles` | Roles & Permissions | `roles.manage` | RBAC role/permission assignment |
| `/admin/settings` | Store Settings | `settings.manage` | Announcement bar, currency/tax, shipping thresholds |

---

## 2. Reusable Component Inventory

### 2.1 Core UI Primitives (`src/components/ui/`)
| Component | Key Props | Responsibility |
| :--- | :--- | :--- |
| `Button` | `variant`, `size`, `isLoading`, `disabled`, `leftIcon` | Accessible button with spinner state and consistent focus ring |
| `Input` / `Select` / `Textarea` | `label`, `error`, `helperText`, `required` | Form controls bound cleanly to React Hook Form + Zod validation |
| `Badge` | `tone` (`sale`, `stock`, `preorder`, `deal`, `neutral`) | Status/promotional pills across cards, PDP, and orders |
| `Modal` & `Drawer` | `isOpen`, `onClose`, `title`, `size/side` | Accessible focus-trapped overlays for mini-cart, mobile menu, filters, confirmations |
| `Breadcrumbs` | `items: { label, href }[]` | SEO-friendly semantic `<nav aria-label="Breadcrumb">` |
| `Pagination` | `currentPage`, `lastPage`, `onPageChange` | URL-synced pagination bar |
| `Skeleton` | `variant`, `count` | Loading placeholders preventing layout shift |
| `ToastProvider` | Context hook `useToast()` | Non-blocking feedback notifications (added to cart, validation alerts, errors) |
| `ConfirmDialog` | `title`, `message`, `onConfirm`, `destructive` | Reusable confirmation prompt for deletes, cancellations, and admin actions |

### 2.2 Layout & Navigation (`src/components/layout/`)
| Component | Key Props / State | Responsibility |
| :--- | :--- | :--- |
| `AnnouncementBar` | `message`, `link`, `dismissible` | Top promotional/dispatch banner controlled by store settings |
| `SiteHeader` | Consumes `AuthContext` & `CartContext` | Sticky header with logo, search bar, account menu, wishlist badge, cart trigger |
| `MegaMenu` | `categoriesTree`, `featuredBrands` | Desktop multi-column flyout supporting 2-level vehicle & 3-level spare-parts nesting |
| `MobileNavDrawer` | `categoriesTree`, `isOpen` | Touch-friendly drill-down navigation drawer for mobile/tablet |
| `SearchAutocomplete` | `query`, `debouncedResults` | Live search dropdown grouping matching products, categories, and brands |
| `SiteFooter` | `settings` | Multi-column links, customer service info, newsletter form, legal disclaimers |

### 2.3 Catalog, Product & Spare Parts (`src/components/catalog/`)
| Component | Key Props / State | Responsibility |
| :--- | :--- | :--- |
| `ProductCard` | `product`, `onQuickAdd`, `onWishlistToggle` | Uniform grid/list card showing image, badges, brand, title, rating, price, stock, quick actions |
| `PriceDisplay` | `regularPrice`, `salePrice`, `currency` | Formats GBP amounts safely (`Intl.NumberFormat`) with savings calculation |
| `StockBadge` | `quantityAvailable`, `lowStockThreshold`, `allowPreorder`, `preorderEta` | Communicates real-time availability clearly |
| `FilterSidebar` | `facets`, `activeFilters`, `onFilterChange` | Collapsible faceted filters (price, brand, stock, engine/voltage, condition, compatibility) |
| `SortToolbar` | `total`, `sort`, `viewMode` | Displays result count, active filter chips, sort selector, mobile filter button |
| `VehiclePartsFinder` | `vehicles`, `selectedVehicleSlug` | Interactive selector on `/spare-parts` to filter parts compatible with a chosen bike/quad |
| `ProductGallery` | `images`, `selectedVariantId` | Main image stage, thumbnails, keyboard navigation, and zoom lightbox |
| `VariantSelector` | `variants`, `selectedVariantId`, `onSelect` | Attribute pills/swatches; disables unavailable combinations and updates SKU/price/stock |
| `SpecificationTable` | `specifications` | Renders key-value mechanical/electrical specs cleanly |
| `SuitabilityGuide` | `suitabilityNotes`, `assemblyRequired` | Displays rider seat/leg measurements, weight limit, and assembly/safety notices |
| `FinanceEstimateWidget` | `price` | Shows illustrative monthly payment breakdown (clearly marked as demo estimate) |
| `ReviewSection` | `productSlug`, `reviews`, `canReview` | Rating summary histogram, verified-buyer badges, review submission form |

### 2.4 Cart, Checkout & Customer Account (`src/components/checkout/`, `src/components/account/`)
| Component | Key Props / State | Responsibility |
| :--- | :--- | :--- |
| `MiniCartDrawer` | `cart`, `isOpen` | Slide-over cart preview with quantity adjustments and checkout shortcut |
| `CartItemRow` | `item`, `onUpdateQty`, `onRemove` | Line-item controls with stock validation feedback |
| `CouponForm` | `appliedCoupon`, `onApply`, `onRemove` | Promo code submission and discount display |
| `AddressForm` & `AddressCard` | `address`, `onSubmit`, `onSelect` | Validated shipping/billing address capture and selection |
| `ShippingMethodSelector` | `methods`, `selectedId`, `onSelect` | Displays parcel vs. palletized freight vs. collection options and fees |
| `StripePaymentForm` | `clientSecret`, `onPaymentSuccess` | Mounts Stripe Payment Element securely; never handles raw card numbers directly |
| `OrderSummaryCard` | `pricingBreakdown` | Displays server-computed subtotal, discount, shipping, tax, and grand total |
| `OrderTimeline` | `orderStatus`, `shipment` | Visual tracking stepper (`Paid -> Processing -> Dispatched -> Delivered`) |

### 2.5 Admin Dashboard (`src/components/admin/`)
| Component | Key Props / State | Responsibility |
| :--- | :--- | :--- |
| `AdminSidebar` & `AdminTopbar` | `userPermissions` | Filters admin nav links by user permissions; displays current admin role |
| `StatCard` | `label`, `value`, `delta`, `trend` | Dashboard KPI widget |
| `DataTable` | `columns`, `rows`, `pagination`, `onSort` | Reusable sortable/paginated admin table with loading/empty states |
| `SpecBuilder` | `value: Record<string, string>`, `onChange` | Dynamic key-value editor for vehicle/part specifications |
| `ImageUploader` | `productId`, `images`, `onUpload` | Validated multi-image upload with primary flag & sort ordering |
| `StockAdjustmentModal` | `variant`, `onSubmit` | Captures delta, movement type, and audit reason |
