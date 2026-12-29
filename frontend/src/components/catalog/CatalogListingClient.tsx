"use client";

import React, { useCallback, useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { ProductCard } from "@/components/catalog";
import {
  FilterSidebar,
  type CatalogFilterValues,
} from "@/components/catalog/FilterSidebar";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import {
  Button,
  Drawer,
  ErrorMessage,
  Modal,
  PaginationBar,
  ProductCardSkeleton,
  Select,
} from "@/components/ui";
import { useCart } from "@/context/CartContext";
import {
  fetchBrands,
  fetchCategoryBySlug,
  fetchProducts,
  mapApiProductToCard,
  type ApiBrand,
  type ApiCategory,
  type ApiProduct,
  type ProductQueryParams,
} from "@/lib/catalog-api";
import { formatGbp } from "@/lib/format";
import type { BreadcrumbItem, ProductCardItem } from "@/types/design-system";

export interface CatalogListingClientProps {
  title: string;
  subtitle?: string;
  breadcrumbs: BreadcrumbItem[];
  initialQuery: ProductQueryParams;
  /** Optional category slug to hydrate dynamic ancestors & nested subcategories from Laravel. */
  categorySlug?: string;
  /** Base route prefix used for subcategory pills (e.g. "/categories" or "/spare-parts"). */
  subcategoryBasePath?: string;
  showCompatibilityFilter?: boolean;
  hideBrandFilter?: boolean;
  saleOnly?: boolean;
}

/**
 * Full-featured live catalog page supporting nested category navigation,
 * URL-synchronized faceted filters, backend sorting, pagination, quick-view modal,
 * and loading/empty/error states.
 */
export function CatalogListingClient({
  title,
  subtitle,
  breadcrumbs,
  initialQuery,
  categorySlug,
  subcategoryBasePath = "/categories",
  showCompatibilityFilter = false,
  hideBrandFilter = false,
  saleOnly = false,
}: CatalogListingClientProps) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const cart = useCart();

  // Derive filter, sort, and page state directly from URL search params for bookmarkability.
  const filterValues: CatalogFilterValues = useMemo(
    () => ({
      brands: (searchParams.get("brand") ?? initialQuery.brand ?? "")
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean),
      minPrice: searchParams.get("min_price") ?? "",
      maxPrice: searchParams.get("max_price") ?? "",
      inStock: searchParams.get("in_stock") === "1",
      condition: searchParams.get("condition") ?? initialQuery.condition ?? "",
      compatibleWith: searchParams.get("compatible_with") ?? initialQuery.compatible_with ?? "",
    }),
    [searchParams, initialQuery]
  );

  const sort = searchParams.get("sort") ?? initialQuery.sort ?? "newest";
  const page = Math.max(1, Number.parseInt(searchParams.get("page") ?? "1", 10) || 1);
  const perPage = Math.max(
    1,
    Math.min(50, Number.parseInt(searchParams.get("per_page") ?? String(initialQuery.per_page ?? 12), 10) || 12)
  );
  const searchQuery = searchParams.get("q") ?? initialQuery.q ?? "";

  const [products, setProducts] = useState<ProductCardItem[]>([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: perPage, total: 0 });
  const [brands, setBrands] = useState<ApiBrand[]>([]);
  const [vehicles, setVehicles] = useState<ApiProduct[]>([]);
  const [categoryMeta, setCategoryMeta] = useState<{
    category: ApiCategory;
    ancestors: Array<{ id: number; name: string; slug: string }>;
  } | null>(null);

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [mobileFiltersOpen, setMobileFiltersOpen] = useState(false);
  const [quickViewProduct, setQuickViewProduct] = useState<ProductCardItem | null>(null);

  const pushQueryParams = useCallback(
    (updates: Record<string, string | null>) => {
      const next = new URLSearchParams(searchParams.toString());
      Object.entries(updates).forEach(([key, value]) => {
        if (value === null || value === "") {
          next.delete(key);
        } else {
          next.set(key, value);
        }
      });
      const qs = next.toString();
      setLoading(true);
      setError(null);
      router.replace(`${pathname}${qs ? `?${qs}` : ""}`, { scroll: false });
    },
    [pathname, router, searchParams]
  );

  const handleFilterChange = (next: CatalogFilterValues) => {
    pushQueryParams({
      brand: next.brands.length > 0 ? next.brands.join(",") : null,
      min_price: next.minPrice || null,
      max_price: next.maxPrice || null,
      in_stock: next.inStock ? "1" : null,
      condition: next.condition || null,
      compatible_with: next.compatibleWith || null,
      page: "1",
    });
  };

  const handleClearAll = () => {
    pushQueryParams({
      brand: null,
      min_price: null,
      max_price: null,
      in_stock: null,
      condition: null,
      compatible_with: null,
      page: "1",
    });
  };

  const fetchListing = useCallback(async () => {
    return fetchProducts({
      ...initialQuery,
      category: categorySlug ?? initialQuery.category,
      brand: filterValues.brands.length > 0 ? filterValues.brands.join(",") : undefined,
      min_price: filterValues.minPrice || undefined,
      max_price: filterValues.maxPrice || undefined,
      in_stock: filterValues.inStock || undefined,
      condition: filterValues.condition || undefined,
      compatible_with: filterValues.compatibleWith || undefined,
      on_sale: saleOnly || initialQuery.on_sale || undefined,
      q: searchQuery || undefined,
      sort,
      per_page: perPage,
      page,
    });
  }, [initialQuery, categorySlug, filterValues, saleOnly, searchQuery, sort, perPage, page]);

  const retryLoad = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await fetchListing();
      setProducts((res.data ?? []).map(mapApiProductToCard));
      setMeta({
        current_page: res.meta?.current_page ?? 1,
        last_page: res.meta?.last_page ?? 1,
        per_page: res.meta?.per_page ?? perPage,
        total: res.meta?.total ?? 0,
      });
    } catch {
      setError("Unable to load products from the Laravel catalog API.");
    } finally {
      setLoading(false);
    }
  }, [fetchListing, perPage]);

  // Fetch facet options (brands, optional vehicles for compatibility, category hierarchy).
  useEffect(() => {
    let active = true;

    fetchBrands(false)
      .then((list) => {
        if (active) setBrands(list);
      })
      .catch(() => {});

    if (showCompatibilityFilter) {
      fetchProducts({ product_type: "vehicle", per_page: 25 })
        .then((res) => {
          if (active) setVehicles(res.data ?? []);
        })
        .catch(() => {});
    }

    if (categorySlug) {
      fetchCategoryBySlug(categorySlug)
        .then((info) => {
          if (active) setCategoryMeta(info);
        })
        .catch(() => {
          if (active) setCategoryMeta(null);
        });
    }

    return () => {
      active = false;
    };
  }, [categorySlug, showCompatibilityFilter]);

  // Fetch filtered, sorted, paginated products from Laravel whenever query params change.
  useEffect(() => {
    let active = true;
    fetchListing()
      .then((res) => {
        if (!active) return;
        setProducts((res.data ?? []).map(mapApiProductToCard));
        setMeta({
          current_page: res.meta?.current_page ?? 1,
          last_page: res.meta?.last_page ?? 1,
          per_page: res.meta?.per_page ?? perPage,
          total: res.meta?.total ?? 0,
        });
        setError(null);
      })
      .catch(() => {
        if (active) setError("Unable to load products from the Laravel catalog API.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [fetchListing, perPage]);

  const effectiveBreadcrumbs: BreadcrumbItem[] = useMemo(() => {
    if (!categoryMeta) return breadcrumbs;
    return [
      { label: "Home", href: "/" },
      ...categoryMeta.ancestors.map((anc) => ({
        label: anc.name,
        href:
          anc.slug === "spare-parts"
            ? "/spare-parts"
            : `${subcategoryBasePath}/${anc.slug}`,
      })),
      { label: categoryMeta.category.name },
    ];
  }, [categoryMeta, breadcrumbs, subcategoryBasePath]);

  const activeFilterChips: Array<{ key: string; label: string; onRemove: () => void }> = [];
  if (filterValues.inStock) {
    activeFilterChips.push({
      key: "in_stock",
      label: "In Stock Only",
      onRemove: () => pushQueryParams({ in_stock: null, page: "1" }),
    });
  }
  if (filterValues.minPrice || filterValues.maxPrice) {
    activeFilterChips.push({
      key: "price",
      label: `Price: £${filterValues.minPrice || "0"} – £${filterValues.maxPrice || "∞"}`,
      onRemove: () => pushQueryParams({ min_price: null, max_price: null, page: "1" }),
    });
  }
  if (filterValues.brands.length > 0 && !hideBrandFilter) {
    filterValues.brands.forEach((slug) => {
      activeFilterChips.push({
        key: `brand-${slug}`,
        label: `Brand: ${slug}`,
        onRemove: () => {
          const remaining = filterValues.brands.filter((b) => b !== slug);
          pushQueryParams({ brand: remaining.length > 0 ? remaining.join(",") : null, page: "1" });
        },
      });
    });
  }
  if (filterValues.condition) {
    activeFilterChips.push({
      key: "condition",
      label: `Condition: ${filterValues.condition.replace("_", " ")}`,
      onRemove: () => pushQueryParams({ condition: null, page: "1" }),
    });
  }
  if (filterValues.compatibleWith) {
    activeFilterChips.push({
      key: "compat",
      label: `Fits: ${filterValues.compatibleWith}`,
      onRemove: () => pushQueryParams({ compatible_with: null, page: "1" }),
    });
  }

  const displayTitle = categoryMeta?.category.name ?? title;
  const displaySubtitle = categoryMeta?.category.description ?? subtitle;
  const subcategories = categoryMeta?.category.children ?? [];

  return (
    <StoreShell>
      <Container className="space-y-6 py-8 sm:py-10">
        {/* Category / Page Header & Nested Subcategory Navigation */}
        <div className="space-y-4 border-b border-[var(--color-border)] pb-6">
          <Breadcrumbs items={effectiveBreadcrumbs} />

          <div className="flex flex-wrap items-end justify-between gap-4">
            <div>
              <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
                {displayTitle}
              </h1>
              {displaySubtitle && (
                <p className="mt-1 max-w-2xl text-sm text-[var(--color-ink-muted)]">
                  {displaySubtitle}
                </p>
              )}
            </div>

            <div className="flex flex-wrap items-end gap-3">
              <Button
                variant="outline"
                size="md"
                className="lg:hidden"
                onClick={() => setMobileFiltersOpen(true)}
              >
                Filters {activeFilterChips.length > 0 ? `(${activeFilterChips.length})` : ""}
              </Button>

              <div className="w-44 sm:w-48">
                <Select
                  label="Sort by"
                  value={sort}
                  onChange={(e) => pushQueryParams({ sort: e.target.value, page: "1" })}
                  options={[
                    { value: "newest", label: "Latest First" },
                    { value: "price_asc", label: "Price: Low to High" },
                    { value: "price_desc", label: "Price: High to Low" },
                    { value: "name_asc", label: "Name: A–Z" },
                    { value: "name_desc", label: "Name: Z–A" },
                    { value: "best_selling", label: "Best Selling" },
                  ]}
                />
              </div>

              <div className="w-28">
                <Select
                  label="Per page"
                  value={String(perPage)}
                  onChange={(e) => pushQueryParams({ per_page: e.target.value, page: "1" })}
                  options={[
                    { value: "4", label: "4" },
                    { value: "12", label: "12" },
                    { value: "24", label: "24" },
                  ]}
                />
              </div>
            </div>
          </div>

          {/* Nested Subcategory Navigation Pills */}
          {subcategories.length > 0 && (
            <div className="flex flex-wrap items-center gap-2 pt-1" aria-label="Subcategories">
              <span className="text-xs font-bold uppercase tracking-wider text-[var(--color-ink-muted)]">
                Subcategories:
              </span>
              {subcategories.map((child) => (
                <Link
                  key={child.id}
                  href={`${subcategoryBasePath}/${child.slug}`}
                  className="rounded-full border border-[var(--color-border-strong)] bg-[var(--color-surface)] px-3.5 py-1.5 text-xs font-semibold text-[var(--color-foreground)] transition hover:border-[var(--color-brand-primary)] hover:text-[var(--color-brand-primary)]"
                >
                  {child.name}
                </Link>
              ))}
            </div>
          )}

          {/* Active Filter Chips */}
          {activeFilterChips.length > 0 && (
            <div className="flex flex-wrap items-center gap-2 pt-1">
              {activeFilterChips.map((chip) => (
                <button
                  key={chip.key}
                  type="button"
                  onClick={chip.onRemove}
                  className="inline-flex items-center gap-1.5 rounded-full bg-[var(--color-brand-primary-soft)] px-3 py-1 text-xs font-semibold text-[var(--color-brand-primary)] hover:bg-orange-100 cursor-pointer"
                >
                  <span>{chip.label}</span>
                  <span aria-hidden="true">✕</span>
                </button>
              ))}
            </div>
          )}
        </div>

        {/* Main 2-Column Catalog Layout (Desktop Sidebar + Product Grid) */}
        <div className="grid gap-8 lg:grid-cols-12">
          <div className="hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 self-start lg:col-span-3 lg:block">
            <FilterSidebar
              key={`desktop-${filterValues.minPrice}-${filterValues.maxPrice}`}
              brands={brands}
              vehicles={vehicles}
              showCompatibilityFilter={showCompatibilityFilter}
              hideBrandFilter={hideBrandFilter}
              values={filterValues}
              onChange={handleFilterChange}
              onClearAll={handleClearAll}
            />
          </div>

          <div className="space-y-6 lg:col-span-9">
            {error && <ErrorMessage message={error} onRetry={retryLoad} />}

            {loading ? (
              <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                {Array.from({ length: 6 }).map((_, idx) => (
                  <ProductCardSkeleton key={idx} />
                ))}
              </div>
            ) : products.length === 0 ? (
              <div className="flex flex-col items-center justify-center gap-3 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-6 py-14 text-center">
                <h2 className="text-lg font-bold text-[var(--color-foreground)]">
                  No matching products found
                </h2>
                <p className="max-w-md text-sm text-[var(--color-ink-muted)]">
                  Try widening your price range, clearing brand filters, or checking all stock statuses.
                </p>
                {activeFilterChips.length > 0 && (
                  <Button variant="outline" size="sm" onClick={handleClearAll}>
                    Clear All Filters
                  </Button>
                )}
              </div>
            ) : (
              <>
                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                  {products.map((product, index) => (
                    <ProductCard
                      key={product.id}
                      product={product}
                      priority={index < 3}
                      onAddToCart={(p) => cart.addToCart(p)}
                      onQuickView={(p) => setQuickViewProduct(p)}
                    />
                  ))}
                </div>

                <PaginationBar
                  currentPage={meta.current_page}
                  lastPage={meta.last_page}
                  total={meta.total}
                  perPage={meta.per_page}
                  onPageChange={(nextPage) => pushQueryParams({ page: String(nextPage) })}
                />
              </>
            )}
          </div>
        </div>
      </Container>

      {/* Mobile Filter Drawer */}
      <Drawer
        isOpen={mobileFiltersOpen}
        onClose={() => setMobileFiltersOpen(false)}
        title="Filter Products"
        side="left"
      >
        <FilterSidebar
          key={`mobile-${filterValues.minPrice}-${filterValues.maxPrice}`}
          brands={brands}
          vehicles={vehicles}
          showCompatibilityFilter={showCompatibilityFilter}
          hideBrandFilter={hideBrandFilter}
          values={filterValues}
          onChange={(next) => {
            handleFilterChange(next);
            setMobileFiltersOpen(false);
          }}
          onClearAll={() => {
            handleClearAll();
            setMobileFiltersOpen(false);
          }}
        />
      </Drawer>

      {/* Quick View Modal */}
      <Modal
        isOpen={Boolean(quickViewProduct)}
        onClose={() => setQuickViewProduct(null)}
        title={quickViewProduct?.name ?? "Product Preview"}
        description={quickViewProduct ? `SKU: ${quickViewProduct.sku}` : undefined}
        footer={
          quickViewProduct && (
            <>
              <Link
                href={`/products/${quickViewProduct.slug}`}
                onClick={() => setQuickViewProduct(null)}
                className="inline-flex h-10 items-center justify-center rounded-lg border border-[var(--color-border-strong)] px-4 text-sm font-semibold hover:bg-[var(--color-surface-muted)]"
              >
                Full Specifications
              </Link>
              <Button
                onClick={() => {
                  cart.addToCart(quickViewProduct);
                  setQuickViewProduct(null);
                }}
              >
                Add to Cart
              </Button>
            </>
          )
        }
      >
        {quickViewProduct && (
          <div className="space-y-3 text-sm">
            <p className="font-semibold">Brand: {quickViewProduct.brandName ?? "ApexTrail"}</p>
            <p className="text-lg font-extrabold text-[var(--color-brand-primary)]">
              {formatGbp(quickViewProduct.salePrice ?? quickViewProduct.regularPrice)}
            </p>
            <p className="text-[var(--color-ink-secondary)]">
              Status:{" "}
              <strong className="uppercase">
                {quickViewProduct.availabilityStatus.replace("_", " ")}
              </strong>
            </p>
          </div>
        )}
      </Modal>
    </StoreShell>
  );
}
