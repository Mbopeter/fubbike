import type { ApiProduct } from "@/lib/catalog-api";
import { mapApiProductToCard } from "@/lib/catalog-api";
import { resolveRuntimeApiBaseUrl, resolveSanctumCsrfUrl } from "@/lib/api";
import type { ProductCardItem } from "@/types/design-system";
import type { ApiEnvelope } from "@/lib/catalog-api";

export interface ServerCartItem {
  cart_item_id: number;
  product_id: number | null;
  product_variant_id: number;
  product_name: string;
  product_slug: string | null;
  product_type: string | null;
  variant_name: string;
  sku: string;
  quantity: number;
  unit_price: string;
  line_total: string;
  available_quantity: number;
  allow_preorder: boolean;
  is_available: boolean;
  unavailable_reason: string | null;
}

export interface ServerCart {
  id: number | null;
  currency: string;
  item_count: number;
  items: ServerCartItem[];
  coupon: {
    code: string;
    type: string;
    value: string;
  } | null;
  subtotal: string;
  discount_total: string;
  tax_total: string;
  grand_total: string;
  has_unavailable_items: boolean;
  contains_vehicle: boolean;
}

export interface ServerShippingMethod {
  id: number;
  name: string;
  code: string;
  description: string | null;
  carrier_type: "parcel" | "pallet_freight" | "collection";
  base_rate: string;
  free_threshold: string | null;
  estimated_days_min: number;
  estimated_days_max: number;
  requires_signature: boolean;
}

export interface CheckoutQuote {
  shipping_method: {
    id: number;
    name: string;
    code: string;
    carrier_type: string;
    requires_signature: boolean;
  };
  subtotal: string;
  discount_total: string;
  shipping_total: string;
  tax_total: string;
  grand_total: string;
  items: ServerCartItem[];
}

export interface OrderPaymentSummary {
  id: number;
  provider: string;
  provider_payment_id: string;
  amount: string;
  refunded_amount: string;
  currency: string;
  status: string;
  paid_at: string | null;
}

export interface OrderShipmentSummary {
  id: number;
  carrier_name: string;
  tracking_number: string | null;
  tracking_url: string | null;
  status: string;
  dispatched_at: string | null;
  delivered_at: string | null;
}

export interface OrderConfirmation {
  id: number;
  order_number: string;
  customer_email: string;
  status: string;
  payment_status: string;
  subtotal: string;
  discount_total: string;
  shipping_total: string;
  tax_total: string;
  grand_total: string;
  customer_notes: string | null;
  cancellation_reason?: string | null;
  cancelled_at?: string | null;
  shipping_address: Record<string, string | null>;
  shipping_method: {
    id: number;
    name: string;
    code: string;
    carrier_type: string;
    requires_signature: boolean;
  } | null;
  coupon: { code: string; type: string; value: string } | null;
  items: Array<{
    id: number;
    product_name: string;
    variant_name: string;
    sku: string;
    quantity: number;
    unit_price: string;
    line_total: string;
  }>;
  payments?: OrderPaymentSummary[];
  shipments?: OrderShipmentSummary[];
  placed_at: string | null;
}

export interface PaymentInitiationResponse {
  order_number: string;
  provider: string;
  provider_payment_id: string;
  amount: string;
  currency: string;
  status: string;
  client_secret: string | null;
  publishable_key: string | null;
  sandbox_driver: "local_test" | "stripe_api";
}

export interface AuthenticatedCustomer {
  id: number;
  name: string;
  email: string;
  roles: string[];
}

const CART_TOKEN_KEY = "apextrail_cart_token_v1";

function getStoredCartToken(): string | null {
  if (typeof window === "undefined") return null;
  try {
    return window.localStorage.getItem(CART_TOKEN_KEY);
  } catch {
    return null;
  }
}

function storeCartToken(token: unknown): void {
  if (typeof window === "undefined" || typeof token !== "string" || !token) return;
  try {
    window.localStorage.setItem(CART_TOKEN_KEY, token);
  } catch {
    // Ignore storage errors
  }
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
  if (existing && !forceRefresh) {
    return existing;
  }

  await fetch(resolveSanctumCsrfUrl(), {
    method: "GET",
    headers: { Accept: "application/json" },
    credentials: "include",
    cache: "no-store",
  });

  return readCookieValue("XSRF-TOKEN");
}

