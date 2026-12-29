"use client";

import React, { useEffect, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { Container } from "@/components/layout";

interface HeroSlide {
  id: string;
  eyebrow: string;
  title: string;
  subtitle: string;
  ctaLabel: string;
  ctaHref: string;
  secondaryLabel: string;
  secondaryHref: string;
  imageSrc: string;
  imageAlt: string;
  objectPosition?: string;
}

const HERO_SLIDES: HeroSlide[] = [
  {
    id: "pit-bikes",
    eyebrow: "New Season Off-Road Lineup",
    title: "Built for the Track. Tuned for Every Rider.",
    subtitle:
      "Explore 4-stroke pit bikes, electric balance bikes, and youth mini quads with verified sizing measurements and full UK spare-parts backing.",
    ctaLabel: "Shop Dirt & Pit Bikes",
    ctaHref: "/categories/dirt-and-pit-bikes",
    secondaryLabel: "Find Spare Parts",
    secondaryHref: "/spare-parts",
    imageSrc: "/images/banners/hero-dirt-bike.jpg",
    imageAlt: "Motocross pit bike action rider jumping over dirt track",
    objectPosition: "object-[center_22%]",
  },
  {
    id: "electric-range",
    eyebrow: "Whisper-Quiet Electric Power",
    title: "3-Stage Speed Limiters for Growing Confidence.",
    subtitle:
      "From electric balance rides to 1000W mini quads with parental speed keys and hydraulic disc brakes.",
    ctaLabel: "Explore Electric Bikes",
    ctaHref: "/categories/electric-bikes",
    secondaryLabel: "View Quad Bikes",
    secondaryHref: "/categories/quad-bikes",
    imageSrc: "/images/banners/hero-electric-bike.jpg",
    imageAlt: "Electric fat-tire off-road bike close-up",
    objectPosition: "object-center",
  },
  {
    id: "warehouse-deals",
    eyebrow: "Inspected Open-Box Clearance",
    title: "Save on Warehouse Deals & Genuine Spares.",
    subtitle:
      "Every warehouse-deal machine includes transparent condition notes, safety inspection, and standard warranty support.",
    ctaLabel: "Shop Warehouse Deals",
    ctaHref: "/warehouse-deals",
    secondaryLabel: "Browse Sale",
    secondaryHref: "/sale",
    imageSrc: "/images/banners/hero-quad-bike.jpg",
    imageAlt: "All-terrain utility quad bike parked on mountain trail",
    objectPosition: "object-center",
  },
];

/**
 * Full-bleed architectural retail hero banner featuring widescreen action photography,
 * subtle editorial contrast scrim, and sharp rectangular action controls.
 */
export function HeroCarousel() {
  const [activeIndex, setActiveIndex] = useState(0);

  useEffect(() => {
    const timer = setInterval(() => {
      setActiveIndex((prev) => (prev + 1) % HERO_SLIDES.length);
    }, 6500);

    return () => clearInterval(timer);
  }, []);

  const slide = HERO_SLIDES[activeIndex];

  return (
    <section
      aria-label="Featured promotions"
      className="relative w-full overflow-hidden border-b border-[var(--color-border)] bg-neutral-900 text-white"
    >
      {/* Full-bleed edge-to-edge background banner */}
      <div className="relative h-[380px] w-full sm:h-[430px] lg:h-[480px]">
        <Image
          src={slide.imageSrc}
          alt={slide.imageAlt}
          fill
          sizes="100vw"
          unoptimized
          priority
          className={`object-cover ${slide.objectPosition ?? "object-center"}`}
        />

        {/* Classic photographic scrim ensuring crisp text contrast without floating boxes */}
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-gradient-to-r from-black/85 via-black/55 to-black/15 sm:from-black/80 sm:via-black/45 sm:to-transparent"
        />

        {/* Editorial Content */}
        <Container className="relative z-10 flex h-full flex-col justify-center pb-10">
          <div className="max-w-xl space-y-3.5 sm:space-y-4">
            <p className="text-[11px] font-bold uppercase tracking-[0.18em] text-orange-400 sm:text-xs">
              {slide.eyebrow}
            </p>

            <h1 className="text-2xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-[2.75rem] lg:leading-[1.1]">
              {slide.title}
            </h1>

            <p className="max-w-lg text-sm leading-relaxed text-neutral-200 sm:text-base">
              {slide.subtitle}
            </p>

            <div className="flex flex-wrap items-center gap-3 pt-1">
              <Link
                href={slide.ctaHref}
                className="inline-flex h-11 items-center justify-center rounded-[2px] bg-[var(--color-brand-primary)] px-6 text-sm font-bold text-white transition-colors hover:bg-[var(--color-brand-primary-hover)]"
              >
                {slide.ctaLabel} →
              </Link>
              <Link
                href={slide.secondaryHref}
                className="inline-flex h-11 items-center justify-center rounded-[2px] border border-white/80 bg-black/35 px-6 text-sm font-semibold text-white transition-colors hover:bg-white hover:text-neutral-950"
              >
                {slide.secondaryLabel}
              </Link>
            </div>
          </div>
        </Container>

        {/* Bottom Slim Navigation Strip */}
        <div className="absolute right-0 bottom-0 left-0 z-10 border-t border-white/15 bg-black/45">
          <Container className="flex h-11 items-center justify-between gap-4">
            <div className="flex items-center gap-2" role="tablist" aria-label="Hero slides">
              {HERO_SLIDES.map((item, idx) => (
                <button
                  key={item.id}
                  type="button"
                  role="tab"
                  aria-selected={idx === activeIndex}
                  aria-label={`Show slide ${idx + 1}: ${item.eyebrow}`}
                  onClick={() => setActiveIndex(idx)}
                  className={`h-1 transition-all cursor-pointer ${
                    idx === activeIndex
                      ? "w-10 bg-[var(--color-brand-primary)]"
                      : "w-5 bg-white/45 hover:bg-white/75"
                  }`}
                />
              ))}
            </div>

            <div className="flex items-center gap-1.5">
              <button
                type="button"
                onClick={() =>
                  setActiveIndex((prev) => (prev - 1 + HERO_SLIDES.length) % HERO_SLIDES.length)
                }
                aria-label="Previous slide"
                className="flex h-7 w-8 items-center justify-center rounded-[2px] border border-white/30 bg-black/40 text-xs text-white transition-colors hover:bg-white hover:text-neutral-950 cursor-pointer"
              >
                ←
              </button>
              <button
                type="button"
                onClick={() => setActiveIndex((prev) => (prev + 1) % HERO_SLIDES.length)}
                aria-label="Next slide"
                className="flex h-7 w-8 items-center justify-center rounded-[2px] border border-white/30 bg-black/40 text-xs text-white transition-colors hover:bg-white hover:text-neutral-950 cursor-pointer"
              >
                →
              </button>
            </div>
          </Container>
        </div>
      </div>
    </section>
  );
}
