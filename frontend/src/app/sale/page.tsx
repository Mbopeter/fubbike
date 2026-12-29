import React, { Suspense } from "react";
import { CatalogListingClient } from "@/components/catalog/CatalogListingClient";
import { LoadingSection } from "@/components/ui";

export default function SalePage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading sale items..." />}>
      <CatalogListingClient
        title="Special Offers & Sale"
        subtitle="Current promotional price reductions calculated from authoritative backend pricing."
        breadcrumbs={[{ label: "Home", href: "/" }, { label: "Sale" }]}
        initialQuery={{ sort: "price_asc", on_sale: true, per_page: 12 }}
        saleOnly
      />
    </Suspense>
  );
}
