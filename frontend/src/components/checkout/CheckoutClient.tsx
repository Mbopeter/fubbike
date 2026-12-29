"use client";

import React, { useEffect, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { Alert, Button, ErrorMessage, Input, LoadingSection } from "@/components/ui";
import { useCart } from "@/context/CartContext";
import {
  calculateCheckoutQuote,
  fetchShippingMethods,
  placeServerOrder,
  type CheckoutQuote,
  type ServerShippingMethod,
} from "@/lib/commerce-api";
import { formatGbp } from "@/lib/format";

/**
 * Multi-section Checkout workflow implementing customer details, delivery address,
 * shipping selection, server-side quote calculation, final review, and idempotent order creation.
 */
export function CheckoutClient() {
  const router = useRouter();
  const cart = useCart();

  const [shippingMethods, setShippingMethods] = useState<ServerShippingMethod[]>([]);
  const [selectedShippingId, setSelectedShippingId] = useState<number | null>(null);
  const [quote, setQuote] = useState<CheckoutQuote | null>(null);
  const [quoteError, setQuoteError] = useState<string | null>(null);
  const [loadingShipping, setLoadingShipping] = useState(true);

  const [customerEmail, setCustomerEmail] = useState("");
  const [recipientName, setRecipientName] = useState("");
  const [phone, setPhone] = useState("");
  const [addressLine1, setAddressLine1] = useState("");
  const [addressLine2, setAddressLine2] = useState("");
  const [city, setCity] = useState("");
  const [county, setCounty] = useState("");
  const [postalCode, setPostalCode] = useState("");
  const [customerNotes, setCustomerNotes] = useState("");
  const [acceptTerms, setAcceptTerms] = useState(false);

  // Stable idempotency key cached per checkout session on first submit to prevent
  // duplicate orders while keeping Next.js static prerendering deterministic.
  const idempotencyKeyRef = useRef<string>("");

  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetchShippingMethods()
      .then((methods) => {
        if (!active) return;
        setShippingMethods(methods);
        if (methods.length > 0) {
          // Pre-select pallet freight if cart contains a vehicle, otherwise cheapest method.
          const preferred = cart.containsVehicle
            ? methods.find((m) => m.carrier_type === "pallet_freight") ?? methods[0]
            : methods[0];
          setSelectedShippingId(preferred.id);
        }
      })
      .catch(() => {})
      .finally(() => {
        if (active) setLoadingShipping(false);
      });

    return () => {
      active = false;
    };
  }, [cart.containsVehicle]);

  useEffect(() => {
    if (!selectedShippingId || cart.items.length === 0) {
      return;
    }

    let active = true;
    calculateCheckoutQuote(selectedShippingId)
      .then((serverQuote) => {
        if (!active) return;
        setQuote(serverQuote);
        setQuoteError(null);
      })
      .catch((err) => {
        if (!active) return;
        setQuote(null);
        setQuoteError(err instanceof Error ? err.message : "Unable to calculate shipping quote.");
      });

    return () => {
      active = false;
    };
  }, [selectedShippingId, cart.items.length, cart.subtotal, cart.discountTotal]);

  const handlePlaceOrder = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedShippingId) return;

    setSubmitting(true);
    if (!idempotencyKeyRef.current) {
      idempotencyKeyRef.current =
        typeof crypto !== "undefined" && typeof crypto.randomUUID === "function"
          ? `chk-${crypto.randomUUID()}`
          : `chk-${Date.now()}-${Math.random().toString(36).slice(2)}`;
    }

    setSubmitError(null);
    try {
      const order = await placeServerOrder({
        idempotency_key: idempotencyKeyRef.current,
        customer_email: customerEmail.trim(),
        shipping_method_id: selectedShippingId,
        customer_notes: customerNotes.trim() || undefined,
        accept_terms: acceptTerms,
        shipping_address: {
          recipient_name: recipientName.trim(),
          phone: phone.trim(),
          address_line_1: addressLine1.trim(),
          address_line_2: addressLine2.trim() || undefined,
          city: city.trim(),
          county: county.trim() || undefined,
          postal_code: postalCode.trim().toUpperCase(),
          country_code: "GB",
        },
      });

      await cart.refreshCart();
      router.push(
        `/checkout/confirmation/${encodeURIComponent(order.order_number)}?email=${encodeURIComponent(order.customer_email)}`
      );
    } catch (err) {
      setSubmitError(err instanceof Error ? err.message : "Unable to place order.");
    } finally {
      setSubmitting(false);
    }
  };

  if (loadingShipping) {
    return (
      <StoreShell>
        <Container className="py-10">
          <LoadingSection message="Preparing secure checkout..." />
        </Container>
      </StoreShell>
    );
  }

  return (
    <StoreShell>
      <Container className="space-y-6 py-8 sm:py-10">
        <Breadcrumbs
          items={[
            { label: "Home", href: "/" },
            { label: "Basket", href: "/cart" },
            { label: "Checkout" },
          ]}
        />
        <h1 className="text-3xl font-extrabold tracking-tight">Secure Checkout</h1>

        {cart.items.length === 0 ? (
          <div className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-10 text-center">
            <p className="text-sm text-[var(--color-ink-muted)]">
              Your basket is empty. Add items before checking out.
            </p>
            <Link
              href="/"
              className="mt-4 inline-flex h-10 items-center rounded-lg bg-[var(--color-brand-primary)] px-5 text-sm font-semibold text-white"
            >
              Return to Store
            </Link>
          </div>
        ) : (
          <form onSubmit={handlePlaceOrder} className="grid gap-8 lg:grid-cols-12">
            {/* Left Column: Customer, Delivery Address & Shipping Selection */}
            <div className="space-y-6 lg:col-span-7">
              {submitError && <ErrorMessage title="Checkout Error" message={submitError} />}

              <section className="space-y-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
                <h2 className="text-lg font-bold">1. Customer Details</h2>
                <div className="grid gap-4 sm:grid-cols-2">
                  <Input
                    label="Email Address"
                    type="email"
                    required
                    placeholder="alex@example.com"
                    value={customerEmail}
                    onChange={(e) => setCustomerEmail(e.target.value)}
                  />
                  <Input
                    label="Contact Phone"
                    type="tel"
                    required
                    placeholder="+44 7700 900123"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                  />
                </div>
              </section>

              <section className="space-y-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
                <h2 className="text-lg font-bold">2. Delivery Address</h2>
                <Input
                  label="Recipient Full Name"
                  required
                  placeholder="Alex Mercer"
                  value={recipientName}
                  onChange={(e) => setRecipientName(e.target.value)}
                />
                <Input
                  label="Address Line 1"
                  required
                  placeholder="42 Demo Track Lane"
                  value={addressLine1}
                  onChange={(e) => setAddressLine1(e.target.value)}
                />
                <Input
                  label="Address Line 2 (Optional)"
                  placeholder="Unit or Apartment"
                  value={addressLine2}
                  onChange={(e) => setAddressLine2(e.target.value)}
                />
                <div className="grid gap-4 sm:grid-cols-3">
                  <Input
                    label="Town / City"
                    required
                    placeholder="Melton Mowbray"
                    value={city}
                    onChange={(e) => setCity(e.target.value)}
                  />
                  <Input
                    label="County"
                    placeholder="Leicestershire"
                    value={county}
                    onChange={(e) => setCounty(e.target.value)}
                  />
                  <Input
                    label="Postcode"
                    required
                    placeholder="LE13 0AA"
                    value={postalCode}
                    onChange={(e) => setPostalCode(e.target.value)}
                  />
                </div>
              </section>

              <section className="space-y-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
                <h2 className="text-lg font-bold">3. Delivery Method</h2>
                {quoteError && <Alert tone="error">{quoteError}</Alert>}

                <div className="space-y-3" role="radiogroup" aria-label="Shipping method">
                  {shippingMethods.map((method) => {
                    const selected = method.id === selectedShippingId;
                    return (
                      <label
                        key={method.id}
                        className={`flex cursor-pointer items-start justify-between gap-4 rounded-xl border p-4 transition ${
                          selected
                            ? "border-[var(--color-brand-primary)] bg-[var(--color-brand-primary-soft)]"
                            : "border-[var(--color-border-strong)] hover:border-slate-400"
                        }`}
                      >
                        <span className="flex items-start gap-3">
                          <input
                            type="radio"
                            name="shipping_method_id"
                            checked={selected}
                            onChange={() => setSelectedShippingId(method.id)}
                            className="mt-1 h-4 w-4 accent-[var(--color-brand-primary)]"
                          />
                          <span>
                            <span className="block text-sm font-bold text-[var(--color-foreground)]">
                              {method.name}
                            </span>
                            <span className="block text-xs text-[var(--color-ink-muted)]">
                              {method.description} ({method.estimated_days_min}–
                              {method.estimated_days_max} working days)
                            </span>
                          </span>
                        </span>
                        <span className="text-sm font-extrabold text-[var(--color-foreground)]">
                          {Number.parseFloat(method.base_rate) === 0
                            ? "FREE"
                            : formatGbp(method.base_rate)}
                        </span>
                      </label>
                    );
                  })}
                </div>
              </section>

              <section className="space-y-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
                <h2 className="text-lg font-bold">4. Final Review & Confirmation</h2>
                <Input
                  label="Delivery Notes (Optional)"
                  placeholder="Gate code or safe-place instructions"
                  value={customerNotes}
                  onChange={(e) => setCustomerNotes(e.target.value)}
                />
                <label className="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-[var(--color-ink-secondary)]">
                  <input
                    type="checkbox"
                    required
                    checked={acceptTerms}
                    onChange={(e) => setAcceptTerms(e.target.checked)}
                    className="mt-0.5 h-4 w-4 accent-[var(--color-brand-primary)]"
                  />
                  <span>
                    I confirm the delivery details above, understand that vehicles arrive boxed
                    requiring final assembly checks, and agree to the store terms.
                  </span>
                </label>
              </section>
            </div>

            {/* Right Column: Authoritative Server Order Summary */}
            <aside className="space-y-5 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 self-start lg:col-span-5">
              <h2 className="text-lg font-extrabold">Order Summary</h2>

              <ul className="divide-y divide-[var(--color-border)] text-sm">
                {cart.items.map((item) => (
                  <li key={item.cart_item_id} className="flex justify-between gap-3 py-3">
                    <div>
                      <p className="font-semibold text-[var(--color-foreground)]">
                        {item.product_name} × {item.quantity}
                      </p>
                      <p className="text-xs text-[var(--color-ink-muted)]">
                        {item.variant_name} · {item.sku}
                      </p>
                    </div>
                    <span className="font-bold">{formatGbp(item.line_total)}</span>
                  </li>
                ))}
              </ul>

              <dl className="space-y-2 border-t border-[var(--color-border)] pt-4 text-sm">
                <div className="flex justify-between">
                  <dt className="text-[var(--color-ink-muted)]">Subtotal</dt>
                  <dd className="font-semibold">{formatGbp(quote?.subtotal ?? cart.subtotal)}</dd>
                </div>
                {Number.parseFloat(quote?.discount_total ?? cart.discountTotal) > 0 && (
                  <div className="flex justify-between text-emerald-700">
                    <dt>Coupon Discount</dt>
                    <dd className="font-semibold">
                      −{formatGbp(quote?.discount_total ?? cart.discountTotal)}
                    </dd>
                  </div>
                )}
                <div className="flex justify-between">
                  <dt className="text-[var(--color-ink-muted)]">Shipping</dt>
                  <dd className="font-semibold">
                    {quote ? formatGbp(quote.shipping_total) : "Select valid shipping"}
                  </dd>
                </div>
                <div className="flex justify-between">
                  <dt className="text-[var(--color-ink-muted)]">Included VAT (20%)</dt>
                  <dd className="font-medium">{formatGbp(quote?.tax_total ?? cart.taxTotal)}</dd>
                </div>
                <div className="flex justify-between border-t border-[var(--color-border)] pt-3 text-lg font-extrabold">
                  <dt>Order Total</dt>
                  <dd className="text-[var(--color-brand-primary)]">
                    {formatGbp(quote?.grand_total ?? cart.grandTotal)}
                  </dd>
                </div>
              </dl>

              <Button
                type="submit"
                size="lg"
                fullWidth
                isLoading={submitting}
                disabled={Boolean(quoteError) || !quote || !acceptTerms}
              >
                Place Order
              </Button>
            </aside>
          </form>
        )}
      </Container>
    </StoreShell>
  );
}
