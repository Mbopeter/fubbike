import { resolveRuntimeApiBaseUrl } from "@/lib/api";
import type {
  CategoryCardItem,
  NavCategoryItem,
  ProductCardItem,
  StockAvailabilityStatus,
} from "@/types/design-system";

/**
 * Type definitions mirroring the Laravel `/api/v1/*` JSON envelopes and resources.
 */
export interface ApiEnvelope<T> {
  success: boolean;
  message: string;
  data: T;
  errors: unknown;
  meta: {
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
  } | null;
}

export interface ApiCategory {
  id: number;
  parent_id: number | null;
  name: string;
  slug: string;
  type: "vehicle" | "spare_part" | "gear" | "general";
  description: string | null;
  image_path: string | null;
  sort_order: number;
  is_active: boolean;
  show_in_mega_menu: boolean;
  products_count?: number;
  children?: ApiCategory[];
}

export interface ApiBrand {
  id: number;
  name: string;
  slug: string;
  logo_path: string | null;
  description: string | null;
  is_featured: boolean;
  is_active: boolean;
  products_count?: number;
}

export interface ApiProduct {
  id: number;
  name: string;
  slug: string;
  sku: string;
  product_type: "vehicle" | "spare_part" | "gear" | "gift_card";
  condition: "new" | "warehouse_deal" | "refurbished";
  condition_notes: string | null;
  short_description: string | null;
  description: string | null;
  specifications: Record<string, unknown>;
  suitability_notes: Record<string, unknown>;
  assembly_required: boolean;
  is_featured: boolean;
  is_best_seller: boolean;
  status: string;
  price: {
    currency: string;
    regular_price: string;
    sale_price: string | null;
    effective_price: string;
    discount_percent: number;
  } | null;
  availability: {
    total_available_quantity: number;
    status: StockAvailabilityStatus;
  };
  category?: ApiCategory | null;
  category_ancestors?: Array<{ id: number; name: string; slug: string; type: string }>;
  brand?: ApiBrand | null;
  images?: Array<{
    id: number;
    product_variant_id?: number | null;
    path: string;
    url: string;
    alt_text: string | null;
    is_primary: boolean;
  }>;
  variants?: Array<{
    id: number;
    sku: string;
    name: string;
    attributes: Record<string, unknown>;
    weight_kg: string | null;
    is_default: boolean;
    is_active: boolean;
    price: ApiProduct["price"];
    inventory: {
      available_quantity: number;
      availability_status: StockAvailabilityStatus;
      allow_preorder: boolean;
      preorder_eta: string | null;
    } | null;
  }>;
  compatible_parts?: Array<{ id: number; name: string; slug: string; sku: string; fitment_notes: string | null }>;
  compatible_vehicles?: Array<{ id: number; name: string; slug: string; sku: string; fitment_notes: string | null }>;
}

/**
 * Resolves curated local high-resolution photography when database rows use demo `placeholders/` paths.
 */
export function resolveProductArtwork(product: Pick<ApiProduct, "slug" | "product_type" | "images">): string {
  const primary = product.images?.find((img) => img.is_primary) ?? product.images?.[0];
  if (primary?.url && !primary.path.startsWith("placeholders/")) {
    return primary.url;
  }

  if (product.slug.includes("quad")) return "/images/catalog/quad-bike.jpg";
  if (product.slug.includes("balance") || product.slug.includes("electric")) {
    return "/images/catalog/electric-bike.jpg";
  }
  if (product.product_type === "gear" || product.slug.includes("helmet")) {
    return "/images/catalog/helmet.jpg";
  }
  if (product.slug.includes("brake")) return "/images/catalog/brake-pads.jpg";
  if (product.slug.includes("filter") || product.product_type === "spare_part") {
    return "/images/catalog/air-filter.jpg";
  }
  return "/images/catalog/pit-bike.jpg";
}

export function resolveCategoryArtwork(slug: string, type: ApiCategory["type"]): string {
  if (slug.includes("quad")) return "/images/catalog/quad-bike.jpg";
  if (slug.includes("electric")) return "/images/catalog/electric-bike.jpg";
  if (slug.includes("helmet") || type === "gear") return "/images/catalog/helmet.jpg";
  if (slug.includes("brake")) return "/images/catalog/brake-pads.jpg";
  if (slug.includes("filter") || slug.includes("engine")) return "/images/catalog/air-filter.jpg";
  if (type === "spare_part" || slug.includes("spare-parts")) {
    return "/images/banners/promo-spare-parts.jpg";
  }
  return "/images/catalog/pit-bike.jpg";
}

