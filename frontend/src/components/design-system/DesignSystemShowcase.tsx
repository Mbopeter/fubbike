"use client";

import React, { useState } from "react";
import { CategoryCard, ProductCard } from "@/components/catalog";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import {
  Alert,
  Badge,
  Button,
  CategoryCardSkeleton,
  Drawer,
  ErrorMessage,
  Input,
  LoadingSection,
  Modal,
  ProductCardSkeleton,
  SearchBar,
  Select,
  Spinner,
} from "@/components/ui";
import type { CategoryCardItem, ProductCardItem } from "@/types/design-system";

const DEMO_PRODUCTS: ProductCardItem[] = [
  {
    id: 1,
    name: "ApexTrail RF-125 4-Stroke Pit Bike",
    slug: "apextrail-rf-125-pit-bike",
    sku: "AT-RF125-ORANGE",
    brandName: "ApexTrail",
    imageSrc: "/images/catalog/pit-bike.jpg",
    imageAlt: "ApexTrail RF-125 Pit Bike action photograph",
    regularPrice: "799.00",
    salePrice: "729.00",
    discountPercent: 9,
    condition: "new",
    availabilityStatus: "in_stock",
    ratingAverage: 4.8,
    reviewCount: 34,
  },
  {
    id: 2,
    name: "TorqueLine 1000W Electric Mini Quad",
    slug: "torqueline-1000w-electric-mini-quad",
    sku: "TL-Q1000-BLUE",
    brandName: "TorqueLine",
    imageSrc: "/images/catalog/quad-bike.jpg",
    imageAlt: "TorqueLine Mini Quad trail photograph",
    regularPrice: "549.00",
    condition: "new",
    availabilityStatus: "low_stock",
    ratingAverage: 4.6,
    reviewCount: 18,
  },
  {
    id: 3,
    name: "VoltCub 16-Inch Electric Balance Bike — Open Box",
    slug: "voltcub-16-electric-balance-bike-warehouse-deal",
    sku: "VC-EB16-WD",
    brandName: "VoltCub",
    imageSrc: "/images/catalog/electric-bike.jpg",
    imageAlt: "VoltCub Electric Balance Bike trail photograph",
    regularPrice: "349.00",
    salePrice: "279.00",
    discountPercent: 20,
    condition: "warehouse_deal",
    availabilityStatus: "preorder",
  },
  {
    id: 4,
    name: "ApexTrail Terra-X Youth Motocross Helmet",
    slug: "apextrail-terra-x-youth-helmet",
    sku: "AT-HLM-TX-M",
    brandName: "ApexTrail",
    imageSrc: "/images/catalog/helmet.jpg",
    imageAlt: "ApexTrail Youth Helmet close-up photograph",
    regularPrice: "69.99",
    salePrice: "59.99",
    discountPercent: 14,
    condition: "new",
    availabilityStatus: "out_of_stock",
    ratingAverage: 4.9,
    reviewCount: 41,
  },
];

const DEMO_CATEGORIES: CategoryCardItem[] = [
  {
    id: "cat-1",
    name: "Dirt & Pit Bikes",
    slug: "dirt-and-pit-bikes",
    href: "/categories/dirt-and-pit-bikes",
    subtitle: "50cc – 190cc & Electric",
    imageSrc: "/images/catalog/pit-bike.jpg",
    imageAlt: "Dirt & Pit Bikes category photograph",
  },
  {
    id: "cat-2",
    name: "Quad Bikes",
    slug: "quad-bikes",
    href: "/categories/quad-bikes",
    subtitle: "Mini, Youth & Utility Quads",
    imageSrc: "/images/catalog/quad-bike.jpg",
    imageAlt: "Quad Bikes category photograph",
  },
  {
    id: "cat-3",
    name: "Spare Parts",
    slug: "spare-parts",
    href: "/spare-parts",
    subtitle: "Wheels, Brakes, Engines & More",
    imageSrc: "/images/banners/promo-spare-parts.jpg",
    imageAlt: "Spare Parts mechanical close-up photograph",
  },
];

