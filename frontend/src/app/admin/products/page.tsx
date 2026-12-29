"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Badge, Button, ErrorMessage, Input, LoadingSection, Select } from "@/components/ui";
import {
  archiveAdminProduct,
  createAdminProduct,
  fetchAdminCategories,
  fetchAdminProducts,
} from "@/lib/admin-api";
import { formatGbp } from "@/lib/format";

export default function AdminProductsPage() {
  const [products, setProducts] = useState<Awaited<ReturnType<typeof fetchAdminProducts>>>([]);
  const [categories, setCategories] = useState<Awaited<ReturnType<typeof fetchAdminCategories>>>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [msg, setMsg] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  const [name, setName] = useState("");
  const [sku, setSku] = useState("");
  const [categoryId, setCategoryId] = useState("");
  const [productType, setProductType] = useState<"vehicle" | "spare_part" | "gear">("spare_part");
  const [price, setPrice] = useState("29.99");
  const [stock, setStock] = useState("10");

  const reload = async (q = search) => {
    const [prods, cats] = await Promise.all([fetchAdminProducts(q), fetchAdminCategories()]);
    setProducts(prods);
    setCategories(cats);
    if (!categoryId && cats[0]) setCategoryId(String(cats[0].id));
  };

  useEffect(() => {
    let active = true;
    Promise.all([fetchAdminProducts(""), fetchAdminCategories()])
      .then(([prods, cats]) => {
        if (!active) return;
        setProducts(prods);
        setCategories(cats);
        if (cats[0]) setCategoryId(String(cats[0].id));
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load products.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setMsg(null);
    try {
      await createAdminProduct({
        category_id: Number(categoryId),
        name: name.trim(),
        sku: sku.trim(),
        product_type: productType,
        regular_price: Number(price),
        initial_stock: Number(stock),
        status: "active",
      });
      setName("");
      setSku("");
      setMsg("Product created successfully.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to create product.");
    }
  };

  const handleArchive = async (id: number) => {
    setError(null);
    try {
      await archiveAdminProduct(id);
      setMsg("Product archived.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to archive product.");
    }
  };

  return (
    <AdminShell title="Product Management" subtitle="Manage vehicles, spare parts, gear, and pricing.">
      <div className="space-y-6">
        {msg && <Alert tone="success">{msg}</Alert>}
        {error && <ErrorMessage title="Product Error" message={error} />}

        <form
          onSubmit={handleCreate}
          className="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-6 sm:items-end"
        >
          <Input label="Product Name" required value={name} onChange={(e) => setName(e.target.value)} />
          <Input label="SKU" required value={sku} onChange={(e) => setSku(e.target.value)} />
          <Select
            label="Category"
            value={categoryId}
            onChange={(e) => setCategoryId(e.target.value)}
            options={categories.map((c) => ({ value: String(c.id), label: c.name }))}
          />
          <Select
            label="Type"
            value={productType}
            onChange={(e) => setProductType(e.target.value as "vehicle" | "spare_part" | "gear")}
            options={[
              { value: "spare_part", label: "Spare Part" },
              { value: "vehicle", label: "Vehicle" },
              { value: "gear", label: "Gear" },
            ]}
          />
          <Input label="Price (£)" type="number" step="0.01" required value={price} onChange={(e) => setPrice(e.target.value)} />
          <div className="flex items-end gap-2">
            <Input label="Stock" type="number" required value={stock} onChange={(e) => setStock(e.target.value)} />
            <Button type="submit">Create</Button>
          </div>
        </form>

        <div className="flex gap-2">
          <Input
            label="Filter Products"
            placeholder="Search by name or SKU..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
          <Button className="self-end" variant="outline" onClick={() => reload(search)}>
            Search
          </Button>
        </div>

        {loading ? (
          <LoadingSection message="Loading catalog..." />
        ) : (
          <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                  <th className="px-4 py-3">Name</th>
                  <th className="px-4 py-3">SKU</th>
                  <th className="px-4 py-3">Category</th>
                  <th className="px-4 py-3">Price</th>
                  <th className="px-4 py-3">Avail Stock</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {products.map((p) => (
                  <tr key={p.id}>
                    <td className="px-4 py-3 font-bold">{p.name}</td>
                    <td className="px-4 py-3 font-mono">{p.sku}</td>
                    <td className="px-4 py-3">{p.category?.name ?? "—"}</td>
                    <td className="px-4 py-3 font-semibold">
                      {p.pricing ? formatGbp(p.pricing.effective_price) : "—"}
                    </td>
                    <td className="px-4 py-3">{p.availability?.total_available_quantity ?? 0}</td>
                    <td className="px-4 py-3">
                      <Badge tone={p.status === "active" ? "stock" : "neutral"}>{p.status}</Badge>
                    </td>
                    <td className="px-4 py-3 text-right">
                      {p.status !== "archived" && (
                        <Button size="sm" variant="ghost" onClick={() => handleArchive(p.id)}>
                          Archive
                        </Button>
                      )}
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
