export const dynamic = "force-static";
import type { MetadataRoute } from "next";
import { API_CONFIG } from "@/lib/api";

/**
 * Generates `/robots.txt` for search engines, indexing public storefront routes
 * while disallowing administrative, checkout, and private customer pages.
 */
export default function robots(): MetadataRoute.Robots {
  const baseUrl = API_CONFIG.appUrl.replace(/\/$/, "");

  return {
    rules: [
      {
        userAgent: "*",
        allow: "/",
        disallow: ["/admin", "/admin/", "/cart", "/checkout", "/account", "/orders/track", "/design-system"],
      },
    ],
    sitemap: `${baseUrl}/sitemap.xml`,
  };
}
