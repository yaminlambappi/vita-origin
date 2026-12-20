# Deploying Vita-Origin

This guide covers a production deployment of Vita-Origin on Google Cloud with Cloudflare-managed DNS. It assumes a single Compute Engine VM running Nginx and PHP-FPM, Cloud SQL for MySQL, and Cloud Storage for files. Adapt the paths if you use a different layout.

## 1. Architecture

```
Browser ──HTTPS──▶ Cloudflare (proxy, DNS) ──HTTPS (Full strict)──▶ Nginx ─▶ PHP-FPM (Laravel)
                                                                     │
                       Cloud SQL (MySQL 8) ◀─────────────────────────┤
                       Cloud Storage: public media bucket ◀──────────┤
                       Cloud Storage: private product files ◀────────┤
                       Queue worker (Supervisor) + cron scheduler ───┘
```

- **Work:** the public site presents services, a portfolio, and a project inquiry form. Vita-Origin does not take card payments.
- **Queue:** notification emails run on the queue. Without a running worker, mail waits until a worker starts.

## 2. Server requirements

- PHP 8.2+ (8.3 recommended) with these extensions: `bcmath`, `ctype`, `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip` (and `redis` if you use Redis).
- Composer 2, Node.js 18+ and npm. Node is only needed at build time.
- MySQL 8 (Cloud SQL recommended), Nginx, Supervisor and cron.
- PHP limits that match your largest product file:
  ```ini
  upload_max_filesize = 512M
  post_max_size = 520M
  memory_limit = 256M
  max_execution_time = 120
  ```

## 3. First-time setup

```bash
# Directory layout used by deploy/scripts/deploy.sh
sudo mkdir -p /var/www/vita-origin/{releases,shared}
sudo mkdir -p /var/www/vita-origin/shared/storage/{app/public,app/private/assets,framework/{cache/data,sessions,views},logs}
sudo chown -R "$(id -un)":www-data /var/www/vita-origin
sudo chmod -R g+rwX /var/www/vita-origin/shared/storage
cp .env.example /var/www/vita-origin/shared/.env   # then edit, see section 4

# First release
REPO_URL=git@github.com:<you>/vita-origin.git deploy/scripts/deploy.sh main

# Generate the key once and initialize staff access and launch content.
cd /var/www/vita-origin/current
php artisan key:generate --force
php artisan db:seed --force
php artisan optimize

```

Then install the system services:

```bash
sudo cp deploy/nginx/vita-origin.conf /etc/nginx/sites-available/vita-origin && sudo ln -s ../sites-available/vita-origin /etc/nginx/sites-enabled/
sudo cp deploy/supervisor/vita-origin-worker.conf /etc/supervisor/conf.d/ && sudo supervisorctl reread && sudo supervisorctl update
sudo cp deploy/cron/vita-origin /etc/cron.d/vita-origin
sudo nginx -t && sudo systemctl reload nginx
```

Sign in at `https://vita-origin.local/login` as `superadmin` with `SUPERADMIN_PASSWORD`, change the password immediately, then work through the dashboard's **launch checklist**.

## 4. Environment reference (production)

Secrets live only in `/var/www/vita-origin/shared/.env`, never in git or the database.

| Variable | Production value / notes |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (never `true` in production) |
| `APP_URL` | `https://vita-origin.local` |
| `APP_KEY` | generated once with `php artisan key:generate`; keep a secure backup |
| `FORCE_HTTPS` | `true` |
| `TRUSTED_PROXIES` | `*` only if the origin accepts traffic **exclusively** from Cloudflare (enforce with a firewall); otherwise list Cloudflare's IP ranges |
| `SECURITY_HSTS` | `true` once HTTPS works everywhere |
| `SESSION_DRIVER` | `database` (or `redis`) |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_LEVEL` | `warning` (or `error`) |
| `DB_*` | Cloud SQL credentials (private IP or Cloud SQL Auth Proxy) |
| `QUEUE_CONNECTION` | `database` (or `redis`) |
| `CACHE_STORE` | `database` (or `redis`) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` | your transactional email provider (Postmark, SES, Mailgun, SMTP, …) |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `hello@vita-origin.local` and `Vita-Origin` (configure SPF/DKIM/DMARC in Cloudflare DNS for that sender) |
| `MEDIA_DISK` | `gcs` (or `public` for local media) |
| `ASSETS_DISK` | `gcs_private` (or `assets` for private local storage) |
| `GCS_PROJECT_ID` | your GCP project ID |
| `GCS_KEY_FILE` | path to a service-account key, or empty to use the VM's attached service account |
| `GCS_PUBLIC_BUCKET`, `GCS_PUBLIC_URL` | public media bucket and its URL (e.g. `https://storage.googleapis.com/<bucket>`) |
| `GCS_PRIVATE_BUCKET` | private product-file bucket |
| `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD` | used only by the first `db:seed`; use a strong password |
| `USER_DEFAULT_PASSWORD` | temporary password for staff accounts created in the admin; change from the default |

Store settings that aren't secret (brand, contact details, SEO, analytics IDs, homepage content) are edited in **Admin → Content → Store settings**.

## 5. Google Cloud Storage

1. Create two buckets with **uniform bucket-level access**:
   - **Public media**, e.g. `vita-origin-media`. Grant `allUsers` the *Storage Object Viewer* role, or put it behind Cloud CDN and set `GCS_PUBLIC_URL` to the CDN URL.
   - **Private files**, e.g. `vita-origin-files`. Keep public access prevention **enforced** and enable object versioning.
