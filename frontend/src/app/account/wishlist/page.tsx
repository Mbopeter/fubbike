"use client";

import React from "react";
import Link from "next/link";
import { ProductCard } from "@/components/catalog";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { Button } from "@/components/ui";
import { useCart } from "@/context/CartContext";
import { useWishlist } from "@/context/WishlistContext";

export default function WishlistPage() {
  const wishlist = useWishlist();
  const cart = useCart();

  return (
    <StoreShell>
      <Container className="space-y-6 py-8 sm:py-10">
        <Breadcrumbs
          items={[
            { label: "Home", href: "/" },
            { label: "Account", href: "/account" },
            { label: "Wishlist" },
          ]}
        />
        <h1 className="text-3xl font-extrabold tracking-tight">
          Saved Wishlist ({wishlist.count})
        </h1>

        {wishlist.items.length === 0 ? (
          <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-10 text-center">
            <p className="text-sm text-[var(--color-ink-muted)]">
              You have not saved any products yet.
            </p>
            <Link
              href="/"
              className="mt-4 inline-flex h-10 items-center rounded-lg bg-[var(--color-brand-primary)] px-5 text-sm font-semibold text-white"
            >
              Browse Vehicles & Parts
            </Link>
          </div>
        ) : (
          <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {wishlist.items.map((product) => (
              <div key={product.id} className="space-y-2">
                <ProductCard product={product} onAddToCart={(p) => cart.addToCart(p)} />
                <Button
                  variant="ghost"
                  size="sm"
                  fullWidth
                  onClick={() => wishlist.removeFromWishlist(product.id)}
                >
                  Remove from Wishlist
                </Button>
              </div>
            ))}
          </div>
        )}
      </Container>
    </StoreShell>
  );
}
