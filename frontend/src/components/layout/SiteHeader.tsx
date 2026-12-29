"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { SearchBar, type SearchSuggestion } from "@/components/ui/SearchBar";
import { formatGbp } from "@/lib/format";
import { DEFAULT_NAVIGATION_TREE } from "@/lib/navigation";
import type { NavCategoryItem } from "@/types/design-system";
import { Container } from "./Container";
import { MegaMenu } from "./MegaMenu";
import { MobileNavDrawer } from "./MobileNavDrawer";

export interface SiteHeaderProps {
  navigationItems?: NavCategoryItem[];
  cartItemCount?: number;
  cartSubtotal?: string | number;
  wishlistCount?: number;
  onCartClick?: () => void;
  onSearchQueryChange?: (query: string) => void;
  isSearching?: boolean;
  searchSuggestions?: SearchSuggestion[];
}

/**
 * Sticky global storefront header featuring the original ApexTrail logo,
 * utility strip, responsive SearchBar, crisp vector icons for account/wishlist/cart,
 * desktop MegaMenu, and mobile drill-down drawer.
 */
export function SiteHeader({
  navigationItems = DEFAULT_NAVIGATION_TREE,
  cartItemCount = 0,
  cartSubtotal = "0.00",
  wishlistCount = 0,
  onCartClick,
  onSearchQueryChange,
  isSearching = false,
  searchSuggestions = [],
}: SiteHeaderProps) {
  const router = useRouter();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const handleSearchSubmit = (query: string) => {
    if (!query) return;
    router.push(`/search?q=${encodeURIComponent(query)}`);
  };

  return (
    <header className="sticky top-0 z-30 border-b border-[var(--color-border)] bg-white text-[var(--color-foreground)]">
      {/* Top Utility Strip */}
      <div className="hidden border-b border-[var(--color-border)] bg-[#f7f7f7] text-xs text-neutral-600 sm:block">
        <Container className="flex h-8 items-center justify-between">
          <p>UK Rider Support: +44 (0) 1664 568100 · Mon–Fri 9:00–17:30</p>
          <div className="flex items-center gap-4">
            <Link href="/delivery" className="hover:text-neutral-950">
              Delivery Info
            </Link>
            <Link href="/warranty" className="hover:text-neutral-950">
              Warranty & Returns
            </Link>
            <Link href="/orders/track" className="hover:text-neutral-950">
              Track Order
            </Link>
          </div>
        </Container>
      </div>

      {/* Main Brand, Search & Actions Row */}
      <Container className="py-2.5 sm:py-3">
        <div className="flex items-center justify-between gap-2 sm:gap-5">
          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={() => setMobileMenuOpen(true)}
              aria-label="Open navigation menu"
              className="flex h-10 w-10 items-center justify-center rounded-[2px] border border-neutral-300 text-neutral-700 hover:bg-neutral-100 lg:hidden cursor-pointer"
            >
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16" strokeLinecap="round" />
              </svg>
            </button>

            <Link href="/" className="flex items-center gap-2.5 shrink-0">
              <svg
                width="32"
                height="32"
                viewBox="0 0 36 36"
                fill="none"
                aria-hidden="true"
                className="shrink-0"
              >
                <rect width="36" height="36" rx="2" fill="#EA580C" />
                <path
                  d="M9 26L18 9L27 26H22.2L18 17.6L13.8 26H9Z"
                  fill="#FFFFFF"
                />
              </svg>
              <div className="leading-tight">
                <span className="block text-lg font-extrabold tracking-tight text-neutral-950">
                  ApexTrail
                </span>
                <span className="hidden text-[10px] font-semibold uppercase tracking-widest text-neutral-500 sm:block">
                  Off-Road & Spares
                </span>
              </div>
            </Link>
          </div>

          {/* Desktop SearchBar */}
          <div className="hidden flex-1 max-w-2xl md:block">
            <SearchBar
              suggestions={searchSuggestions}
              isLoading={isSearching}
              onQueryChange={onSearchQueryChange}
              onSubmitSearch={handleSearchSubmit}
              variant="light"
            />
          </div>

          {/* Account, Wishlist & Cart Actions */}
          <div className="flex items-center gap-1 sm:gap-2">
            <Link
              href="/account"
              aria-label="Account"
              className="inline-flex h-10 items-center gap-1.5 rounded-[2px] px-2.5 text-sm font-medium text-neutral-700 hover:bg-neutral-100 hover:text-neutral-950"
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" aria-hidden="true">
                <circle cx="12" cy="8" r="4" />
                <path d="M5 20a7 7 0 0 1 14 0" strokeLinecap="round" />
              </svg>
              <span className="hidden sm:inline">Account</span>
            </Link>

            <Link
              href="/account/wishlist"
              aria-label={`Wishlist (${wishlistCount} items)`}
              className="relative inline-flex h-10 items-center gap-1.5 rounded-[2px] px-2.5 text-sm font-medium text-neutral-700 hover:bg-neutral-100 hover:text-neutral-950"
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" aria-hidden="true">
                <path d="M12 20.5s-7-4.5-9-8.8C1.4 8.2 3.5 5 6.8 5c2 0 3.7 1.1 5.2 2.9C13.5 6.1 15.2 5 17.2 5c3.3 0 5.4 3.2 3.8 6.7-2 4.3-9 8.8-9 8.8z" strokeLinejoin="round" />
              </svg>
              <span className="hidden xl:inline">Wishlist</span>
              {wishlistCount > 0 && (
                <span className="rounded-[2px] bg-[var(--color-brand-primary)] px-1.5 py-0.5 text-[10px] font-bold text-white">
                  {wishlistCount}
                </span>
              )}
            </Link>

            <button
              type="button"
              onClick={onCartClick ?? (() => router.push("/cart"))}
              className="inline-flex h-10 items-center gap-2 rounded-[2px] bg-[var(--color-brand-primary)] px-3 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-brand-primary-hover)] cursor-pointer sm:px-3.5"
            >
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                <path d="M6 6h15l-1.5 9h-12z" strokeLinejoin="round" />
                <path d="M6 6L4.5 3H2" strokeLinecap="round" />
                <circle cx="9.5" cy="20" r="1.3" fill="currentColor" />
                <circle cx="17.5" cy="20" r="1.3" fill="currentColor" />
              </svg>
              <span>{cartItemCount}</span>
              <span className="hidden sm:inline">· {formatGbp(cartSubtotal)}</span>
            </button>
          </div>
        </div>

        {/* Mobile/Tablet SearchBar */}
        <div className="mt-2.5 md:hidden">
          <SearchBar
            suggestions={searchSuggestions}
            isLoading={isSearching}
            onQueryChange={onSearchQueryChange}
            onSubmitSearch={handleSearchSubmit}
            variant="light"
          />
        </div>
      </Container>

      <MegaMenu items={navigationItems} />

      <MobileNavDrawer
        isOpen={mobileMenuOpen}
        onClose={() => setMobileMenuOpen(false)}
        items={navigationItems}
      />
    </header>
  );
}
