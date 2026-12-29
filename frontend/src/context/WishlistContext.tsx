"use client";

import React, { createContext, useCallback, useContext, useEffect, useState } from "react";
import {
  fetchServerWishlist,
  removeServerWishlist,
  toggleServerWishlist,
} from "@/lib/commerce-api";
import type { ProductCardItem } from "@/types/design-system";

interface WishlistContextValue {
  items: ProductCardItem[];
  count: number;
  isWishlisted: (productId: string | number) => boolean;
  toggleWishlist: (product: ProductCardItem) => boolean;
  removeFromWishlist: (productId: string | number) => void;
  refreshWishlist: () => Promise<void>;
}

const WishlistContext = createContext<WishlistContextValue | null>(null);
const STORAGE_KEY = "apextrail_wishlist_v1";

/**
 * Manages customer wishlist state across Product Cards, Product Detail Pages,
 * the header Wishlist counter, and `/account/wishlist`.
 * Synchronizes automatically with Laravel (`/api/v1/account/wishlist`) for
 * authenticated users while preserving guest `localStorage` persistence.
 */
export function WishlistProvider({ children }: { children: React.ReactNode }) {
  const [items, setItems] = useState<ProductCardItem[]>([]);
  const [hydrated, setHydrated] = useState(false);

  const refreshWishlist = useCallback(async () => {
    const serverItems = await fetchServerWishlist();
    if (serverItems !== null) {
      setItems(serverItems);
    }
  }, []);

  useEffect(() => {
    let active = true;
    const timer = setTimeout(() => {
      try {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        if (saved && active) {
          setItems(JSON.parse(saved) as ProductCardItem[]);
        }
      } catch {
        // Ignore storage read errors
      } finally {
        if (active) setHydrated(true);
      }

      fetchServerWishlist()
        .then((serverItems) => {
          if (active && serverItems !== null) {
            setItems(serverItems);
          }
        })
        .catch(() => {});
    }, 0);

    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    } catch {
      // Ignore quota errors
    }
  }, [items, hydrated]);

  const isWishlisted = (productId: string | number) =>
    items.some((item) => String(item.id) === String(productId));

  const toggleWishlist = (product: ProductCardItem): boolean => {
    const exists = isWishlisted(product.id);
    setItems((prev) =>
      exists
        ? prev.filter((item) => String(item.id) !== String(product.id))
        : [product, ...prev]
    );
    toggleServerWishlist(product.id).catch(() => {
      // Guest shoppers continue using localStorage silently when unauthenticated.
    });
    return !exists;
  };

  const removeFromWishlist = (productId: string | number) => {
    setItems((prev) => prev.filter((item) => String(item.id) !== String(productId)));
    removeServerWishlist(productId).catch(() => {
      // Guest fallback remains intact.
    });
  };

  return (
    <WishlistContext.Provider
      value={{
        items,
        count: items.length,
        isWishlisted,
        toggleWishlist,
        removeFromWishlist,
        refreshWishlist,
      }}
    >
      {children}
    </WishlistContext.Provider>
  );
}

export function useWishlist(): WishlistContextValue {
  const ctx = useContext(WishlistContext);
  if (!ctx) {
    throw new Error("useWishlist must be used within a WishlistProvider");
  }
  return ctx;
}
