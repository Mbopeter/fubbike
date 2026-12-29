# Production Deployment, Operations & Recovery Guide (`Step 15`)

This runbook documents production environment setup, MySQL 8 migrations, encrypted backups, HTTPS/Nginx reverse proxy configuration, builds, logging/monitoring, and incident recovery for `funbikes-rebuild` (ApexTrail E-Commerce).

---

## 1. Pre-Deployment Checklist

- Confirm `APP_ENV=production` and `APP_DEBUG=false` in `backend/.env` (see [backend/.env.production.example](../../backend/.env.production.example)).
- Generate unique `APP_KEY` (`php artisan key:generate --show`) and configure live `STRIPE_KEY`, `STRIPE_SECRET`, and `STRIPE_WEBHOOK_SECRET` with `STRIPE_SANDBOX_DRIVER=stripe_api`. Never set `local_test` in production.
- Never commit `.env` or `.env.production` secrets to Git.
- Replace fictional seeded demo credentials (`dev-admin@apextrail.example`, `dev-rider@apextrail.example`) and demo coupon `TRAIL10DEMO` before opening public traffic (never run `db:seed` blindly on an existing production DB).

---

## 2. Production Build Instructions

### Backend (Laravel 12 + PHP 8.2+ + MySQL 8 + Redis)

```bash
cd /var/www/funbikes-rebuild/backend
composer install --no-dev --optimize-autoloader
cp .env.production.example .env   # Populate secrets securely
php artisan storage:link
php artisan migrate --force       # Applies all 14 versioned migrations atomically per file
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Frontend (Next.js 16 App Router)

```bash
cd /var/www/funbikes-rebuild/frontend
cp .env.production.example .env.production
npm ci --omit=dev
npm run build
```

Manage both `next start -p 3000` and Laravel `queue:work redis` under process supervision using [deploy/supervisor/apextrail-workers.conf.example](../../deploy/supervisor/apextrail-workers.conf.example).

---

## 3. HTTPS & Web Server Configuration

1. Terminate TLS 1.2/1.3 at Nginx via Let's Encrypt (`certbot --nginx -d www.apextrail.example`).
2. Enforce `301` redirect from HTTP `:80` to HTTPS `:443`, `Strict-Transport-Security`, `X-Frame-Options: SAMEORIGIN`, and `X-Content-Type-Options: nosniff` using [deploy/nginx/apextrail.conf.example](../../deploy/nginx/apextrail.conf.example).
3. Restrict PHP execution strictly to Laravel `/api/*` and `/sanctum/*` routes via PHP-FPM; block `.php` execution inside `/storage/` uploads and block dotfiles (`.env`, `.git`).
4. Bind MySQL (`3306`) and Redis (`6379`) to `127.0.0.1` or a private VPC subnet so neither port is exposed publicly.

---

## 4. Database Migrations & Encrypted Backups

### Running Migrations Safely

```bash
php artisan down --retry=60
php artisan migrate --force
php artisan up
```

### Automated Encrypted Backups & Restore Verification

- Install [deploy/scripts/backup-mysql.sh.example](../../deploy/scripts/backup-mysql.sh.example) into `/usr/local/sbin/backup-apextrail-mysql.sh` with `chmod 700`.
- Schedule via cron (e.g., `0 2 * * *` daily) supplying `BACKUP_ENCRYPTION_KEY` via a root-only environment file (`0400`).
- Verify backups regularly onto a staging DB before relying on them:

```bash
openssl enc -d -aes-256-cbc -pbkdf2 -pass env:BACKUP_ENCRYPTION_KEY \
  -in apextrail_prod_YYYYMMDD_HHMMSS.sql.gz.enc \
| gunzip \
| mysql -u apextrail_app -p apextrail_staging_verify
```

---

## 5. Logging, Telemetry & Monitoring

- **Health Probe:** Monitor `GET /api/v1/health` (`200 OK` verifying live app boot and database connectivity; returns `503` without internal traces on DB failure).
- **Request Correlation:** `LogApiRequests` middleware attaches UUID `X-Request-Id` to every response and writes structured entries to Laravel's `api` channel.
- **Security Telemetry:** Unauthorized access (`403`) and rate-limit violations (`429`) log to the `security` channel; critical catalog/order/payment/RBAC mutations persist permanently in `audit_logs`.
- **Recommended Production Monitors:** Uptime monitor on `/api/v1/health` (60s interval), Nginx 5xx error-rate alert, Stripe webhook delivery failure alert in Stripe Dashboard, and disk space monitor for `/var/backups` & `storage/logs`.

---

## 6. Incident Recovery Procedures

| Incident | Immediate Recovery Steps |
| --- | --- |
| **Bad application release** | `php artisan down`, switch symlink/Git tag back to last known good commit, re-run `php artisan config:cache && php artisan route:cache`, restart Supervisor (`supervisorctl restart all`), `php artisan up`. |
| **Failed schema migration** | Restore pre-deploy encrypted MySQL snapshot taken before `php artisan migrate --force` (or roll back the single batch via `php artisan migrate:rollback --step=1` if additive/non-destructive). |
| **Stripe webhook outage** | Trigger **Resend** in Stripe Dashboard; `PaymentService::processStripeWebhook()` deduplicates via `payment_transactions.provider_event_id` so replaying events never double-charges or double-commits inventory. |
| **Suspected token/secret leak** | Rotate compromised `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` / `APP_KEY`, revoke active Sanctum tokens (`DELETE FROM personal_access_tokens`), invalidate Redis sessions (`php artisan cache:clear`), and inspect `/admin/audit-logs`. |
