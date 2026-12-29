import { expect, test } from "@playwright/test";

test.describe("Step 11 Product Detail Pages", () => {
  test("loads product dynamically by slug and ID with gallery, specs, quantity validation, cart, wishlist, and related items", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto("/products/apextrail-rf-125-pit-bike");

    // Verify dynamic product details, price, discount, specs, suitability, and related products
    await expect(
      page.getByRole("heading", { name: /ApexTrail RF-125 4-Stroke Pit Bike/i })
    ).toBeVisible({ timeout: 15000 });
    await expect(page.getByText("£729.00")).toBeVisible();
    await expect(page.getByText("Save 9%")).toBeVisible();
    await expect(page.getByText(/Technical Specifications/i)).toBeVisible();
    await expect(page.getByText(/Rider Sizing & Suitability/i)).toBeVisible();
    await expect(page.getByRole("heading", { name: "Related Products" })).toBeVisible();

    // Gallery zoom lightbox opens and closes
    await page.getByRole("button", { name: "Zoom product image" }).click();
    await expect(page.getByRole("dialog")).toBeVisible();
    await page.keyboard.press("Escape");
    await expect(page.getByRole("dialog")).toBeHidden();

    // Quantity validation: typing > available stock clamps to live max and shows alert
    const qtyInput = page.locator("#pdp-quantity-input");
    const maxStock = (await qtyInput.getAttribute("max")) ?? "12";
    expect(Number(maxStock)).toBeGreaterThan(2);
    await qtyInput.fill("99");
    await expect(qtyInput).toHaveValue(maxStock);
    await expect(page.getByText(new RegExp(`Only ${maxStock} unit\\(s\\) currently available`, "i"))).toBeVisible();

    // Valid quantity + Add to Basket opens Mini-Cart Drawer with variant option
    await qtyInput.fill("2");
    await page.getByRole("button", { name: "Add to Basket" }).click();
    const drawer = page.getByRole("dialog", { name: /Shopping Basket \(2\)/i });
    await expect(drawer).toBeVisible();
    await expect(drawer).toContainText(/Option: Blaze Orange/i);
    await page.keyboard.press("Escape");

    // Wishlist toggle updates header badge and /account/wishlist
    await page.getByRole("button", { name: /Wishlist/i }).click();
    await expect(page.getByRole("button", { name: /Saved/i })).toBeVisible();
    await page.getByRole("link", { name: /Wishlist \(1 items\)/i }).click();
    await expect(page).toHaveURL(/\/account\/wishlist/);
    await expect(page.getByText(/ApexTrail RF-125 4-Stroke Pit Bike/i).first()).toBeVisible();

    // Load nested spare part by numeric ID (5 = brake pads) and verify 3-level breadcrumbs
    await page.goto("/products/5");
    await expect(
      page.getByRole("heading", { name: /TorqueLine Sintered Pit Bike Brake Pads Set/i })
    ).toBeVisible({ timeout: 15000 });
    const bc = page.getByRole("navigation", { name: "Breadcrumb" });
    await expect(bc.getByRole("link", { name: "Spare Parts" })).toBeVisible();
    await expect(bc.getByRole("link", { name: "Brakes" })).toBeVisible();
    await expect(bc.getByRole("link", { name: "Brake Pads" })).toBeVisible();
  });

  test("disables purchasing when a product is out of stock and stays responsive on mobile", async ({
    page,
  }) => {
    // Simulate out-of-stock API payload cleanly to verify purchase guard
    await page.route("**/api/v1/products/apextrail-rf-125-pit-bike", async (route) => {
      const response = await route.fetch();
      const json = await response.json();
      json.data.availability.status = "out_of_stock";
      json.data.availability.total_available_quantity = 0;
      json.data.variants = json.data.variants.map((v: Record<string, unknown>) => ({
        ...v,
        inventory: {
          ...(v.inventory as Record<string, unknown>),
          available_quantity: 0,
          availability_status: "out_of_stock",
          allow_preorder: false,
        },
      }));
      await route.fulfill({ response, json });
    });

    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto("/products/apextrail-rf-125-pit-bike");

    const cta = page.getByRole("button", { name: "Currently Unavailable" });
    await expect(cta).toBeVisible();
    await expect(cta).toBeDisabled();

    const hasOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth + 1
    );
    expect(hasOverflow).toBe(false);
  });
});
