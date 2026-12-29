import { StoreInfoPage } from "@/components/layout/StoreInfoPage";

export default function TermsPage() {
  return (
    <StoreInfoPage
      title="Terms & Conditions"
      subtitle="Demo terms of service for the ApexTrail portfolio e-commerce application."
      sectionLabel="Terms"
      highlights={[
        {
          heading: "Off-Road Use Notice",
          body: "Non-road-legal pit bikes and mini quads are intended strictly for private land or closed off-road tracks with full safety gear.",
        },
        {
          heading: "Portfolio Notice",
          body: "All demo prices, accounts, and products in this environment are fictional development seed data.",
        },
      ]}
    />
  );
}
