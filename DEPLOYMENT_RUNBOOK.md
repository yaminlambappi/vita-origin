# PRODUCTION DEPLOYMENT & RECOVERY RUNBOOK — Vita-Origin

**Target Application:** Vita-Origin Enterprise Platform  
**Isolation Mandate (`AGENTS.md §2.1`):** Vita-Origin shares server infrastructure with LamLab. **Never** modify LamLab's directory, database, `.env`, storage, Nginx vhost, queue workers, or systemd services.

---

## 1. Pre-Deployment Checklist & Backup

1. **Verify Environment Isolation:**
   ```bash
   php artisan env
   # Confirm DB_DATABASE, APP_URL, CACHE_PREFIX, and SESSION_COOKIE are Vita-Origin specific.
   ```
2. **Create Pre-Deployment Database & Storage Backup:**
   ```bash
   BACKUP_TS=$(date +%Y%m%d_%H%M%S)
   mysqldump --single-transaction --routines --triggers "$DB_DATABASE" | gzip > "/var/backups/vita-origin/db_${BACKUP_TS}.sql.gz"
   tar -czf "/var/backups/vita-origin/storage_${BACKUP_TS}.tar.gz" storage/app
   ```

---

## 2. Safe Zero-Destruction Deployment Steps

1. **Enter Maintenance Mode (Vita-Origin only):**
   ```bash
   php artisan down --retry=60
   ```
2. **Pull Verified Release & Install Locked Dependencies:**
   ```bash
   git fetch origin
   git checkout vita-origin/main-work
   composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
   npm ci
   npm run build
   ```
3. **Run Forward-Only Database Migrations (Never `migrate:fresh` or `db:wipe` in Production):**
   ```bash
   php artisan migrate --force
   ```
4. **Sync Idempotent Menus, Permissions & Operational Roles:**
   ```bash
   php artisan db:seed --class=Database\\Seeders\\OperationsRolesSeeder --force
   ```
5. **Optimize Caches & Storage Link:**
   ```bash
   php artisan storage:link
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan queue:restart
   ```
6. **Exit Maintenance Mode:**
   ```bash
   php artisan up
   ```

---

## 3. Post-Deployment Smoke Tests

- Verify public storefront (`GET /`, `GET /products`, `GET /about`, `GET /start`, `GET /contact`, `GET /order`, `GET /track-order`) returns `200 OK` with 3D liquid assets.
- Verify `/admin/console/component-preview`, `/log-viewer`, and `/docs/api` return `404`/`403` in production.
- Log in to `/admin/dashboard` and verify all 10 sidebar groups (`01 — Dashboard` through `10 — Administration`) and report exports (`.csv`, `.xlsx`, `.pdf`).

---

## 4. Rollback & Recovery Procedure

If post-deployment verification detects a critical issue:
1. `php artisan down`
2. Roll back the last migration batch if schema-related (`php artisan migrate:rollback --step=1 --force`) or restore `/var/backups/vita-origin/db_${BACKUP_TS}.sql.gz`.
3. Check out the previous release tag/commit, run `composer install --no-dev --optimize-autoloader`, `npm run build`, and `php artisan optimize:clear`.
4. `php artisan up`
