"use client";

import React, { createContext, useCallback, useContext, useEffect, useState } from "react";
import { fetchProductByIdentifier } from "@/lib/catalog-api";
import {
  addServerCartItem,
  applyServerCoupon,
  fetchServerCart,
  removeServerCartItem,
  removeServerCoupon,
  type ServerCart,
  type ServerCartItem,
  updateServerCartItem,
} from "@/lib/commerce-api";
import type { ProductCardItem } from "@/types/design-system";

export interface CartAddOptions {
  variantId?: number | null;
  variantName?: string;
  sku?: string;
  unitPrice?: string;
}

const EMPTY_CART: ServerCart = {
  id: null,
  currency: "GBP",
  item_count: 0,
  items: [],
  coupon: null,
  subtotal: "0.00",
  discount_total: "0.00",
  tax_total: "0.00",
  grand_total: "0.00",
  has_unavailable_items: false,
  contains_vehicle: false,
};

interface CartContextValue {
  items: ServerCartItem[];
  totalCount: number;
  subtotal: string;
  discountTotal: string;
  taxTotal: string;
  grandTotal: string;
  coupon: ServerCart["coupon"];
  hasUnavailableItems: boolean;
  containsVehicle: boolean;
  isDrawerOpen: boolean;
  isSyncing: boolean;
  cartError: string | null;
  clearCartError: () => void;
  openDrawer: () => void;
  closeDrawer: () => void;
  refreshCart: () => Promise<void>;
  addToCart: (product: ProductCardItem, quantity?: number, options?: CartAddOptions) => Promise<void>;
  updateQuantity: (cartItemId: number, quantity: number) => Promise<void>;
  removeItem: (cartItemId: number) => Promise<void>;
  applyCoupon: (code: string) => Promise<void>;
  removeCoupon: () => Promise<void>;
}

const CartContext = createContext<CartContextValue | null>(null);

/**
 * Manages server-persisted shopping cart state backed by the Laravel `/api/v1/cart`
 * endpoints so totals, stock availability, and coupons are always server-authoritative.
 */
export function CartProvider({ children }: { children: React.ReactNode }) {
  const [cart, setCart] = useState<ServerCart>(EMPTY_CART);
  const [isDrawerOpen, setIsDrawerOpen] = useState(false);
  const [isSyncing, setIsSyncing] = useState(false);
  const [cartError, setCartError] = useState<string | null>(null);

  const refreshCart = useCallback(async () => {
    try {
      const serverCart = await fetchServerCart();
      setCart(serverCart);
    } catch {
      // Keep non-blocking empty/previous cart when offline
    }
  }, []);

  useEffect(() => {
    let active = true;
    fetchServerCart()
      .then((serverCart) => {
        if (active) setCart(serverCart);
      })
      .catch(() => {});

    return () => {
      active = false;
    };
  }, []);

  const addToCart = async (product: ProductCardItem, quantity = 1, options?: CartAddOptions) => {
    if (quantity < 1) {
      setCartError("Quantity must be at least 1.");
      return;
    }

    setIsSyncing(true);
    setCartError(null);
    try {
      let variantId = options?.variantId ?? product.defaultVariantId ?? null;
      if (!variantId) {
        const detail = await fetchProductByIdentifier(String(product.slug || product.id));
        const def = detail.variants?.find((v) => v.is_default) ?? detail.variants?.[0];
        variantId = def?.id ?? null;
      }

      if (!variantId) {
        throw new Error("No purchasable product option found.");
      }

      const updated = await addServerCartItem(variantId, quantity);
      setCart(updated);
      setIsDrawerOpen(true);
    } catch (err) {
      setCartError(err instanceof Error ? err.message : "Unable to add item to cart.");
      setIsDrawerOpen(true);
    } finally {
      setIsSyncing(false);
    }
  };

  const updateQuantity = async (cartItemId: number, quantity: number) => {
    if (quantity <= 0) {
      await removeItem(cartItemId);
      return;
    }

    setIsSyncing(true);
    setCartError(null);
    try {
      const updated = await updateServerCartItem(cartItemId, quantity);
      setCart(updated);
    } catch (err) {
      setCartError(err instanceof Error ? err.message : "Unable to update quantity.");
    } finally {
      setIsSyncing(false);
    }
  };

  const removeItem = async (cartItemId: number) => {
    setIsSyncing(true);
    setCartError(null);
    try {
      const updated = await removeServerCartItem(cartItemId);
      setCart(updated);
    } catch (err) {
      setCartError(err instanceof Error ? err.message : "Unable to remove item.");
    } finally {
      setIsSyncing(false);
    }
  };

  const applyCoupon = async (code: string) => {
    setIsSyncing(true);
    setCartError(null);
    try {
      const updated = await applyServerCoupon(code);
      setCart(updated);
    } catch (err) {
      const message = err instanceof Error ? err.message : "Unable to apply coupon.";
      setCartError(message);
      throw new Error(message);
    } finally {
      setIsSyncing(false);
    }
  };

  const removeCoupon = async () => {
    setIsSyncing(true);
    setCartError(null);
    try {
      const updated = await removeServerCoupon();
      setCart(updated);
    } catch (err) {
      setCartError(err instanceof Error ? err.message : "Unable to remove coupon.");
    } finally {
      setIsSyncing(false);
    }
  };

  return (
    <CartContext.Provider
      value={{
        items: cart.items,
        totalCount: cart.item_count,
        subtotal: cart.subtotal,
        discountTotal: cart.discount_total,
        taxTotal: cart.tax_total,
        grandTotal: cart.grand_total,
        coupon: cart.coupon,
        hasUnavailableItems: cart.has_unavailable_items,
        containsVehicle: cart.contains_vehicle,
        isDrawerOpen,
        isSyncing,
        cartError,
        clearCartError: () => setCartError(null),
        openDrawer: () => setIsDrawerOpen(true),
        closeDrawer: () => setIsDrawerOpen(false),
        refreshCart,
        addToCart,
        updateQuantity,
        removeItem,
        applyCoupon,
        removeCoupon,
      }}
    >
      {children}
    </CartContext.Provider>
  );
}

export function useCart(): CartContextValue {
  const ctx = useContext(CartContext);
  if (!ctx) {
    throw new Error("useCart must be used within a CartProvider");
  }
  return ctx;
}
