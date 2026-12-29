import React from "react";
import Link from "next/link";
import { Container } from "@/components/layout";
import type { ApiBrand } from "@/lib/catalog-api";

export interface BrandShowcaseSectionProps {
  brands: ApiBrand[];
}

/**
 * Displays featured brands retrieved dynamically from Laravel (`GET /api/v1/brands?featured=1`).
 */
export function BrandShowcaseSection({ brands }: BrandShowcaseSectionProps) {
  if (brands.length === 0) {
    return null;
  }

  return (
    <section aria-labelledby="brands-heading">
      <Container>
        <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
          <div>
            <h2 id="brands-heading" className="text-2xl font-extrabold tracking-tight">
              Featured Brands
            </h2>
            <p className="text-sm text-[var(--color-ink-muted)]">
              Shop vehicles, helmets, and parts by manufacturer.
            </p>
          </div>
          <Link
            href="/brands"
            className="text-sm font-semibold text-[var(--color-brand-primary)] hover:underline"
          >
            View All Brands →
          </Link>
        </div>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {brands.map((brand) => (
            <Link
              key={brand.id}
              href={`/brands/${brand.slug}`}
              className="group flex items-center justify-between gap-4 rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface)] p-5 transition-colors hover:border-[var(--color-brand-primary)]"
            >
              <div>
                <h3 className="text-lg font-extrabold text-[var(--color-foreground)] group-hover:text-[var(--color-brand-primary)]">
                  {brand.name}
                </h3>
                {brand.description && (
                  <p className="mt-1 line-clamp-2 text-xs text-[var(--color-ink-muted)]">
                    {brand.description}
                  </p>
                )}
              </div>
              <span className="shrink-0 rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface-muted)] px-3 py-1.5 text-xs font-bold text-[var(--color-foreground)]">
                {brand.products_count ?? 0} items →
              </span>
            </Link>
          ))}
        </div>
      </Container>
    </section>
  );
}
