"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Button, ErrorMessage, Input, LoadingSection, Select } from "@/components/ui";
import {
  createAdminCoupon,
  createAdminDiscount,
  deleteAdminCoupon,
  deleteAdminDiscount,
  fetchAdminCoupons,
  fetchAdminDiscounts,
} from "@/lib/admin-api";

export default function AdminMarketingPage() {
  const [discounts, setDiscounts] = useState<Awaited<ReturnType<typeof fetchAdminDiscounts>>>([]);
  const [coupons, setCoupons] = useState<Awaited<ReturnType<typeof fetchAdminCoupons>>>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);

  const [discName, setDiscName] = useState("");
  const [discValue, setDiscValue] = useState("10");
  const [couponCode, setCouponCode] = useState("");
  const [couponValue, setCouponValue] = useState("15");
  const [couponType, setCouponType] = useState<"percentage" | "fixed">("percentage");

  const reload = async () => {
    const [d, c] = await Promise.all([fetchAdminDiscounts(), fetchAdminCoupons()]);
    setDiscounts(d);
    setCoupons(c);
  };

  useEffect(() => {
    let active = true;
    Promise.all([fetchAdminDiscounts(), fetchAdminCoupons()])
      .then(([d, c]) => {
        if (!active) return;
        setDiscounts(d);
        setCoupons(c);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load promotions.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  return (
    <AdminShell title="Discounts & Coupons" subtitle="Manage promotional rules and checkout codes.">
      <div className="space-y-6">
        {msg && <Alert tone="success">{msg}</Alert>}
        {error && <ErrorMessage title="Promotion Error" message={error} />}

        {loading ? (
          <LoadingSection message="Loading discounts and coupons..." />
        ) : (
          <div className="grid gap-6 lg:grid-cols-2">
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
              <h2 className="text-base font-extrabold">Catalog Discounts ({discounts.length})</h2>
              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  setError(null);
                  try {
                    await createAdminDiscount({
                      name: discName.trim(),
                      type: "percentage",
                      value: Number(discValue),
                    });
                    setDiscName("");
                    setMsg("Discount created.");
                    await reload();
                  } catch (err) {
                    setError(err instanceof Error ? err.message : "Failed to add discount.");
                  }
                }}
                className="flex items-end gap-2"
              >
                <Input label="Discount Name" required value={discName} onChange={(e) => setDiscName(e.target.value)} />
                <Input label="% Off" type="number" step="0.01" required value={discValue} onChange={(e) => setDiscValue(e.target.value)} />
                <Button type="submit">Add</Button>
              </form>

              <ul className="divide-y divide-slate-100 text-xs">
                {discounts.map((d) => (
                  <li key={d.id} className="flex items-center justify-between py-2">
                    <span>
                      <strong>{d.name}</strong> ({d.value} {d.type === "percentage" ? "%" : "GBP"})
                    </span>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={async () => {
                        await deleteAdminDiscount(d.id);
                        await reload();
                      }}
                    >
                      Delete
                    </Button>
                  </li>
                ))}
              </ul>
            </section>

            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
              <h2 className="text-base font-extrabold">Checkout Coupons ({coupons.length})</h2>
              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  setError(null);
                  try {
                    await createAdminCoupon({
                      code: couponCode.trim(),
                      type: couponType,
                      value: Number(couponValue),
                      min_order_amount: 50,
                    });
                    setCouponCode("");
                    setMsg("Coupon created.");
                    await reload();
                  } catch (err) {
                    setError(err instanceof Error ? err.message : "Failed to add coupon.");
                  }
                }}
                className="grid gap-2 sm:grid-cols-4 sm:items-end"
              >
                <Input label="Code" required value={couponCode} onChange={(e) => setCouponCode(e.target.value)} />
                <Select
                  label="Type"
                  value={couponType}
                  onChange={(e) => setCouponType(e.target.value as "percentage" | "fixed")}
                  options={[
                    { value: "percentage", label: "Percentage" },
                    { value: "fixed", label: "Fixed GBP" },
                  ]}
                />
                <Input label="Value" type="number" step="0.01" required value={couponValue} onChange={(e) => setCouponValue(e.target.value)} />
                <Button type="submit">Create</Button>
              </form>

              <ul className="divide-y divide-slate-100 text-xs">
                {coupons.map((c) => (
                  <li key={c.id} className="flex items-center justify-between py-2">
                    <span>
                      <strong className="font-mono">{c.code}</strong> · {c.value} ({c.type}) · Used{" "}
                      {c.used_count}×
                    </span>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={async () => {
                        await deleteAdminCoupon(c.id);
                        await reload();
                      }}
                    >
                      Delete
                    </Button>
                  </li>
                ))}
              </ul>
            </section>
          </div>
        )}
      </div>
    </AdminShell>
  );
}
