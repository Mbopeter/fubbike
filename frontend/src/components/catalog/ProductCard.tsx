"use client";

import React from "react";
import Image from "next/image";
import Link from "next/link";
import { Badge } from "@/components/ui/Badge";
import { Button } from "@/components/ui/Button";
import { formatGbp } from "@/lib/format";
import type { ProductCardItem, StockAvailabilityStatus } from "@/types/design-system";

export interface ProductCardProps {
  product: ProductCardItem;
  onAddToCart?: (product: ProductCardItem) => void;
  onQuickView?: (product: ProductCardItem) => void;
  isAdding?: boolean;
  /** Marks above-the-fold images for eager loading to optimize LCP. */
  priority?: boolean;
}

const STOCK_BADGE_MAP: Record<
  StockAvailabilityStatus,
  { label: string; tone: "stock" | "low-stock" | "preorder" | "out-of-stock" }
> = {
  in_stock: { label: "In Stock", tone: "stock" },
  low_stock: { label: "Low Stock", tone: "low-stock" },
  preorder: { label: "Pre-Order", tone: "preorder" },
  out_of_stock: { label: "Out of Stock", tone: "out-of-stock" },
};

/**
 * Reusable storefront product card displaying image, discount/condition badges,
 * brand, title, GBP pricing, stock status, and action buttons.
 */
export function ProductCard({
  product,
  onAddToCart,
  onQuickView,
  isAdding = false,
  priority = false,
}: ProductCardProps) {
  const hasDiscount =
    Boolean(product.salePrice) &&
    Number.parseFloat(product.salePrice ?? "0") < Number.parseFloat(product.regularPrice);

  const effectivePrice = hasDiscount && product.salePrice ? product.salePrice : product.regularPrice;
  const stockMeta = STOCK_BADGE_MAP[product.availabilityStatus];
  const canPurchase = product.availabilityStatus !== "out_of_stock";

  return (
    <article className="group flex h-full flex-col overflow-hidden rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface)] transition-colors hover:border-neutral-400">
      {/* Image Stage */}
      <div className="relative aspect-[4/3] w-full overflow-hidden bg-[#f7f7f7]">
        <Link href={`/products/${product.slug}`} className="relative block h-full w-full">
          <Image
            src={product.imageSrc}
            alt={product.imageAlt}
            fill
            sizes="(max-width: 640px) 50vw, (max-width: 1024px) 50vw, 25vw"
            unoptimized
            loading="eager"
            priority={priority}
            className="object-cover object-center transition-transform duration-300 group-hover:scale-103"
          />
        </Link>

        {/* Top Badges */}
        <div className="pointer-events-none absolute top-2 left-2 flex flex-wrap gap-1.5">
          {hasDiscount && (
            <Badge tone="sale">
              {product.discountPercent ? `Save ${product.discountPercent}%` : "Sale"}
            </Badge>
          )}
          {product.condition === "warehouse_deal" && <Badge tone="deal">Warehouse Deal</Badge>}
        </div>

        {onQuickView && (
          <button
            type="button"
            onClick={() => onQuickView(product)}
            className="absolute right-2 bottom-2 rounded-[2px] border border-neutral-300 bg-white/95 px-2.5 py-1 text-xs font-semibold text-neutral-900 opacity-0 transition-opacity group-hover:opacity-100 focus:opacity-100 hover:bg-white cursor-pointer"
          >
            Quick View
          </button>
        )}
      </div>

      {/* Card Body */}
      <div className="flex flex-1 flex-col p-4">
        <div className="flex items-center justify-between gap-2">
          <span className="text-xs font-semibold uppercase tracking-wide text-[var(--color-ink-muted)]">
            {product.brandName ?? "ApexTrail"}
          </span>
          <Badge tone={stockMeta.tone}>{stockMeta.label}</Badge>
        </div>

        <Link
          href={`/products/${product.slug}`}
          className="mt-1.5 line-clamp-2 text-sm font-bold text-[var(--color-foreground)] transition-colors hover:text-[var(--color-brand-primary)] sm:text-base"
        >
          {product.name}
        </Link>

        {typeof product.ratingAverage === "number" && (
          <p className="mt-1.5 text-xs text-[var(--color-ink-muted)]">
            <span className="font-semibold text-amber-600" aria-hidden="true">
              ★ {product.ratingAverage.toFixed(1)}
            </span>{" "}
            <span>({product.reviewCount ?? 0} reviews)</span>
          </p>
        )}

        <div className="mt-auto pt-4">
          <div className="flex items-baseline gap-2">
            <span className="text-lg font-extrabold text-[var(--color-foreground)]">
              {formatGbp(effectivePrice)}
            </span>
            {hasDiscount && (
              <span className="text-xs text-[var(--color-ink-muted)] line-through">
                {formatGbp(product.regularPrice)}
              </span>
            )}
          </div>

          <div className="mt-3 flex gap-2">
            {onAddToCart ? (
              <Button
                variant={canPurchase ? "primary" : "outline"}
                size="sm"
                fullWidth
                disabled={!canPurchase}
                isLoading={isAdding}
                onClick={() => onAddToCart(product)}
              >
                {product.availabilityStatus === "preorder"
                  ? "Pre-Order"
                  : canPurchase
                    ? "Add to Cart"
                    : "Out of Stock"}
              </Button>
            ) : (
              <Link
                href={`/products/${product.slug}`}
                className="inline-flex h-9 w-full items-center justify-center rounded-[2px] border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-800 transition-colors hover:bg-neutral-50"
              >
                View Details
              </Link>
            )}
          </div>
        </div>
      </div>
    </article>
  );
}
