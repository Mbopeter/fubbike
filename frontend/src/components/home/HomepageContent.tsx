"use client";

import React, { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { CategoryCard, ProductCard } from "@/components/catalog";
import { Container, StoreShell } from "@/components/layout";
import {
  Button,
  CategoryCardSkeleton,
  ErrorMessage,
  Modal,
  ProductCardSkeleton,
} from "@/components/ui";
import { useCart } from "@/context/CartContext";
import {
  fetchStorefrontHome,
  mapApiCategoryToCard,
  mapApiProductToCard,
  peekCatalogCache,
  type ApiBrand,
  type ApiEnvelope,
  type StorefrontHomePayload,
} from "@/lib/catalog-api";
import { formatGbp } from "@/lib/format";
import type { CategoryCardItem, ProductCardItem } from "@/types/design-system";
import { BrandShowcaseSection } from "./BrandShowcaseSection";
import { HeroCarousel } from "./HeroCarousel";
import { PromoSplitSection } from "./PromoSplitSection";
import { TrustPromoStrip } from "./TrustPromoStrip";

function mapHomePayload(data: StorefrontHomePayload) {
  return {
    categories: (data.categories ?? []).map(mapApiCategoryToCard),
    featured: (data.featured ?? []).map(mapApiProductToCard),
    bestSellers: (data.best_sellers ?? []).map(mapApiProductToCard),
    specialOffers: (data.special_offers ?? []).map(mapApiProductToCard),
    brands: data.brands ?? [],
  };
}

/**
 * Orchestrates the complete Step 9 Homepage by retrieving categories, featured products,
 * best sellers, special offers, and brands via the single `/api/v1/storefront/home` call
 * with synchronous client cache hydration for instant navigation.
 */
export function HomepageContent() {
  const cart = useCart();

  const [initialMapped] = useState(() => {
    const hit = peekCatalogCache<ApiEnvelope<StorefrontHomePayload>>("/storefront/home");
    return hit?.data ? mapHomePayload(hit.data) : null;
  });

  const [categories, setCategories] = useState<CategoryCardItem[]>(initialMapped?.categories ?? []);
  const [featured, setFeatured] = useState<ProductCardItem[]>(initialMapped?.featured ?? []);
  const [bestSellers, setBestSellers] = useState<ProductCardItem[]>(initialMapped?.bestSellers ?? []);
  const [specialOffers, setSpecialOffers] = useState<ProductCardItem[]>(initialMapped?.specialOffers ?? []);
  const [brands, setBrands] = useState<ApiBrand[]>(initialMapped?.brands ?? []);

  const [loading, setLoading] = useState(!initialMapped);
  const [error, setError] = useState<string | null>(null);
  const [quickViewProduct, setQuickViewProduct] = useState<ProductCardItem | null>(null);

  const fetchAllHomepageData = useCallback(async () => {
    const payload = await fetchStorefrontHome();
    return mapHomePayload(payload);
  }, []);

  const loadHomepage = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const result = await fetchAllHomepageData();
      setCategories(result.categories);
      setFeatured(result.featured);
      setBestSellers(result.bestSellers);
      setSpecialOffers(result.specialOffers);
      setBrands(result.brands);
    } catch {
      setError(
        "Unable to load live catalog data from the Laravel API. Ensure the backend server is running at the configured API URL."
      );
    } finally {
      setLoading(false);
    }
  }, [fetchAllHomepageData]);

  useEffect(() => {
    let active = true;
    fetchAllHomepageData()
      .then((result) => {
        if (!active) return;
        setCategories(result.categories);
        setFeatured(result.featured);
        setBestSellers(result.bestSellers);
        setSpecialOffers(result.specialOffers);
        setBrands(result.brands);
        setError(null);
      })
      .catch(() => {
        if (!active) return;
        setError(
          "Unable to load live catalog data from the Laravel API. Ensure the backend server is running at the configured API URL."
        );
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [fetchAllHomepageData]);

  return (
    <StoreShell>
      {/* 1. Hero Carousel */}
      <HeroCarousel />

      {/* 2. Promotional Trust Strip */}
      <TrustPromoStrip />

      <div className="space-y-14 py-10 sm:py-14">
        {error && (
          <Container>
            <ErrorMessage
              title="Storefront API Unavailable"
              message={error}
              onRetry={loadHomepage}
            />
          </Container>
        )}

        {/* 3. Product Categories Section */}
        <section aria-labelledby="categories-heading">
          <Container>
            <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
              <div>
                <h2 id="categories-heading" className="text-2xl font-extrabold tracking-tight">
                  Shop by Department
                </h2>
                <p className="text-sm text-[var(--color-ink-muted)]">
                  Explore vehicles, protective equipment, and nested spare parts.
                </p>
              </div>
              <Link
                href="/spare-parts"
                className="text-sm font-semibold text-[var(--color-brand-primary)] hover:underline"
              >
                Spare Parts Directory →
              </Link>
            </div>

            {loading ? (
              <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-3 sm:gap-5 lg:grid-cols-5">
                {Array.from({ length: 5 }).map((_, idx) => (
                  <CategoryCardSkeleton key={idx} />
                ))}
              </div>
            ) : (
              <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-3 sm:gap-5 lg:grid-cols-5">
                {categories.map((cat) => (
                  <CategoryCard key={cat.id} category={cat} />
                ))}
              </div>
            )}
          </Container>
        </section>

        {/* 4. Featured Products Section */}
        <section aria-labelledby="featured-heading">
          <Container>
            <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
              <div>
                <h2 id="featured-heading" className="text-2xl font-extrabold tracking-tight">
                  Featured Machines & Rides
                </h2>
                <p className="text-sm text-[var(--color-ink-muted)]">
                  Hand-picked highlights retrieved directly from the live product catalog.
                </p>
              </div>
              <Link
                href="/categories/dirt-and-pit-bikes"
                className="text-sm font-semibold text-[var(--color-brand-primary)] hover:underline"
              >
                View All Vehicles →
              </Link>
            </div>

            {loading ? (
              <div className="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                {Array.from({ length: 4 }).map((_, idx) => (
                  <ProductCardSkeleton key={idx} />
                ))}
              </div>
            ) : (
              <div
                className={`grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 sm:gap-5 ${
                  featured.length <= 2
                    ? "lg:grid-cols-2"
                    : featured.length === 3
                      ? "lg:grid-cols-3"
                      : "lg:grid-cols-4"
                }`}
              >
                {featured.map((product) => (
                  <ProductCard
                    key={product.id}
                    product={product}
                    onAddToCart={(p) => cart.addToCart(p)}
                    onQuickView={(p) => setQuickViewProduct(p)}
                  />
                ))}
              </div>
            )}
          </Container>
        </section>

        {/* 5. Mid-Page Promotional Split Section */}
        <PromoSplitSection />

        {/* 6. Best Sellers Section */}
        <section aria-labelledby="bestsellers-heading">
          <Container>
            <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
              <div>
                <h2 id="bestsellers-heading" className="text-2xl font-extrabold tracking-tight">
                  Best Sellers
                </h2>
                <p className="text-sm text-[var(--color-ink-muted)]">
                  Most popular bikes, helmets, and replacement components.
                </p>
              </div>
              <Link
                href="/search?sort=best_selling"
                className="text-sm font-semibold text-[var(--color-brand-primary)] hover:underline"
              >
                Browse Top Sellers →
              </Link>
            </div>

            {loading ? (
              <div className="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                {Array.from({ length: 4 }).map((_, idx) => (
                  <ProductCardSkeleton key={idx} />
                ))}
              </div>
            ) : (
              <div className="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                {bestSellers.map((product) => (
                  <ProductCard
                    key={product.id}
                    product={product}
                    onAddToCart={(p) => cart.addToCart(p)}
                    onQuickView={(p) => setQuickViewProduct(p)}
                  />
                ))}
              </div>
            )}
          </Container>
        </section>

        {/* 7. Special Offers & Warehouse Deals */}
        <section
          aria-labelledby="specials-heading"
          className="border-y border-[var(--color-border)] bg-[#f7f7f7] py-12"
        >
          <Container>
            <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
              <div>
                <h2 id="specials-heading" className="text-2xl font-extrabold tracking-tight">
                  Special Offers & Warehouse Deals
                </h2>
                <p className="text-sm text-[var(--color-ink-muted)]">
                  Active promotional markdowns and inspected open-box clearance savings.
                </p>
              </div>
              <Link
                href="/sale"
                className="text-sm font-semibold text-[var(--color-brand-primary)] hover:underline"
              >
                All Special Offers →
              </Link>
            </div>

            {loading ? (
              <div className="grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                {Array.from({ length: 4 }).map((_, idx) => (
                  <ProductCardSkeleton key={idx} />
                ))}
              </div>
            ) : (
              <div
                className={`grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 sm:gap-5 ${
                  specialOffers.length <= 2
                    ? "lg:grid-cols-2"
                    : specialOffers.length === 3
                      ? "lg:grid-cols-3"
                      : "lg:grid-cols-4"
                }`}
              >
                {specialOffers.map((product) => (
                  <ProductCard
                    key={product.id}
                    product={product}
                    onAddToCart={(p) => cart.addToCart(p)}
                    onQuickView={(p) => setQuickViewProduct(p)}
                  />
                ))}
              </div>
            )}
          </Container>
        </section>

        {/* 8. Featured Brands Section */}
        <BrandShowcaseSection brands={brands} />
      </div>

      {/* Quick-View Product Modal */}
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
            <p className="font-semibold text-[var(--color-foreground)]">
              Brand: {quickViewProduct.brandName ?? "ApexTrail"}
            </p>
            <p className="text-lg font-extrabold text-[var(--color-brand-primary)]">
              {formatGbp(quickViewProduct.salePrice ?? quickViewProduct.regularPrice)}
            </p>
            <p className="text-[var(--color-ink-secondary)]">
              Availability status:{" "}
              <strong className="uppercase">{quickViewProduct.availabilityStatus.replace("_", " ")}</strong>
            </p>
          </div>
        )}
      </Modal>
    </StoreShell>
  );
}
