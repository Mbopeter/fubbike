import { StoreInfoPage } from "@/components/layout/StoreInfoPage";

export default function SupportPage() {
  return (
    <StoreInfoPage
      title="Technical Support & Sizing Guides"
      subtitle="Guidance on partial assembly, rider body measurements, and spare-parts compatibility."
      sectionLabel="Support"
      highlights={[
        {
          heading: "Measurement-Based Suitability",
          body: "Match rider inside-leg and seat-to-footrest measurements rather than relying solely on age estimates.",
        },
        {
          heading: "Partial Assembly Expectations",
          body: "Boxed vehicles arrive partially assembled and require final wheel, handlebar, and safety bolt checks.",
        },
      ]}
    />
  );
}
