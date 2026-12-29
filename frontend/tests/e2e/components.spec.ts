import { expect, test } from "@playwright/test";

test.describe("Step 15: Frontend Component & Multi-Viewport Responsive Verification", () => {
  test("renders reusable Design System components interactively", async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto("/design-system");

    await expect(page.getByRole("heading", { level: 1 })).toBeVisible({ timeout: 10000 });
    await expect(page.getByRole("button").first()).toBeVisible();
  });

  test("verifies responsive layout stability across mobile, tablet, and desktop breakpoints", async ({
    page,
  }) => {
    const viewports = [
      { name: "mobile", width: 375, height: 812 },
      { name: "tablet", width: 768, height: 1024 },
      { name: "desktop", width: 1280, height: 800 },
    ];
    const routes = ["/design-system", "/cart", "/orders/track"];

    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      for (const route of routes) {
        await page.goto(route, { waitUntil: "networkidle" });
        const hasOverflow = await page.evaluate(
          () => document.documentElement.scrollWidth > window.innerWidth + 1
        );
        expect(hasOverflow, `Horizontal overflow on ${route} at ${vp.name}`).toBe(false);
      }
    }
  });
});
