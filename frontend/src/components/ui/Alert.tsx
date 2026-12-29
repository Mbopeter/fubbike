import React from "react";
import { cn } from "@/lib/format";
import { Button } from "./Button";

export type AlertTone = "info" | "success" | "warning" | "error";

export interface AlertProps {
  tone?: AlertTone;
  title?: string;
  children: React.ReactNode;
  onDismiss?: () => void;
  className?: string;
}

const ALERT_STYLES: Record<AlertTone, string> = {
  info: "border-sky-200 bg-[var(--color-info-bg)] text-sky-900",
  success: "border-emerald-200 bg-[var(--color-success-bg)] text-emerald-900",
  warning: "border-amber-200 bg-[var(--color-warning-bg)] text-amber-900",
  error: "border-red-200 bg-[var(--color-danger-bg)] text-red-900",
};

/**
 * Accessible inline notification and error banner.
 */
export function Alert({ tone = "info", title, children, onDismiss, className }: AlertProps) {
  return (
    <div
      role={tone === "error" ? "alert" : "status"}
      className={cn(
        "flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm",
        ALERT_STYLES[tone],
        className
      )}
    >
      <div className="space-y-0.5">
        {title && <p className="font-semibold">{title}</p>}
        <div className="leading-relaxed opacity-95">{children}</div>
      </div>

      {onDismiss && (
        <button
          type="button"
          onClick={onDismiss}
          aria-label="Dismiss notification"
          className="rounded-md p-1 opacity-70 transition hover:opacity-100 cursor-pointer"
        >
          <span aria-hidden="true">✕</span>
        </button>
      )}
    </div>
  );
}

export interface ErrorMessageProps {
  title?: string;
  message: string;
  onRetry?: () => void;
}

/**
 * Reusable empty/failure state card with optional retry action for failed API requests.
 */
export function ErrorMessage({
  title = "Unable to load content",
  message,
  onRetry,
}: ErrorMessageProps) {
  return (
    <div
      role="alert"
      className="flex flex-col items-center justify-center gap-3 rounded-xl border border-red-200 bg-[var(--color-danger-bg)] px-6 py-10 text-center"
    >
      <h3 className="text-base font-semibold text-red-900">{title}</h3>
      <p className="max-w-md text-sm text-red-800">{message}</p>
      {onRetry && (
        <Button variant="outline" size="sm" onClick={onRetry}>
          Try Again
        </Button>
      )}
    </div>
  );
}
