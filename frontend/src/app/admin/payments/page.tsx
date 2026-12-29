"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Badge, ErrorMessage, LoadingSection } from "@/components/ui";
import { fetchAdminPayments } from "@/lib/admin-api";
import { formatGbp } from "@/lib/format";

export default function AdminPaymentsPage() {
  const [payments, setPayments] = useState<Awaited<ReturnType<typeof fetchAdminPayments>>>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetchAdminPayments()
      .then((data) => {
        if (active) setPayments(data);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load payments.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  return (
    <AdminShell title="Payment Records" subtitle="Gateway settlement and refund monitoring (no PAN/CVV stored).">
      {loading && <LoadingSection message="Loading payment records..." />}
      {error && <ErrorMessage title="Payments Error" message={error} />}

      {!loading && !error && (
        <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
          <table className="w-full text-left text-xs">
            <thead className="border-b border-slate-200 bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Gateway ID</th>
                <th className="px-4 py-3">Order</th>
                <th className="px-4 py-3">Customer</th>
                <th className="px-4 py-3">Amount</th>
                <th className="px-4 py-3">Refunded</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Paid At</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {payments.map((p) => (
                <tr key={p.id}>
                  <td className="px-4 py-3 font-mono">{p.provider_payment_id}</td>
                  <td className="px-4 py-3 font-bold">{p.order?.order_number ?? "—"}</td>
                  <td className="px-4 py-3">{p.order?.customer_email ?? "—"}</td>
                  <td className="px-4 py-3 font-semibold">{formatGbp(p.amount)}</td>
                  <td className="px-4 py-3">{formatGbp(p.refunded_amount)}</td>
                  <td className="px-4 py-3">
                    <Badge tone={p.status === "succeeded" ? "stock" : "low-stock"}>{p.status}</Badge>
                  </td>
                  <td className="px-4 py-3 text-slate-500">
                    {p.paid_at ? new Date(p.paid_at).toLocaleString("en-GB") : "—"}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </AdminShell>
  );
}
