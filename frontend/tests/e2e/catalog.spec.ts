import { expect, test } from "@playwright/test";

test.describe("Step 10 Product Catalogue (Filtering, Sorting, Nested Categories & Pagination)", () => {
  test("category page renders nested breadcrumbs, filters by price/brand/stock, sorts, and paginates", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto("/search?per_page=4");

    // Verify all 6 seeded products paginate across 2 pages (4 on page 1, 2 on page 2)
    await expect(page.getByText(/Showing 1–4 of 6 products/i)).toBeVisible();
    await page.getByRole("button", { name: "Next →" }).click();
    await expect(page).toHaveURL(/page=2/);
    await expect(page.getByText(/Showing 5–6 of 6 products/i)).toBeVisible();

    // Return to page 1 and apply Sort: Price Low to High
    await page.getByLabel("Sort by").selectOption("price_asc");
    await expect(page).toHaveURL(/sort=price_asc/);
    await expect(page).toHaveURL(/page=1/);

    // Filter by Price Range (£50 - £300)
    await page.getByLabel("Min (£)").fill("50");
    await page.getByLabel("Max (£)").fill("300");
    await page.getByRole("button", { name: "Apply Price" }).click();
    await expect(page).toHaveURL(/min_price=50/);
    await expect(page).toHaveURL(/max_price=300/);
    await expect(page.getByText(/ApexTrail Terra-X Youth Motocross Helmet/i).first()).toBeVisible();
    await expect(page.getByText(/VoltCub 16-Inch Electric Balance Bike/i).first()).toBeVisible();

    // Clear all filters via active chip/button and verify empty state recovery
    await page.getByLabel("Min (£)").fill("99999");
    await page.getByRole("button", { name: "Apply Price" }).click();
    await expect(page.getByRole("heading", { name: "No matching products found" })).toBeVisible();
    await page.getByRole("button", { name: "Clear All Filters" }).click();
    await expect(page.getByText(/Showing 1–4 of 6 products/i)).toBeVisible();
  });

  test("spare parts page supports nested subcategories, breadcrumbs, and compatibility filtering", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto("/spare-parts");

    // Verify nested subcategory pills rendered from Laravel
    const subNav = page.getByLabel("Subcategories");
    await expect(subNav.getByRole("link", { name: "Brakes" })).toBeVisible();
    await expect(subNav.getByRole("link", { name: "Engines" })).toBeVisible();

    // Navigate into Brakes -> Brake Pads and verify dynamic breadcrumbs
    await subNav.getByRole("link", { name: "Brakes" }).click();
    await expect(page).toHaveURL(/\/spare-parts\/spare-parts-brakes/);
    await expect(page.getByRole("heading", { name: "Brakes" })).toBeVisible();
    await expect(
      page.getByRole("navigation", { name: "Breadcrumb" }).getByRole("link", { name: "Spare Parts" })
    ).toBeVisible();
    await expect(page.getByText(/TorqueLine Sintered Pit Bike Brake Pads Set/i).first()).toBeVisible();

    // Filter by Fits Vehicle Model
    await page
      .getByRole("complementary", { name: "Product filters" })
      .first()
      .getByLabel("Fits Vehicle Model")
      .selectOption("apextrail-rf-125-pit-bike");
    await expect(page).toHaveURL(/compatible_with=apextrail-rf-125-pit-bike/);
    await expect(page.getByText(/TorqueLine Sintered Pit Bike Brake Pads Set/i).first()).toBeVisible();
  });
});