2. Give the VM's service account (or the key in `GCS_KEY_FILE`) *Storage Object Admin* on both buckets. Signed download URLs also need the *Service Account Token Creator* role on that service account when no key file is used.
3. Set `MEDIA_DISK=gcs`, `ASSETS_DISK=gcs_private` and the `GCS_*` variables.

Files already uploaded to local disks are not moved automatically. Upload them again from the product admin, or copy them with `gsutil` and keep the stored paths.

## 6. Queue worker and scheduler

- **Worker:** `deploy/supervisor/vita-origin-worker.conf` runs two `queue:work` processes. Jobs retry with backoff, and permanently failed jobs are listed by `php artisan queue:failed` and can be retried with `php artisan queue:retry all`.
- **Scheduler:** `deploy/cron/vita-origin` runs `schedule:run` every minute. It handles scheduled publishing (every 5 minutes), Gumroad reconciliation (hourly), and queue and log pruning.
- **After every deploy:** `php artisan queue:restart` (the deploy script does this).

## 7. Deploying updates and rolling back

For routine updates on the VM:

```bash
cd /var/www/vita-origin/current
git pull
```

The production checkout uses fast-forward pulls. Its post-merge hook installs locked dependencies, builds assets, runs migrations, refreshes Laravel caches, reloads PHP-FPM and restarts queue workers. Laravel uses the shared storage directory through the release's `.shared-storage` link. Run pulls as the deployment user with sudo access. An already-current pull does not run Git hooks. If the hook reports a failure, retry with `bash deploy/scripts/update-release.sh` in the current release.

In-place pulls update the active release. To retain a pre-update checkout for rollback, deploy into a new release:

```bash
REPO_URL=git@github.com:<you>/vita-origin.git /var/www/vita-origin/current/deploy/scripts/deploy.sh <tag-or-branch>
```

The script clones into a new release directory, installs dependencies, builds assets, runs migrations, caches config, routes, views and events, switches the `current` symlink, reloads PHP-FPM and restarts workers. It keeps the last five releases.

To roll back:
1. Point `current` at the previous release: `ln -sfn /var/www/vita-origin/releases/<previous> /var/www/vita-origin/current`.
2. Reload PHP-FPM and run `php artisan queue:restart`.
3. Migrations are forward-only. If the bad release changed the schema, restore the database from a backup taken before the deploy instead of running `migrate:rollback` on live data.

## 8. Backups

- **Database:** enable Cloud SQL automated daily backups with point-in-time recovery, and take an on-demand backup before each deploy that includes migrations.
- **Files:** object versioning on both buckets. If you use local disks, back up `/var/www/vita-origin/shared/storage/app` daily.
- **Secrets:** keep an offline copy of the production `.env`, especially `APP_KEY`. License keys are encrypted with it and can't be read without it.
- Test a restore regularly.

## 9. Health checks and monitoring

| Check | How |
|---|---|
| Application up | `GET https://vita-origin.local/up` returns `200` (point an uptime monitor here) |
| Queue running | `supervisorctl status vita-origin-worker:*`; `php artisan queue:monitor database:default --max=100` |
| Failed jobs | `php artisan queue:failed` (expect empty) |
| Scheduler running | **Admin → Sales → Webhook events** stays current; `storage/logs` shows no scheduler errors |
| Gumroad delivery | dashboard alerts for failed or rejected webhook events and unmapped orders |
| Errors | `storage/logs/laravel-*.log`, or the log viewer at `/log-viewer` (superusers only) |

## 10. Security checklist

- [ ] `APP_DEBUG=false` and `APP_ENV=production`.
- [ ] Cloudflare SSL/TLS mode is **Full (strict)** with an origin certificate, and "Always Use HTTPS" is on.
- [ ] The origin firewall only allows HTTP(S) from Cloudflare, and SSH is restricted.
- [ ] `FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES` configured.
- [ ] The private bucket enforces public access prevention, and the local `storage/app/private` directory is not web-served.
- [ ] The `superadmin` password has been changed, and staff have only the roles they need (**Admin → Admin Console → User Roles**).
- [ ] The log viewer (`/log-viewer`) and API docs (`/docs/api`) return `403` for non-superusers. This is enforced by gates.
- [ ] Legal pages have been reviewed and published.

## 11. Post-deploy verification

1. `https://vita-origin.local/` and a product page load, and `view-source` shows a canonical URL and Product JSON-LD.
2. `https://vita-origin.local/sitemap.xml` lists the published products, and `https://vita-origin.local/robots.txt` disallows `/admin` and `/account`.
3. Send a Gumroad test ping and confirm a processed event plus a *Test* order.
4. Submit the contact form and confirm the notification email arrives.
5. Request a library sign-in link for a customer email and confirm the email arrives.

### Studio AI assistant

The public assistant uses Vertex AI in `vidgen-504817`. The PHP runtime needs Google Application Default Credentials with permission to call Vertex AI in that project. On Google Cloud, attach a service account with the Vertex AI User role to the workload. For local development, `gcloud auth application-default login` supplies ADC. Credentials stay on the server.

`GOOGLE_CLOUD_PROJECT` and `STUDIO_ASSISTANT_MODEL` override the project and model. `STUDIO_ASSISTANT_ENABLED=false` disables the public assistant. `CHATBOT_DAILY_CAP` sets the shared daily model-call budget for the assistant and legacy demo. The greeting makes no model call. Conversation context and editable inquiry drafts use the configured Laravel cache and expire after two hours of inactivity for conversations, or two hours from creation for drafts.

Under **Studio → Homepage → AI assistant knowledge**, edit visitor-facing business guidance. Published packages, prices, services, payment terms and FAQs are read at reply time.
