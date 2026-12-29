import React from "react";
import { cn } from "@/lib/format";

export type BadgeTone =
  | "sale"
  | "stock"
  | "low-stock"
  | "preorder"
  | "out-of-stock"
  | "deal"
  | "neutral";

export interface BadgeProps {
  tone?: BadgeTone;
  children: React.ReactNode;
  className?: string;
}

const TONE_CLASSES: Record<BadgeTone, string> = {
  sale: "bg-red-600 text-white",
  stock: "bg-emerald-50 text-emerald-800 border border-emerald-200",
  "low-stock": "bg-amber-50 text-amber-800 border border-amber-200",
  preorder: "bg-sky-50 text-sky-800 border border-sky-200",
  "out-of-stock": "bg-slate-100 text-slate-600 border border-slate-200",
  deal: "bg-[var(--color-brand-primary)] text-white",
  neutral: "bg-slate-100 text-slate-800 border border-slate-200",
};

/**
 * Compact semantic status pill used across product cards, order tables, and stock badges.
 */
export function Badge({ tone = "neutral", children, className }: BadgeProps) {
  return (
    <span
      className={cn(
        "inline-flex items-center rounded-[2px] px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide leading-4",
        TONE_CLASSES[tone],
        className
      )}
    >
      {children}
    </span>
  );
}
