import React from "react";
import Image from "next/image";
import Link from "next/link";
import { Container } from "@/components/layout";

/**
 * Classic sharp-edged full-bleed photographic promotional banners routing shoppers
 * directly to Spare Parts, Warehouse Deals, and Digital Gift Cards.
 */
export function PromoSplitSection() {
  return (
    <section aria-label="Promotional highlights">
      <Container>
        <div className="grid gap-5 md:grid-cols-2">
          {/* Promo Tile 1: Spare Parts */}
          <div className="group relative min-h-[280px] overflow-hidden rounded-[2px] border border-[var(--color-border)] bg-neutral-900 sm:min-h-[320px]">
            <Image
              src="/images/banners/promo-spare-parts.jpg"
              alt="Motorcycle front brake rotor, caliper, and suspension fork close-up"
              fill
              sizes="(max-width: 768px) 100vw, 50vw"
              unoptimized
              className="object-cover transition-transform duration-500 group-hover:scale-103"
            />
            <div
              aria-hidden="true"
              className="absolute inset-0 bg-gradient-to-t from-black/90 via-black/45 to-black/10"
            />

            <div className="relative z-10 flex h-full min-h-[280px] flex-col justify-end p-6 sm:min-h-[320px] sm:p-7">
              <span className="text-[11px] font-bold uppercase tracking-[0.16em] text-orange-400">
                OEM & Aftermarket Fitment
              </span>
              <h2 className="mt-1 text-xl font-extrabold tracking-tight text-white sm:text-2xl">
                Nested Spare Parts & Compatibility Finder
              </h2>
              <p className="mt-1.5 max-w-md text-xs leading-relaxed text-neutral-200 sm:text-sm">
                Wheels, brake pads, carburettors, air filters, suspension, and electrical looms
                filtered by your exact machine.
              </p>
              <div className="mt-4">
                <Link
                  href="/spare-parts"
                  className="inline-flex h-10 items-center justify-center rounded-[2px] bg-[var(--color-brand-primary)] px-5 text-xs font-bold text-white transition-colors hover:bg-[var(--color-brand-primary-hover)] sm:text-sm"
                >
                  Explore Spare Parts →
                </Link>
              </div>
            </div>
          </div>

          {/* Promo Tile 2: Warehouse Deals & Gift Cards */}
          <div className="group relative min-h-[280px] overflow-hidden rounded-[2px] border border-[var(--color-border)] bg-neutral-900 sm:min-h-[320px]">
            <Image
              src="/images/banners/promo-warehouse.jpg"
              alt="Off-road quad bike riding down a forest dirt trail"
              fill
              sizes="(max-width: 768px) 100vw, 50vw"
              unoptimized
              className="object-cover transition-transform duration-500 group-hover:scale-103"
            />
            <div
              aria-hidden="true"
              className="absolute inset-0 bg-gradient-to-t from-black/90 via-black/45 to-black/10"
            />

            <div className="relative z-10 flex h-full min-h-[280px] flex-col justify-end p-6 sm:min-h-[320px] sm:p-7">
              <span className="text-[11px] font-bold uppercase tracking-[0.16em] text-orange-400">
                Clearance & Gifting
              </span>
              <h2 className="mt-1 text-xl font-extrabold tracking-tight text-white sm:text-2xl">
                Warehouse Deals & Digital Gift Cards
              </h2>
              <p className="mt-1.5 max-w-md text-xs leading-relaxed text-neutral-200 sm:text-sm">
                Save on inspected open-box rides with full condition notes, or send an instant
                digital gift card.
              </p>
              <div className="mt-4 flex flex-wrap gap-2.5">
                <Link
                  href="/warehouse-deals"
                  className="inline-flex h-10 items-center justify-center rounded-[2px] bg-[var(--color-brand-primary)] px-5 text-xs font-bold text-white transition-colors hover:bg-[var(--color-brand-primary-hover)] sm:text-sm"
                >
                  Shop Warehouse Deals
                </Link>
                <Link
                  href="/gift-cards"
                  className="inline-flex h-10 items-center justify-center rounded-[2px] border border-white/80 bg-black/35 px-5 text-xs font-semibold text-white transition-colors hover:bg-white hover:text-neutral-950 sm:text-sm"
                >
                  Gift Cards
                </Link>
              </div>
            </div>
          </div>
        </div>
      </Container>
    </section>
  );
}
