"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Badge, Button, ErrorMessage, LoadingSection } from "@/components/ui";
import { fetchAdminOrders, refundAdminOrder, updateAdminOrderStatus } from "@/lib/admin-api";
import type { OrderConfirmation } from "@/lib/commerce-api";
import { formatGbp } from "@/lib/format";

export default function AdminOrdersPage() {
  const [orders, setOrders] = useState<OrderConfirmation[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);

  const reload = async () => {
    setOrders(await fetchAdminOrders());
  };

  useEffect(() => {
    let active = true;
    fetchAdminOrders()
      .then((data) => {
        if (active) setOrders(data);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load orders.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const handleStatus = async (orderId: number, status: string) => {
    setError(null);
    setMsg(null);
    try {
      await updateAdminOrderStatus(orderId, {
        status,
        carrier_name: status === "dispatched" ? "Palletways UK" : undefined,
        tracking_number: status === "dispatched" ? `AT-TRK-${orderId}` : undefined,
      });
      setMsg(`Order #${orderId} updated to ${status}.`);
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Unable to update order.");
    }
  };

  const handleRefund = async (orderId: number) => {
    setError(null);
    setMsg(null);
    try {
      await refundAdminOrder(orderId, { reason: "requested_by_customer", restock: true });
      setMsg(`Order #${orderId} refunded and restocked.`);
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Refund failed.");
    }
  };

  return (
    <AdminShell title="Order Management" subtitle="Fulfillment transitions, tracking, and refunds.">
      <div className="space-y-4">
        {msg && <Alert tone="success">{msg}</Alert>}
        {error && <ErrorMessage title="Order Error" message={error} />}

        {loading ? (
          <LoadingSection message="Loading orders..." />
        ) : (
          <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                  <th className="px-4 py-3">Order #</th>
                  <th className="px-4 py-3">Customer</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3">Payment</th>
                  <th className="px-4 py-3">Total</th>
                  <th className="px-4 py-3 text-right">Workflow Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {orders.map((order) => (
                  <tr key={order.id}>
                    <td className="px-4 py-3 font-bold">{order.order_number}</td>
                    <td className="px-4 py-3">{order.customer_email}</td>
                    <td className="px-4 py-3">
                      <Badge tone="preorder">{order.status}</Badge>
                    </td>
                    <td className="px-4 py-3">
                      <Badge tone={order.payment_status === "paid" ? "stock" : "low-stock"}>
                        {order.payment_status}
                      </Badge>
                    </td>
                    <td className="px-4 py-3 font-bold">{formatGbp(order.grand_total)}</td>
                    <td className="px-4 py-3">
                      <div className="flex flex-wrap justify-end gap-1.5">
                        {order.status === "paid" && (
                          <Button size="sm" variant="outline" onClick={() => handleStatus(order.id, "processing")}>
                            Process
                          </Button>
                        )}
                        {(order.status === "paid" || order.status === "processing") && (
                          <Button size="sm" variant="outline" onClick={() => handleStatus(order.id, "dispatched")}>
                            Dispatch
                          </Button>
                        )}
                        {order.payment_status === "paid" && (
                          <Button size="sm" variant="ghost" onClick={() => handleRefund(order.id)}>
                            Refund
                          </Button>
                        )}
                        {order.status === "pending_payment" && (
                          <Button size="sm" variant="ghost" onClick={() => handleStatus(order.id, "cancelled")}>
                            Cancel
                          </Button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </AdminShell>
  );
}
