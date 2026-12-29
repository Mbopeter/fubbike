"use client";

import React, { useState } from "react";
import Link from "next/link";
import { cn } from "@/lib/format";
import type { NavCategoryItem } from "@/types/design-system";
import { Container } from "./Container";

export interface MegaMenuProps {
  items: NavCategoryItem[];
}

/**
 * Desktop horizontal navigation bar with accessible hover/focus/click multi-column
 * mega menu supporting 2-level vehicle departments and 3-level spare-parts nesting.
 */
export function MegaMenu({ items }: MegaMenuProps) {
  const [openId, setOpenId] = useState<string | null>(null);

  const activeItem = items.find((item) => item.id === openId && item.children && item.children.length > 0);

  return (
    <nav
      aria-label="Primary categories"
      className="relative hidden border-t border-[var(--color-border)] bg-white lg:block"
      onMouseLeave={() => setOpenId(null)}
    >
      <Container>
        <ul className="flex items-center gap-1 overflow-x-auto">
          {items.map((item) => {
            const hasChildren = Boolean(item.children && item.children.length > 0);
            const isOpen = openId === item.id;

            return (
              <li
                key={item.id}
                onMouseEnter={() => setOpenId(hasChildren ? item.id : null)}
                className="shrink-0"
              >
                <Link
                  href={item.href}
                  onFocus={() => setOpenId(hasChildren ? item.id : null)}
                  aria-expanded={hasChildren ? isOpen : undefined}
                  className={cn(
                    "inline-flex h-11 items-center gap-1 px-3 text-sm font-medium whitespace-nowrap transition-colors",
                    isOpen
                      ? "bg-orange-50 text-[var(--color-brand-primary)]"
                      : "text-slate-700 hover:bg-slate-50 hover:text-[var(--color-brand-primary)]",
                    item.slug === "sale" && "font-semibold text-[var(--color-brand-primary)]"
                  )}
                >
                  <span>{item.name}</span>
                  {hasChildren && (
                    <span aria-hidden="true" className="text-[10px] opacity-75">
                      ▼
                    </span>
                  )}
                </Link>
              </li>
            );
          })}
        </ul>
      </Container>

      {/* Multi-column Mega Menu Panel */}
      {activeItem && activeItem.children && (
        <div
          className="absolute right-0 left-0 z-40 border-b border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-foreground)] shadow-xl"
          onKeyDown={(e) => {
            if (e.key === "Escape") {
              setOpenId(null);
            }
          }}
        >
          <Container className="py-6">
            <div className="mb-4 flex items-center justify-between border-b border-[var(--color-border)] pb-3">
              <div>
                <p className="text-base font-bold text-[var(--color-foreground)]">
                  {activeItem.name}
                </p>
                <p className="text-xs text-[var(--color-ink-muted)]">
                  Browse departments and compatible parts
                </p>
              </div>
              <Link
                href={activeItem.href}
                onClick={() => setOpenId(null)}
                className="text-sm font-semibold text-[var(--color-brand-primary)] hover:underline"
              >
                View All {activeItem.name} →
              </Link>
            </div>

            <div className="grid grid-cols-2 gap-6 xl:grid-cols-5">
              {activeItem.children.map((group) => (
                <div key={group.id} className="space-y-2">
                  <Link
                    href={group.href}
                    onClick={() => setOpenId(null)}
                    className="block text-sm font-bold text-[var(--color-foreground)] hover:text-[var(--color-brand-primary)]"
                  >
                    {group.name}
                  </Link>
                  {group.children && group.children.length > 0 && (
                    <ul className="space-y-1.5">
                      {group.children.map((leaf) => (
                        <li key={leaf.id}>
                          <Link
                            href={leaf.href}
                            onClick={() => setOpenId(null)}
                            className="block text-xs text-[var(--color-ink-secondary)] hover:text-[var(--color-brand-primary)] hover:underline"
                          >
                            {leaf.name}
                          </Link>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              ))}
            </div>
          </Container>
        </div>
      )}
    </nav>
  );
}
