"use client";

import React, { Suspense, useEffect, useState } from "react";
import Link from "next/link";
import { useParams, useSearchParams } from "next/navigation";
import { OrderReceiptCard } from "@/components/checkout/OrderReceiptCard";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { Alert, ErrorMessage, LoadingSection } from "@/components/ui";
import { fetchOrderConfirmation, type OrderConfirmation } from "@/lib/commerce-api";

function ConfirmationInner() {
  const params = useParams<{ orderNumber: string }>();
  const searchParams = useSearchParams();
  const orderNumber = params.orderNumber;
  const email = searchParams.get("email") ?? "";

  const [order, setOrder] = useState<OrderConfirmation | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetchOrderConfirmation(orderNumber, email)
      .then((data) => {
        if (!active) return;
        setOrder(data);
        setError(null);
      })
      .catch((err) => {
        if (!active) return;
        setError(err instanceof Error ? err.message : "Unable to load order confirmation.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [orderNumber, email]);

  return (
    <StoreShell>
      <Container className="space-y-6 py-10">
        <Breadcrumbs
          items={[
            { label: "Home", href: "/" },
            { label: "Checkout", href: "/checkout" },
            { label: `Order ${orderNumber}` },
          ]}
        />

        {loading && <LoadingSection message="Retrieving verified order confirmation..." />}
        {error && <ErrorMessage title="Order Lookup Error" message={error} />}

        {!loading && !error && order && (
          <div className="space-y-6">
            <Alert tone="success" title="Order Confirmed">
              Order <strong>{order.order_number}</strong> has been created with server-verified
              pricing and reserved inventory.
            </Alert>

            <OrderReceiptCard order={order} lookupEmail={email} onOrderUpdated={setOrder} />

            <div className="flex flex-wrap gap-3">
              <Link
                href="/"
                className="inline-flex h-11 items-center rounded-lg bg-[var(--color-brand-primary)] px-6 text-sm font-semibold text-white"
              >
                Continue Shopping →
              </Link>
              <Link
                href="/orders/track"
                className="inline-flex h-11 items-center rounded-lg border border-[var(--color-border-strong)] px-5 text-sm font-semibold text-[var(--color-foreground)]"
              >
                Track Order Status
              </Link>
            </div>
          </div>
        )}
      </Container>
    </StoreShell>
  );
}

export default function OrderConfirmationPage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading confirmation..." />}>
      <ConfirmationInner />
    </Suspense>
  );
}
