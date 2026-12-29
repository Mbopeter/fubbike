"use client";

import React, { useState } from "react";
import { Button, Input, Select } from "@/components/ui";
import type { ApiBrand, ApiProduct } from "@/lib/catalog-api";

export interface CatalogFilterValues {
  brands: string[];
  minPrice: string;
  maxPrice: string;
  inStock: boolean;
  condition: string;
  compatibleWith: string;
}

export interface FilterSidebarProps {
  brands: ApiBrand[];
  vehicles?: ApiProduct[];
  showCompatibilityFilter?: boolean;
  hideBrandFilter?: boolean;
  values: CatalogFilterValues;
  onChange: (next: CatalogFilterValues) => void;
  onClearAll: () => void;
}

/**
 * Faceted product filter controls supporting multi-brand selection, GBP price range,
 * stock availability, condition filtering, and spare-parts vehicle compatibility.
 */
export function FilterSidebar({
  brands,
  vehicles = [],
  showCompatibilityFilter = false,
  hideBrandFilter = false,
  values,
  onChange,
  onClearAll,
}: FilterSidebarProps) {
  const [draftMin, setDraftMin] = useState(values.minPrice);
  const [draftMax, setDraftMax] = useState(values.maxPrice);

  const toggleBrand = (slug: string) => {
    const exists = values.brands.includes(slug);
    const nextBrands = exists
      ? values.brands.filter((b) => b !== slug)
      : [...values.brands, slug];
    onChange({ ...values, brands: nextBrands });
  };

  const applyPriceFilter = (e: React.FormEvent) => {
    e.preventDefault();
    onChange({
      ...values,
      minPrice: draftMin.trim(),
      maxPrice: draftMax.trim(),
    });
  };

  return (
    <aside aria-label="Product filters" className="space-y-6">
      <div className="flex items-center justify-between border-b border-[var(--color-border)] pb-3">
        <h2 className="text-sm font-extrabold uppercase tracking-wider text-[var(--color-foreground)]">
          Filters
        </h2>
        <button
          type="button"
          onClick={() => {
            setDraftMin("");
            setDraftMax("");
            onClearAll();
          }}
          className="text-xs font-semibold text-[var(--color-brand-primary)] hover:underline cursor-pointer"
        >
          Clear All
        </button>
      </div>

      {/* Stock Availability */}
      <div className="space-y-2 border-b border-[var(--color-border)] pb-5">
        <p className="text-xs font-bold uppercase tracking-wider text-[var(--color-ink-muted)]">
          Availability
        </p>
        <label className="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-[var(--color-foreground)]">
          <input
            type="checkbox"
            checked={values.inStock}
            onChange={(e) => onChange({ ...values, inStock: e.target.checked })}
            className="h-4 w-4 rounded border-[var(--color-border-strong)] accent-[var(--color-brand-primary)]"
          />
          <span>In Stock Only</span>
        </label>
      </div>

      {/* Price Range */}
      <form onSubmit={applyPriceFilter} className="space-y-3 border-b border-[var(--color-border)] pb-5">
        <p className="text-xs font-bold uppercase tracking-wider text-[var(--color-ink-muted)]">
          Price Range (£)
        </p>
        <div className="grid grid-cols-2 gap-2.5">
          <Input
            label="Min (£)"
            type="number"
            min="0"
            step="1"
            placeholder="0"
            value={draftMin}
            onChange={(e) => setDraftMin(e.target.value)}
          />
          <Input
            label="Max (£)"
            type="number"
            min="0"
            step="1"
            placeholder="1000"
            value={draftMax}
            onChange={(e) => setDraftMax(e.target.value)}
          />
        </div>
        <Button type="submit" variant="outline" size="sm" fullWidth>
          Apply Price
        </Button>
      </form>

      {/* Brand Multi-Select */}
      {!hideBrandFilter && brands.length > 0 && (
        <div className="space-y-2.5 border-b border-[var(--color-border)] pb-5">
          <p className="text-xs font-bold uppercase tracking-wider text-[var(--color-ink-muted)]">
            Brand
          </p>
          <div className="space-y-2">
            {brands.map((brand) => (
              <label
                key={brand.id}
                className="flex cursor-pointer items-center justify-between gap-2 text-sm text-[var(--color-foreground)]"
              >
                <span className="flex items-center gap-2.5">
                  <input
                    type="checkbox"
                    checked={values.brands.includes(brand.slug)}
                    onChange={() => toggleBrand(brand.slug)}
                    className="h-4 w-4 rounded border-[var(--color-border-strong)] accent-[var(--color-brand-primary)]"
                  />
                  <span>{brand.name}</span>
                </span>
                {typeof brand.products_count === "number" && (
                  <span className="text-xs text-[var(--color-ink-muted)]">
                    ({brand.products_count})
                  </span>
                )}
              </label>
            ))}
          </div>
        </div>
      )}

      {/* Condition */}
      <div className="space-y-2 border-b border-[var(--color-border)] pb-5">
        <Select
          label="Condition"
          value={values.condition}
          onChange={(e) => onChange({ ...values, condition: e.target.value })}
          options={[
            { value: "", label: "All Conditions" },
            { value: "new", label: "Brand New" },
            { value: "warehouse_deal", label: "Warehouse Deals (Open Box)" },
          ]}
        />
      </div>

      {/* Spare-Parts Vehicle Compatibility */}
      {showCompatibilityFilter && vehicles.length > 0 && (
        <div className="space-y-2">
          <Select
            label="Fits Vehicle Model"
            value={values.compatibleWith}
            onChange={(e) => onChange({ ...values, compatibleWith: e.target.value })}
            options={[
              { value: "", label: "All Vehicles" },
              ...vehicles.map((v) => ({ value: v.slug, label: v.name })),
            ]}
          />
        </div>
      )}
    </aside>
  );
}
