"use client";

import React, { Suspense } from "react";
import { useParams } from "next/navigation";
import { CatalogListingClient } from "@/components/catalog/CatalogListingClient";
import { LoadingSection } from "@/components/ui";

function SparePartsInner() {
  const params = useParams<{ slug?: string[] }>();
  const slugParts = params?.slug ?? [];
  const activeSlug = slugParts[slugParts.length - 1];
  const categoryQuery = activeSlug
    ? activeSlug.startsWith("spare-parts")
      ? activeSlug
      : `spare-parts-${activeSlug}`
    : "spare-parts";

  const readableTitle = activeSlug
    ? `Spare Parts · ${activeSlug.replace("spare-parts-", "").replaceAll("-", " ")}`
    : "Spare Parts Directory";

  return (
    <CatalogListingClient
      title={readableTitle}
      subtitle="Nested mechanical components across Wheels, Brakes, Engines, Suspension, and Electrical."
      breadcrumbs={[
        { label: "Home", href: "/" },
        { label: "Spare Parts", href: "/spare-parts" },
        ...(activeSlug ? [{ label: readableTitle }] : []),
      ]}
      initialQuery={{ category: categoryQuery, per_page: 12 }}
      categorySlug={categoryQuery}
      subcategoryBasePath="/spare-parts"
      showCompatibilityFilter
    />
  );
}

export default function SparePartsPage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading spare parts..." />}>
      <SparePartsInner />
    </Suspense>
  );
}
