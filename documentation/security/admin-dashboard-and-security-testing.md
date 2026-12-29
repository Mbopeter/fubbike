# Admin Dashboard & Security Architecture (`Step 14`)

This document outlines the RBAC-protected Administrator Portal (`/admin/*`), its backend REST endpoints (`/api/v1/admin/*`), least-privilege permission boundaries, and automated security verification checks.

---

## 1. Role-Based Access Control (Least Privilege Matrix)

| Role | `dashboard` | `products` / `categories` / `brands` | `inventory` | `orders` / `refunds` / `payments` | `customers` | `discounts` / `coupons` | `reports` / `settings` / `audit_logs` | `roles` / `staff` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `customer` | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) |
| `inventory_manager` | View | Full CRUD | Adjust & View | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) |
| `order_manager` | View | Denied (`403`) | Denied (`403`) | Full Manage & Refund | View only | Denied (`403`) | `reports.view` | Denied (`403`) |
| `store_admin` | View | Full CRUD | Adjust & View | Full Manage & Refund | View & Status | Full CRUD | Full Manage/View | Denied (`403`) |
| `super_admin` | View | Full CRUD | Adjust & View | Full Manage & Refund | View & Status | Full CRUD | Full Manage/View | Full RBAC Sync |

- **Two-Layer Enforcement:**
  1. **Backend Middleware & Policies:** Every `/api/v1/admin/*` endpoint enforces `auth:sanctum`, `active.account`, `admin.access`, and module `permission:*` middleware (plus Laravel Policies on `Role`, `StoreSetting`, `AuditLog`, `Product`, `Category`, `Brand`, `Inventory`).
  2. **Frontend Least-Privilege UI:** `AdminShell.tsx` checks `GET /api/v1/admin/auth/me` on mount, redirects unauthenticated/non-admin users to `/admin/login`, and renders only navigation links authorized by the user's server-derived `permissions` array.

---

## 2. Security Hardening Controls

1. **Authentication Isolation:** `AdminAuthController::login` calls `AuthService::login(..., requireAdmin: true)` so customer accounts (`dev-rider@apextrail.example`) receive `403` before any session or token is issued. Inactive accounts are immediately blocked (`EnsureAccountIsActive`).
2. **SQL Injection Prevention:** All queries use Eloquent / PDO parameter binding, and dynamic sorting (`ProductFilterRequest`) strictly validates `sort` against an explicit allowlist (`newest`, `price_asc`, `price_desc`, `name_asc`, `name_desc`, `best_selling`).
3. **XSS & MIME Sniffing Protection:** API responses consistently return `application/json` (never unescaped HTML reflections), React auto-escapes rendered values, and `AdminProductController::uploadImage` enforces real `image` MIME inspection (`jpg`, `jpeg`, `png`, `webp`, max 5 MB), rejecting `.php` and `.svg` uploads (`422`).
4. **CSRF & Session Security:** Sanctum `statefulApi()` enforces `X-XSRF-TOKEN` validation (`HTTP 419` when missing) on mutating browser requests, paired with session regeneration on login (`AuthService::establishSessionOrToken`).
5. **Rate Limiting:** `throttle:auth` (15/min/IP + per-email lockout after 5 failed attempts), `throttle:strict` (10/min on checkout & payments), and `throttle:api` protect against brute force and abuse.
6. **Sensitive Data Protection:** `User::$hidden` strips `password` and `remember_token`; `StoreSetting` separates `is_public` flags from internal config; `AdminFoundationController::settings` masks keys matching `secret|password|token|private_key` as `***REDACTED***`.
7. **Immutable Audit Trail:** `AuditLogService` records logins, order placements, payments, refunds, stock adjustments, role permission syncs, and settings updates with actor ID, IP address, user agent, and old/new diffs.

---

## 3. Running Security & End-to-End Tests

```powershell
cd funbikes-rebuild\backend
php vendor/bin/pint --test
php artisan test --filter=AdminDashboardSecurityTest
php artisan test
```

```powershell
cd funbikes-rebuild\frontend
npm.cmd run lint
npx.cmd tsc --noEmit
npm.cmd run build
npx.cmd playwright test --reporter=list
```
