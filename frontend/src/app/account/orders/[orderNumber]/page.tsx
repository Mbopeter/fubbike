"use client";

import React, { Suspense, useEffect, useState } from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { OrderReceiptCard } from "@/components/checkout/OrderReceiptCard";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { ErrorMessage, LoadingSection } from "@/components/ui";
import {
  cancelCustomerOrder,
  fetchCustomerOrder,
  type OrderConfirmation,
} from "@/lib/commerce-api";

function CustomerOrderDetailInner() {
  const params = useParams<{ orderNumber: string }>();
  const orderNumber = params.orderNumber;

  const [order, setOrder] = useState<OrderConfirmation | null>(null);
  const [loading, setLoading] = useState(true);
  const [cancelling, setCancelling] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetchCustomerOrder(orderNumber)
      .then((data) => {
        if (!active) return;
        setOrder(data);
        setError(null);
      })
      .catch((err) => {
        if (!active) return;
        setError(err instanceof Error ? err.message : "Unable to load order.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [orderNumber]);

  const handleCancel = async () => {
    if (!order) return;
    setCancelling(true);
    try {
      const updated = await cancelCustomerOrder(order.order_number);
      setOrder(updated);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Unable to cancel order.");
    } finally {
      setCancelling(false);
    }
  };

  return (
    <StoreShell>
      <Container className="space-y-6 py-10">
        <Breadcrumbs
          items={[
            { label: "Home", href: "/" },
            { label: "My Account", href: "/account" },
            { label: orderNumber },
          ]}
        />

        {loading && <LoadingSection message="Loading order details..." />}
        {error && <ErrorMessage title="Order Access Error" message={error} />}

        {!loading && !error && order && (
          <div className="space-y-4">
            <OrderReceiptCard
              order={order}
              onOrderUpdated={setOrder}
              onCancelOrder={handleCancel}
              cancelling={cancelling}
            />
            <Link
              href="/account"
              className="inline-flex h-10 items-center rounded-lg border border-[var(--color-border-strong)] px-4 text-xs font-semibold"
            >
              ← Back to Order History
            </Link>
          </div>
        )}
      </Container>
    </StoreShell>
  );
}

export default function CustomerOrderDetailPage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading order..." />}>
      <CustomerOrderDetailInner />
    </Suspense>
  );
}