async function commerceRequest<T>(
  path: string,
  options: RequestInit = {}
): Promise<ApiEnvelope<T>> {
  const method = (options.method ?? "GET").toUpperCase();
  const isMutating = method !== "GET" && method !== "HEAD" && method !== "OPTIONS";
  const token = getStoredCartToken();

  const buildHeaders = async (forceRefreshCsrf = false): Promise<Record<string, string>> => {
    const xsrfToken = isMutating ? await ensureXsrfToken(forceRefreshCsrf) : null;
    return {
      Accept: "application/json",
      ...(options.body ? { "Content-Type": "application/json" } : {}),
      ...(token ? { "X-Cart-Token": token } : {}),
      ...(xsrfToken ? { "X-XSRF-TOKEN": xsrfToken } : {}),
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

  // Retry once after refreshing the Sanctum XSRF cookie if the token expired/mismatched.
  if (response.status === 419 && isMutating) {
    response = await fetch(`${baseUrl}${path}`, {
      ...options,
      headers: await buildHeaders(true),
      credentials: "include",
      cache: "no-store",
    });
  }

  const payload = (await response.json()) as ApiEnvelope<T> & {
    meta?: { cart_token?: string } | null;
    errors?: Record<string, string[]> | null;
  };

  if (payload?.meta && typeof (payload.meta as { cart_token?: unknown }).cart_token === "string") {
    storeCartToken((payload.meta as { cart_token: string }).cart_token);
  }

  if (!response.ok || !payload.success) {
    const firstFieldError = payload?.errors
      ? Object.values(payload.errors).flat()[0]
      : null;
    throw new Error(firstFieldError || payload.message || `Request failed (${response.status})`);
  }

  return payload;
}

export async function fetchServerCart(): Promise<ServerCart> {
  const res = await commerceRequest<ServerCart>("/cart");
  return res.data;
}

export async function addServerCartItem(
  productVariantId: number,
  quantity: number
): Promise<ServerCart> {
  const res = await commerceRequest<ServerCart>("/cart/items", {
    method: "POST",
    body: JSON.stringify({ product_variant_id: productVariantId, quantity }),
  });
  return res.data;
}

export async function updateServerCartItem(
  cartItemId: number,
  quantity: number
): Promise<ServerCart> {
  const res = await commerceRequest<ServerCart>(`/cart/items/${cartItemId}`, {
    method: "PATCH",
    body: JSON.stringify({ quantity }),
  });
  return res.data;
}

export async function removeServerCartItem(cartItemId: number): Promise<ServerCart> {
  const res = await commerceRequest<ServerCart>(`/cart/items/${cartItemId}`, {
    method: "DELETE",
  });
  return res.data;
}

export async function applyServerCoupon(code: string): Promise<ServerCart> {
  const res = await commerceRequest<ServerCart>("/cart/coupon", {
    method: "POST",
    body: JSON.stringify({ code }),
  });
  return res.data;
}

export async function removeServerCoupon(): Promise<ServerCart> {
  const res = await commerceRequest<ServerCart>("/cart/coupon", {
    method: "DELETE",
  });
  return res.data;
}

export async function fetchShippingMethods(): Promise<ServerShippingMethod[]> {
  const res = await commerceRequest<ServerShippingMethod[]>("/shipping-methods");
  return res.data ?? [];
}

export async function calculateCheckoutQuote(shippingMethodId: number): Promise<CheckoutQuote> {
  const res = await commerceRequest<CheckoutQuote>("/checkout/calculate", {
    method: "POST",
    body: JSON.stringify({ shipping_method_id: shippingMethodId }),
  });
  return res.data;
}

export interface PlaceOrderPayload {
  idempotency_key: string;
  customer_email: string;
  shipping_method_id: number;
  customer_notes?: string;
  accept_terms: boolean;
  shipping_address: {
    recipient_name: string;
    phone: string;
    address_line_1: string;
    address_line_2?: string;
    city: string;
    county?: string;
    postal_code: string;
    country_code: string;
  };
}

export async function placeServerOrder(payload: PlaceOrderPayload): Promise<OrderConfirmation> {
  const res = await commerceRequest<OrderConfirmation>("/checkout", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.data;
}

export async function fetchOrderConfirmation(
  orderNumber: string,
  email: string
): Promise<OrderConfirmation> {
  const res = await commerceRequest<OrderConfirmation>(
    `/orders/${encodeURIComponent(orderNumber)}?email=${encodeURIComponent(email)}`
  );
  return res.data;
}

export async function initiateOrderPayment(
  orderNumber: string,
  email?: string
): Promise<PaymentInitiationResponse> {
  const res = await commerceRequest<PaymentInitiationResponse>(
    `/orders/${encodeURIComponent(orderNumber)}/payments`,
    {
      method: "POST",
      body: JSON.stringify(email ? { email } : {}),
    }
  );
  return res.data;
}

export async function verifyOrderPayment(
  orderNumber: string,
  payload: {
    email?: string;
    provider_payment_id?: string;
    payment_method_token?: string;
  }
): Promise<{
  payment: OrderPaymentSummary;
  order: OrderConfirmation;
  message: string;
}> {
  const res = await commerceRequest<{
    payment: OrderPaymentSummary;
    order: OrderConfirmation;
  }>(`/orders/${encodeURIComponent(orderNumber)}/payments/verify`, {
    method: "POST",
    body: JSON.stringify(payload),
  });

  return {
    payment: res.data.payment,
    order: res.data.order,
    message: res.message,
  };
}

export async function fetchCurrentCustomer(): Promise<AuthenticatedCustomer | null> {
  try {
    // `/auth/me` returns the AuthUserResource directly as `data` (not wrapped in `{ user }`).
    const res = await commerceRequest<AuthenticatedCustomer>("/auth/me");
    return res.data ?? null;
  } catch {
    return null;
  }
}

export async function loginCustomer(
  email: string,
  password: string
): Promise<AuthenticatedCustomer> {
  const res = await commerceRequest<{ user: AuthenticatedCustomer }>("/auth/login", {
    method: "POST",
    body: JSON.stringify({ email, password, auth_mode: "cookie" }),
  });

  try {
    await commerceRequest<ServerCart>("/cart/merge", { method: "POST" });
  } catch {
    // Best-effort guest cart merge on sign-in
  }

  return res.data.user;
}

export async function registerCustomer(payload: {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
}): Promise<AuthenticatedCustomer> {
  const res = await commerceRequest<{ user: AuthenticatedCustomer }>("/auth/register", {
    method: "POST",
    body: JSON.stringify({ ...payload, auth_mode: "cookie" }),
  });

  try {
    await commerceRequest<ServerCart>("/cart/merge", { method: "POST" });
  } catch {
    // Best-effort guest cart merge on registration
  }

  return res.data.user;
}

export async function logoutCustomer(): Promise<void> {
  await commerceRequest<null>("/auth/logout", { method: "POST" });
}

export async function fetchCustomerOrders(page = 1): Promise<{
  orders: OrderConfirmation[];
  total: number;
  lastPage: number;
}> {
  const res = await commerceRequest<OrderConfirmation[]>(`/account/orders?page=${page}`);
  return {
    orders: res.data ?? [],
    total: res.meta?.total ?? res.data?.length ?? 0,
    lastPage: res.meta?.last_page ?? 1,
  };
}

export async function fetchCustomerOrder(orderNumber: string): Promise<OrderConfirmation> {
  const res = await commerceRequest<OrderConfirmation>(
    `/account/orders/${encodeURIComponent(orderNumber)}`
  );
  return res.data;
}

export async function cancelCustomerOrder(
  orderNumber: string,
  reason?: string
): Promise<OrderConfirmation> {
  const res = await commerceRequest<OrderConfirmation>(
    `/account/orders/${encodeURIComponent(orderNumber)}/cancel`,
    {
      method: "POST",
      body: JSON.stringify({ reason: reason ?? "Cancelled by customer." }),
    }
  );
  return res.data;
}

export async function forgotCustomerPassword(email: string): Promise<string> {
  const res = await commerceRequest<null>("/auth/forgot-password", {
    method: "POST",
    body: JSON.stringify({ email }),
  });
  return res.message;
}

export async function resetCustomerPassword(payload: {
  token: string;
  email: string;
  password: string;
  password_confirmation: string;
}): Promise<string> {
  const res = await commerceRequest<null>("/auth/reset-password", {
    method: "POST",
    body: JSON.stringify(payload),
  });
  return res.message;
}

export async function subscribeNewsletter(
  email: string,
  source = "footer"
): Promise<{ email: string; status: string; message: string }> {
  const res = await commerceRequest<{ email: string; status: string }>("/newsletter/subscribe", {
    method: "POST",
    body: JSON.stringify({ email, source }),
  });
  return {
    email: res.data.email,
    status: res.data.status,
    message: res.message,
  };
}

export interface ProductReviewItem {
  id: number;
  author_name: string;
  rating: number;
  title: string;
  body: string;
  is_verified_purchase: boolean;
  created_at: string | null;
}

export async function fetchProductReviews(identifier: string): Promise<{
  average_rating: number | null;
  review_count: number;
  reviews: ProductReviewItem[];
}> {
  const res = await commerceRequest<{
    average_rating: number | null;
    review_count: number;
    reviews: ProductReviewItem[];
  }>(`/products/${encodeURIComponent(identifier)}/reviews`);
  return res.data;
}

export async function submitProductReview(
  identifier: string,
  payload: { rating: number; title: string; body: string }
): Promise<ProductReviewItem> {
  const res = await commerceRequest<ProductReviewItem>(
    `/products/${encodeURIComponent(identifier)}/reviews`,
    {
      method: "POST",
      body: JSON.stringify(payload),
    }
  );
  return res.data;
}

export async function fetchServerWishlist(): Promise<ProductCardItem[] | null> {
  try {
    const res = await commerceRequest<ApiProduct[]>("/account/wishlist");
    return (res.data ?? []).map(mapApiProductToCard);
  } catch {
    return null;
  }
}

export async function toggleServerWishlist(productId: number | string): Promise<void> {
  await commerceRequest<{ product_id: number; wishlisted: boolean; count: number }>(
    "/account/wishlist/toggle",
    {
      method: "POST",
      body: JSON.stringify({ product_id: Number(productId) }),
    }
  );
}

export async function removeServerWishlist(productId: number | string): Promise<void> {
  await commerceRequest<null>(`/account/wishlist/${Number(productId)}`, {
    method: "DELETE",
  });
}
