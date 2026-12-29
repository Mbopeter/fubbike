import React from "react";
import { cn } from "@/lib/format";

export interface PaginationBarProps {
  currentPage: number;
  lastPage: number;
  total: number;
  perPage: number;
  onPageChange: (page: number) => void;
}

/**
 * Accessible numbered pagination bar synchronized with Laravel's pagination metadata.
 */
export function PaginationBar({
  currentPage,
  lastPage,
  total,
  perPage,
  onPageChange,
}: PaginationBarProps) {
  if (total === 0) {
    return null;
  }

  const start = (currentPage - 1) * perPage + 1;
  const end = Math.min(currentPage * perPage, total);
  const pages = Array.from({ length: lastPage }, (_, idx) => idx + 1);

  return (
    <div className="flex flex-col items-center justify-between gap-4 border-t border-[var(--color-border)] pt-6 sm:flex-row">
      <p className="text-xs text-[var(--color-ink-muted)] sm:text-sm">
        Showing <strong className="text-[var(--color-foreground)]">{start}</strong>–
        <strong className="text-[var(--color-foreground)]">{end}</strong> of{" "}
        <strong className="text-[var(--color-foreground)]">{total}</strong> products
      </p>

      {lastPage > 1 && (
        <nav aria-label="Pagination" className="flex items-center gap-1.5">
          <button
            type="button"
            disabled={currentPage <= 1}
            onClick={() => onPageChange(currentPage - 1)}
            className="h-9 rounded-lg border border-[var(--color-border-strong)] bg-[var(--color-surface)] px-3 text-xs font-semibold text-[var(--color-foreground)] transition hover:bg-[var(--color-surface-muted)] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
          >
            ← Prev
          </button>

          {pages.map((pageNum) => (
            <button
              key={pageNum}
              type="button"
              aria-current={pageNum === currentPage ? "page" : undefined}
              onClick={() => onPageChange(pageNum)}
              className={cn(
                "h-9 min-w-9 rounded-lg px-2.5 text-xs font-bold transition cursor-pointer",
                pageNum === currentPage
                  ? "bg-[var(--color-brand-primary)] text-white"
                  : "border border-[var(--color-border-strong)] bg-[var(--color-surface)] text-[var(--color-foreground)] hover:bg-[var(--color-surface-muted)]"
              )}
            >
              {pageNum}
            </button>
          ))}

          <button
            type="button"
            disabled={currentPage >= lastPage}
            onClick={() => onPageChange(currentPage + 1)}
            className="h-9 rounded-lg border border-[var(--color-border-strong)] bg-[var(--color-surface)] px-3 text-xs font-semibold text-[var(--color-foreground)] transition hover:bg-[var(--color-surface-muted)] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
          >
            Next →
          </button>
        </nav>
      )}
    </div>
  );
}
