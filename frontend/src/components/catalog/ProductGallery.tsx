"use client";

import React, { useState } from "react";
import Image from "next/image";
import { Modal } from "@/components/ui";
import { cn } from "@/lib/format";

export interface GalleryImageItem {
  id: number | string;
  src: string;
  alt: string;
  variantId?: number | null;
}

export interface ProductGalleryProps {
  images: GalleryImageItem[];
  productName: string;
}

/**
 * Interactive product image gallery supporting thumbnail selection,
 * keyboard/arrow cycling, and an accessible zoom lightbox modal.
 */
export function ProductGallery({ images, productName }: ProductGalleryProps) {
  const [selectedIndex, setSelectedIndex] = useState(0);
  const [zoomOpen, setZoomOpen] = useState(false);

  const safeImages = images.length > 0 ? images : [{ id: "fallback", src: "/images/catalog/pit-bike.jpg", alt: productName }];
  const currentIndex = selectedIndex < safeImages.length ? selectedIndex : 0;
  const activeImage = safeImages[currentIndex];

  return (
    <div className="space-y-3">
      {/* Main Image Stage */}
      <div className="relative aspect-[4/3] w-full overflow-hidden rounded-[2px] border border-[var(--color-border)] bg-[#f7f7f7]">
        <Image
          src={activeImage.src}
          alt={activeImage.alt}
          fill
          sizes="(max-width: 1024px) 100vw, 50vw"
          unoptimized
          priority
          className="object-cover"
        />

        <button
          type="button"
          onClick={() => setZoomOpen(true)}
          aria-label="Zoom product image"
          className="absolute right-3 bottom-3 rounded-[2px] border border-neutral-300 bg-white/95 px-3 py-1.5 text-xs font-semibold text-neutral-900 hover:bg-white cursor-pointer"
        >
          Zoom Image
        </button>

        {safeImages.length > 1 && (
          <>
            <button
              type="button"
              aria-label="Previous image"
              onClick={() =>
                setSelectedIndex((currentIndex - 1 + safeImages.length) % safeImages.length)
              }
              className="absolute top-1/2 left-3 -translate-y-1/2 rounded-[2px] border border-neutral-300 bg-white/95 px-2.5 py-1.5 text-xs font-bold text-neutral-900 hover:bg-white cursor-pointer"
            >
              ←
            </button>
            <button
              type="button"
              aria-label="Next image"
              onClick={() => setSelectedIndex((currentIndex + 1) % safeImages.length)}
              className="absolute top-1/2 right-3 -translate-y-1/2 rounded-[2px] border border-neutral-300 bg-white/95 px-2.5 py-1.5 text-xs font-bold text-neutral-900 hover:bg-white cursor-pointer"
            >
              →
            </button>
          </>
        )}
      </div>

      {/* Thumbnail Strip */}
      {safeImages.length > 1 && (
        <div className="grid grid-cols-4 gap-2.5 sm:grid-cols-5" role="list" aria-label="Product gallery thumbnails">
          {safeImages.map((img, idx) => (
            <button
              key={img.id}
              type="button"
              aria-label={`View image ${idx + 1}`}
              aria-current={idx === currentIndex ? "true" : undefined}
              onClick={() => setSelectedIndex(idx)}
              className={cn(
                "relative aspect-[4/3] overflow-hidden rounded-[2px] border-2 bg-[#f7f7f7] transition cursor-pointer",
                idx === currentIndex
                  ? "border-[var(--color-brand-primary)]"
                  : "border-transparent opacity-75 hover:opacity-100"
              )}
            >
              <Image
                src={img.src}
                alt={img.alt}
                fill
                sizes="120px"
                unoptimized
                className="object-cover"
              />
            </button>
          ))}
        </div>
      )}

      {/* Zoom Lightbox Modal */}
      <Modal
        isOpen={zoomOpen}
        onClose={() => setZoomOpen(false)}
        title={productName}
        size="lg"
      >
        <div className="relative aspect-[4/3] w-full overflow-hidden rounded-xl bg-slate-100">
          <Image
            src={activeImage.src}
            alt={activeImage.alt}
            fill
            sizes="90vw"
            unoptimized
            className="object-contain"
          />
        </div>
      </Modal>
    </div>
  );
}
