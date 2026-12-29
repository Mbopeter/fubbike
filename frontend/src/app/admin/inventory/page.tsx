"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Badge, Button, ErrorMessage, Input, LoadingSection } from "@/components/ui";
import { adjustAdminInventory, fetchAdminInventory } from "@/lib/admin-api";

export default function AdminInventoryPage() {
  const [variants, setVariants] = useState<Awaited<ReturnType<typeof fetchAdminInventory>>>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);
  const [deltas, setDeltas] = useState<Record<number, string>>({});

  const reload = async () => {
    const data = await fetchAdminInventory();
    setVariants(data);
  };

  useEffect(() => {
    let active = true;
    fetchAdminInventory()
      .then((data) => {
        if (active) setVariants(data);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load inventory.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const handleAdjust = async (variantId: number) => {
    const qty = Number(deltas[variantId] ?? "5");
    if (!qty) return;
    setError(null);
    setMsg(null);
    try {
      await adjustAdminInventory(variantId, {
        movement_type: qty > 0 ? "restock" : "adjustment",
        quantity_change: qty,
        notes: "Admin dashboard stock update",
      });
      setMsg(`Adjusted stock for variant #${variantId} by ${qty}.`);
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Stock adjustment failed.");
    }
  };

  return (
    <AdminShell title="Inventory Management" subtitle="Live on-hand, reserved, and available counts.">
      <div className="space-y-4">
        {msg && <Alert tone="success">{msg}</Alert>}
        {error && <ErrorMessage title="Inventory Error" message={error} />}

        {loading ? (
          <LoadingSection message="Loading warehouse stock..." />
        ) : (
          <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                  <th className="px-4 py-3">SKU</th>
                  <th className="px-4 py-3">Product / Variant</th>
                  <th className="px-4 py-3">On Hand</th>
                  <th className="px-4 py-3">Reserved</th>
                  <th className="px-4 py-3">Available</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3 text-right">Quick Adjust</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {variants.map((v) => (
                  <tr key={v.id}>
                    <td className="px-4 py-3 font-mono">{v.sku}</td>
                    <td className="px-4 py-3">
                      <strong>{v.product?.name}</strong>
                      <span className="block text-slate-500">{v.name}</span>
                    </td>
                    <td className="px-4 py-3">{v.inventory?.quantity_on_hand ?? 0}</td>
                    <td className="px-4 py-3">{v.inventory?.quantity_reserved ?? 0}</td>
                    <td className="px-4 py-3 font-bold">{v.inventory?.available_quantity ?? 0}</td>
                    <td className="px-4 py-3">
                      <Badge
                        tone={
                          v.inventory?.availability_status === "in_stock" ? "stock" : "low-stock"
                        }
                      >
                        {v.inventory?.availability_status ?? "unknown"}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex items-center justify-end gap-2">
                        <div className="w-20">
                          <Input
                            aria-label={`Adjustment for ${v.sku}`}
                            type="number"
                            value={deltas[v.id] ?? "5"}
                            onChange={(e) =>
                              setDeltas((prev) => ({ ...prev, [v.id]: e.target.value }))
                            }
                          />
                        </div>
                        <Button size="sm" variant="outline" onClick={() => handleAdjust(v.id)}>
                          Apply
                        </Button>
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
