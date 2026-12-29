import { expect, test } from "@playwright/test";

test.describe("Step 13: Payment & Order Management", () => {
  test("handles declined test card retry, server-verified Visa payment, order tracking lookup, and customer portal login", async ({
    page,
  }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1280, height: 800 });

    // 1. Add spare part (brake pads £14.99) and check out to create a pending_payment order
    await page.goto("/products/5");
    await expect(
      page.getByRole("heading", { name: /TorqueLine Sintered Pit Bike Brake Pads Set/i })
    ).toBeVisible({ timeout: 25000 });

    await page.getByRole("button", { name: "Add to Basket" }).click();
    const drawer = page.getByRole("dialog", { name: /Shopping Basket \(1\)/i });
    await expect(drawer).toBeVisible({ timeout: 10000 });
    await drawer.getByRole("link", { name: /Checkout/i }).click();
    await expect(page).toHaveURL(/\/checkout$/);

    const buyerEmail = "step13-buyer@example.com";
    await page
      .getByRole("textbox", { name: "Email Address", exact: true })
      .fill(buyerEmail);
    await page.getByLabel("Contact Phone").fill("+44 7700 900777");
    await page.getByLabel("Recipient Full Name").fill("Alex Mercer");
    await page.getByLabel("Address Line 1").fill("10 Pit Lane");
    await page.getByLabel("Town / City").fill("Melton Mowbray");
    await page.getByLabel("Postcode").fill("LE13 0AA");
    await page.getByRole("checkbox").check();

    await expect(page.getByRole("button", { name: "Place Order" })).toBeEnabled({
      timeout: 10000,
    });
    await page.getByRole("button", { name: "Place Order" }).click();

    await expect(page).toHaveURL(/\/checkout\/confirmation\/AT-\d{4}-[A-Z0-9]+/);
    await expect(page.getByText("Payment: UNPAID")).toBeVisible({ timeout: 15000 });

    const orderNumberText = await page.locator("h1").first().innerText();
    const orderNumber = orderNumberText.trim();

    // 2. Simulate declined test card first -> order becomes Payment: FAILED and allows retry
    await page.getByLabel(/Declined Test Card/i).check();
    await page.getByRole("button", { name: "Confirm & Verify Payment" }).click();
    await expect(page.getByText(/Payment was not completed/i)).toBeVisible({ timeout: 10000 });
    await expect(page.getByText("Payment: FAILED")).toBeVisible();

    // 3. Retry with Visa test card token -> server verifies and marks order PAID
    await page.getByLabel(/Visa Test Card/i).check();
    await page.getByRole("button", { name: "Confirm & Verify Payment" }).click();
    await expect(page.getByText(/Payment verified/i)).toBeVisible({ timeout: 10000 });
    await expect(page.getByText("Status: PAID")).toBeVisible();
    await expect(page.getByText("Payment: PAID")).toBeVisible();

    // 4. Verify live Public Order Tracking lookup (/orders/track)
    await page.goto("/orders/track");
    await page.getByLabel("Order Number").fill(orderNumber);
    await page.getByLabel("Confirmation Email").fill(buyerEmail);
    await page.getByRole("button", { name: "Look Up Order" }).click();
    await expect(page.getByRole("heading", { name: orderNumber })).toBeVisible({ timeout: 10000 });
    await expect(page.getByText("Payment: PAID")).toBeVisible();

    // 5. Verify Customer Account sign-in & Order History portal (/account)
    await page.goto("/account");
    await expect(page.getByRole("heading", { name: "Customer Sign In" })).toBeVisible({
      timeout: 10000,
    });
    await page
      .getByRole("textbox", { name: "Email Address", exact: true })
      .fill("dev-rider@apextrail.example");
    await page.getByLabel("Password").fill("DevRiderPass!2026");
    await page.getByRole("button", { name: "Sign In & View Orders" }).click();
    await expect(page.getByText(/Welcome back, Alex Mercer/i)).toBeVisible({ timeout: 10000 });
    await expect(page.getByRole("heading", { name: /Order History/i })).toBeVisible();
  });
});
