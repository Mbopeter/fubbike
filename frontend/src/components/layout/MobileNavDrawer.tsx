"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Drawer } from "@/components/ui/Drawer";
import type { NavCategoryItem } from "@/types/design-system";

export interface MobileNavDrawerProps {
  isOpen: boolean;
  onClose: () => void;
  items: NavCategoryItem[];
}

/**
 * Touch-friendly accordion navigation drawer for mobile and tablet viewports (`< lg`),
 * supporting nested spare-parts exploration.
 */
export function MobileNavDrawer({ isOpen, onClose, items }: MobileNavDrawerProps) {
  const [expandedId, setExpandedId] = useState<string | null>(null);

  return (
    <Drawer isOpen={isOpen} onClose={onClose} title="Browse ApexTrail" side="left">
      <nav aria-label="Mobile navigation" className="space-y-1">
        {items.map((item) => {
          const hasChildren = Boolean(item.children && item.children.length > 0);
          const isExpanded = expandedId === item.id;

          return (
            <div key={item.id} className="border-b border-[var(--color-border)] pb-1">
              <div className="flex min-h-11 items-center justify-between gap-2">
                <Link
                  href={item.href}
                  onClick={onClose}
                  className="flex-1 py-2 text-sm font-semibold text-[var(--color-foreground)] hover:text-[var(--color-brand-primary)]"
                >
                  {item.name}
                </Link>

                {hasChildren && (
                  <button
                    type="button"
                    aria-expanded={isExpanded}
                    aria-label={`Toggle ${item.name} subcategories`}
                    onClick={() => setExpandedId(isExpanded ? null : item.id)}
                    className="flex h-9 w-9 items-center justify-center rounded-md text-xs text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-muted)] cursor-pointer"
                  >
                    {isExpanded ? "−" : "+"}
                  </button>
                )}
              </div>

              {hasChildren && isExpanded && item.children && (
                <div className="space-y-2 pb-2 pl-3">
                  {item.children.map((sub) => (
                    <div key={sub.id} className="space-y-1">
                      <Link
                        href={sub.href}
                        onClick={onClose}
                        className="block py-1 text-sm font-medium text-[var(--color-ink-secondary)] hover:text-[var(--color-brand-primary)]"
                      >
                        {sub.name}
                      </Link>
                      {sub.children && sub.children.length > 0 && (
                        <ul className="space-y-1 border-l border-[var(--color-border)] pl-3">
                          {sub.children.map((leaf) => (
                            <li key={leaf.id}>
                              <Link
                                href={leaf.href}
                                onClick={onClose}
                                className="block py-0.5 text-xs text-[var(--color-ink-muted)] hover:text-[var(--color-brand-primary)]"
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
              )}
            </div>
          );
        })}

        <div className="pt-4 space-y-2">
          <Link
            href="/account"
            onClick={onClose}
            className="flex h-11 items-center rounded-lg bg-[var(--color-surface-muted)] px-3 text-sm font-semibold text-[var(--color-foreground)]"
          >
            Customer Account
          </Link>
          <Link
            href="/orders/track"
            onClick={onClose}
            className="flex h-11 items-center rounded-lg bg-[var(--color-surface-muted)] px-3 text-sm font-semibold text-[var(--color-foreground)]"
          >
            Track Order
          </Link>
        </div>
      </nav>
    </Drawer>
  );
}
