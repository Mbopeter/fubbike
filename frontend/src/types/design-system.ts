/**
 * Shared TypeScript contracts for the ApexTrail design system and catalog UI components.
 */

export type StockAvailabilityStatus = "in_stock" | "low_stock" | "preorder" | "out_of_stock";

export interface BreadcrumbItem {
  label: string;
  href?: string;
}

export interface NavCategoryItem {
  id: string;
  name: string;
  slug: string;
  href: string;
  type?: "vehicle" | "spare_part" | "gear" | "general";
  children?: NavCategoryItem[];
}

export interface ProductCardItem {
  id: number | string;
  defaultVariantId?: number | null;
  name: string;
  slug: string;
  sku: string;
  brandName?: string;
  imageSrc: string;
  imageAlt: string;
  regularPrice: string;
  salePrice?: string | null;
  discountPercent?: number;
  condition?: "new" | "warehouse_deal" | "refurbished";
  availabilityStatus: StockAvailabilityStatus;
  availableQuantity?: number;
  ratingAverage?: number;
  reviewCount?: number;
  isFeatured?: boolean;
}

export interface CategoryCardItem {
  id: number | string;
  name: string;
  slug: string;
  href: string;
  subtitle?: string;
  productCount?: number;
  imageSrc: string;
  imageAlt: string;
}
