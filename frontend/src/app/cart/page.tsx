"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { Alert, Badge, Button, Input } from "@/components/ui";
import { useCart } from "@/context/CartContext";
import { formatGbp } from "@/lib/format";

export default function CartPage() {
  const cart = useCart();
  const [couponCode, setCouponCode] = useState("");
  const [couponMessage, setCouponMessage] = useState<string | null>(null);

  const handleApplyCoupon = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!couponCode.trim()) return;
    setCouponMessage(null);
    try {
      await cart.applyCoupon(couponCode.trim());
      setCouponCode("");
      setCouponMessage("Coupon applied.");
    } catch (err) {
      setCouponMessage(err instanceof Error ? err.message : "Invalid coupon.");
    }
  };

  return (
    <StoreShell>
      <Container className="space-y-6 py-8 sm:py-10">
        <Breadcrumbs items={[{ label: "Home", href: "/" }, { label: "Shopping Basket" }]} />
        <h1 className="text-3xl font-extrabold tracking-tight">
          Shopping Basket ({cart.totalCount})
        </h1>

        {cart.cartError && (
          <Alert tone="error" onDismiss={cart.clearCartError}>
            {cart.cartError}
          </Alert>
        )}

        {cart.hasUnavailableItems && (
          <Alert tone="warning" title="Stock Update Required">
            One or more items in your basket exceed current stock or are unavailable. Please adjust
            quantities or remove unavailable items before proceeding to checkout.
          </Alert>
        )}

        {cart.items.length === 0 ? (
          <div className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-12 text-center">
            <p className="text-base font-medium text-[var(--color-ink-muted)]">
              Your shopping basket is currently empty.
            </p>
            <Link
              href="/"
              className="mt-4 inline-flex h-11 items-center rounded-lg bg-[var(--color-brand-primary)] px-6 text-sm font-semibold text-white hover:bg-[var(--color-brand-primary-hover)]"
            >
              Browse Vehicles & Parts
            </Link>
          </div>
        ) : (
          <div className="grid gap-8 lg:grid-cols-12">
            {/* Cart Lines */}
            <div className="space-y-4 lg:col-span-8">
              {cart.items.map((item) => (
                <div
                  key={item.cart_item_id}
                  className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-xs"
                >
                  <div className="space-y-1">
                    <Link
                      href={`/products/${item.product_slug ?? item.product_id}`}
                      className="text-base font-bold text-[var(--color-foreground)] hover:text-[var(--color-brand-primary)]"
                    >
                      {item.product_name}
                    </Link>
                    <p className="text-xs text-[var(--color-ink-muted)]">
                      Option: {item.variant_name} · SKU: {item.sku} · {formatGbp(item.unit_price)} each
                    </p>
                    {!item.is_available && (
                      <Badge tone="sale">{item.unavailable_reason ?? "Unavailable"}</Badge>
                    )}
                  </div>

                  <div className="flex items-center gap-4">
                    <div className="inline-flex items-center rounded-lg border border-[var(--color-border-strong)]">
                      <button
                        type="button"
                        aria-label={`Decrease quantity for ${item.product_name}`}
                        disabled={cart.isSyncing}
                        onClick={() => cart.updateQuantity(item.cart_item_id, item.quantity - 1)}
                        className="h-9 w-9 text-sm font-bold hover:bg-[var(--color-surface-muted)] cursor-pointer"
                      >
                        −
                      </button>
                      <span className="px-3 text-sm font-semibold">{item.quantity}</span>
                      <button
                        type="button"
                        aria-label={`Increase quantity for ${item.product_name}`}
                        disabled={cart.isSyncing}
                        onClick={() => cart.updateQuantity(item.cart_item_id, item.quantity + 1)}
                        className="h-9 w-9 text-sm font-bold hover:bg-[var(--color-surface-muted)] cursor-pointer"
                      >
                        +
                      </button>
                    </div>

                    <span className="min-w-24 text-right text-base font-extrabold">
                      {formatGbp(item.line_total)}
                    </span>

                    <Button
                      variant="ghost"
                      size="sm"
                      disabled={cart.isSyncing}
                      onClick={() => cart.removeItem(item.cart_item_id)}
                    >
                      Remove
                    </Button>
                  </div>
                </div>
              ))}
            </div>

            {/* Server-Calculated Order Summary & Coupon */}
            <aside className="space-y-5 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 self-start lg:col-span-4">
              <h2 className="text-lg font-extrabold">Order Summary</h2>

              <form onSubmit={handleApplyCoupon} className="space-y-2">
                <div className="flex items-end gap-2">
                  <Input
                    label="Promo Code"
                    placeholder="e.g. TRAIL10DEMO"
                    value={couponCode}
                    onChange={(e) => setCouponCode(e.target.value)}
                  />
                  <Button type="submit" variant="outline" isLoading={cart.isSyncing}>
                    Apply
                  </Button>
                </div>
                {couponMessage && (
                  <p className="text-xs font-medium text-[var(--color-ink-secondary)]">
                    {couponMessage}
                  </p>
                )}
              </form>

              {cart.coupon && (
                <div className="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-900">
                  <span>
                    Coupon <strong>{cart.coupon.code}</strong> applied
                  </span>
                  <button
                    type="button"
                    onClick={cart.removeCoupon}
                    className="font-bold underline cursor-pointer"
                  >
                    Remove
                  </button>
                </div>
              )}

              <dl className="space-y-2 border-t border-[var(--color-border)] pt-4 text-sm">
                <div className="flex justify-between">
                  <dt className="text-[var(--color-ink-muted)]">Subtotal</dt>
                  <dd className="font-semibold">{formatGbp(cart.subtotal)}</dd>
                </div>
                {Number.parseFloat(cart.discountTotal) > 0 && (
                  <div className="flex justify-between text-emerald-700">
                    <dt>Discount</dt>
                    <dd className="font-semibold">−{formatGbp(cart.discountTotal)}</dd>
                  </div>
                )}
                <div className="flex justify-between">
                  <dt className="text-[var(--color-ink-muted)]">Included VAT (20%)</dt>
                  <dd className="font-medium">{formatGbp(cart.taxTotal)}</dd>
                </div>
                <div className="flex justify-between border-t border-[var(--color-border)] pt-3 text-base font-extrabold">
                  <dt>Estimated Total</dt>
                  <dd className="text-[var(--color-brand-primary)]">{formatGbp(cart.grandTotal)}</dd>
                </div>
              </dl>

              {cart.hasUnavailableItems ? (
                <Button fullWidth disabled size="lg">
                  Fix Unavailable Items First
                </Button>
              ) : (
                <Link
                  href="/checkout"
                  className="inline-flex h-12 w-full items-center justify-center rounded-lg bg-[var(--color-brand-primary)] px-6 text-base font-semibold text-white shadow-sm transition-colors hover:bg-[var(--color-brand-primary-hover)]"
                >
                  Proceed to Checkout →
                </Link>
              )}
            </aside>
          </div>
        )}
      </Container>
    </StoreShell>
  );
}
