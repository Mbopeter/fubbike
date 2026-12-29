import React from "react";
import { cn } from "@/lib/format";

/**
 * Base animated skeleton block used to prevent Cumulative Layout Shift (CLS).
 */
export function Skeleton({ className }: { className?: string }) {
  return (
    <div
      aria-hidden="true"
      className={cn("animate-pulse rounded-md bg-slate-200/80", className)}
    />
  );
}

/**
 * Skeleton placeholder matching `ProductCard` proportions during catalog fetches.
 */
export function ProductCardSkeleton() {
  return (
    <div
      aria-hidden="true"
      className="flex flex-col overflow-hidden rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4"
    >
      <Skeleton className="aspect-[4/3] w-full rounded-lg" />
      <Skeleton className="mt-4 h-3 w-20" />
      <Skeleton className="mt-2 h-5 w-4/5" />
      <Skeleton className="mt-1.5 h-4 w-3/5" />
      <div className="mt-4 flex items-center justify-between">
        <Skeleton className="h-6 w-24" />
        <Skeleton className="h-5 w-16" />
      </div>
      <Skeleton className="mt-4 h-10 w-full rounded-lg" />
    </div>
  );
}

/**
 * Skeleton placeholder matching `CategoryCard` proportions.
 */
export function CategoryCardSkeleton() {
  return (
    <div
      aria-hidden="true"
      className="overflow-hidden rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4"
    >
      <Skeleton className="aspect-[4/3] w-full rounded-lg" />
      <Skeleton className="mt-3 h-5 w-2/3" />
      <Skeleton className="mt-1.5 h-3.5 w-1/2" />
    </div>
  );
}
