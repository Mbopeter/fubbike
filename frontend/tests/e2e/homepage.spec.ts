import { expect, test } from "@playwright/test";

test.describe("Step 9 Homepage Reconstruction (Live Laravel API Integration)", () => {
  test("renders live API categories, featured products, best sellers, offers, and brands on desktop", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto("/");

    // Verify API-hydrated storefront sections
    await expect(page.getByRole("heading", { name: "Shop by Department" })).toBeVisible({ timeout: 15000 });
    await expect(page.getByRole("heading", { name: "Featured Machines & Rides" })).toBeVisible({ timeout: 15000 });
    await expect(page.getByRole("heading", { name: "Best Sellers" })).toBeVisible({ timeout: 15000 });
    await expect(page.getByRole("heading", { name: "Special Offers & Warehouse Deals" })).toBeVisible({ timeout: 15000 });
    await expect(page.getByRole("heading", { name: "Featured Brands" })).toBeVisible({ timeout: 15000 });

    // Verify seeded Laravel data rendered dynamically (not hardcoded empty states)
    await expect(
      page.getByRole("link", { name: /ApexTrail RF-125 4-Stroke Pit Bike/i }).first()
    ).toBeVisible();
    await expect(
      page.getByRole("link", { name: /TorqueLine 1000W Electric Mini Quad/i }).first()
    ).toBeVisible();

    // Hero Carousel interaction
    await page.getByRole("button", { name: "Next slide" }).click();
    await expect(
      page.getByRole("heading", { name: /3-Stage Speed Limiters/i })
    ).toBeVisible();

    // Mega menu hover shows nested Spare Parts subcategories
    await page.getByRole("navigation", { name: "Primary categories" }).getByRole("link", { name: /Spare Parts/i }).hover();
    await expect(page.getByRole("link", { name: "Brake Pads", exact: true })).toBeVisible();
    await page.mouse.move(0, 0);

    // Add to Cart opens Mini-Cart Drawer with live item count & subtotal
    const addButtons = page.getByRole("button", { name: "Add to Cart" });
    await addButtons.first().click();
    await expect(page.getByRole("dialog", { name: /Shopping Basket \(1\)/i })).toBeVisible();
    await page.keyboard.press("Escape");

    // Search submission navigates to /search and fetches matching results
    const searchInput = page.locator("#site-search-input").first();
    await searchInput.fill("RF-125");
    await searchInput.press("Enter");
    await expect(page).toHaveURL(/\/search\?q=RF-125/);
    await expect(page.getByText(/ApexTrail RF-125 4-Stroke Pit Bike/i).first()).toBeVisible();
  });

  test("supports responsive mobile navigation drawer without horizontal overflow", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto("/");

    await expect(page.getByRole("heading", { name: "Shop by Department" })).toBeVisible();

    // Verify no unintended horizontal overflow on mobile viewport
    const hasOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth + 1
    );
    expect(hasOverflow).toBe(false);

    // Open and close mobile navigation drawer
    await page.getByRole("button", { name: "Open navigation menu" }).click();
    const drawer = page.getByRole("dialog", { name: "Browse ApexTrail" });
    await expect(drawer).toBeVisible();
    await drawer.getByRole("button", { name: "Close panel" }).click();
    await expect(drawer).toBeHidden();
  });

  test("primary storefront links resolve cleanly without 404 errors", async ({ page }) => {
    const routesToVerify = [
      "/categories/dirt-and-pit-bikes",
      "/spare-parts",
      "/brands",
      "/products/apextrail-rf-125-pit-bike",
      "/warehouse-deals",
      "/sale",
      "/gift-cards",
      "/cart",
      "/account",
      "/delivery",
      "/warranty",
      "/support",
    ];

    for (const route of routesToVerify) {
      const response = await page.goto(route, { waitUntil: "networkidle" });
      expect(response?.status(), `Route ${route} failed`).toBeLessThan(400);
    }
  });
});
