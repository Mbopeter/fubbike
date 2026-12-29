import { expect, test } from "@playwright/test";

test.describe("Step 12: Shopping Cart & Checkout Flow", () => {
  test("persists cart across reloads, applies coupon, enforces vehicle shipping rules, and places idempotent order", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 800 });

    // 1. Add vehicle from Product Detail Page
    await page.goto("/products/apextrail-rf-125-pit-bike");
    await expect(
      page.getByRole("heading", { name: /ApexTrail RF-125 4-Stroke Pit Bike/i })
    ).toBeVisible({ timeout: 15000 });

    await page.getByRole("button", { name: "Add to Basket" }).click();
    const drawer = page.getByRole("dialog", { name: /Shopping Basket \(1\)/i });
    await expect(drawer).toBeVisible({ timeout: 10000 });

    // Navigate to full Shopping Basket page
    await drawer.getByRole("link", { name: /View Basket/i }).click();
    await expect(page).toHaveURL(/\/cart$/);
    await expect(
      page.getByRole("heading", { name: /Shopping Basket \(1\)/i })
    ).toBeVisible({ timeout: 10000 });

    // 2. Reload /cart to prove DB persistence survives full page refresh
    await page.reload();
    await expect(
      page.getByRole("heading", { name: /Shopping Basket \(1\)/i })
    ).toBeVisible({ timeout: 10000 });
    await expect(page.getByText(/ApexTrail RF-125 4-Stroke Pit Bike/i)).toBeVisible();

    // 3. Increment then decrement quantity via server endpoints
    await page
      .getByRole("button", { name: /Increase quantity for ApexTrail RF-125/i })
      .click();
    await expect(
      page.getByRole("heading", { name: /Shopping Basket \(2\)/i })
    ).toBeVisible({ timeout: 10000 });
    await expect(page.getByText("£1,458.00").first()).toBeVisible();

    await page
      .getByRole("button", { name: /Decrease quantity for ApexTrail RF-125/i })
      .click();
    await expect(
      page.getByRole("heading", { name: /Shopping Basket \(1\)/i })
    ).toBeVisible({ timeout: 10000 });

    // 4. Apply seeded promo code TRAIL10DEMO (10% discount)
    await page.getByLabel("Promo Code").fill("TRAIL10DEMO");
    await page.getByRole("button", { name: "Apply" }).click();
    await expect(page.getByText(/Coupon TRAIL10DEMO applied/i)).toBeVisible({ timeout: 10000 });
    await expect(page.getByText(/−£72\.90/)).toBeVisible();
    await expect(page.getByText("£656.10").first()).toBeVisible();

    // 5. Proceed to Checkout
    await page.getByRole("link", { name: /Proceed to Checkout/i }).click();
    await expect(page).toHaveURL(/\/checkout$/);
    await expect(page.getByRole("heading", { name: "Secure Checkout" })).toBeVisible({
      timeout: 10000,
    });

    // Fill Customer & Delivery Address details
    await page
      .getByRole("textbox", { name: "Email Address", exact: true })
      .fill("playwright-buyer@example.com");
    await page.getByLabel("Contact Phone").fill("+44 7700 900456");
    await page.getByLabel("Recipient Full Name").fill("Alex Mercer");
    await page.getByLabel("Address Line 1").fill("42 Demo Track Lane");
    await page.getByLabel("Town / City").fill("Melton Mowbray");
    await page.getByLabel("County").fill("Leicestershire");
    await page.getByLabel("Postcode").fill("LE13 0AA");
    await page.getByRole("checkbox").check();

    // 6. Verify small parcel delivery is rejected for carts containing vehicles
    await page.getByLabel(/UK Standard Parcel Delivery/i).check();
    await expect(
      page.getByText(/Palletized Vehicle Delivery or Showroom Collection/i)
    ).toBeVisible({ timeout: 10000 });
    await expect(page.getByRole("button", { name: "Place Order" })).toBeDisabled();

    // 7. Select valid Palletized Vehicle Delivery (£39.95 -> £696.05 grand total)
    await page.getByLabel(/UK Palletized Vehicle Delivery/i).check();
    await expect(page.getByText("£696.05").first()).toBeVisible({ timeout: 10000 });

    const placeOrderBtn = page.getByRole("button", { name: "Place Order" });
    await expect(placeOrderBtn).toBeEnabled();
    await placeOrderBtn.click();

    // 8. Verify confirmation route and server-persisted receipt
    await expect(page).toHaveURL(/\/checkout\/confirmation\/AT-\d{4}-[A-Z0-9]+/);
    await expect(page.getByText("Order Confirmed")).toBeVisible({ timeout: 15000 });
    await expect(page.getByText("£696.05").first()).toBeVisible();
    await expect(page.getByText(/playwright-buyer@example\.com/i)).toBeVisible();
  });

  test("handles unavailable stock warnings and removing items cleanly on cart page", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 800 });

    // Add spare part (brake pads) to cart
    await page.goto("/products/5");
    await expect(
      page.getByRole("heading", { name: /TorqueLine Sintered Pit Bike Brake Pads Set/i })
    ).toBeVisible({ timeout: 15000 });

    await page.getByRole("button", { name: "Add to Basket" }).click();
    const drawer = page.getByRole("dialog", { name: /Shopping Basket \(1\)/i });
    await expect(drawer).toBeVisible({ timeout: 10000 });
    await drawer.getByRole("link", { name: /View Basket/i }).click();
    await expect(page).toHaveURL(/\/cart$/);

    // Simulate unavailable item from backend API on reload to verify UI blocks checkout
    await page.route("**/api/v1/cart", async (route) => {
      if (route.request().method() !== "GET") {
        await route.continue();
        return;
      }
      const response = await route.fetch();
      const json = await response.json();
      json.data.has_unavailable_items = true;
      json.data.items = json.data.items.map((item: Record<string, unknown>) => ({
        ...item,
        is_available: false,
        unavailable_reason: "Only 0 unit(s) available in stock.",
      }));
      await route.fulfill({ response, json });
    });

    await page.reload();
    await expect(page.getByText("Stock Update Required")).toBeVisible({ timeout: 10000 });
    await expect(
      page.getByRole("button", { name: "Fix Unavailable Items First" })
    ).toBeDisabled();

    // Unroute simulation and remove the item to restore empty cart state
    await page.unroute("**/api/v1/cart");
    await page.getByRole("button", { name: "Remove" }).click();
    await expect(
      page.getByText(/Your shopping basket is currently empty\./i)
    ).toBeVisible({ timeout: 10000 });
  });
});
