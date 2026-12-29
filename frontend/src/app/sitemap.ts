import type { MetadataRoute } from "next";
import { API_CONFIG } from "@/lib/api";
export const dynamic = "force-static";

/**
 * Generates `/sitemap.xml` covering core public storefront departments,
 * spare-parts directory, promotions, and legal/support pages.
 */
export default function sitemap(): MetadataRoute.Sitemap {
  const baseUrl = API_CONFIG.appUrl.replace(/\/$/, "");

  const routes = [
    "",
    "/categories/dirt-and-pit-bikes",
    "/categories/quad-bikes",
    "/categories/electric-bikes",
    "/categories/helmets-and-clothing",
    "/spare-parts",
    "/brands",
    "/warehouse-deals",
    "/sale",
    "/gift-cards",
    "/delivery",
    "/warranty",
    "/support",
    "/terms",
    "/privacy",
  ];

  return routes.map((route) => ({
    url: `${baseUrl}${route}`,
    changeFrequency: route === "" ? "daily" : "weekly",
    priority: route === "" ? 1.0 : route.startsWith("/categories") || route === "/spare-parts" ? 0.9 : 0.7,
  }));
}
