"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Button, ErrorMessage, Input, LoadingSection, Select } from "@/components/ui";
import {
  createAdminBrand,
  createAdminCategory,
  deleteAdminBrand,
  deleteAdminCategory,
  fetchAdminBrands,
  fetchAdminCategories,
} from "@/lib/admin-api";

export default function AdminCatalogPage() {
  const [categories, setCategories] = useState<Awaited<ReturnType<typeof fetchAdminCategories>>>([]);
  const [brands, setBrands] = useState<Awaited<ReturnType<typeof fetchAdminBrands>>>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);

  const [catName, setCatName] = useState("");
  const [catParent, setCatParent] = useState("");
  const [catType, setCatType] = useState<"vehicle" | "spare_part" | "gear" | "general">("vehicle");
  const [brandName, setBrandName] = useState("");

  const reload = async () => {
    const [cats, brs] = await Promise.all([fetchAdminCategories(), fetchAdminBrands()]);
    setCategories(cats);
    setBrands(brs);
  };

  useEffect(() => {
    let active = true;
    Promise.all([fetchAdminCategories(), fetchAdminBrands()])
      .then(([cats, brs]) => {
        if (!active) return;
        setCategories(cats);
        setBrands(brs);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load taxonomy.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const handleCreateCategory = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setMsg(null);
    try {
      await createAdminCategory({
        name: catName.trim(),
        parent_id: catParent ? Number(catParent) : null,
        type: catType,
      });
      setCatName("");
      setMsg("Category created.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to create category.");
    }
  };

  const handleCreateBrand = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setMsg(null);
    try {
      await createAdminBrand({ name: brandName.trim(), is_featured: true });
      setBrandName("");
      setMsg("Brand created.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to create brand.");
    }
  };

  return (
    <AdminShell title="Categories & Brands" subtitle="Nested department taxonomy and brands.">
      <div className="space-y-6">
        {msg && <Alert tone="success">{msg}</Alert>}
        {error && <ErrorMessage title="Catalog Error" message={error} />}

        {loading ? (
          <LoadingSection message="Loading categories and brands..." />
        ) : (
          <div className="grid gap-6 lg:grid-cols-2">
            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
              <h2 className="text-base font-extrabold">Categories ({categories.length})</h2>
              <form onSubmit={handleCreateCategory} className="grid gap-3 sm:grid-cols-3 sm:items-end">
                <Input label="Category Name" required value={catName} onChange={(e) => setCatName(e.target.value)} />
                <Select
                  label="Parent"
                  value={catParent}
                  onChange={(e) => setCatParent(e.target.value)}
                  options={[
                    { value: "", label: "Top-level" },
                    ...categories.map((c) => ({ value: String(c.id), label: c.name })),
                  ]}
                />
                <div className="flex gap-2 items-end">
                  <Select
                    label="Type"
                    value={catType}
                    onChange={(e) => setCatType(e.target.value as "vehicle" | "spare_part" | "gear" | "general")}
                    options={[
                      { value: "vehicle", label: "Vehicle" },
                      { value: "spare_part", label: "Spare Part" },
                      { value: "gear", label: "Gear" },
                    ]}
                  />
                  <Button type="submit">Add</Button>
                </div>
              </form>

              <ul className="divide-y divide-slate-100 text-xs">
                {categories.map((c) => (
                  <li key={c.id} className="flex items-center justify-between py-2">
                    <span>
                      <strong>{c.name}</strong> <span className="text-slate-400">({c.type})</span>
                    </span>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={async () => {
                        setError(null);
                        try {
                          await deleteAdminCategory(c.id);
                          await reload();
                        } catch (err) {
                          setError(err instanceof Error ? err.message : "Cannot delete category.");
                        }
                      }}
                    >
                      Delete
                    </Button>
                  </li>
                ))}
              </ul>
            </section>

            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
              <h2 className="text-base font-extrabold">Brands ({brands.length})</h2>
              <form onSubmit={handleCreateBrand} className="flex items-end gap-2">
                <Input label="Brand Name" required value={brandName} onChange={(e) => setBrandName(e.target.value)} />
                <Button type="submit">Add Brand</Button>
              </form>

              <ul className="divide-y divide-slate-100 text-xs">
                {brands.map((b) => (
                  <li key={b.id} className="flex items-center justify-between py-2">
                    <strong>{b.name}</strong>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={async () => {
                        setError(null);
                        try {
                          await deleteAdminBrand(b.id);
                          await reload();
                        } catch (err) {
                          setError(err instanceof Error ? err.message : "Cannot delete brand.");
                        }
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
