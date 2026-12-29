"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { Badge, Button, LoadingSection } from "@/components/ui";
import { adminLogout, fetchAdminMe, type AdminUser } from "@/lib/admin-api";

interface AdminNavItem {
  label: string;
  href: string;
  requiredPermissions?: string[];
}

const ADMIN_NAV: AdminNavItem[] = [
  { label: "Dashboard Overview", href: "/admin" },
  { label: "Sales Reports", href: "/admin/reports", requiredPermissions: ["reports.view"] },
  { label: "Products", href: "/admin/products", requiredPermissions: ["products.view"] },
  {
    label: "Categories & Brands",
    href: "/admin/catalog",
    requiredPermissions: ["categories.manage", "brands.manage"],
  },
  { label: "Inventory", href: "/admin/inventory", requiredPermissions: ["inventory.manage"] },
  { label: "Orders", href: "/admin/orders", requiredPermissions: ["orders.manage"] },
  { label: "Payments", href: "/admin/payments", requiredPermissions: ["payments.view"] },
  { label: "Customers", href: "/admin/customers", requiredPermissions: ["customers.view"] },
  { label: "Discounts & Coupons", href: "/admin/marketing", requiredPermissions: ["discounts.manage"] },
  { label: "Roles & Permissions", href: "/admin/permissions", requiredPermissions: ["roles.manage"] },
  { label: "Audit Logs", href: "/admin/audit-logs", requiredPermissions: ["audit_logs.view"] },
  { label: "Store Configuration", href: "/admin/settings", requiredPermissions: ["settings.manage"] },
];

export interface AdminShellProps {
  title: string;
  subtitle?: string;
  children: React.ReactNode | ((user: AdminUser) => React.ReactNode);
}

/**
 * RBAC-aware layout shell for the Administrator Portal.
 * Verifies `/api/v1/admin/auth/me` session on mount and redirects unauthorized visitors
 * to `/admin/login` while rendering only navigation modules permitted to the staff role.
 */
export function AdminShell({ title, subtitle, children }: AdminShellProps) {
  const pathname = usePathname();
  const router = useRouter();
  const [adminUser, setAdminUser] = useState<AdminUser | null>(null);
  const [checking, setChecking] = useState(true);

  useEffect(() => {
    let active = true;
    fetchAdminMe()
      .then((user) => {
        if (!active) return;
        if (!user || !user.is_admin) {
          router.replace("/admin/login");
          return;
        }
        setAdminUser(user);
      })
      .finally(() => {
        if (active) setChecking(false);
      });

    return () => {
      active = false;
    };
  }, [router]);

  const handleLogout = async () => {
    await adminLogout();
    router.replace("/admin/login");
  };

  if (checking || !adminUser) {
    return (
      <div className="min-h-screen bg-slate-50 p-10">
        <LoadingSection message="Verifying administrator privileges..." />
      </div>
    );
  }

  const visibleNav = ADMIN_NAV.filter((item) => {
    if (!item.requiredPermissions || item.requiredPermissions.length === 0) return true;
    return item.requiredPermissions.some((perm) => adminUser.permissions.includes(perm));
  });

  return (
    <div className="min-h-screen bg-slate-50 text-slate-900 lg:flex">
      <aside className="w-full shrink-0 border-b border-slate-200 bg-white text-slate-800 lg:w-64 lg:min-h-screen lg:border-r lg:border-b-0">
        <div className="border-b border-slate-200 px-5 py-4">
          <Link href="/admin" className="text-lg font-extrabold tracking-tight text-slate-950">
            ApexTrail <span className="text-[var(--color-brand-primary)]">Admin</span>
          </Link>
          <p className="mt-1 text-xs text-slate-500">
            {adminUser.name} ({adminUser.roles.join(", ")})
          </p>
        </div>

        <nav aria-label="Administrator navigation" className="space-y-1 p-3">
          {visibleNav.map((item) => {
            const active = pathname === item.href;
            return (
              <Link
                key={item.href}
                href={item.href}
                className={`block rounded-lg px-3 py-2 text-xs font-semibold transition ${
                  active
                    ? "bg-orange-50 text-[var(--color-brand-primary)]"
                    : "text-slate-600 hover:bg-slate-100 hover:text-slate-950"
                }`}
              >
                {item.label}
              </Link>
            );
          })}
        </nav>

        <div className="border-t border-slate-200 p-4 space-y-2">
          <Link
            href="/"
            className="block text-xs font-semibold text-slate-600 hover:text-[var(--color-brand-primary)]"
          >
            ← Return to Storefront
          </Link>
          <Button variant="outline" size="sm" fullWidth onClick={handleLogout}>
            Sign Out
          </Button>
        </div>
      </aside>

      <div className="flex-1">
        <header className="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">
          <div>
            <h1 className="text-xl font-extrabold tracking-tight">{title}</h1>
            {subtitle && <p className="text-xs text-slate-500">{subtitle}</p>}
          </div>
          <div className="flex flex-wrap items-center gap-2">
            {adminUser.roles.map((role) => (
              <Badge key={role} tone="neutral">
                {role}
              </Badge>
            ))}
          </div>
        </header>

        <main className="p-6">
          {typeof children === "function" ? children(adminUser) : children}
        </main>
      </div>
    </div>
  );
}