/**
 * Maps a Laravel `ProductResource` payload to the Step 8 `ProductCardItem` contract.
 */
export function mapApiProductToCard(product: ApiProduct): ProductCardItem {
  const defaultVariant =
    product.variants?.find((v) => v.is_default) ?? product.variants?.[0] ?? null;

  return {
    id: product.id,
    defaultVariantId: defaultVariant?.id ?? null,
    name: product.name,
    slug: product.slug,
    sku: product.sku,
    brandName: product.brand?.name ?? "ApexTrail",
    imageSrc: resolveProductArtwork(product),
    imageAlt: product.images?.[0]?.alt_text ?? product.name,
    regularPrice: product.price?.regular_price ?? "0.00",
    salePrice: product.price?.sale_price ?? null,
    discountPercent: product.price?.discount_percent ?? 0,
    condition: product.condition,
    availabilityStatus: product.availability?.status ?? "out_of_stock",
    availableQuantity: product.availability?.total_available_quantity ?? 0,
    isFeatured: product.is_featured,
  };
}

/**
 * Maps a Laravel `CategoryResource` tree into `NavCategoryItem[]` for MegaMenu and MobileNavDrawer.
 */
export function mapApiCategoryToNav(category: ApiCategory): NavCategoryItem {
  const baseHref =
    category.type === "spare_part"
      ? category.slug === "spare-parts"
        ? "/spare-parts"
        : `/spare-parts/${category.slug}`
      : `/categories/${category.slug}`;

  return {
    id: String(category.id),
    name: category.name,
    slug: category.slug,
    href: baseHref,
    type: category.type,
    children: category.children?.map(mapApiCategoryToNav),
  };
}

/**
 * Maps a Laravel `CategoryResource` into a storefront `CategoryCardItem`.
 */
export function mapApiCategoryToCard(category: ApiCategory): CategoryCardItem {
  const href = category.type === "spare_part" ? "/spare-parts" : `/categories/${category.slug}`;
  return {
    id: category.id,
    name: category.name,
    slug: category.slug,
    href,
    subtitle:
      category.type === "spare_part"
        ? "Wheels, Brakes, Engines & More"
        : category.type === "gear"
          ? "Helmets & Off-Road Safety"
          : "Explore Models & Specs",
    imageSrc: resolveCategoryArtwork(category.slug, category.type),
    imageAlt: `${category.name} department`,
  };
}

const CATALOG_CACHE_TTL_MS = 30_000;
const inFlightGets = new Map<string, Promise<unknown>>();
const catalogGetCache = new Map<string, { expiresAt: number; payload: unknown }>();

/**
 * Clears the in-memory read-only catalog cache (useful after admin mutations).
 */
export function clearCatalogCache(): void {
  catalogGetCache.clear();
  inFlightGets.clear();
}

/**
 * Reads a non-expired cached GET envelope synchronously so client transitions
 * across previously visited routes render instantaneously without skeleton flicker.
 */
export function peekCatalogCache<T>(path: string): T | null {
  if (typeof window === "undefined") return null;
  const hit = catalogGetCache.get(path);
  if (!hit || hit.expiresAt <= Date.now()) {
    return null;
  }
  return hit.payload as T;
}

function seedCatalogCache<T>(path: string, payload: T): void {
  if (typeof window === "undefined") return;
  catalogGetCache.set(path, {
    expiresAt: Date.now() + CATALOG_CACHE_TTL_MS,
    payload,
  });
}

async function apiGet<T>(path: string, useCache = true): Promise<ApiEnvelope<T>> {
  const cached = useCache ? peekCatalogCache<ApiEnvelope<T>>(path) : null;
  if (cached) {
    return cached;
  }

  const existing = inFlightGets.get(path);
  if (existing) {
    return existing as Promise<ApiEnvelope<T>>;
  }

  const request = (async () => {
    const response = await fetch(`${resolveRuntimeApiBaseUrl()}${path}`, {
      method: "GET",
      headers: { Accept: "application/json" },
      credentials: "include",
      cache: "no-store",
    });

    if (!response.ok) {
      throw new Error(`API request failed (${response.status}) for ${path}`);
    }

    const json = (await response.json()) as ApiEnvelope<T>;
    if (useCache) {
      seedCatalogCache(path, json);
    }
    return json;
  })().finally(() => {
    inFlightGets.delete(path);
  });

  inFlightGets.set(path, request);
  return request;
}

