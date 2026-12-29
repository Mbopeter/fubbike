"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { Alert, Button, Drawer, type SearchSuggestion } from "@/components/ui";
import { useCart } from "@/context/CartContext";
import { useWishlist } from "@/context/WishlistContext";
import {
  fetchCategoryTree,
  fetchProducts,
  fetchPublicSettings,
  mapApiCategoryToNav,
  peekCatalogCache,
  type ApiCategory,
  type ApiEnvelope,
} from "@/lib/catalog-api";
import { formatGbp } from "@/lib/format";
import { DEFAULT_NAVIGATION_TREE } from "@/lib/navigation";
import type { NavCategoryItem } from "@/types/design-system";
import { AnnouncementBar } from "./AnnouncementBar";
import { SiteFooter } from "./SiteFooter";
import { SiteHeader } from "./SiteHeader";

export interface StoreShellProps {
  children: React.ReactNode;
  cartItemCount?: number;
  cartSubtotal?: string | number;
  wishlistCount?: number;
  onCartClick?: () => void;
}

const PROMO_NAV_LINKS: NavCategoryItem[] = [
  { id: "brands", name: "Brands", slug: "brands", href: "/brands", type: "general" },
  {
    id: "warehouse-deals",
    name: "Warehouse Deals",
    slug: "warehouse-deals",
    href: "/warehouse-deals",
    type: "general",
  },
  { id: "sale", name: "Sale", slug: "sale", href: "/sale", type: "general" },
  { id: "gift-cards", name: "Gift Cards", slug: "gift-cards", href: "/gift-cards", type: "general" },
];

/**
 * Standard storefront layout shell combining the announcement bar,
 * API-hydrated sticky header + mega menu, interactive mini-cart drawer,
 * main content region, and footer.
 */
