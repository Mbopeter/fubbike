import React from "react";
import Link from "next/link";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";

export interface StoreInfoPageProps {
  title: string;
  subtitle: string;
  sectionLabel: string;
  highlights: Array<{ heading: string; body: string }>;
}

/**
 * Reusable informational/support layout shell keeping all footer and header utility
 * links functional while dedicated Checkout/Account modules are built in later phases.
 */
export function StoreInfoPage({
  title,
  subtitle,
  sectionLabel,
  highlights,
}: StoreInfoPageProps) {
  return (
    <StoreShell>
      <Container className="space-y-8 py-10">
        <div className="space-y-2 border-b border-[var(--color-border)] pb-5">
          <Breadcrumbs items={[{ label: "Home", href: "/" }, { label: sectionLabel }]} />
          <h1 className="text-3xl font-extrabold tracking-tight">{title}</h1>
          <p className="max-w-2xl text-sm text-[var(--color-ink-secondary)]">{subtitle}</p>
        </div>

        <div className="grid gap-5 md:grid-cols-2">
          {highlights.map((item) => (
            <div
              key={item.heading}
              className="rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface)] p-6"
            >
              <h2 className="text-base font-bold">{item.heading}</h2>
              <p className="mt-2 text-sm leading-relaxed text-[var(--color-ink-secondary)]">
                {item.body}
              </p>
            </div>
          ))}
        </div>

        <div>
          <Link
            href="/"
            className="inline-flex h-10 items-center rounded-[2px] bg-[var(--color-brand-primary)] px-4 text-sm font-semibold text-white hover:bg-[var(--color-brand-primary-hover)]"
          >
            ← Back to Storefront
          </Link>
        </div>
      </Container>
    </StoreShell>
  );
}
