import React from "react";
import { cn } from "@/lib/format";

export interface SpinnerProps {
  size?: "sm" | "md" | "lg";
  label?: string;
  className?: string;
}

const SPINNER_SIZES = {
  sm: "h-4 w-4",
  md: "h-6 w-6",
  lg: "h-9 w-9",
};

/**
 * Accessible animated loading indicator with screen-reader fallback text.
 */
export function Spinner({ size = "md", label = "Loading...", className }: SpinnerProps) {
  return (
    <span role="status" aria-live="polite" className="inline-flex items-center justify-center">
      <svg
        className={cn("animate-spin text-[var(--color-brand-primary)]", SPINNER_SIZES[size], className)}
        viewBox="0 0 24 24"
        fill="none"
        aria-hidden="true"
      >
        <circle
          className="opacity-25"
          cx="12"
          cy="12"
          r="10"
          stroke="currentColor"
          strokeWidth="4"
        />
        <path
          className="opacity-90"
          fill="currentColor"
          d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
        />
      </svg>
      <span className="sr-only">{label}</span>
    </span>
  );
}

/**
 * Centered section loading indicator for asynchronous catalog or account panels.
 */
export function LoadingSection({ message = "Loading data..." }: { message?: string }) {
  return (
    <div className="flex flex-col items-center justify-center gap-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-6 py-12 text-center">
      <Spinner size="lg" label={message} />
      <p className="text-sm font-medium text-[var(--color-ink-muted)]">{message}</p>
    </div>
  );
}