export function StoreShell({
  children,
  cartItemCount,
  cartSubtotal,
  wishlistCount,
  onCartClick,
}: StoreShellProps) {
  const cart = useCart();
  const wishlist = useWishlist();

  const [navItems, setNavItems] = useState<NavCategoryItem[]>(() => {
    const cached = peekCatalogCache<ApiEnvelope<ApiCategory[]>>("/categories?tree=1");
    if (cached?.data && cached.data.length > 0) {
      return [...cached.data.map(mapApiCategoryToNav), ...PROMO_NAV_LINKS];
    }
    return DEFAULT_NAVIGATION_TREE;
  });

  const [announcementText, setAnnouncementText] = useState<string | undefined>(() => {
    const cached = peekCatalogCache<ApiEnvelope<Record<string, unknown>>>("/diagnostics/settings");
    const bar = cached?.data?.announcement_bar as { enabled?: boolean; text?: string } | undefined;
    return bar?.enabled && bar.text ? bar.text : undefined;
  });

  const [searchQuery, setSearchQuery] = useState("");
  const [suggestions, setSuggestions] = useState<SearchSuggestion[]>([]);
  const [isSearching, setIsSearching] = useState(false);

  // Hydrate mega-menu categories and announcement text using catalog-api's deduped cache
  // so route transitions and StoreShell + Homepage mounts never fire duplicate calls.
  useEffect(() => {
    let active = true;

    fetchCategoryTree()
      .then((apiCategories) => {
        if (!active || apiCategories.length === 0) return;
        setNavItems([...apiCategories.map(mapApiCategoryToNav), ...PROMO_NAV_LINKS]);
      })
      .catch(() => {
        // Retain default navigation layout if backend is temporarily offline.
      });

    fetchPublicSettings()
      .then((settings) => {
        if (!active) return;
        const bar = settings?.announcement_bar as { enabled?: boolean; text?: string } | undefined;
        if (bar?.enabled && bar.text) {
          setAnnouncementText(bar.text);
        }
      })
      .catch(() => {
        // Keep default announcement text silently.
      });

    return () => {
      active = false;
    };
  }, []);

  const handleSearchQueryChange = (nextQuery: string) => {
    setSearchQuery(nextQuery);
    if (nextQuery.trim().length < 2) {
      setSuggestions([]);
      setIsSearching(false);
    }
  };

  // Debounced live product autocomplete against `GET /api/v1/products?q=...`.
  useEffect(() => {
    const trimmed = searchQuery.trim();
    if (trimmed.length < 2) {
      return;
    }

    let active = true;
    const timer = setTimeout(() => {
      setIsSearching(true);
      fetchProducts({ q: trimmed, per_page: 5 })
        .then((res) => {
          if (!active) return;
          setSuggestions(
            (res.data ?? []).map((p) => ({
              id: p.id,
              label: p.name,
              subtitle: p.price ? formatGbp(p.price.effective_price) : p.sku,
              href: `/products/${p.slug}`,
            }))
          );
        })
        .catch(() => {
          if (active) setSuggestions([]);
        })
        .finally(() => {
          if (active) setIsSearching(false);
        });
    }, 250);

    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, [searchQuery]);

  const effectiveCount = cartItemCount ?? cart.totalCount;
  const effectiveSubtotal = cartSubtotal ?? cart.subtotal;
  const effectiveWishlistCount = wishlistCount ?? wishlist.count;

  return (
    <div className="flex min-h-screen flex-col bg-[var(--color-background)] text-[var(--color-foreground)]">
      <AnnouncementBar message={announcementText} />
      <SiteHeader
        navigationItems={navItems}
        cartItemCount={effectiveCount}
        cartSubtotal={effectiveSubtotal}
        wishlistCount={effectiveWishlistCount}
        onCartClick={onCartClick ?? cart.openDrawer}
        onSearchQueryChange={handleSearchQueryChange}
        isSearching={isSearching}
        searchSuggestions={suggestions}
      />

      <main className="flex-1">{children}</main>

      <SiteFooter />

      {/* Global Interactive Mini-Cart Drawer */}
      <Drawer
        isOpen={cart.isDrawerOpen}
        onClose={cart.closeDrawer}
        title={`Shopping Basket (${cart.totalCount})`}
        footer={
          <div className="space-y-3">
            <div className="flex items-center justify-between text-sm font-bold text-[var(--color-foreground)]">
              <span>Estimated Subtotal</span>
              <span>{formatGbp(cart.subtotal)}</span>
            </div>
            <div className="grid grid-cols-2 gap-2.5">
              <Link
                href="/cart"
                onClick={cart.closeDrawer}
                className="inline-flex h-10 items-center justify-center rounded-[2px] border border-[var(--color-border-strong)] bg-[var(--color-surface)] text-xs font-semibold text-[var(--color-foreground)] hover:bg-[var(--color-surface-muted)]"
              >
                View Basket
              </Link>
              <Link
                href="/checkout"
                onClick={cart.closeDrawer}
                className="inline-flex h-10 items-center justify-center rounded-[2px] bg-[var(--color-brand-primary)] text-xs font-semibold text-white hover:bg-[var(--color-brand-primary-hover)]"
              >
                Checkout →
              </Link>
            </div>
          </div>
        }
      >
        {cart.cartError && (
          <Alert tone="error" onDismiss={cart.clearCartError} className="mb-4">
            {cart.cartError}
          </Alert>
        )}

        {cart.items.length === 0 ? (
          <div className="py-12 text-center">
            <p className="text-sm font-medium text-[var(--color-ink-muted)]">
              Your shopping basket is currently empty.
            </p>
            <Button variant="outline" size="sm" className="mt-4" onClick={cart.closeDrawer}>
              Continue Browsing
            </Button>
          </div>
        ) : (
          <ul className="space-y-3">
            {cart.items.map((item) => (
              <li
                key={item.cart_item_id}
                className="flex flex-col gap-2 rounded-[2px] border border-[var(--color-border)] p-3"
              >
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <Link
                      href={`/products/${item.product_slug ?? item.product_id}`}
                      onClick={cart.closeDrawer}
                      className="line-clamp-2 text-xs font-bold text-[var(--color-foreground)] hover:text-[var(--color-brand-primary)]"
                    >
                      {item.product_name}
                    </Link>
                    <p className="text-[11px] text-[var(--color-ink-muted)]">
                      Option: {item.variant_name} · {item.sku}
                    </p>
                  </div>
                  <button
                    type="button"
                    onClick={() => cart.removeItem(item.cart_item_id)}
                    aria-label={`Remove ${item.product_name}`}
                    className="text-xs text-[var(--color-ink-muted)] hover:text-[var(--color-danger)] cursor-pointer"
                  >
                    ✕
                  </button>
                </div>

                {!item.is_available && item.unavailable_reason && (
                  <p className="text-xs font-semibold text-[var(--color-danger)]">
                    {item.unavailable_reason}
                  </p>
                )}

                <div className="flex items-center justify-between">
                  <div className="inline-flex items-center rounded-md border border-[var(--color-border-strong)]">
                    <button
                      type="button"
                      disabled={cart.isSyncing}
                      onClick={() => cart.updateQuantity(item.cart_item_id, item.quantity - 1)}
                      aria-label="Decrease quantity"
                      className="h-7 w-7 text-xs font-bold hover:bg-[var(--color-surface-muted)] cursor-pointer"
                    >
                      −
                    </button>
                    <span className="px-2 text-xs font-semibold">{item.quantity}</span>
                    <button
                      type="button"
                      disabled={cart.isSyncing}
                      onClick={() => cart.updateQuantity(item.cart_item_id, item.quantity + 1)}
                      aria-label="Increase quantity"
                      className="h-7 w-7 text-xs font-bold hover:bg-[var(--color-surface-muted)] cursor-pointer"
                    >
                      +
                    </button>
                  </div>
                  <span className="text-sm font-bold text-[var(--color-foreground)]">
                    {formatGbp(item.line_total)}
                  </span>
                </div>
              </li>
            ))}
          </ul>
        )}
      </Drawer>
    </div>
  );
}