const COLOR_SWATCHES = [
  { name: "Brand Primary", hex: "#EA580C", token: "--color-brand-primary" },
  { name: "Slate Ink", hex: "#0F172A", token: "--color-foreground" },
  { name: "Background", hex: "#FFFFFF", token: "--color-background" },
  { name: "Soft Surface", hex: "#F8FAFC", token: "--color-surface-muted" },
  { name: "Success", hex: "#15803D", token: "--color-success" },
  { name: "Danger", hex: "#B91C1C", token: "--color-danger" },
];

/**
 * Interactive reference showcase verifying all Step 8 Design System tokens and components
 * across responsive viewports before full storefront pages are constructed.
 */
export function DesignSystemShowcase() {
  const [modalOpen, setModalOpen] = useState(false);
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [quickViewProduct, setQuickViewProduct] = useState<ProductCardItem | null>(null);
  const [cartCount, setCartCount] = useState(1);
  const [searchQuery, setSearchQuery] = useState("");
  const [showAlert, setShowAlert] = useState(true);

  return (
    <StoreShell
      cartItemCount={cartCount}
      cartSubtotal={(cartCount * 59.99).toFixed(2)}
      wishlistCount={2}
      onCartClick={() => setDrawerOpen(true)}
    >
      <Container className="space-y-12 py-8 sm:py-10">
        {/* Header & Breadcrumbs */}
        <section className="space-y-3 border-b border-[var(--color-border)] pb-6">
          <Breadcrumbs
            items={[
              { label: "Home", href: "/" },
              { label: "Documentation", href: "/design-system" },
              { label: "Design System" },
            ]}
          />
          <h1 className="text-3xl font-extrabold tracking-tight text-[var(--color-foreground)] sm:text-4xl">
            ApexTrail Frontend Design System
          </h1>
          <p className="max-w-3xl text-base text-[var(--color-ink-secondary)]">
            Reusable, accessible TypeScript + Tailwind CSS UI primitives, catalog cards,
            navigation drawers, and layout shells prepared for upcoming e-commerce pages.
          </p>
        </section>

        {/* 1. Colors & Typography */}
        <section className="grid gap-8 lg:grid-cols-2">
          <div className="space-y-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
            <h2 className="text-xl font-bold">Color System</h2>
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
              {COLOR_SWATCHES.map((swatch) => (
                <div
                  key={swatch.token}
                  className="overflow-hidden rounded-lg border border-[var(--color-border)]"
                >
                  <div className="h-14 w-full" style={{ backgroundColor: swatch.hex }} />
                  <div className="p-2.5 text-xs">
                    <p className="font-bold text-[var(--color-foreground)]">{swatch.name}</p>
                    <p className="font-mono text-[var(--color-ink-muted)]">{swatch.hex}</p>
                  </div>
                </div>
              ))}
            </div>
          </div>

          <div className="space-y-3 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
            <h2 className="text-xl font-bold">Typography & Spacing Scale</h2>
            <div className="space-y-2">
              <p className="text-3xl font-extrabold tracking-tight">Display Heading (30px–36px)</p>
              <p className="text-xl font-bold">Section Heading (20px)</p>
              <p className="text-base text-[var(--color-ink-secondary)]">
                Body Copy (16px) — Clear contrast for specifications, rider sizing, and checkout.
              </p>
              <p className="text-xs font-mono text-[var(--color-ink-muted)]">
                Caption / SKU Code (12px) · Container gutter: 16px / 24px / 32px
              </p>
            </div>
            <div className="flex flex-wrap gap-2 pt-2">
              <Badge tone="stock">In Stock</Badge>
              <Badge tone="low-stock">Low Stock</Badge>
              <Badge tone="preorder">Pre-Order</Badge>
              <Badge tone="out-of-stock">Out of Stock</Badge>
              <Badge tone="sale">Save 20%</Badge>
              <Badge tone="deal">Warehouse Deal</Badge>
            </div>
          </div>
        </section>

        {/* 2. Buttons, Inputs & Search */}
        <section className="space-y-6 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
          <h2 className="text-xl font-bold">Buttons, Form Controls & Search</h2>

          <div className="flex flex-wrap items-center gap-3">
            <Button variant="primary">Primary Action</Button>
            <Button variant="secondary">Secondary</Button>
            <Button variant="outline">Outline</Button>
            <Button variant="ghost">Ghost</Button>
            <Button variant="danger">Danger</Button>
            <Button variant="primary" isLoading>
              Saving
            </Button>
          </div>

          <div className="grid gap-4 md:grid-cols-3">
            <Input
              label="Postcode"
              placeholder="LE13 0AA"
              helperText="Used for palletized freight estimates."
              required
            />
            <Input
              label="Email Address"
              type="email"
              defaultValue="invalid-email"
              error="Please enter a valid email address."
            />
            <Select
              label="Sort Order"
              options={[
                { value: "newest", label: "Latest First" },
                { value: "price_asc", label: "Price: Low to High" },
                { value: "price_desc", label: "Price: High to Low" },
              ]}
            />
          </div>

          <div className="max-w-xl">
            <SearchBar
              variant="light"
              value={searchQuery}
              onQueryChange={setSearchQuery}
              suggestions={[
                {
                  id: "s1",
                  label: "ApexTrail RF-125 4-Stroke Pit Bike",
                  subtitle: "£729.00",
                  href: "/products/apextrail-rf-125-pit-bike",
                },
                {
                  id: "s2",
                  label: "Brake Pads (Sintered Pit Bike)",
                  subtitle: "Spare Parts",
                  href: "/spare-parts/brakes/brake-pads",
                },
              ]}
            />
          </div>
        </section>

        {/* 3. Category & Product Cards */}
        <section className="space-y-6">
          <h2 className="text-xl font-bold">Category Cards</h2>
          <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {DEMO_CATEGORIES.map((category) => (
              <CategoryCard key={category.id} category={category} />
            ))}
          </div>

          <h2 className="pt-4 text-xl font-bold">Product Cards</h2>
          <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {DEMO_PRODUCTS.map((product) => (
              <ProductCard
                key={product.id}
                product={product}
                onAddToCart={() => setCartCount((c) => c + 1)}
                onQuickView={(p) => setQuickViewProduct(p)}
              />
            ))}
          </div>
        </section>

        {/* 4. Loading, Error States & Overlays */}
        <section className="space-y-6">
          <h2 className="text-xl font-bold">Loading Indicators, Alerts & Overlays</h2>

          <div className="flex flex-wrap gap-3">
            <Button onClick={() => setModalOpen(true)}>Open Example Modal</Button>
            <Button variant="outline" onClick={() => setDrawerOpen(true)}>
              Open Slide-Over Drawer
            </Button>
          </div>

          {showAlert && (
            <Alert tone="success" title="Stock Verified" onDismiss={() => setShowAlert(false)}>
              Server inventory check confirmed unit availability before checkout.
            </Alert>
          )}

          <div className="grid gap-5 md:grid-cols-2">
            <ErrorMessage
              title="Connection Timeout"
              message="We could not reach the catalog service. Please check your connection and try again."
              onRetry={() => setShowAlert(true)}
            />
            <LoadingSection message="Loading spare-parts compatibility..." />
          </div>

          <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <ProductCardSkeleton />
            <CategoryCardSkeleton />
            <div className="flex items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
              <Spinner size="lg" />
            </div>
          </div>
        </section>
      </Container>

      {/* Interactive Modal */}
      <Modal
        isOpen={modalOpen || Boolean(quickViewProduct)}
        onClose={() => {
          setModalOpen(false);
          setQuickViewProduct(null);
        }}
        title={quickViewProduct ? quickViewProduct.name : "Rider Suitability Reminder"}
        description={
          quickViewProduct
            ? `SKU: ${quickViewProduct.sku}`
            : "Always verify seat-to-footrest height and protective equipment."
        }
        footer={
          <Button
            onClick={() => {
              setModalOpen(false);
              setQuickViewProduct(null);
            }}
          >
            Close
          </Button>
        }
      >
        <p className="text-sm text-[var(--color-ink-secondary)]">
          {quickViewProduct
            ? "Quick-view modal preview showing accessible Escape dismissal and focus-safe dialog structure."
            : "Example modal dialog ready for confirmations, assembly guides, and quick views."}
        </p>
      </Modal>

      {/* Interactive Slide-Over Drawer */}
      <Drawer isOpen={drawerOpen} onClose={() => setDrawerOpen(false)} title="Mini-Cart Preview">
        <p className="text-sm text-[var(--color-ink-secondary)]">
          Demo cart items: <strong>{cartCount}</strong>. Full persistent shopping cart API
          integration is scheduled for a subsequent phase.
        </p>
      </Drawer>
    </StoreShell>
  );
}
