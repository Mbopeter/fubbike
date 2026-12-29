"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Badge, Button, ErrorMessage, Input, LoadingSection } from "@/components/ui";
import { fetchAdminCustomers, toggleCustomerStatus } from "@/lib/admin-api";
import { formatGbp } from "@/lib/format";

export default function AdminCustomersPage() {
  const [customers, setCustomers] = useState<Awaited<ReturnType<typeof fetchAdminCustomers>>>([]);
  const [search, setSearch] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);

  const reload = async (q = search) => {
    setCustomers(await fetchAdminCustomers(q));
  };

  useEffect(() => {
    let active = true;
    fetchAdminCustomers()
      .then((data) => {
        if (active) setCustomers(data);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load customers.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  return (
    <AdminShell title="Customer Management" subtitle="Registered shopper profiles and order totals.">
      {(user) => (
        <div className="space-y-4">
          {msg && <Alert tone="success">{msg}</Alert>}
          {error && <ErrorMessage title="Customer Error" message={error} />}

          <div className="flex gap-2">
            <Input
              label="Search Customers"
              placeholder="Name or email..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
            />
            <Button className="self-end" variant="outline" onClick={() => reload(search)}>
              Search
            </Button>
          </div>

          {loading ? (
            <LoadingSection message="Loading customers..." />
          ) : (
            <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
              <table className="w-full text-left text-xs">
                <thead className="border-b border-slate-200 bg-slate-50 text-slate-600">
                  <tr>
                    <th className="px-4 py-3">Name</th>
                    <th className="px-4 py-3">Email</th>
                    <th className="px-4 py-3">Orders</th>
                    <th className="px-4 py-3">Paid Spend</th>
                    <th className="px-4 py-3">Status</th>
                    {user.permissions.includes("settings.manage") && (
                      <th className="px-4 py-3 text-right">Action</th>
                    )}
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {customers.map((c) => (
                    <tr key={c.id}>
                      <td className="px-4 py-3 font-bold">{c.name}</td>
                      <td className="px-4 py-3">{c.email}</td>
                      <td className="px-4 py-3">{c.orders_count}</td>
                      <td className="px-4 py-3 font-semibold">{formatGbp(c.total_spent)}</td>
                      <td className="px-4 py-3">
                        <Badge tone={c.is_active ? "stock" : "out-of-stock"}>
                          {c.is_active ? "Active" : "Suspended"}
                        </Badge>
                      </td>
                      {user.permissions.includes("settings.manage") && (
                        <td className="px-4 py-3 text-right">
                          <Button
                            size="sm"
                            variant="outline"
                            onClick={async () => {
                              setError(null);
                              try {
                                await toggleCustomerStatus(c.id, !c.is_active);
                                setMsg(`Updated status for ${c.email}.`);
                                await reload();
                              } catch (err) {
                                setError(err instanceof Error ? err.message : "Update failed.");
                              }
                            }}
                          >
                            {c.is_active ? "Suspend" : "Activate"}
                          </Button>
                        </td>
                      )}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}
    </AdminShell>
  );
}
