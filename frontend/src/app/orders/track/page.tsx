"use client";

import React, { useState } from "react";
import { OrderReceiptCard } from "@/components/checkout/OrderReceiptCard";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { Button, ErrorMessage, Input } from "@/components/ui";
import { fetchOrderConfirmation, type OrderConfirmation } from "@/lib/commerce-api";

export default function TrackOrderPage() {
  const [orderNumber, setOrderNumber] = useState("");
  const [email, setEmail] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [order, setOrder] = useState<OrderConfirmation | null>(null);

  const handleLookup = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!orderNumber.trim() || !email.trim()) return;

    setLoading(true);
    setError(null);
    try {
      const found = await fetchOrderConfirmation(orderNumber.trim(), email.trim());
      setOrder(found);
    } catch (err) {
      setOrder(null);
      setError(err instanceof Error ? err.message : "Order could not be found.");
    } finally {
      setLoading(false);
    }
  };

  return (
    <StoreShell>
      <Container className="space-y-6 py-8 sm:py-10">
        <Breadcrumbs items={[{ label: "Home", href: "/" }, { label: "Track Your Order" }]} />

        <div className="space-y-2">
          <h1 className="text-3xl font-extrabold tracking-tight">Track Your Order</h1>
          <p className="text-sm text-[var(--color-ink-muted)]">
            Enter your order number and confirmation email to view server-verified payment status,
            dispatch state, and tracking details.
          </p>
        </div>

        <form
          onSubmit={handleLookup}
          className="grid gap-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 sm:grid-cols-3 sm:items-end"
        >
          <Input
            label="Order Number"
            required
            placeholder="e.g. AT-2026-XXXXXX"
            value={orderNumber}
            onChange={(e) => setOrderNumber(e.target.value)}
          />
          <Input
            label="Confirmation Email"
            type="email"
            required
            placeholder="buyer@example.com"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
          />
          <Button type="submit" isLoading={loading} fullWidth>
            Look Up Order
          </Button>
        </form>

        {error && <ErrorMessage title="Order Not Found" message={error} />}

        {order && (
          <OrderReceiptCard order={order} lookupEmail={email.trim()} onOrderUpdated={setOrder} />
        )}
      </Container>
    </StoreShell>
  );
}
