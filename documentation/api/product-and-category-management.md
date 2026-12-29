# Step 7: Product, Category, Brand & Inventory Management API

## 1. Key Architectural Guarantees

1. **Authoritative Server Pricing:** Customer-facing endpoints never accept prices from request payloads. `Product::resolveActivePrice()` resolves the active `prices` record for a variant (or base product fallback) in `DECIMAL(12, 2)`.
2. **Nested Categories (`categories.parent_id`):** Supports multi-level vehicle and 3-level spare-parts taxonomies. `CategoryService` prevents circular parent loops and blocks deleting categories with children or products.
3. **Variant-Level Stock & Immutable Ledger:** Every buyable SKU (`ProductVariant`) owns a 1-to-1 `Inventory` row locked via `SELECT ... FOR UPDATE` (`lockForUpdate()`) during adjustments, preventing negative stock or dipping below `quantity_reserved`. Every change appends a `StockMovement` row.
4. **Least-Privilege Authorization:** Public routes are strictly read-only (`status = 'active'`). Admin mutations enforce `auth:sanctum` + `active.account` + `admin.access` + granular `permission:*` middleware + Laravel Policies.
5. **Secure Image Uploads:** Validated for real image MIME (`jpg,jpeg,png,webp`, max 5MB) and stored under randomized UUID filenames on the `public` filesystem disk.

---

## 2. Endpoints Overview (`/api/v1`)

| Area | Public (Read-Only) | Admin (Protected) |
| :--- | :--- | :--- |
| **Categories** | `GET /categories`, `GET /categories/{slug}` | `CRUD /admin/categories` (`categories.manage`) |
| **Brands** | `GET /brands`, `GET /brands/{slug}` | `CRUD /admin/brands` (`brands.manage`) |
| **Products** | `GET /products` (filter/sort/paginate), `GET /products/{slug}` | `GET /admin/products`, `POST/PUT/PATCH/DELETE /admin/products`, `POST /admin/products/{id}/archive` |
| **Variants & Pricing** | Included inside `ProductResource` | `POST /admin/products/{id}/variants`, `PATCH /admin/products/{id}/variants/{variant}`, `PUT /admin/products/{id}/pricing` |
| **Images & Fitment** | Included inside `ProductResource` | `POST /admin/products/{id}/images`, `DELETE /admin/products/{id}/images/{image}`, `PUT /admin/products/{id}/compatibilities` |
| **Inventory** | Computed availability badge (`in_stock`, `low_stock`, `preorder`, `out_of_stock`) | `GET /admin/inventory`, `POST /admin/inventory/{variant}/adjust`, `GET /admin/inventory/{variant}/movements` |
