import React from "react";
import { cn } from "@/lib/format";

export interface ContainerProps {
  children: React.ReactNode;
  size?: "md" | "lg" | "full";
  className?: string;
}

const MAX_WIDTHS = {
  md: "max-w-5xl",
  lg: "max-w-7xl",
  full: "max-w-full",
};

/**
 * Responsive layout container enforcing consistent horizontal gutters across
 * mobile (`px-4`), tablet (`sm:px-6`), and desktop (`lg:px-8`) viewports.
 */
export function Container({ children, size = "lg", className }: ContainerProps) {
  return (
    <div className={cn("mx-auto w-full px-4 sm:px-6 lg:px-8", MAX_WIDTHS[size], className)}>
      {children}
    </div>
  );
}
