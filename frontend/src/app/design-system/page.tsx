import type { Metadata } from "next";
import { DesignSystemShowcase } from "@/components/design-system/DesignSystemShowcase";

export const metadata: Metadata = {
  title: "Design System | ApexTrail",
  description: "Reusable UI primitives, catalog cards, navigation, and responsive tokens.",
};

export default function DesignSystemPage() {
  return <DesignSystemShowcase />;
}
