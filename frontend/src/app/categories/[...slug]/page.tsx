"use client";

import React, { Suspense } from "react";
import { useParams } from "next/navigation";
import { CatalogListingClient } from "@/components/catalog/CatalogListingClient";
import { LoadingSection } from "@/components/ui";

function CategoryRouteInner() {
  const params = useParams<{ slug?: string[] }>();
  const slugParts = params?.slug ?? [];
  const activeSlug = slugParts[slugParts.length - 1] ?? "dirt-and-pit-bikes";
  const readableTitle = activeSlug
    .split("-")
    .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
    .join(" ");

  return (
    <CatalogListingClient
      title={readableTitle}
      subtitle="Browse vehicles and gear filtered directly via the Laravel REST API."
      breadcrumbs={[{ label: "Home", href: "/" }, { label: readableTitle }]}
      initialQuery={{ category: activeSlug, per_page: 12 }}
      categorySlug={activeSlug}
      subcategoryBasePath="/categories"
    />
  );
}

export default function CategoryPage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading category..." />}>
      <CategoryRouteInner />
    </Suspense>
  );
}
