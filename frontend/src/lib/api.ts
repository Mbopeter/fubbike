/**
 * Centralized API configuration and lightweight fetch helper for communicating
 * with the decoupled Laravel REST API (/api/v1/*).
 *
 * Security & Architecture Rules:
 * - The frontend never connects directly to MySQL.
 * - Credentials (`include`) are enabled for Sanctum HTTP-only session cookies.
 */

export function resolvePublicAppUrl(): string {
  const candidate =
    process.env.RENDER_EXTERNAL_URL ??
    process.env.NEXT_PUBLIC_APP_URL ??
    "http://localhost:3000";

  const raw = candidate.trim().replace(/\/$/, "");
  if (!raw) {
    return "http://localhost:3000";
  }

  let withScheme: string;
  if (raw.startsWith("http://") || raw.startsWith("https://")) {
    withScheme = raw;
  } else if (raw.includes("localhost") || raw.startsWith("127.0.0.1")) {
    withScheme = `http://${raw}`;
  } else if (!raw.includes(".")) {
    withScheme = `https://${raw}.onrender.com`;
  } else {
    withScheme = `https://${raw}`;
  }

  try {
    return new URL(withScheme).toString().replace(/\/$/, "");
  } catch {
    return "http://localhost:3000";
  }
}

export const API_CONFIG = {
  baseUrl: process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://127.0.0.1:8000/api/v1",
  appUrl: resolvePublicAppUrl(),
  brandName: process.env.NEXT_PUBLIC_BRAND_NAME ?? "ApexTrail",
} as const;

/**
 * Returns the runtime API base URL. In browser environments without a custom
 * cross-origin override, routes through Next.js same-origin rewrites (`/api/v1`)
 * so HTTP-only session, cart, and XSRF cookies share the frontend origin cleanly.
 */
export function resolveRuntimeApiBaseUrl(): string {
  if (typeof window !== "undefined" && !process.env.NEXT_PUBLIC_API_BASE_URL) {
    return "/api/v1";
  }

  return API_CONFIG.baseUrl;
}

/**
 * Returns the origin prefix used for Sanctum CSRF cookie initialization.
 */
export function resolveSanctumCsrfUrl(): string {
  if (typeof window !== "undefined" && !process.env.NEXT_PUBLIC_API_BASE_URL) {
    return "/sanctum/csrf-cookie";
  }

  return API_CONFIG.baseUrl.replace(/\/api\/v1\/?$/, "") + "/sanctum/csrf-cookie";
}

export interface HealthResponse {
  success: boolean;
  message: string;
  data: {
    service: string;
    status: string;
    checks?: {
      app: string;
      database: string;
    };
    timestamp: string;
  } | null;
  errors?: unknown;
  meta?: Record<string, unknown> | null;
}

/**
 * Queries the Laravel backend health-check endpoint (`GET /api/v1/health`).
 */
export async function fetchApiHealth(): Promise<HealthResponse> {
  const response = await fetch(`${API_CONFIG.baseUrl}/health`, {
    method: "GET",
    headers: {
      Accept: "application/json",
    },
    credentials: "include",
    cache: "no-store",
  });

  if (!response.ok) {
    throw new Error(`API health check failed with status ${response.status}`);
  }

  return (await response.json()) as HealthResponse;
}
