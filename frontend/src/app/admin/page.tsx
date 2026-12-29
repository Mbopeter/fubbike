"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { AdminShell } from "@/components/admin/AdminShell";
import { Badge, ErrorMessage, LoadingSection } from "@/components/ui";
import { fetchAdminDashboardSummary, type AdminDashboardSummary } from "@/lib/admin-api";
import { formatGbp } from "@/lib/format";

function AdminDashboardContent() {
  const [summary, setSummary] = useState<AdminDashboardSummary | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetchAdminDashboardSummary()
      .then((data) => {
        if (active) setSummary(data);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load summary.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, []);

  return (
    <>
      {loading && <LoadingSection message="Loading operational KPIs..." />}
      {error && <ErrorMessage title="Dashboard Error" message={error} />}

      {!loading && !error && summary && (
        <div className="space-y-6">
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div className="rounded-xl border border-slate-200 bg-white p-5">
              <p className="text-xs font-semibold text-slate-500">Settled Revenue</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">
                {formatGbp(summary.kpis.revenue_total)}
              </p>
            </div>
            <div className="rounded-xl border border-slate-200 bg-white p-5">
              <p className="text-xs font-semibold text-slate-500">Orders (Paid / Pending)</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">
                {summary.kpis.orders_count}{" "}
                <span className="text-xs font-semibold text-slate-500">
                  ({summary.kpis.paid_orders_count} paid · {summary.kpis.pending_orders_count} pending)
                </span>
              </p>
            </div>
            <div className="rounded-xl border border-slate-200 bg-white p-5">
              <p className="text-xs font-semibold text-slate-500">Active Products / Low Stock</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">
                {summary.kpis.active_products_count}{" "}
                <span className="text-xs font-semibold text-amber-600">
                  ({summary.kpis.low_stock_count} low stock)
                </span>
              </p>
            </div>
            <div className="rounded-xl border border-slate-200 bg-white p-5">
              <p className="text-xs font-semibold text-slate-500">Registered Customers</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">
                {summary.kpis.customers_count}
              </p>
            </div>
          </div>

          <div className="grid gap-6 lg:grid-cols-2">
            <section className="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
              <div className="flex items-center justify-between">
                <h2 className="text-sm font-extrabold uppercase tracking-wide text-slate-700">
                  Recent Orders
                </h2>
                <Link href="/admin/orders" className="text-xs font-semibold text-orange-600">
                  Manage Orders →
                </Link>
              </div>
              <ul className="divide-y divide-slate-100 text-xs">
                {summary.recent_orders.map((order) => (
                  <li key={order.id} className="flex items-center justify-between py-2.5">
                    <div>
                      <p className="font-bold text-slate-900">{order.order_number}</p>
                      <p className="text-slate-500">{order.customer_email}</p>
                    </div>
                    <div className="flex items-center gap-2">
                      <Badge tone={order.payment_status === "paid" ? "stock" : "low-stock"}>
                        {order.status}
                      </Badge>
                      <span className="font-bold">{formatGbp(order.grand_total)}</span>
                    </div>
                  </li>
                ))}
              </ul>
            </section>

            <section className="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
              <div className="flex items-center justify-between">
                <h2 className="text-sm font-extrabold uppercase tracking-wide text-slate-700">
                  Recent Security & Audit Events
                </h2>
                <Link href="/admin/audit-logs" className="text-xs font-semibold text-orange-600">
                  View Audit Logs →
                </Link>
              </div>
              <ul className="divide-y divide-slate-100 text-xs">
                {summary.recent_audit_logs.map((log) => (
                  <li key={log.id} className="flex items-center justify-between py-2.5">
                    <div>
                      <p className="font-mono font-bold text-slate-900">{log.action}</p>
                      <p className="text-slate-500">{log.actor?.email ?? "System"}</p>
                    </div>
                    <span className="text-slate-400">
                      {new Date(log.created_at).toLocaleString("en-GB")}
                    </span>
                  </li>
                ))}
              </ul>
            </section>
          </div>
        </div>
      )}
    </>
  );
}

export default function AdminDashboardPage() {
  return (
    <AdminShell
      title="Dashboard Overview"
      subtitle="Live store performance, order throughput, and security telemetry."
    >
      {() => <AdminDashboardContent />}
    </AdminShell>
  );
}
