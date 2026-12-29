# Step 10: Next.js ↔ Laravel Product Catalogue Data Flow

This document explains how product browsing, nested category navigation, faceted filtering, sorting, search, and pagination flow between the **Next.js App Router frontend** and the **Laravel `/api/v1` backend**.

---

## 1. End-to-End Request & State Sequence

```mermaid
sequenceDiagram
    autonumber
    actor Shopper
    participant Next as "Next.js (CatalogListingClient)"
    participant URL as "Browser URL (?brand=...&sort=...&page=...)"
    participant API as "Laravel Router (/api/v1)"
    participant FormReq as "ProductFilterRequest"
    participant Service as "ProductService & CategoryService"
    participant DB as "MySQL 8 / SQLite"

    %% Initial Category / Subcategory Navigation
    Shopper->>Next: Navigate to /spare-parts or /categories/[slug]
    Next->>API: GET /api/v1/categories/{slug}
    API->>DB: Query category, ancestors chain, and active children
    API-->>Next: Breadcrumb ancestors + subcategory pills
    Next->>API: GET /api/v1/brands (facet counts)

    %% URL-Synchronized Filter / Sort / Page Mutation
    Shopper->>Next: Toggle brand checkbox, enter Min/Max price, change Sort, or click Page 2
    Next->>URL: router.replace() updates URL query string (resets page=1 on filter change)
    Next->>API: GET /api/v1/products?category=...&brand=...&min_price=...&sort=price_asc&page=2
    API->>FormReq: Validate & whitelist sort keys, numeric bounds, and page >= 1
    alt Invalid query parameter
        FormReq-->>Next: 422 JSON error envelope
    else Valid query
        FormReq->>Service: Pass validated filter array
        Service->>DB: Expand descendant category IDs + apply parameterized filters & correlated price sort
        DB-->>Service: Paginated Eloquent collection (eager-loaded, zero N+1)
        Service-->>Next: ProductResource[] + meta (current_page, last_page, per_page, total)
        Next-->>Shopper: Render ProductCard grid + Active Filter Chips + PaginationBar
    end
```

---

## 2. Why Filtering & Pagination Run on the Backend

1. **Accurate Pagination Across Large Catalogs:** Fetching only 12–24 products per page (`meta.per_page`, `meta.total`, `meta.last_page`) keeps payloads small while evaluating filters across the entire database.
2. **Authoritative Pricing & Stock:** `min_price`/`max_price` filters and `price_asc`/`price_desc` sorting evaluate `CAST(COALESCE(sale_price, regular_price) AS DECIMAL(12,2))` directly in SQL against active `prices` rows, while `in_stock=1` checks `quantity_on_hand > quantity_reserved`.
3. **SQL Injection Prevention:** `ProductFilterRequest` strictly whitelists `sort` (`newest,price_asc,price_desc,name_asc,name_desc,best_selling`) and binds all search/price parameters safely.
4. **Bookmarkable URLs:** `CatalogListingClient` stores active filters, sorting, and page numbers in URL search parameters (`useSearchParams()` + `router.replace()`), so refreshing or sharing a filtered catalog URL reproduces the exact same query.
