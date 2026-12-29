"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Button, ErrorMessage, LoadingSection } from "@/components/ui";
import { fetchAdminSalesReport, type AdminSalesReport } from "@/lib/admin-api";
import { formatGbp } from "@/lib/format";

export default function AdminReportsPage() {
  const [days, setDays] = useState(30);
  const [report, setReport] = useState<AdminSalesReport | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetchAdminSalesReport(days)
      .then((data) => {
        if (active) {
          setReport(data);
          setError(null);
        }
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load sales report.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [days]);

  return (
    <AdminShell title="Sales Reports" subtitle="Server-aggregated revenue, VAT, and top-selling items.">
      <div className="space-y-6">
        <div className="flex gap-2">
          {[7, 30, 90].map((d) => (
            <Button
              key={d}
              size="sm"
              variant={days === d ? "primary" : "outline"}
              onClick={() => {
                setLoading(true);
                setDays(d);
              }}
            >
              Last {d} Days
            </Button>
          ))}
        </div>

        {loading && <LoadingSection message="Aggregating sales figures..." />}
        {error && <ErrorMessage title="Report Error" message={error} />}

        {!loading && !error && report && (
          <div className="space-y-6">
            <div className="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Gross Sales</p>
                <p className="text-lg font-extrabold">{formatGbp(report.summary.gross_sales)}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Settled Orders</p>
                <p className="text-lg font-extrabold">{report.summary.settled_orders}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Avg Order Value</p>
                <p className="text-lg font-extrabold">
                  {formatGbp(report.summary.average_order_value)}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Discounts</p>
                <p className="text-lg font-extrabold">{formatGbp(report.summary.discount_total)}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Shipping</p>
                <p className="text-lg font-extrabold">{formatGbp(report.summary.shipping_total)}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-white p-4">
                <p className="text-xs text-slate-500">Included VAT</p>
                <p className="text-lg font-extrabold">{formatGbp(report.summary.tax_total)}</p>
              </div>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
              <section className="rounded-xl border border-slate-200 bg-white p-5">
                <h2 className="mb-3 text-sm font-extrabold uppercase text-slate-700">
                  Top Selling Products
                </h2>
                {report.top_products.length === 0 ? (
                  <p className="text-xs text-slate-500">No settled sales in this window yet.</p>
                ) : (
                  <table className="w-full text-left text-xs">
                    <thead>
                      <tr className="border-b border-slate-200 text-slate-500">
                        <th className="py-2">Product</th>
                        <th className="py-2">SKU</th>
                        <th className="py-2">Units</th>
                        <th className="py-2 text-right">Revenue</th>
                      </tr>
                    </thead>
                    <tbody>
                      {report.top_products.map((p) => (
                        <tr key={p.sku} className="border-b border-slate-100">
                          <td className="py-2 font-semibold">{p.product_name}</td>
                          <td className="py-2 font-mono">{p.sku}</td>
                          <td className="py-2">{p.units_sold}</td>
                          <td className="py-2 text-right font-bold">{formatGbp(p.revenue)}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                )}
              </section>

              <section className="rounded-xl border border-slate-200 bg-white p-5">
                <h2 className="mb-3 text-sm font-extrabold uppercase text-slate-700">
                  Order Status Breakdown
                </h2>
                <ul className="divide-y divide-slate-100 text-xs">
                  {report.status_breakdown.map((row) => (
                    <li key={row.status} className="flex justify-between py-2.5">
                      <span className="font-semibold uppercase">{row.status}</span>
                      <span>
                        {row.count} order(s) · <strong>{formatGbp(row.total)}</strong>
                      </span>
                    </li>
                  ))}
                </ul>
              </section>
            </div>
          </div>
        )}
      </div>
    </AdminShell>
  );
}
