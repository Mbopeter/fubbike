import { StoreInfoPage } from "@/components/layout/StoreInfoPage";

export default function WarrantyPage() {
  return (
    <StoreInfoPage
      title="Warranty & Returns"
      subtitle="Clear manufacturer defect coverage and spare-parts support guidelines."
      sectionLabel="Warranty & Returns"
      highlights={[
        {
          heading: "Defect Cover Framework",
          body: "Vehicles include standard limited cover against manufacturing defects, supported by direct replacement parts.",
        },
        {
          heading: "Routine Maintenance",
          body: "Off-road machines require pre-ride bolt checks, chain tensioning, and scheduled servicing by a mechanically competent person.",
        },
      ]}
    />
  );
}
