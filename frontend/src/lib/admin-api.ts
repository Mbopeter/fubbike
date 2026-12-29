import { resolveRuntimeApiBaseUrl, resolveSanctumCsrfUrl } from "@/lib/api";
import type { ApiEnvelope } from "@/lib/catalog-api";
import type { OrderConfirmation } from "@/lib/commerce-api";

export interface AdminUser {
  id: number;
  name: string;
  email: string;
  roles: string[];
  permissions: string[];
  is_admin: boolean;
}

export interface AdminDashboardSummary {
  actor_id: number;
  roles: string[];
  kpis: {
    revenue_total: string;
    orders_count: number;
    paid_orders_count: number;
    pending_orders_count: number;
    active_products_count: number;
    low_stock_count: number;
    customers_count: number;
  };
  recent_orders: Array<{
    id: number;
    order_number: string;
    customer_email: string;
    status: string;
    payment_status: string;
    grand_total: string;
    placed_at: string | null;
  }>;
  recent_audit_logs: Array<{
    id: number;
    user_id: number | null;
    action: string;
    auditable_type: string;
    auditable_id: number | null;
    created_at: string;
    actor?: { id: number; name: string; email: string } | null;
  }>;
}

export interface AdminSalesReport {
  period_days: number;
  since: string;
  summary: {
    gross_sales: string;
    discount_total: string;
    shipping_total: string;
    tax_total: string;
    settled_orders: number;
    average_order_value: string;
  };
  status_breakdown: Array<{ status: string; count: number; total: string }>;
  top_products: Array<{ product_name: string; sku: string; units_sold: number; revenue: string }>;
}

function readCookieValue(name: string): string | null {
  if (typeof document === "undefined") return null;
  const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
  const match = document.cookie.match(new RegExp(`(?:^|;\\s*)${escaped}=([^;]*)`));
  return match ? decodeURIComponent(match[1]) : null;
}

async function ensureXsrfToken(forceRefresh = false): Promise<string | null> {
  if (typeof window === "undefined") return null;
  const existing = readCookieValue("XSRF-TOKEN");
  if (existing && !forceRefresh) return existing;

  await fetch(resolveSanctumCsrfUrl(), {
    method: "GET",
    headers: { Accept: "application/json" },
    credentials: "include",
    cache: "no-store",
  });

  return readCookieValue("XSRF-TOKEN");
}

async function adminRequest<T>(path: string, options: RequestInit = {}): Promise<ApiEnvelope<T>> {
  const method = (options.method ?? "GET").toUpperCase();
  const isMutating = method !== "GET" && method !== "HEAD" && method !== "OPTIONS";

  const buildHeaders = async (forceRefresh = false): Promise<Record<string, string>> => {
    const xsrf = isMutating ? await ensureXsrfToken(forceRefresh) : null;
    return {
      Accept: "application/json",
      ...(options.body ? { "Content-Type": "application/json" } : {}),
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
      ...((options.headers as Record<string, string>) ?? {}),
    };
  };

  const baseUrl = resolveRuntimeApiBaseUrl();
  let response = await fetch(`${baseUrl}${path}`, {
    ...options,
    headers: await buildHeaders(false),
    credentials: "include",
    cache: "no-store",
  });

  if (response.status === 419 && isMutating) {
    response = await fetch(`${baseUrl}${path}`, {
      ...options,
      headers: await buildHeaders(true),
      credentials: "include",
      cache: "no-store",
    });
  }

  const payload = (await response.json()) as ApiEnvelope<T> & {
    errors?: Record<string, string[]> | null;
  };

  if (!response.ok || !payload.success) {
    const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
    throw new Error(firstErr || payload.message || `Request failed (${response.status})`);
  }

  return payload;
}

export async function adminLogin(email: string, password: string): Promise<AdminUser> {
  const res = await adminRequest<{ user: AdminUser }>("/admin/auth/login", {
    method: "POST",
    body: JSON.stringify({ email, password, auth_mode: "cookie" }),
  });
  return res.data.user;
}

export async function adminLogout(): Promise<void> {
  await adminRequest<null>("/admin/auth/logout", { method: "POST" });
}

