"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Container } from "./Container";

export interface AnnouncementBarProps {
  message?: string;
  ctaLabel?: string;
  ctaHref?: string;
  dismissible?: boolean;
}

/**
 * Top promotional and dispatch notice bar inspired by powersports retail headers.
 */
export function AnnouncementBar({
  message = "Fast UK Dispatch on In-Stock Off-Road Bikes, Quads & Genuine Spare Parts",
  ctaLabel = "Browse Warehouse Deals",
  ctaHref = "/warehouse-deals",
  dismissible = true,
}: AnnouncementBarProps) {
  const [dismissed, setDismissed] = useState(false);

  if (dismissed) {
    return null;
  }

  return (
    <div className="border-b border-orange-200/80 bg-[var(--color-brand-primary-soft)] text-slate-800">
      <Container className="flex min-h-9 items-center justify-between gap-4 py-1.5 text-xs font-medium sm:text-sm">
        <div className="flex flex-1 flex-wrap items-center justify-center gap-x-2 gap-y-0.5 text-center">
          <span>{message}</span>
          {ctaLabel && ctaHref && (
            <Link
              href={ctaHref}
              className="font-semibold text-[var(--color-brand-primary)] underline decoration-orange-400 underline-offset-2 hover:text-[var(--color-brand-primary-hover)]"
            >
              {ctaLabel}
            </Link>
          )}
        </div>

        {dismissible && (
          <button
            type="button"
            onClick={() => setDismissed(true)}
            aria-label="Dismiss announcement"
            className="rounded p-1 text-slate-500 hover:bg-orange-100 hover:text-slate-900 cursor-pointer"
          >
            <span aria-hidden="true">✕</span>
          </button>
        )}
      </Container>
    </div>
  );
}
