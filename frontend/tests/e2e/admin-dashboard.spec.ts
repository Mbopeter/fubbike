import { expect, test } from "@playwright/test";

test.describe("Step 14: Admin Dashboard & RBAC Security", () => {
  test("redirects unauthenticated visitors, rejects customers on admin login, and renders full admin portal for Super Admin", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 800 });

    // 1. Unauthenticated access to /admin redirects to /admin/login
    await page.goto("/admin");
    await expect(page).toHaveURL(/\/admin\/login$/);
    await expect(page.getByRole("heading", { name: "Administrator Sign In" })).toBeVisible({
      timeout: 10000,
    });

    // 2. Customer account is denied at admin login
    await page.getByLabel("Admin Email").fill("dev-rider@apextrail.example");
    await page.getByLabel("Password").fill("DevRiderPass!2026");
    await page.getByRole("button", { name: "Sign In to Admin Portal" }).click();
    await expect(page.getByText("Access Denied")).toBeVisible({ timeout: 10000 });

    // 3. Super Admin signs in cleanly and views KPI Overview
    await page.getByLabel("Admin Email").fill("dev-admin@apextrail.example");
    await page.getByLabel("Password").fill("DevAdminPass!2026");
    await page.getByRole("button", { name: "Sign In to Admin Portal" }).click();
    await expect(page).toHaveURL(/\/admin$/);
    await expect(page.getByRole("heading", { name: "Dashboard Overview" })).toBeVisible({
      timeout: 15000,
    });
    await expect(page.getByText("Settled Revenue")).toBeVisible();

    // 4. Verify core management routes render cleanly with live data
    const adminRoutes: Array<{ path: string; heading: string }> = [
      { path: "/admin/reports", heading: "Sales Reports" },
      { path: "/admin/products", heading: "Product Management" },
      { path: "/admin/catalog", heading: "Categories & Brands" },
      { path: "/admin/inventory", heading: "Inventory Management" },
      { path: "/admin/orders", heading: "Order Management" },
      { path: "/admin/payments", heading: "Payment Records" },
      { path: "/admin/customers", heading: "Customer Management" },
      { path: "/admin/marketing", heading: "Discounts & Coupons" },
      { path: "/admin/permissions", heading: "User Permissions & RBAC" },
      { path: "/admin/audit-logs", heading: "Security Audit Logs" },
      { path: "/admin/settings", heading: "Store Configuration" },
    ];

    for (const route of adminRoutes) {
      await page.goto(route.path);
      await expect(page.getByRole("heading", { name: route.heading })).toBeVisible({
        timeout: 15000,
      });
    }
  });
});
