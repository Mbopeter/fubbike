import type { NextConfig } from "next";

function normalizeBackendOrigin(raw?: string): string {
  const value = (raw ?? "").trim().replace(/\/$/, "");
  if (!value) {
    return "http://127.0.0.1:8000";
  }
  if (value.startsWith("http://") || value.startsWith("https://")) {
    return value;
  }
  // Support Render private `hostport` (`apextrail-api:10000`) cleanly.
  if (value.includes(":") || !value.includes(".")) {
    return `http://${value}`;
  }
  return `https://${value}`;
}

const backendOrigin = normalizeBackendOrigin(process.env.BACKEND_INTERNAL_URL);

const nextConfig: NextConfig = {
  cacheComponents: true,
  partialPrefetching: true,
  async rewrites() {
    return [
      {
        source: "/api/v1/:path*",
        destination: `${backendOrigin}/api/v1/:path*`,
      },
      {
        source: "/sanctum/:path*",
        destination: `${backendOrigin}/sanctum/:path*`,
      },
    ];
  },
  images: {
    remotePatterns: [
      {
        protocol: "http",
        hostname: "127.0.0.1",
        port: "8000",
        pathname: "/storage/**",
      },
      {
        protocol: "http",
        hostname: "localhost",
        port: "8000",
        pathname: "/storage/**",
      },
      {
        protocol: "https",
        hostname: "**.onrender.com",
        pathname: "/storage/**",
      },
    ],
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
