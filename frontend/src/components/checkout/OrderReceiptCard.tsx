"use client";

import React, { useState } from "react";
import { Alert, Badge, Button, ErrorMessage } from "@/components/ui";
import {
  initiateOrderPayment,
  verifyOrderPayment,
  type OrderConfirmation,
  type PaymentInitiationResponse,
} from "@/lib/commerce-api";
import { formatGbp } from "@/lib/format";

export interface OrderReceiptCardProps {
  order: OrderConfirmation;
  /** Customer email used to authorize guest payment/lookup endpoints cleanly. */
  lookupEmail?: string;
  /** Invoked whenever payment verification or cancellation updates the authoritative order record. */
  onOrderUpdated?: (updated: OrderConfirmation) => void;
  /** Optional customer cancellation handler shown for pending unpaid orders. */
  onCancelOrder?: () => Promise<void>;
  cancelling?: boolean;
}

/**
 * Shared authoritative order receipt, Stripe sandbox payment verifier, and
 * shipment tracking timeline used on Confirmation, Order Tracking, and Account Detail pages.
 */
export function OrderReceiptCard({
  order,
  lookupEmail,
  onOrderUpdated,
  onCancelOrder,
  cancelling = false,
}: OrderReceiptCardProps) {
  const [intent, setIntent] = useState<PaymentInitiationResponse | null>(null);
  const [testToken, setTestToken] = useState<string>("pm_card_visa");
  const [paying, setPaying] = useState(false);
  const [paymentMessage, setPaymentMessage] = useState<{
    tone: "success" | "error";
    text: string;
  } | null>(null);

  const canPay =
    order.status === "pending_payment" &&
    (order.payment_status === "unpaid" || order.payment_status === "failed");

  const handleSandboxPayment = async () => {
    setPaying(true);
    setPaymentMessage(null);
    try {
      let currentIntent = intent;
      if (!currentIntent) {
        currentIntent = await initiateOrderPayment(order.order_number, lookupEmail);
        setIntent(currentIntent);
      }

      const verified = await verifyOrderPayment(order.order_number, {
        email: lookupEmail,
        provider_payment_id: currentIntent.provider_payment_id,
        payment_method_token: testToken,
      });

      onOrderUpdated?.(verified.order);

      if (verified.payment.status === "succeeded") {
        setPaymentMessage({
          tone: "success",
          text: `Payment verified (${verified.payment.provider_payment_id}). Stock committed to dispatch queue.`,
        });
      } else {
        setPaymentMessage({
          tone: "error",
          text: verified.message || "Payment was declined. Select a valid card token and retry.",
        });
      }
    } catch (err) {
      setPaymentMessage({
        tone: "error",
        text: err instanceof Error ? err.message : "Unable to verify payment.",
      });
    } finally {
      setPaying(false);
    }
  };

  const latestPayment = order.payments?.[order.payments.length - 1] ?? null;
  const latestShipment = order.shipments?.[order.shipments.length - 1] ?? null;

  return (
    <div className="space-y-6 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 sm:p-8">
      <div className="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--color-border)] pb-4">
        <div>
          <h1 className="text-2xl font-extrabold">{order.order_number}</h1>
          <p className="text-xs text-[var(--color-ink-muted)]">
            Confirmation email: {order.customer_email}
            {order.placed_at ? ` · Placed ${new Date(order.placed_at).toLocaleString("en-GB")}` : ""}
          </p>
        </div>
        <div className="flex flex-wrap gap-2">
          <Badge tone={order.status === "cancelled" || order.status === "refunded" ? "out-of-stock" : "preorder"}>
            Status: {order.status.replace("_", " ").toUpperCase()}
          </Badge>
          <Badge
            tone={
              order.payment_status === "paid"
                ? "stock"
                : order.payment_status === "failed"
                  ? "out-of-stock"
                  : "low-stock"
            }
          >
            Payment: {order.payment_status.replace("_", " ").toUpperCase()}
          </Badge>
          <Badge tone="neutral">{order.shipping_method?.name ?? "Standard Shipping"}</Badge>
        </div>
      </div>

      {paymentMessage && (
        <Alert tone={paymentMessage.tone === "success" ? "success" : "error"}>
          {paymentMessage.text}
        </Alert>
      )}

      {order.status === "cancelled" && order.cancellation_reason && (
        <ErrorMessage title="Order Cancelled" message={order.cancellation_reason} />
      )}

      {/* Tokenized Stripe Sandbox Payment Step — never collects raw card numbers or CVV */}
      {canPay && (
        <section
          aria-label="Complete Payment"
          className="space-y-4 rounded-xl border border-amber-300 bg-amber-50/70 p-5"
        >
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 className="text-base font-extrabold text-[var(--color-foreground)]">
                Complete Payment ({formatGbp(order.grand_total)})
              </h2>
              <p className="text-xs text-[var(--color-ink-secondary)]">
                Select a tokenized Stripe sandbox test method. Raw PAN and CVV digits are never
                sent to or stored by our backend.
              </p>
            </div>
            {intent && (
              <span className="rounded bg-white px-2 py-1 font-mono text-[11px] text-slate-700 border border-slate-200">
                Intent: {intent.provider_payment_id}
              </span>
            )}
          </div>

          <div className="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Sandbox test card">
            <label className="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-300 bg-white p-3 text-sm">
              <input
                type="radio"
                name="sandbox_pm_token"
                value="pm_card_visa"
                checked={testToken === "pm_card_visa"}
                onChange={() => setTestToken("pm_card_visa")}
                className="h-4 w-4 accent-[var(--color-brand-primary)]"
              />
              <span>
                <strong className="block text-xs">Visa Test Card (pm_card_visa)</strong>
                <span className="text-[11px] text-[var(--color-ink-muted)]">
                  Approves payment and commits reserved stock
                </span>
              </span>
            </label>

            <label className="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-300 bg-white p-3 text-sm">
              <input
                type="radio"
                name="sandbox_pm_token"
                value="pm_card_chargeDeclined"
                checked={testToken === "pm_card_chargeDeclined"}
                onChange={() => setTestToken("pm_card_chargeDeclined")}
                className="h-4 w-4 accent-[var(--color-brand-primary)]"
              />
              <span>
                <strong className="block text-xs">
                  Declined Test Card (pm_card_chargeDeclined)
                </strong>
                <span className="text-[11px] text-[var(--color-ink-muted)]">
                  Simulates gateway decline while keeping stock reserved for retry
                </span>
              </span>
            </label>
          </div>

          <div className="flex flex-wrap items-center gap-3">
            <Button type="button" onClick={handleSandboxPayment} isLoading={paying}>
              Confirm & Verify Payment
            </Button>
            {onCancelOrder && (
              <Button
                type="button"
                variant="outline"
                isLoading={cancelling}
                onClick={onCancelOrder}
              >
                Cancel Unpaid Order
              </Button>
            )}
          </div>
        </section>
      )}

      {/* Immutable Order Item Snapshots */}
      <div>
        <h2 className="mb-2 text-sm font-bold uppercase tracking-wide text-[var(--color-ink-muted)]">
          Order Items Snapshot
        </h2>
        <ul className="divide-y divide-[var(--color-border)] text-sm">
          {order.items.map((item) => (
            <li key={item.id} className="flex justify-between py-3">
              <div>
                <p className="font-bold">
                  {item.product_name} × {item.quantity}
                </p>
                <p className="text-xs text-[var(--color-ink-muted)]">
                  {item.variant_name} · {item.sku} · {formatGbp(item.unit_price)} each
                </p>
              </div>
              <span className="font-bold">{formatGbp(item.line_total)}</span>
            </li>
          ))}
        </ul>
      </div>

      {/* Monetary Totals */}
      <dl className="space-y-2 border-t border-[var(--color-border)] pt-4 text-sm">
        <div className="flex justify-between">
          <dt className="text-[var(--color-ink-muted)]">Subtotal</dt>
          <dd>{formatGbp(order.subtotal)}</dd>
        </div>
        {Number.parseFloat(order.discount_total) > 0 && (
          <div className="flex justify-between text-emerald-700">
            <dt>Discount</dt>
            <dd>−{formatGbp(order.discount_total)}</dd>
          </div>
        )}
        <div className="flex justify-between">
          <dt className="text-[var(--color-ink-muted)]">Shipping</dt>
          <dd>{formatGbp(order.shipping_total)}</dd>
        </div>
        <div className="flex justify-between">
          <dt className="text-[var(--color-ink-muted)]">Included VAT (20%)</dt>
          <dd>{formatGbp(order.tax_total)}</dd>
        </div>
        <div className="flex justify-between border-t border-[var(--color-border)] pt-3 text-lg font-extrabold">
          <dt>Grand Total</dt>
          <dd className="text-[var(--color-brand-primary)]">{formatGbp(order.grand_total)}</dd>
        </div>
      </dl>

      {/* Gateway & Dispatch Metadata */}
      {(latestPayment || latestShipment) && (
        <div className="grid gap-4 border-t border-[var(--color-border)] pt-4 text-xs sm:grid-cols-2">
          {latestPayment && (
            <div className="rounded-xl bg-[var(--color-surface-muted)] p-4 space-y-1">
              <p className="font-bold text-[var(--color-foreground)]">Payment Reference</p>
              <p className="font-mono text-[11px]">{latestPayment.provider_payment_id}</p>
              <p className="text-[var(--color-ink-muted)]">
                Status: {latestPayment.status.toUpperCase()} · Amount:{" "}
                {formatGbp(latestPayment.amount)}
                {Number.parseFloat(latestPayment.refunded_amount) > 0
                  ? ` · Refunded: ${formatGbp(latestPayment.refunded_amount)}`
                  : ""}
              </p>
            </div>
          )}

          {latestShipment && (
            <div className="rounded-xl bg-[var(--color-surface-muted)] p-4 space-y-1">
              <p className="font-bold text-[var(--color-foreground)]">Carrier Tracking</p>
              <p>
                {latestShipment.carrier_name} ·{" "}
                {latestShipment.tracking_number ?? "Pending dispatch"}
              </p>
              <p className="text-[var(--color-ink-muted)]">
                Shipment Status: {latestShipment.status.replace("_", " ").toUpperCase()}
              </p>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
