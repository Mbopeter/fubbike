"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Button } from "@/components/ui/Button";
import { subscribeNewsletter } from "@/lib/commerce-api";
import { Container } from "./Container";

/**
 * Responsive multi-column commercial site footer containing department links,
 * customer service pathways, legal links, and live newsletter subscription.
 */
export function SiteFooter() {
  const [email, setEmail] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [feedback, setFeedback] = useState<{ tone: "success" | "error"; text: string } | null>(null);

  const handleSubscribe = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!email.trim()) return;
    setSubmitting(true);
    setFeedback(null);
    try {
      const res = await subscribeNewsletter(email.trim(), "footer");
      setFeedback({ tone: "success", text: res.message });
      setEmail("");
    } catch (err) {
      setFeedback({
        tone: "error",
        text: err instanceof Error ? err.message : "Unable to subscribe right now. Please try again.",
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <footer className="mt-auto border-t border-[var(--color-border)] bg-[#f7f7f7] text-neutral-600">
      <Container className="py-12">
        <div className="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
          {/* Column 1: Brand & Contact */}
          <div className="space-y-3">
            <div className="flex items-center gap-2">
              <span className="inline-flex h-7 w-7 items-center justify-center rounded-[2px] bg-[var(--color-brand-primary)] text-xs font-extrabold text-white">
                A
              </span>
              <span className="text-lg font-extrabold text-neutral-950">ApexTrail</span>
            </div>
            <p className="text-sm leading-relaxed text-neutral-600">
              Specialist UK supplier of off-road pit bikes, quad bikes, electric balance rides,
              protective safety gear, and genuine replacement spare parts.
            </p>
            <p className="text-xs text-neutral-500">
              Rider Helpline: +44 (0) 1664 568100
              <br />
              Support Email: support@apextrail.co.uk
            </p>
          </div>

          {/* Column 2: Shop Categories */}
          <div>
            <h3 className="text-sm font-bold uppercase tracking-wider text-neutral-900">
              Shop Departments
            </h3>
            <ul className="mt-3 space-y-2 text-sm">
              <li>
                <Link href="/categories/dirt-and-pit-bikes" className="hover:text-[var(--color-brand-primary)]">
                  Dirt & Pit Bikes
                </Link>
              </li>
              <li>
                <Link href="/categories/quad-bikes" className="hover:text-[var(--color-brand-primary)]">
                  Quad Bikes
                </Link>
              </li>
              <li>
                <Link href="/categories/electric-bikes" className="hover:text-[var(--color-brand-primary)]">
                  Electric Bikes
                </Link>
              </li>
              <li>
                <Link href="/spare-parts" className="hover:text-[var(--color-brand-primary)]">
                  Spare Parts Directory
                </Link>
              </li>
              <li>
                <Link href="/warehouse-deals" className="hover:text-[var(--color-brand-primary)]">
                  Warehouse Deals
                </Link>
              </li>
            </ul>
          </div>

          {/* Column 3: Customer Support */}
          <div>
            <h3 className="text-sm font-bold uppercase tracking-wider text-neutral-900">
              Customer Support
            </h3>
            <ul className="mt-3 space-y-2 text-sm">
              <li>
                <Link href="/delivery" className="hover:text-[var(--color-brand-primary)]">
                  Delivery & Freight Info
                </Link>
              </li>
              <li>
                <Link href="/warranty" className="hover:text-[var(--color-brand-primary)]">
                  Warranty & Returns
                </Link>
              </li>
              <li>
                <Link href="/support" className="hover:text-[var(--color-brand-primary)]">
                  Technical & Assembly Guides
                </Link>
              </li>
              <li>
                <Link href="/orders/track" className="hover:text-[var(--color-brand-primary)]">
                  Track Your Order
                </Link>
              </li>
              <li>
                <Link href="/account" className="hover:text-[var(--color-brand-primary)]">
                  My Account & Orders
                </Link>
              </li>
            </ul>
          </div>

          {/* Column 4: Newsletter */}
          <div>
            <h3 className="text-sm font-bold uppercase tracking-wider text-neutral-900">
              Pit-Lane Updates
            </h3>
            <p className="mt-3 text-xs leading-relaxed text-neutral-600">
              Receive stock alerts on new arrivals, OEM parts restocks, and seasonal clearance offers.
            </p>
            <form onSubmit={handleSubscribe} className="mt-3 flex flex-col gap-2">
              <label htmlFor="footer-newsletter-email" className="sr-only">
                Email address
              </label>
              <input
                id="footer-newsletter-email"
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="you@example.com"
                className="h-10 rounded-[2px] border border-neutral-300 bg-white px-3 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-[var(--color-brand-primary)]"
              />
              <Button type="submit" size="sm" fullWidth isLoading={submitting}>
                Subscribe
              </Button>
            </form>
            {feedback && (
              <p
                role="status"
                className={`mt-2 text-xs font-medium ${
                  feedback.tone === "success" ? "text-emerald-700" : "text-red-700"
                }`}
              >
                {feedback.text}
              </p>
            )}
          </div>
        </div>

        <div className="mt-10 flex flex-col items-center justify-between gap-4 border-t border-neutral-200 pt-6 text-xs text-neutral-500 sm:flex-row">
          <p>© 2026 ApexTrail Ltd. All rights reserved.</p>
          <div className="flex flex-wrap items-center gap-4">
            <Link href="/terms" className="hover:text-neutral-900">
              Terms & Conditions
            </Link>
            <Link href="/privacy" className="hover:text-neutral-900">
              Privacy Policy
            </Link>
            <span>Encrypted Checkout · GBP (£)</span>
          </div>
        </div>
      </Container>
    </footer>
  );
}
