"use client";

import React, { Suspense, useEffect, useState } from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { CatalogListingClient } from "@/components/catalog/CatalogListingClient";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { LoadingSection } from "@/components/ui";
import { fetchBrands, type ApiBrand } from "@/lib/catalog-api";

function BrandsInner() {
  const params = useParams<{ slug?: string[] }>();
  const brandSlug = params?.slug?.[0];
  const [brands, setBrands] = useState<ApiBrand[]>([]);

  useEffect(() => {
    if (brandSlug) return;
    fetchBrands(false).then(setBrands).catch(() => setBrands([]));
  }, [brandSlug]);

  if (brandSlug) {
    const title = brandSlug.charAt(0).toUpperCase() + brandSlug.slice(1);
    return (
      <CatalogListingClient
        title={`${title} Products`}
        subtitle="Filtered by brand via the Laravel catalog API."
        breadcrumbs={[
          { label: "Home", href: "/" },
          { label: "Brands", href: "/brands" },
          { label: title },
        ]}
        initialQuery={{ brand: brandSlug, per_page: 12 }}
        hideBrandFilter
      />
    );
  }

  return (
    <StoreShell>
      <Container className="space-y-6 py-8 sm:py-10">
        <Breadcrumbs items={[{ label: "Home", href: "/" }, { label: "Brands" }]} />
        <h1 className="text-3xl font-extrabold tracking-tight">All Brands</h1>
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {brands.map((brand) => (
            <Link
              key={brand.id}
              href={`/brands/${brand.slug}`}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 hover:border-[var(--color-brand-primary)]"
            >
              <h2 className="text-lg font-bold">{brand.name}</h2>
              <p className="mt-1 text-xs text-[var(--color-ink-muted)]">
                {brand.products_count ?? 0} active products
              </p>
            </Link>
          ))}
        </div>
      </Container>
    </StoreShell>
  );
}

export default function BrandsPage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading brands..." />}>
      <BrandsInner />
    </Suspense>
  );
}
