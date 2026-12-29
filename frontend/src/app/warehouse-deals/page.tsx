import React, { Suspense } from "react";
import { CatalogListingClient } from "@/components/catalog/CatalogListingClient";
import { LoadingSection } from "@/components/ui";

export default function WarehouseDealsPage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading warehouse deals..." />}>
      <CatalogListingClient
        title="Warehouse & Open-Box Deals"
        subtitle="Inspected open-box vehicles and clearance units with transparent condition notes."
        breadcrumbs={[{ label: "Home", href: "/" }, { label: "Warehouse Deals" }]}
        initialQuery={{ condition: "warehouse_deal", per_page: 12 }}
      />
    </Suspense>
  );
}
