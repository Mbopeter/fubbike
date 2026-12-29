"use client";

import React, { useState } from "react";
import Link from "next/link";
import { cn } from "@/lib/format";
import { Spinner } from "./Spinner";

export interface SearchSuggestion {
  id: string | number;
  label: string;
  subtitle?: string;
  href: string;
}

export interface SearchBarProps {
  /** Controlled or initial search text. */
  value?: string;
  placeholder?: string;
  isLoading?: boolean;
  suggestions?: SearchSuggestion[];
  onQueryChange?: (query: string) => void;
  onSubmitSearch?: (query: string) => void;
  variant?: "dark" | "light";
  className?: string;
}

/**
 * Reusable storefront search component with clear button, loading indicator,
 * keyboard Escape dismissal, and optional autocomplete suggestion dropdown.
 */
export function SearchBar({
  value,
  placeholder = "Search pit bikes, quads, spare parts, or SKUs...",
  isLoading = false,
  suggestions = [],
  onQueryChange,
  onSubmitSearch,
  variant = "dark",
  className,
}: SearchBarProps) {
  const [internalQuery, setInternalQuery] = useState(value ?? "");
  const [isFocused, setIsFocused] = useState(false);

  const query = value !== undefined ? value : internalQuery;

  const updateQuery = (next: string) => {
    if (value === undefined) {
      setInternalQuery(next);
    }
    onQueryChange?.(next);
  };

  const handleSubmit = (event: React.FormEvent) => {
    event.preventDefault();
    setIsFocused(false);
    onSubmitSearch?.(query.trim());
  };

  const showSuggestions = isFocused && query.trim().length > 0 && suggestions.length > 0;

  return (
    <div className={cn("relative w-full", className)}>
      <form onSubmit={handleSubmit} role="search" className="relative flex w-full items-center">
        <label htmlFor="site-search-input" className="sr-only">
          Search catalog
        </label>
        <input
          id="site-search-input"
          type="search"
          value={query}
          onChange={(e) => updateQuery(e.target.value)}
          onFocus={() => setIsFocused(true)}
          onBlur={() => setTimeout(() => setIsFocused(false), 150)}
          onKeyDown={(e) => {
            if (e.key === "Escape") {
              setIsFocused(false);
            }
          }}
          placeholder={placeholder}
          className={cn(
            "h-10 w-full rounded-[2px] border pr-20 pl-3.5 text-sm transition-colors sm:h-11",
            variant === "dark"
              ? "border-neutral-700 bg-neutral-900 text-white placeholder:text-neutral-400 focus:border-[var(--color-brand-primary)]"
              : "border-[var(--color-border-strong)] bg-[var(--color-surface)] text-[var(--color-foreground)] placeholder:text-[var(--color-ink-muted)] focus:border-[var(--color-brand-primary)]"
          )}
        />

        <div className="absolute right-1.5 flex items-center gap-1">
          {isLoading && <Spinner size="sm" label="Searching..." />}
          {query && !isLoading && (
            <button
              type="button"
              onClick={() => updateQuery("")}
              aria-label="Clear search"
              className="rounded p-1.5 text-xs text-slate-400 hover:text-slate-200 cursor-pointer"
            >
              ✕
            </button>
          )}
          <button
            type="submit"
            aria-label="Submit search"
            className="flex h-8 items-center justify-center rounded-[2px] bg-[var(--color-brand-primary)] px-3 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-brand-primary-hover)] cursor-pointer"
          >
            Search
          </button>
        </div>
      </form>

      {showSuggestions && (
        <ul
          role="listbox"
          aria-label="Search suggestions"
          className="absolute right-0 left-0 z-40 mt-1 max-h-72 overflow-y-auto rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface)] py-1 shadow-lg"
        >
          {suggestions.map((item) => (
            <li key={item.id}>
              <Link
                href={item.href}
                className="flex items-center justify-between px-4 py-2.5 text-sm hover:bg-[var(--color-surface-muted)]"
              >
                <span className="font-medium text-[var(--color-foreground)]">{item.label}</span>
                {item.subtitle && (
                  <span className="text-xs text-[var(--color-ink-muted)]">{item.subtitle}</span>
                )}
              </Link>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
