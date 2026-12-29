import React from "react";
import Link from "next/link";
import { Container } from "@/components/layout";

const TRUST_PILLARS = [
  {
    title: "UK Courier & Freight",
    detail: "Tracked parcel spares & signature-checked vehicle delivery.",
    href: "/delivery",
  },
  {
    title: "Full Spare Parts Support",
    detail: "Wheels, brakes, engines, suspension & electrical components.",
    href: "/spare-parts",
  },
  {
    title: "Measurement Sizing Guides",
    detail: "Seat height & leg-reach specs on every vehicle listing.",
    href: "/support",
  },
  {
    title: "Warranty & Aftercare",
    detail: "Dedicated UK technical team and transparent defect cover.",
    href: "/warranty",
  },
];

/**
 * 4-column promotional trust & value strip directly below the homepage hero.
 */
export function TrustPromoStrip() {
  return (
    <section
      aria-label="Store highlights"
      className="border-b border-[var(--color-border)] bg-white"
    >
      <Container className="py-4">
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:gap-0 lg:divide-x lg:divide-[var(--color-border)]">
          {TRUST_PILLARS.map((pillar) => (
            <Link
              key={pillar.title}
              href={pillar.href}
              className="group block px-1 py-1.5 transition-colors lg:px-5"
            >
              <p className="text-sm font-bold text-[var(--color-foreground)] group-hover:text-[var(--color-brand-primary)]">
                {pillar.title}
              </p>
              <p className="mt-0.5 text-xs leading-relaxed text-[var(--color-ink-muted)]">
                {pillar.detail}
              </p>
            </Link>
          ))}
        </div>
      </Container>
    </section>
  );
}
