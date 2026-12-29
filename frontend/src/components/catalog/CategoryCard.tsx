import React from "react";
import Image from "next/image";
import Link from "next/link";
import type { CategoryCardItem } from "@/types/design-system";

export interface CategoryCardProps {
  category: CategoryCardItem;
}

/**
 * Reusable department/category card linking into vehicle or spare-parts collections.
 */
export function CategoryCard({ category }: CategoryCardProps) {
  return (
    <Link
      href={category.href}
      className="group flex flex-col overflow-hidden rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface)] transition-colors hover:border-[var(--color-brand-primary)]"
    >
      <div className="relative aspect-[4/3] w-full overflow-hidden bg-[#f7f7f7]">
        <Image
          src={category.imageSrc}
          alt={category.imageAlt}
          fill
          sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 20vw"
          unoptimized
          loading="eager"
          className="object-cover object-center transition-transform duration-300 group-hover:scale-103"
        />
      </div>

      <div className="flex flex-1 items-center justify-between gap-2 p-3 sm:p-4">
        <div>
          <h3 className="text-xs font-bold text-[var(--color-foreground)] group-hover:text-[var(--color-brand-primary)] sm:text-sm">
            {category.name}
          </h3>
          {(category.subtitle || typeof category.productCount === "number") && (
            <p className="mt-0.5 line-clamp-1 text-[11px] text-[var(--color-ink-muted)] sm:text-xs">
              {category.subtitle ?? `${category.productCount} products`}
            </p>
          )}
        </div>
        <span
          aria-hidden="true"
          className="text-sm font-bold text-[var(--color-ink-muted)] transition-transform group-hover:translate-x-0.5 group-hover:text-[var(--color-brand-primary)]"
        >
          →
        </span>
      </div>
    </Link>
  );
}
