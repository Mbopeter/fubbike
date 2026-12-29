"use client";

import React, { useId } from "react";
import { cn } from "@/lib/format";

export interface InputProps extends React.InputHTMLAttributes<HTMLInputElement> {
  /** Visible field label bound via htmlFor for screen reader and click support. */
  label?: string;
  /** Validation error message; switches border and aria-invalid state automatically. */
  error?: string;
  /** Optional guidance text displayed beneath the input when no error is present. */
  helperText?: string;
  /** Optional leading icon or prefix text inside the input wrapper. */
  leftAddon?: React.ReactNode;
}

/**
 * Standardized form input with accessible label, helper text, and error messaging.
 */
export function Input({
  label,
  error,
  helperText,
  leftAddon,
  id,
  required,
  className,
  ...props
}: InputProps) {
  const generatedId = useId();
  const inputId = id ?? generatedId;
  const feedbackId = `${inputId}-feedback`;

  return (
    <div className="w-full space-y-1.5">
      {label && (
        <label
          htmlFor={inputId}
          className="block text-sm font-medium text-[var(--color-foreground)]"
        >
          {label}
          {required && (
            <span className="ml-1 text-[var(--color-danger)]" aria-hidden="true">
              *
            </span>
          )}
        </label>
      )}

      <div className="relative flex items-center">
        {leftAddon && (
          <span className="pointer-events-none absolute left-3 text-[var(--color-ink-muted)]">
            {leftAddon}
          </span>
        )}
        <input
          id={inputId}
          required={required}
          aria-invalid={error ? true : undefined}
          aria-describedby={error || helperText ? feedbackId : undefined}
          className={cn(
            "h-11 w-full rounded-[2px] border bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-foreground)] placeholder:text-[var(--color-ink-muted)] transition-colors",
            leftAddon ? "pl-10" : "",
            error
              ? "border-[var(--color-danger)] focus:border-[var(--color-danger)]"
              : "border-[var(--color-border-strong)] hover:border-neutral-400 focus:border-[var(--color-brand-primary)]",
            "disabled:cursor-not-allowed disabled:bg-[var(--color-surface-muted)] disabled:opacity-70",
            className
          )}
          {...props}
        />
      </div>

      {error ? (
        <p id={feedbackId} role="alert" className="text-xs font-medium text-[var(--color-danger)]">
          {error}
        </p>
      ) : (
        helperText && (
          <p id={feedbackId} className="text-xs text-[var(--color-ink-muted)]">
            {helperText}
          </p>
        )
      )}
    </div>
  );
}
