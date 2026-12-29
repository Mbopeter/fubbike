# Step 6: Authentication & Authorization Architecture

This document explains how customer and administrator authentication, session/token management, password recovery, and Role-Based Access Control (RBAC) operate in the **ApexTrail** Laravel backend.

---

## 1. How Authentication Works (Laravel Sanctum)

The backend uses **Laravel Sanctum** configured with `statefulApi()` in `bootstrap/app.php`:

1. **Primary Mode — Next.js SPA HTTP-Only Cookies (`Origin: http://localhost:3000`):**
   - Next.js first requests `GET /sanctum/csrf-cookie` (`credentials: "include"`), receiving an `XSRF-TOKEN` cookie.
   - Next.js sends `POST /api/v1/auth/login` (or `/api/v1/admin/auth/login`) with `X-XSRF-TOKEN` and `Origin`/`Referer` headers matching `SANCTUM_STATEFUL_DOMAINS`.
   - `AuthService` verifies the password via `Hash::check()`, checks `is_active`, regenerates the session ID (`$request->session()->regenerate()` to stop session-fixation attacks), and stores the authenticated user in an **HTTP-only session cookie** (inaccessible to JavaScript, protecting against XSS).
2. **Stateless Fallback — Scoped Bearer Tokens:**
   - If an API client (such as automated tests or external integrations without browser cookies) authenticates without a stateful session, `AuthService` issues a Sanctum personal access token (`$user->createToken()->plainTextToken`).
   - On `POST /api/v1/auth/logout` or password reset, active tokens are deleted from `personal_access_tokens`.

---

## 2. Security Controls & Anti-Abuse Protections

| Threat | Implemented Defense |
| :--- | :--- |
| **Role Spoofing from Frontend** | `RegisterRequest` and `AuthService::registerCustomer()` ignore any client-supplied `role` field and always assign `customer` from the `roles` table inside a database transaction. Authorization always reads `roles`/`permissions` from MySQL on every request. |
| **Brute-Force / Credential Stuffing** | Dual rate limiting: route-level `throttle:auth` (15/min per IP) plus `AuthService` per-email+IP `RateLimiter` (5 failed attempts -> 60s lockout returning `429`). |
| **Account Enumeration** | Login failures return a generic `"Invalid email or password."` (`401`). `POST /api/v1/auth/forgot-password` returns the exact same `200` message whether the email exists or not. |
| **Suspended / Deactivated Accounts** | Both `AuthService::login()` and `EnsureAccountIsActive` middleware block `is_active = false` users, revoking active sessions/tokens immediately. |
| **Customer Accessing Admin Routes** | `/api/v1/admin/auth/login` checks `$user->isAdmin()` before authenticating. Every `/api/v1/admin/*` route passes through `['auth:sanctum', 'active.account', 'admin.access']` plus granular `permission:*` middleware and Laravel `Policy` gates. |
| **Password Security** | Passwords require at least 8 characters with mixed case and numbers (`Password::min(8)->letters()->mixedCase()->numbers()`), hashed via Laravel `Hash::make()`. Resetting a password revokes all existing Sanctum tokens. |

---

## 3. RBAC Role & Permission Matrix

| Role (`slug`) | Description | Granted Permissions |
| :--- | :--- | :--- |
| **Super Admin** (`super_admin`) | Full platform governance | All permissions (including `roles.manage`) |
| **Store Administrator** (`store_admin`) | Day-to-day store leadership | All store operations (`products`, `categories`, `brands`, `inventory`, `orders`, `refunds`, `discounts`, `customers`, `payments`, `reports`, `audit_logs`, `settings`) except `roles.manage` |
| **Inventory Manager** (`inventory_manager`) | Warehouse & catalog ops | `admin.access`, `products.view`, `products.manage`, `categories.manage`, `brands.manage`, `inventory.manage` |
| **Order Manager** (`order_manager`) | Fulfillment & support ops | `admin.access`, `orders.manage`, `orders.refund`, `customers.view`, `payments.view`, `reports.view` |
| **Customer** (`customer`) | Standard storefront shopper | None (strictly blocked from all `/api/v1/admin/*` routes) |
