/**
 * Shared formatting and class-name utilities for the ApexTrail frontend.
 */

/**
 * Joins conditional CSS class names cleanly without external runtime overhead.
 */
export function cn(...classes: Array<string | false | null | undefined>): string {
  return classes.filter(Boolean).join(" ");
}

/**
 * Formats a numeric or decimal string value into UK Pounds Sterling (`£123.45`).
 * Accepts backend DECIMAL strings directly to avoid floating-point drift where possible.
 */
export function formatGbp(amount: string | number): string {
  const numeric = typeof amount === "string" ? Number.parseFloat(amount) : amount;
  if (Number.isNaN(numeric)) {
    return "£0.00";
  }

  return new Intl.NumberFormat("en-GB", {
    style: "currency",
    currency: "GBP",
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(numeric);
}
