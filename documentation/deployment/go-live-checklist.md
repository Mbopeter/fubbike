# ApexTrail Production Go-Live Checklist

This checklist outlines every environment, database, payment, catalog, and security step required when promoting `funbikes-rebuild/` from local development to a live production server (including 1-click deployment via **Render Blueprint**).

---

## 0. Fast Deploy on Render (Blueprint `render.yaml`)

1. Push the repository to GitHub (`git push -u origin main`).
2. In the Render Dashboard, click **New → Blueprint** and select your GitHub repository.
3. Render automatically reads `render.yaml` at the repo root and provisions:
   - **`apextrail-db`** (Managed PostgreSQL)
   - **`apextrail-api`** (Dockerized Laravel 12 API on PHP 8.4 + Apache + OPcache)
   - **`apextrail-web`** (Next.js 16 Storefront & Admin UI)
4. Fill in the optional prompted environment variables (`ADMIN_SEED_EMAIL`, `ADMIN_SEED_PASSWORD`, and Stripe keys when ready to accept live payments) and click **Apply**.

---

## 1. Environment Configuration (Server-Only Secrets)

### Backend (`backend/.env`)
Copy `backend/.env.production.example` to `backend/.env` and populate every real secret:
- `APP_ENV=production`
- `APP_DEBUG=false` (never `true` in production)
- `APP_KEY=` generated via `php artisan key:generate --show`
- `APP_URL=https://api.your-domain.co.uk`
- `FRONTEND_URL=https://www.your-domain.co.uk`
- `CORS_ALLOWED_ORIGINS=https://www.your-domain.co.uk`
- `SANCTUM_STATEFUL_DOMAINS=www.your-domain.co.uk`
- `DB_CONNECTION=mysql` with MySQL 8 host, TLS, dedicated least-privilege DB user, and strong password
- `SESSION_DRIVER=redis`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`
- `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`
- `MAIL_MAILER=smtp` with verified domain SPF/DKIM/DMARC sender credentials
- `STRIPE_SANDBOX_DRIVER=stripe_api` with live `STRIPE_KEY`, `STRIPE_SECRET`, and `STRIPE_WEBHOOK_SECRET` (Note: `StripeGateway` blocks `local_test` automatically when `APP_ENV=production`)

### Frontend (`frontend/.env.production`)
Copy `frontend/.env.production.example` to `frontend/.env.production`:
- `NEXT_PUBLIC_APP_URL=https://www.your-domain.co.uk`
- `NEXT_PUBLIC_API_BASE_URL=https://www.your-domain.co.uk/api/v1`
- `BACKEND_INTERNAL_URL=http://127.0.0.1:8000` (if reverse-proxying on the same host)

---

## 2. Clean Production Database Initialization

**Do NOT run `DatabaseSeeder` (which contains fictional demo riders and passwords) in production.**
Run migrations and bootstrap with `ProductionSeeder`:

```bash
cd backend
php artisan migrate --force
ADMIN_SEED_EMAIL="admin@your-domain.co.uk" ADMIN_SEED_PASSWORD="REPLACE_WITH_16+_CHAR_PASSWORD" \
  php artisan db:seed --class=ProductionSeeder --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`ProductionSeeder` installs:
- Complete RBAC roles & permissions (`super_admin`, `store_admin`, `inventory_manager`, `order_manager`, `customer`)
- UK shipping methods (`uk-standard-parcel`, `uk-vehicle-pallet`, `showroom-collection`)
- Non-demo store settings
- Your initial Super Admin account strictly from the one-time environment variables

---

## 3. Replace Sample Assets & Content Before Opening Traffic

1. Log into `/admin/login` with your newly created Super Admin account and load your real:
   - Categories & nested spare-parts subcategories (`/admin/catalog`)
   - Brands (`/admin/catalog`)
   - Products, SKUs, variant pricing, stock counts, fitment links, and uploaded studio images (`/admin/products`)
   - Live discount rules and coupon codes (`/admin/marketing`)
   - Store announcement banner (`/admin/settings`)
2. Update your company's real legal/contact details (registered company name, VAT number, phone number, email address) in:
   - `frontend/src/components/layout/SiteHeader.tsx`
   - `frontend/src/components/layout/SiteFooter.tsx`
   - `frontend/src/app/terms/page.tsx`, `privacy/page.tsx`, `delivery/page.tsx`, `warranty/page.tsx`

---

## 4. Infrastructure, TLS & Background Workers

- Serve Laravel behind **Nginx + PHP-FPM** (see `deploy/nginx/apextrail.conf.example`) and Next.js with **`npm run start`** behind a process manager.
- Configure **Supervisor** for Laravel queue workers (see `deploy/supervisor/apextrail-workers.conf.example`).
- Enforce **HTTPS / TLS 1.3** certificates (Let's Encrypt / Cloudflare).
- Point Stripe dashboard webhooks to `https://api.your-domain.co.uk/api/v1/webhooks/stripe` with events `payment_intent.succeeded`, `payment_intent.payment_failed`, and `charge.refunded`.
- Schedule encrypted MySQL backups (`deploy/scripts/backup-mysql.sh.example`).

---

## 5. Pre-Launch Verification

Run the unified verification pipeline before every release:
```powershell
.\bin\verify-production-ready.ps1
```
