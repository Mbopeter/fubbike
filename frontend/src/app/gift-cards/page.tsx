import { StoreInfoPage } from "@/components/layout/StoreInfoPage";

export default function GiftCardsPage() {
  return (
    <StoreInfoPage
      title="Digital Gift Cards"
      subtitle="Flexible e-vouchers redeemable toward dirt bikes, quads, protective gear, and spare parts."
      sectionLabel="Gift Cards"
      highlights={[
        {
          heading: "Multiple Denominations",
          body: "Planned denominations from £25 to £500 for birthdays, seasonal gifts, and rider upgrades.",
        },
        {
          heading: "Redemption Ready",
          body: "Backed by the normalized pricing and coupon/credit architecture in the Laravel backend.",
        },
      ]}
    />
  );
}
