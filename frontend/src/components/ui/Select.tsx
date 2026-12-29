"use client";

import React, { useId } from "react";
import { cn } from "@/lib/format";

export interface SelectOption {
  value: string;
  label: string;
  disabled?: boolean;
}

export interface SelectProps extends React.SelectHTMLAttributes<HTMLSelectElement> {
  label?: string;
  options: SelectOption[];
  placeholder?: string;
  error?: string;
  helperText?: string;
}

/**
 * Accessible select control aligned with the Input component's sizing and error states.
 */
export function Select({
  label,
  options,
  placeholder,
  error,
  helperText,
  id,
  required,
  className,
  ...props
}: SelectProps) {
  const generatedId = useId();
  const selectId = id ?? generatedId;
  const feedbackId = `${selectId}-feedback`;

  return (
    <div className="w-full space-y-1.5">
      {label && (
        <label
          htmlFor={selectId}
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

      <select
        id={selectId}
        required={required}
        aria-invalid={error ? true : undefined}
        aria-describedby={error || helperText ? feedbackId : undefined}
        className={cn(
          "h-11 w-full rounded-lg border bg-[var(--color-surface)] px-3.5 text-sm text-[var(--color-foreground)] transition-colors",
          error
            ? "border-[var(--color-danger)]"
            : "border-[var(--color-border-strong)] hover:border-slate-400",
          "disabled:cursor-not-allowed disabled:bg-[var(--color-surface-muted)]",
          className
        )}
        {...props}
      >
        {placeholder && (
          <option value="" disabled>
            {placeholder}
          </option>
        )}
        {options.map((opt) => (
          <option key={opt.value} value={opt.value} disabled={opt.disabled}>
            {opt.label}
          </option>
        ))}
      </select>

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
