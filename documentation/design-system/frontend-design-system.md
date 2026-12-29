# Step 8: Frontend Design System (`ApexTrail`)

## 1. Visual Tokens (`src/app/globals.css`)
- **Primary Brand Accent:** `#EA580C` (`--color-brand-primary`) / Hover `#C2410C`
- **Navigation & Footer Slate:** `#0F172A` (`--color-brand-dark`)
- **Page & Card Surfaces:** `#F8FAFC` background / `#FFFFFF` card surface / `#E2E8F0` borders
- **Semantic States:** Success `#15803D`, Warning `#B45309`, Danger `#B91C1C`, Info `#0369A1`
- **Responsive Container (`Container.tsx`):** `max-w-7xl` with `px-4` (mobile), `sm:px-6` (tablet), `lg:px-8` (desktop)

---

## 2. Reusable Component Catalog

| Folder | Components | Key Features |
| :--- | :--- | :--- |
| `src/components/ui/` | `Button`, `Input`, `Select`, `Badge`, `Spinner`, `LoadingSection`, `Skeleton`, `ProductCardSkeleton`, `CategoryCardSkeleton`, `Alert`, `ErrorMessage`, `Modal`, `Drawer`, `SearchBar` | ARIA attributes (`aria-invalid`, `aria-describedby`, `role="dialog"`, `aria-modal`), Escape-key closing, loading spinners, 44px touch targets |
| `src/components/layout/` | `Container`, `AnnouncementBar`, `Breadcrumbs`, `MegaMenu`, `MobileNavDrawer`, `SiteHeader`, `SiteFooter`, `StoreShell` | Sticky header, 3-level spare-parts mega menu, mobile accordion drawer, responsive 4-column footer |
| `src/components/catalog/` | `ProductCard`, `CategoryCard` | GBP `DECIMAL` formatting via `Intl.NumberFormat("en-GB")`, stock badges (`in_stock`, `low_stock`, `preorder`, `out_of_stock`), discount % pills |
| `public/images/demo/` | `pit-bike.svg`, `quad-bike.svg`, `electric-bike.svg`, `helmet.svg`, `spare-part.svg` | 100% original vector illustrations |
