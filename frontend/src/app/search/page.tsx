"use client";

import React, { Suspense } from "react";
import { useSearchParams } from "next/navigation";
import { CatalogListingClient } from "@/components/catalog/CatalogListingClient";
import { LoadingSection } from "@/components/ui";

function SearchInner() {
  const searchParams = useSearchParams();
  const q = searchParams.get("q") ?? "";
  const sort = searchParams.get("sort") ?? "newest";

  return (
    <CatalogListingClient
      title={q ? `Search Results for "${q}"` : "Catalog Search"}
      subtitle="Search across vehicle models, spare parts, and SKUs."
      breadcrumbs={[{ label: "Home", href: "/" }, { label: "Search" }]}
      initialQuery={{ q, sort, per_page: 12 }}
    />
  );
}

export default function SearchPage() {
  return (
    <Suspense fallback={<LoadingSection message="Searching catalog..." />}>
      <SearchInner />
    </Suspense>
  );
}
