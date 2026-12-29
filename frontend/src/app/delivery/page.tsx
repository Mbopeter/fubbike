import { StoreInfoPage } from "@/components/layout/StoreInfoPage";

export default function DeliveryPage() {
  return (
    <StoreInfoPage
      title="Delivery & Freight Information"
      subtitle="Transparent shipping tiers for spare parts, protective clothing, and boxed off-road vehicles."
      sectionLabel="Delivery Info"
      highlights={[
        {
          heading: "UK Standard Parcel (£6.95 · Free over £75)",
          body: "Tracked 2–4 working day parcel courier for spare parts, helmets, and accessories.",
        },
        {
          heading: "Palletized Vehicle Freight (£39.95)",
          body: "Dedicated weekday freight delivery for dirt bikes, quad bikes, and buggies (signature required).",
        },
      ]}
    />
  );
}