export async function fetchAdminMe(): Promise<AdminUser | null> {
  try {
    const res = await adminRequest<AdminUser>("/admin/auth/me");
    return res.data;
  } catch {
    return null;
  }
}

export async function fetchAdminDashboardSummary(): Promise<AdminDashboardSummary> {
  const res = await adminRequest<AdminDashboardSummary>("/admin/dashboard/summary");
  return res.data;
}

export async function fetchAdminSalesReport(days = 30): Promise<AdminSalesReport> {
  const res = await adminRequest<AdminSalesReport>(`/admin/reports/sales?days=${days}`);
  return res.data;
}

export async function fetchAdminProducts(search = "") {
  const qs = search ? `?q=${encodeURIComponent(search)}&per_page=25` : "?per_page=25";
  const res = await adminRequest<
    Array<{
      id: number;
      name: string;
      slug: string;
      sku: string;
      product_type: string;
      status: string;
      brand?: { name: string } | null;
      category?: { name: string } | null;
      pricing?: { regular_price: string; sale_price: string | null; effective_price: string };
      availability?: { total_available_quantity: number; status: string };
    }>
  >(`/admin/products${qs}`);
  return res.data ?? [];
}

export async function createAdminProduct(payload: {
  category_id: number;
  brand_id?: number | null;
  name: string;
  sku: string;
  product_type: "vehicle" | "spare_part" | "gear" | "gift_card";
  regular_price: number;
  initial_stock: number;
  status: "active" | "draft" | "archived";
}) {
  const res = await adminRequest<unknown>("/admin/products", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function archiveAdminProduct(productId: number) {
  await adminRequest<unknown>(`/admin/products/${productId}/archive`, { method: "POST" });
}

export async function fetchAdminCategories() {
  const res = await adminRequest<
    Array<{ id: number; parent_id: number | null; name: string; slug: string; type: string; is_active: boolean }>
  >("/admin/categories");
  return res.data ?? [];
}

export async function createAdminCategory(payload: {
  parent_id?: number | null;
  name: string;
  type: "vehicle" | "spare_part" | "gear" | "general";
}) {
  const res = await adminRequest<unknown>("/admin/categories", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function deleteAdminCategory(id: number) {
  await adminRequest<null>(`/admin/categories/${id}`, { method: "DELETE" });
}

export async function fetchAdminBrands() {
  const res = await adminRequest<
    Array<{ id: number; name: string; slug: string; is_featured: boolean; is_active: boolean }>
  >("/admin/brands");
  return res.data ?? [];
}

export async function createAdminBrand(payload: { name: string; is_featured?: boolean }) {
  const res = await adminRequest<unknown>("/admin/brands", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function deleteAdminBrand(id: number) {
  await adminRequest<null>(`/admin/brands/${id}`, { method: "DELETE" });
}

export async function fetchAdminInventory() {
  const res = await adminRequest<
    Array<{
      id: number;
      sku: string;
      name: string;
      product?: { id: number; name: string };
      inventory?: {
        quantity_on_hand: number;
        quantity_reserved: number;
        available_quantity: number;
        low_stock_threshold: number;
        availability_status: string;
      };
    }>
  >("/admin/inventory?per_page=50");
  return res.data ?? [];
}

export async function adjustAdminInventory(
  variantId: number,
  payload: { movement_type: "restock" | "adjustment" | "return"; quantity_change: number; notes: string }
) {
  await adminRequest<unknown>(`/admin/inventory/${variantId}/adjust`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function fetchAdminOrders(status = "") {
  const qs = status ? `?status=${encodeURIComponent(status)}&per_page=25` : "?per_page=25";
  const res = await adminRequest<OrderConfirmation[]>(`/admin/orders${qs}`);
  return res.data ?? [];
}

export async function updateAdminOrderStatus(
  orderId: number,
  payload: { status: string; carrier_name?: string; tracking_number?: string; cancellation_reason?: string }
) {
  const res = await adminRequest<OrderConfirmation>(`/admin/orders/${orderId}/status`, {
    method: "PATCH",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function refundAdminOrder(
  orderId: number,
  payload: { amount?: number; reason?: string; restock?: boolean }
) {
  const res = await adminRequest<OrderConfirmation>(`/admin/orders/${orderId}/refund`, {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function fetchAdminPayments() {
  const res = await adminRequest<
    Array<{
      id: number;
      provider: string;
      provider_payment_id: string;
      amount: string;
      refunded_amount: string;
      currency: string;
      status: string;
      paid_at: string | null;
      order?: { order_number: string; customer_email: string; status: string };
    }>
  >("/admin/payments?per_page=30");
  return res.data ?? [];
}

export async function fetchAdminCustomers(search = "") {
  const qs = search ? `?search=${encodeURIComponent(search)}&per_page=25` : "?per_page=25";
  const res = await adminRequest<
    Array<{
      id: number;
      name: string;
      email: string;
      phone: string | null;
      is_active: boolean;
      orders_count: number;
      total_spent: string;
      last_login_at: string | null;
    }>
  >(`/admin/customers${qs}`);
  return res.data ?? [];
}

export async function toggleCustomerStatus(userId: number, isActive: boolean) {
  await adminRequest<unknown>(`/admin/customers/${userId}/status`, {
    method: "PATCH",
    body: JSON.stringify({ is_active: isActive }),
  });
}

export async function fetchAdminDiscounts() {
  const res = await adminRequest<
    Array<{ id: number; name: string; code: string | null; type: string; value: string; is_active: boolean }>
  >("/admin/discounts");
  return res.data ?? [];
}

export async function createAdminDiscount(payload: {
  name: string;
  code?: string;
  type: "percentage" | "fixed";
  value: number;
}) {
  await adminRequest<unknown>("/admin/discounts", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function deleteAdminDiscount(id: number) {
  await adminRequest<null>(`/admin/discounts/${id}`, { method: "DELETE" });
}

export async function fetchAdminCoupons() {
  const res = await adminRequest<
    Array<{
      id: number;
      code: string;
      description: string | null;
      type: string;
      value: string;
      min_order_amount: string;
      used_count: number;
      is_active: boolean;
    }>
  >("/admin/coupons");
  return res.data ?? [];
}

export async function createAdminCoupon(payload: {
  code: string;
  description?: string;
  type: "percentage" | "fixed";
  value: number;
  min_order_amount?: number;
}) {
  await adminRequest<unknown>("/admin/coupons", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export async function deleteAdminCoupon(id: number) {
  await adminRequest<null>(`/admin/coupons/${id}`, { method: "DELETE" });
}

export async function fetchAdminRolesAndPermissions() {
  const res = await adminRequest<{
    roles: Array<{
      id: number;
      name: string;
      slug: string;
      description: string | null;
      permissions: Array<{ id: number; slug: string; name: string; module: string }>;
    }>;
    permissions: Array<{ id: number; slug: string; name: string; module: string }>;
  }>("/admin/roles");
  return res.data;
}

export async function syncAdminRolePermissions(roleId: number, permissionIds: number[]) {
  await adminRequest<unknown>(`/admin/roles/${roleId}/permissions`, {
    method: "PUT",
    body: JSON.stringify({ permission_ids: permissionIds }),
  });
}

export async function fetchAdminAuditLogs(action = "") {
  const qs = action ? `?action=${encodeURIComponent(action)}&per_page=30` : "?per_page=30";
  const res = await adminRequest<
    Array<{
      id: number;
      action: string;
      auditable_type: string;
      auditable_id: number | null;
      ip_address: string | null;
      created_at: string;
      actor?: { id: number; name: string; email: string } | null;
    }>
  >(`/admin/audit-logs${qs}`);
  return res.data ?? [];
}

export async function fetchAdminSettings() {
  const res = await adminRequest<
    Array<{ id: number; group: string; key: string; value: unknown; is_public: boolean }>
  >("/admin/settings");
  return res.data ?? [];
}

export async function updateAdminSettings(
  settings: Array<{ key: string; group?: string; value: unknown; is_public?: boolean }>
) {
  const res = await adminRequest<
    Array<{ id: number; group: string; key: string; value: unknown; is_public: boolean }>
  >("/admin/settings", {
    method: "PUT",
    body: JSON.stringify({ settings }),
  });
  return res.data ?? [];
}
