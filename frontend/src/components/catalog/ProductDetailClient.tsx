"use client";

import React, { useCallback, useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { ProductCard } from "@/components/catalog";
import {
  ProductGallery,
  type GalleryImageItem,
} from "@/components/catalog/ProductGallery";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { Alert, Badge, Button, ErrorMessage, Input, LoadingSection } from "@/components/ui";
import { useCart } from "@/context/CartContext";
import { useWishlist } from "@/context/WishlistContext";
import {
  fetchProductByIdentifier,
  fetchRelatedProducts,
  mapApiProductToCard,
  resolveProductArtwork,
  type ApiProduct,
} from "@/lib/catalog-api";
import {
  fetchCurrentCustomer,
  fetchProductReviews,
  submitProductReview,
  type ProductReviewItem,
} from "@/lib/commerce-api";
import { formatGbp } from "@/lib/format";
import type { BreadcrumbItem, ProductCardItem } from "@/types/design-system";

/**
 * Complete Step 11 Product Detail Page component.
 * Loads authoritative product, variant, pricing, stock, suitability, compatibility,
 * and related products dynamically by unique slug or ID from the Laravel REST API.
 */
export function ProductDetailClient({ slug }: { slug: string }) {
  const cart = useCart();
  const wishlist = useWishlist();

  const [product, setProduct] = useState<ApiProduct | null>(null);
  const [relatedProducts, setRelatedProducts] = useState<ProductCardItem[]>([]);
  const [reviews, setReviews] = useState<ProductReviewItem[]>([]);
  const [averageRating, setAverageRating] = useState<number | null>(null);
  const [reviewCount, setReviewCount] = useState<number>(0);
  const [signedInUser, setSignedInUser] = useState<boolean>(false);
  const [reviewRating, setReviewRating] = useState<number>(5);
  const [reviewTitle, setReviewTitle] = useState("");
  const [reviewBody, setReviewBody] = useState("");
  const [reviewStatus, setReviewStatus] = useState<{ tone: "success" | "error"; text: string } | null>(null);
  const [submittingReview, setSubmittingReview] = useState(false);

  const [selectedVariantId, setSelectedVariantId] = useState<number | null>(null);
  const [quantity, setQuantity] = useState<number>(1);
  const [quantityError, setQuantityError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const fetchPdpData = useCallback(async () => {
    const [data, related, reviewSummary, me] = await Promise.all([
      fetchProductByIdentifier(slug),
      fetchRelatedProducts(slug).catch(() => []),
      fetchProductReviews(slug).catch(() => ({ average_rating: null, review_count: 0, reviews: [] })),
      fetchCurrentCustomer().catch(() => null),
    ]);
    return {
      data,
      related: related.map(mapApiProductToCard),
      reviewSummary,
      isSignedIn: Boolean(me),
    };
  }, [slug]);

  const retryLoad = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const { data, related, reviewSummary, isSignedIn } = await fetchPdpData();
      setProduct(data);
      setRelatedProducts(related);
      setReviews(reviewSummary.reviews);
      setAverageRating(reviewSummary.average_rating);
      setReviewCount(reviewSummary.review_count);
      setSignedInUser(isSignedIn);
      const defaultVar = data.variants?.find((v) => v.is_default) ?? data.variants?.[0];
      setSelectedVariantId(defaultVar?.id ?? null);
      setQuantity(1);
      setQuantityError(null);
    } catch {
      setError("Product could not be loaded from the Laravel API.");
    } finally {
      setLoading(false);
    }
  }, [fetchPdpData]);

  useEffect(() => {
    let active = true;
    fetchPdpData()
      .then(({ data, related, reviewSummary, isSignedIn }) => {
        if (!active) return;
        setProduct(data);
        setRelatedProducts(related);
        setReviews(reviewSummary.reviews);
        setAverageRating(reviewSummary.average_rating);
        setReviewCount(reviewSummary.review_count);
        setSignedInUser(isSignedIn);
        const defaultVar = data.variants?.find((v) => v.is_default) ?? data.variants?.[0];
        setSelectedVariantId(defaultVar?.id ?? null);
        setQuantity(1);
        setQuantityError(null);
        setError(null);
      })
      .catch(() => {
        if (active) setError("Product could not be loaded from the Laravel API.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [fetchPdpData]);

  const handleReviewSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!product) return;
    setSubmittingReview(true);
    setReviewStatus(null);
    try {
      await submitProductReview(product.slug, {
        rating: reviewRating,
        title: reviewTitle.trim(),
        body: reviewBody.trim(),
      });
      const updated = await fetchProductReviews(product.slug);
      setReviews(updated.reviews);
      setAverageRating(updated.average_rating);
      setReviewCount(updated.review_count);
      setReviewTitle("");
      setReviewBody("");
      setReviewStatus({ tone: "success", text: "Your review has been published." });
    } catch (err) {
      setReviewStatus({
        tone: "error",
        text: err instanceof Error ? err.message : "Unable to post review.",
      });
    } finally {
      setSubmittingReview(false);
    }
  };

  const activeVariant = useMemo(
    () => product?.variants?.find((v) => v.id === selectedVariantId) ?? product?.variants?.[0],
    [product, selectedVariantId]
  );

  const activePrice = activeVariant?.price ?? product?.price ?? null;
  const activeStatus =
    activeVariant?.inventory?.availability_status ?? product?.availability?.status ?? "out_of_stock";
  const availableQty = activeVariant?.inventory?.available_quantity ?? 0;
  const allowPreorder = activeVariant?.inventory?.allow_preorder ?? false;
  const canPurchase =
    Boolean(activeVariant ? activeVariant.is_active : true) &&
    (activeStatus !== "out_of_stock" || allowPreorder);

  // Maximum selectable quantity respects live stock unless pre-order is enabled.
  const maxQuantity = allowPreorder ? 20 : Math.max(1, availableQty);

  const handleVariantSelect = (variantId: number) => {
    setSelectedVariantId(variantId);
    const nextVariant = product?.variants?.find((v) => v.id === variantId);
    const nextAvail = nextVariant?.inventory?.available_quantity ?? 1;
    const nextPreorder = nextVariant?.inventory?.allow_preorder ?? false;
    const nextMax = nextPreorder ? 20 : Math.max(1, nextAvail);
    setQuantity((prev) => Math.min(Math.max(1, prev), nextMax));
    setQuantityError(null);
  };

  const updateValidatedQuantity = (nextValue: number) => {
    if (Number.isNaN(nextValue) || nextValue < 1) {
      setQuantity(1);
      setQuantityError("Minimum order quantity is 1.");
      return;
    }

    if (!allowPreorder && availableQty > 0 && nextValue > availableQty) {
      setQuantity(availableQty);
      setQuantityError(`Only ${availableQty} unit(s) currently available in stock.`);
      return;
    }

    if (nextValue > maxQuantity) {
      setQuantity(maxQuantity);
      setQuantityError(`Maximum quantity per order is ${maxQuantity}.`);
      return;
    }

    setQuantity(nextValue);
    setQuantityError(null);
  };

  const handleAddToCart = () => {
    if (!product || !canPurchase) return;
    if (!allowPreorder && (quantity < 1 || quantity > availableQty)) {
      setQuantityError("Please select a valid available quantity.");
      return;
    }

    const cardItem = mapApiProductToCard(product);
    cart.addToCart(cardItem, quantity, {
      variantId: activeVariant?.id ?? null,
      variantName: activeVariant?.name,
      sku: activeVariant?.sku ?? product.sku,
      unitPrice: activePrice?.effective_price ?? cardItem.regularPrice,
    });
  };

  const galleryImages: GalleryImageItem[] = useMemo(() => {
    if (!product) return [];
    const fallbackSrc = resolveProductArtwork(product);
    if (!product.images || product.images.length === 0) {
      return [{ id: "primary", src: fallbackSrc, alt: product.name }];
    }

    const mapped = product.images.map((img) => ({
      id: img.id,
      src: img.path.startsWith("placeholders/") ? fallbackSrc : img.url,
      alt: img.alt_text ?? product.name,
      variantId: img.product_variant_id ?? null,
    }));

    // Prioritize variant-matched image first when a variant is chosen
    if (activeVariant) {
      mapped.sort((a, b) => {
        const aMatch = a.variantId === activeVariant.id ? 0 : 1;
        const bMatch = b.variantId === activeVariant.id ? 0 : 1;
        return aMatch - bMatch;
      });
    }

    return mapped;
  }, [product, activeVariant]);

  const breadcrumbs: BreadcrumbItem[] = useMemo(() => {
    if (!product) return [{ label: "Home", href: "/" }];
    const ancestors = product.category_ancestors ?? (product.category ? [product.category] : []);
    return [
      { label: "Home", href: "/" },
      ...ancestors.map((cat) => ({
        label: cat.name,
        href:
          cat.type === "spare_part"
            ? cat.slug === "spare-parts"
              ? "/spare-parts"
              : `/spare-parts/${cat.slug}`
            : `/categories/${cat.slug}`,
      })),
      { label: product.name },
    ];
  }, [product]);

  const hasDiscount =
    Boolean(activePrice?.sale_price) &&
    Number.parseFloat(activePrice?.sale_price ?? "0") <
      Number.parseFloat(activePrice?.regular_price ?? "0");

  const savingsAmount = hasDiscount
    ? (
        Number.parseFloat(activePrice!.regular_price) -
        Number.parseFloat(activePrice!.sale_price!)
      ).toFixed(2)
    : null;

  const isSaved = product ? wishlist.isWishlisted(product.id) : false;

  return (
    <StoreShell>
      <Container className="py-8 sm:py-10">
        {loading && <LoadingSection message="Loading vehicle & specification details..." />}
        {error && <ErrorMessage message={error} onRetry={retryLoad} />}

        {!loading && !error && product && (
          <div className="space-y-12">
            <Breadcrumbs items={breadcrumbs} />

            {/* Top 2-Column Gallery & Purchase Panel */}
            <div className="grid gap-8 lg:grid-cols-12">
              <div className="lg:col-span-6">
                <ProductGallery
                  key={`${product.id}-${activeVariant?.id ?? "default"}`}
                  images={galleryImages}
                  productName={product.name}
                />
              </div>

              <div className="space-y-5 lg:col-span-6">
                <div className="flex flex-wrap items-center gap-2">
                  <Badge tone="neutral">{product.brand?.name ?? "ApexTrail"}</Badge>
                  <Badge
                    tone={
                      activeStatus === "in_stock"
                        ? "stock"
                        : activeStatus === "low_stock"
                          ? "low-stock"
                          : activeStatus === "preorder"
                            ? "preorder"
                            : "out-of-stock"
                    }
                  >
                    {activeStatus === "in_stock"
                      ? `In Stock (${availableQty} available)`
                      : activeStatus === "low_stock"
                        ? `Low Stock (Only ${availableQty} left)`
                        : activeStatus === "preorder"
                          ? "Pre-Order Available"
                          : "Out of Stock"}
                  </Badge>
                  {product.condition === "warehouse_deal" && (
                    <Badge tone="deal">Warehouse Deal</Badge>
                  )}
                  {hasDiscount && activePrice && (
                    <Badge tone="sale">Save {activePrice.discount_percent}%</Badge>
                  )}
                </div>

                <div>
                  <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
                    {product.name}
                  </h1>
                  <p className="mt-1 text-xs font-mono text-[var(--color-ink-muted)]">
                    SKU: {activeVariant?.sku ?? product.sku}
                  </p>
                </div>

                {activePrice && (
                  <div className="space-y-1 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4">
                    <div className="flex flex-wrap items-baseline gap-3">
                      <span className="text-3xl font-extrabold text-[var(--color-brand-primary)]">
                        {formatGbp(activePrice.effective_price)}
                      </span>
                      {hasDiscount && (
                        <span className="text-base text-[var(--color-ink-muted)] line-through">
                          {formatGbp(activePrice.regular_price)}
                        </span>
                      )}
                    </div>
                    {savingsAmount && (
                      <p className="text-xs font-semibold text-emerald-700">
                        You save {formatGbp(savingsAmount)} ({activePrice.discount_percent}% off)
                      </p>
                    )}
                  </div>
                )}

                {product.short_description && (
                  <p className="text-sm leading-relaxed text-[var(--color-ink-secondary)]">
                    {product.short_description}
                  </p>
                )}

                {product.condition_notes && (
                  <Alert tone="warning" title="Warehouse Deal Condition Note">
                    {product.condition_notes}
                  </Alert>
                )}

                {/* Variant Selector */}
                {product.variants && product.variants.length > 0 && (
                  <div className="space-y-2">
                    <p className="text-xs font-bold uppercase tracking-wider text-[var(--color-ink-muted)]">
                      Option: <span className="text-[var(--color-foreground)]">{activeVariant?.name}</span>
                    </p>
                    <div className="flex flex-wrap gap-2" role="radiogroup" aria-label="Product options">
                      {product.variants.map((variant) => {
                        const isSelected = variant.id === activeVariant?.id;
                        const varOut = variant.inventory?.availability_status === "out_of_stock";
                        return (
                          <button
                            key={variant.id}
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            onClick={() => handleVariantSelect(variant.id)}
                            className={`rounded-lg border px-3.5 py-2 text-xs font-semibold transition cursor-pointer ${
                              isSelected
                                ? "border-[var(--color-brand-primary)] bg-[var(--color-brand-primary-soft)] text-[var(--color-brand-primary)]"
                                : "border-[var(--color-border-strong)] bg-[var(--color-surface)] hover:border-slate-400"
                            } ${varOut ? "opacity-60" : ""}`}
                          >
                            {variant.name}
                            {varOut ? " (Out of Stock)" : ""}
                          </button>
                        );
                      })}
                    </div>
                  </div>
                )}

                {/* Quantity Selector & Primary CTAs */}
                <div className="space-y-3 pt-1">
                  <div className="flex flex-wrap items-center gap-3">
                    <div className="inline-flex h-12 items-center rounded-lg border border-[var(--color-border-strong)] bg-[var(--color-surface)]">
                      <button
                        type="button"
                        aria-label="Decrease quantity"
                        disabled={!canPurchase || quantity <= 1}
                        onClick={() => updateValidatedQuantity(quantity - 1)}
                        className="h-full w-11 text-base font-bold hover:bg-[var(--color-surface-muted)] disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                      >
                        −
                      </button>
                      <label htmlFor="pdp-quantity-input" className="sr-only">
                        Quantity
                      </label>
                      <input
                        id="pdp-quantity-input"
                        type="number"
                        min={1}
                        max={maxQuantity}
                        disabled={!canPurchase}
                        value={quantity}
                        onChange={(e) => updateValidatedQuantity(Number.parseInt(e.target.value, 10))}
                        className="h-full w-14 border-x border-[var(--color-border)] bg-transparent text-center text-sm font-bold"
                      />
                      <button
                        type="button"
                        aria-label="Increase quantity"
                        disabled={!canPurchase || quantity >= maxQuantity}
                        onClick={() => updateValidatedQuantity(quantity + 1)}
                        className="h-full w-11 text-base font-bold hover:bg-[var(--color-surface-muted)] disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                      >
                        +
                      </button>
                    </div>

                    <div className="flex-1 min-w-44">
                      <Button
                        size="lg"
                        fullWidth
                        disabled={!canPurchase}
                        onClick={handleAddToCart}
                      >
                        {!canPurchase
                          ? "Currently Unavailable"
                          : activeStatus === "preorder"
                            ? "Pre-Order Now"
                            : "Add to Basket"}
                      </Button>
                    </div>

                    <Button
                      variant={isSaved ? "secondary" : "outline"}
                      size="lg"
                      aria-pressed={isSaved}
                      onClick={() => wishlist.toggleWishlist(mapApiProductToCard(product))}
                    >
                      {isSaved ? "♥ Saved" : "♡ Wishlist"}
                    </Button>
                  </div>

                  {quantityError && (
                    <p role="alert" className="text-xs font-semibold text-[var(--color-danger)]">
                      {quantityError}
                    </p>
                  )}
                </div>
              </div>
            </div>

            {/* Description, Specifications, Suitability & Fitment */}
            <div className="grid gap-6 lg:grid-cols-2">
              <div className="space-y-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
                <h2 className="text-lg font-bold">Overview & Rider Guidance</h2>
                {product.description && (
                  <p className="text-sm leading-relaxed text-[var(--color-ink-secondary)]">
                    {product.description}
                  </p>
                )}

                {Object.keys(product.suitability_notes ?? {}).length > 0 && (
                  <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-4">
                    <h3 className="text-xs font-extrabold uppercase tracking-wider text-[var(--color-foreground)]">
                      Rider Sizing & Suitability
                    </h3>
                    <dl className="mt-2 divide-y divide-[var(--color-border)] text-xs">
                      {Object.entries(product.suitability_notes).map(([key, val]) => (
                        <div key={key} className="flex justify-between gap-4 py-1.5">
                          <dt className="font-medium capitalize text-[var(--color-ink-muted)]">
                            {key.replaceAll("_", " ")}
                          </dt>
                          <dd className="text-right font-semibold text-[var(--color-foreground)]">
                            {String(val)}
                          </dd>
                        </div>
                      ))}
                    </dl>
                  </div>
                )}

                {product.assembly_required && (
                  <Alert tone="info" title="Assembly & Safety Requirement">
                    Delivered boxed and partially assembled. Final wheel, handlebar, and safety bolt
                    checks must be completed by a mechanically competent person before riding.
                  </Alert>
                )}
              </div>

              <div className="space-y-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
                <h2 className="text-lg font-bold">Technical Specifications</h2>
                {Object.keys(product.specifications ?? {}).length > 0 ? (
                  <dl className="divide-y divide-[var(--color-border)] text-sm">
                    {Object.entries(product.specifications).map(([key, val]) => (
                      <div key={key} className="flex justify-between gap-4 py-2.5">
                        <dt className="font-medium capitalize text-[var(--color-ink-muted)]">
                          {key.replaceAll("_", " ")}
                        </dt>
                        <dd className="text-right font-semibold text-[var(--color-foreground)]">
                          {String(val)}
                        </dd>
                      </div>
                    ))}
                  </dl>
                ) : (
                  <p className="text-sm text-[var(--color-ink-muted)]">
                    Standard OEM specification item.
                  </p>
                )}

                {product.compatible_parts && product.compatible_parts.length > 0 && (
                  <div className="border-t border-[var(--color-border)] pt-4">
                    <h3 className="text-sm font-bold">Compatible Spare Parts</h3>
                    <ul className="mt-2 space-y-1.5 text-xs">
                      {product.compatible_parts.map((part) => (
                        <li key={part.id}>
                          <Link
                            href={`/products/${part.slug}`}
                            className="font-semibold text-[var(--color-brand-primary)] hover:underline"
                          >
                            {part.name}
                          </Link>
                          {part.fitment_notes && (
                            <span className="ml-2 text-[var(--color-ink-muted)]">
                              — {part.fitment_notes}
                            </span>
                          )}
                        </li>
                      ))}
                    </ul>
                  </div>
                )}

                {product.compatible_vehicles && product.compatible_vehicles.length > 0 && (
                  <div className="border-t border-[var(--color-border)] pt-4">
                    <h3 className="text-sm font-bold">Fits These Vehicles</h3>
                    <ul className="mt-2 space-y-1.5 text-xs">
                      {product.compatible_vehicles.map((veh) => (
                        <li key={veh.id}>
                          <Link
                            href={`/products/${veh.slug}`}
                            className="font-semibold text-[var(--color-brand-primary)] hover:underline"
                          >
                            {veh.name}
                          </Link>
                          {veh.fitment_notes && (
                            <span className="ml-2 text-[var(--color-ink-muted)]">
                              — {veh.fitment_notes}
                            </span>
                          )}
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            </div>

            {/* Customer Reviews Section */}
            <section
              aria-labelledby="reviews-heading"
              className="rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface)] p-6 space-y-6"
            >
              <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-border)] pb-4">
                <div>
                  <h2 id="reviews-heading" className="text-xl font-extrabold tracking-tight">
                    Customer Reviews ({reviewCount})
                  </h2>
                  {averageRating !== null && (
                    <p className="mt-0.5 text-sm text-[var(--color-ink-muted)]">
                      Average Rating:{" "}
                      <strong className="text-amber-600">★ {averageRating.toFixed(1)} / 5.0</strong>
                    </p>
                  )}
                </div>
                {!signedInUser && (
                  <Link
                    href="/account"
                    className="inline-flex h-9 items-center rounded-[2px] border border-[var(--color-border-strong)] px-3.5 text-xs font-semibold text-[var(--color-foreground)] hover:bg-[var(--color-surface-muted)]"
                  >
                    Sign in to write a review
                  </Link>
                )}
              </div>

              {reviews.length === 0 ? (
                <p className="text-sm text-[var(--color-ink-muted)]">
                  No verified reviews posted yet for this item.
                </p>
              ) : (
                <div className="grid gap-4 md:grid-cols-2">
                  {reviews.map((rev) => (
                    <article
                      key={rev.id}
                      className="rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-4 space-y-2"
                    >
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-bold text-amber-600">
                          {"★".repeat(rev.rating)}
                          {"☆".repeat(Math.max(0, 5 - rev.rating))}
                        </span>
                        {rev.is_verified_purchase && <Badge tone="stock">Verified Purchase</Badge>}
                      </div>
                      <h3 className="text-sm font-bold text-[var(--color-foreground)]">{rev.title}</h3>
                      <p className="text-xs leading-relaxed text-[var(--color-ink-secondary)]">
                        {rev.body}
                      </p>
                      <p className="text-[11px] font-medium text-[var(--color-ink-muted)]">
                        {rev.author_name}
                      </p>
                    </article>
                  ))}
                </div>
              )}

              {signedInUser && (
                <form
                  onSubmit={handleReviewSubmit}
                  className="space-y-4 border-t border-[var(--color-border)] pt-5"
                >
                  <h3 className="text-sm font-bold uppercase tracking-wider text-[var(--color-foreground)]">
                    Write a Review
                  </h3>

                  {reviewStatus && (
                    <Alert tone={reviewStatus.tone === "success" ? "success" : "error"}>
                      {reviewStatus.text}
                    </Alert>
                  )}

                  <div className="grid gap-4 sm:grid-cols-4">
                    <div>
                      <label
                        htmlFor="review-rating-select"
                        className="mb-1.5 block text-sm font-medium text-[var(--color-foreground)]"
                      >
                        Rating
                      </label>
                      <select
                        id="review-rating-select"
                        value={reviewRating}
                        onChange={(e) => setReviewRating(Number(e.target.value))}
                        className="h-11 w-full rounded-[2px] border border-[var(--color-border-strong)] bg-[var(--color-surface)] px-3 text-sm"
                      >
                        <option value={5}>5 Stars — Excellent</option>
                        <option value={4}>4 Stars — Very Good</option>
                        <option value={3}>3 Stars — Average</option>
                        <option value={2}>2 Stars — Fair</option>
                        <option value={1}>1 Star — Poor</option>
                      </select>
                    </div>
                    <div className="sm:col-span-3">
                      <Input
                        label="Review Headline"
                        required
                        placeholder="Summarize your experience"
                        value={reviewTitle}
                        onChange={(e) => setReviewTitle(e.target.value)}
                      />
                    </div>
                  </div>

                  <div>
                    <label
                      htmlFor="review-body-input"
                      className="mb-1.5 block text-sm font-medium text-[var(--color-foreground)]"
                    >
                      Detailed Review
                    </label>
                    <textarea
                      id="review-body-input"
                      required
                      rows={3}
                      placeholder="Share build quality, sizing fit, or riding performance..."
                      value={reviewBody}
                      onChange={(e) => setReviewBody(e.target.value)}
                      className="w-full rounded-[2px] border border-[var(--color-border-strong)] bg-[var(--color-surface)] p-3 text-sm text-[var(--color-foreground)] placeholder:text-[var(--color-ink-muted)]"
                    />
                  </div>

                  <Button type="submit" isLoading={submittingReview}>
                    Publish Review
                  </Button>
                </form>
              )}
            </section>

            {/* Related Products Section */}
            {relatedProducts.length > 0 && (
              <section aria-labelledby="related-products-heading" className="space-y-5 pt-2">
                <h2 id="related-products-heading" className="text-2xl font-extrabold tracking-tight">
                  Related Products
                </h2>
                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                  {relatedProducts.map((rel) => (
                    <ProductCard
                      key={rel.id}
                      product={rel}
                      onAddToCart={(p) => cart.addToCart(p)}
                    />
                  ))}
                </div>
              </section>
            )}
          </div>
        )}
      </Container>
    </StoreShell>
  );
}