export interface StorefrontHomePayload {
  categories: ApiCategory[];
  featured: ApiProduct[];
  best_sellers: ApiProduct[];
  special_offers: ApiProduct[];
  brands: ApiBrand[];
  settings: Record<string, unknown>;
}

/**
 * Fetches the consolidated homepage + shell payload in one single HTTP roundtrip
 * and seeds the category, brand, and settings caches to avoid duplicate calls.
 */
export async function fetchStorefrontHome(): Promise<StorefrontHomePayload> {
  const res = await apiGet<StorefrontHomePayload>("/storefront/home");
  const data = res.data;

  if (data) {
    seedCatalogCache<ApiEnvelope<ApiCategory[]>>("/categories?tree=1", {
      success: true,
      message: "Seeded from storefront bootstrap.",
      data: data.categories ?? [],
      errors: null,
      meta: null,
    });
    seedCatalogCache<ApiEnvelope<ApiBrand[]>>("/brands?featured=1", {
      success: true,
      message: "Seeded from storefront bootstrap.",
      data: data.brands ?? [],
      errors: null,
      meta: null,
    });
    seedCatalogCache<ApiEnvelope<Record<string, unknown>>>("/diagnostics/settings", {
      success: true,
      message: "Seeded from storefront bootstrap.",
      data: data.settings ?? {},
      errors: null,
      meta: null,
    });
  }

  return data;
}

export interface ProductQueryParams {
  category?: string;
  brand?: string;
  product_type?: string;
  condition?: string;
  min_price?: string | number;
  max_price?: string | number;
  in_stock?: boolean;
  on_sale?: boolean;
  featured?: boolean;
  best_seller?: boolean;
  compatible_with?: string;
  q?: string;
  sort?: string;
  per_page?: number;
  page?: number;
}

export async function fetchCategoryTree(): Promise<ApiCategory[]> {
  const res = await apiGet<ApiCategory[]>("/categories?tree=1");
  return res.data ?? [];
}

export async function fetchCategoryBySlug(slug: string): Promise<{
  category: ApiCategory;
  ancestors: Array<{ id: number; name: string; slug: string }>;
}> {
  const res = await apiGet<{
    category: ApiCategory;
    ancestors: Array<{ id: number; name: string; slug: string }>;
  }>(`/categories/${encodeURIComponent(slug)}`);
  return res.data;
}

export async function fetchBrands(featuredOnly = false): Promise<ApiBrand[]> {
  const query = featuredOnly ? "?featured=1" : "";
  const res = await apiGet<ApiBrand[]>(`/brands${query}`);
  return res.data ?? [];
}

export async function fetchProducts(params: ProductQueryParams = {}): Promise<ApiEnvelope<ApiProduct[]>> {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value === undefined || value === null || value === "") return;
    if (typeof value === "boolean") {
      if (value) search.set(key, "1");
    } else {
      search.set(key, String(value));
    }
  });

  const qs = search.toString();
  return apiGet<ApiProduct[]>(`/products${qs ? `?${qs}` : ""}`);
}

export async function fetchProductByIdentifier(identifier: string): Promise<ApiProduct> {
  // Bypass stale cache on single-item lookups so live stock and route mocks stay authoritative.
  const res = await apiGet<ApiProduct>(`/products/${encodeURIComponent(identifier)}`, false);
  return res.data;
}

export async function fetchRelatedProducts(identifier: string): Promise<ApiProduct[]> {
  const res = await apiGet<ApiProduct[]>(`/products/${encodeURIComponent(identifier)}/related`);
  return res.data ?? [];
}

/** @deprecated Use `fetchProductByIdentifier` which supports both slug and ID. */
export const fetchProductBySlug = fetchProductByIdentifier;

export async function fetchPublicSettings(): Promise<Record<string, unknown>> {
  const res = await apiGet<Record<string, unknown>>("/diagnostics/settings");
  return res.data ?? {};
}
