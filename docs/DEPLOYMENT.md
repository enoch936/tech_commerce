# Deployment

Target: cPanel shared hosting (PHP 8.4.27 or later, MySQL/MariaDB, no Redis, no root access).

## 1. Prepare the account

- Select **PHP 8.4** in MultiPHP Manager / Select PHP Version. PHP **8.4.27+** is required; older 8.4 builds are not supported.
- Enable extensions for both the web PHP runtime and CLI: `bcmath`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `mysqlnd`, `openssl`, `pdo_mysql`, `pdo_sqlite` (tests only), `tokenizer`, `xml`, `zip`. GD is required for secure image decoding, metadata stripping, and resizing; enabling it only for CLI does not enable it for the web server.
- Create a MySQL database and user in cPanel and note the database name, username, password and host.
- Confirm SSH access (or cPanel Terminal) is available for Composer and Artisan commands.

## 2. Document root

The Laravel document root must be `public/`, never the project root.

- Clone/upload the project to a directory outside the web root where possible, e.g. `/home/USER/tech_commerce/`.
- In cPanel, set the domain's document root to `/home/USER/tech_commerce/public` (Domains → Change Document Root, or point an addon domain there).
- `public/index.php`, `public/assets/**` and `public/docs/**` are the only files that should be reachable over HTTP. Verify that `https://example.com/composer.json` returns 404.
- Make `storage/`, `storage/framework/**`, `storage/logs/` and `bootstrap/cache/` writable by the PHP user (`chmod 775`, owned by the cPanel user; avoid `777`).

## 3. Install dependencies

From SSH in the project directory:

```bash
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
```

Keep `composer.lock` in sync with `composer.json`; deploy the lock file unchanged. Do not run `composer update` on production.

## 4. Environment

Copy `.env.example` to `.env`, generate a key, then set production values:

```bash
cp .env.example .env
php artisan key:generate
```

Minimum production settings:

```dotenv
APP_NAME="Easy Tech"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://example.com
LOG_CHANNEL=daily
LOG_DAYS=14

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=DB_NAME
DB_USERNAME=DB_USER
DB_PASSWORD=DB_PASSWORD
HASH_VERIFY=true

CACHE_DRIVER=file
SESSION_DRIVER=file
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=smtp

SANCTUM_STATEFUL_DOMAINS=example.com,www.example.com
SESSION_SECURE_COOKIE=true
PAYMENT_WEBHOOK_SECRET=replace-with-gateway-secret
SANDBOX_WEBHOOK_SECRET=replace-with-sandbox-secret
TELEBIRR_WEBHOOK_SECRET=replace-with-telebirr-secret
```

Use `database` instead of `file` for cache/session/queue when the hosting account has several processes or you need shared state; publish the corresponding tables with `php artisan session:table`, `php artisan cache:table` and `php artisan queue:table` if those migrations are not already present, then migrate. Never commit `.env` or real credentials.

After changing `.env` or config, rebuild caches:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Keep `HASH_VERIFY=true` in production. If migrating from a database with legacy
password hashes, temporarily set it to `false` only for the migration window;
Laravel rehashes passwords with the configured driver after successful login.
Restore `true` once all legacy hashes have been upgraded.

## 5. Database migrations

```bash
php artisan migrate --force
```

Run migrations from the same release directory the web root points at. Keep migrations additive and backward compatible where possible (expand, deploy, migrate, contract) so the previous release can still read the schema during a switch. For destructive migrations use a short maintenance window:

```bash
php artisan down --retry=60
php artisan migrate --force
php artisan up
```

## 6. Scheduler and queue without Redis

cPanel cron (cron type: *Once per minute*):

```cron
* * * * * /usr/local/bin/php /home/USER/tech_commerce/artisan schedule:run >> /dev/null 2>&1
```

Use the PHP 8.4 binary path reported by `which php` or cPanel's Select PHP Version page; some hosts use `/usr/local/bin/php84` or `/usr/bin/php`.

`QUEUE_CONNECTION=database` stores jobs in the `jobs` table; no Redis service is needed. Long-running `queue:work` daemons are often killed on shared hosting, so use short, non-overlapping cron invocations:

```cron
* * * * * flock -n /home/USER/tech_commerce/storage/framework/queue.lock /usr/local/bin/php /home/USER/tech_commerce/artisan queue:work --stop-when-empty --tries=3 --timeout=60 >> /home/USER/tech_commerce/storage/logs/worker.log 2>&1
```

`flock -n` prevents overlapping workers; `--stop-when-empty` keeps each run short. On a VPS or when SSH daemons are permitted, prefer a supervisor-managed `php artisan queue:work --tries=3 --timeout=60` process instead. Failed jobs are inspected with `php artisan queue:failed`; retry with `php artisan queue:retry all`.

The admin notification center and navigation counts use authenticated database-backed requests every 10 seconds; they do not require Redis, a queue worker, or a WebSocket daemon. Changes to the current admin resource reload its list automatically unless a form has unsaved edits.

## 7. HTTPS and security

- Install AutoSSL / a valid certificate and force HTTPS for the domain in cPanel.
- Keep `APP_URL` on `https://`, set `SESSION_SECURE_COOKIE=true`, and never send bearer tokens or webhook secrets over plain HTTP.
- Restrict gateway webhook routes by signature (see `docs/API.md`); do not disable signature checks to "fix" a failing webhook.
- Set `APP_DEBUG=false` and `APP_ENV=production`; error pages must not reveal stack traces or `.env` values.
- Deny access to dotfiles and block direct access to `storage/` at the web-server level.

## 8. Logs, backups and monitoring

- `LOG_CHANNEL=daily` with `LOG_DAYS=14` keeps `storage/logs/laravel-YYYY-MM-DD.log` manageable; add the queue worker log from step 6 to the same rotation policy.
- Monitor HTTP 5xx rates, failed jobs (`failed_jobs`), queue depth (`jobs`), disk usage and payment/webhook failures daily.
- Back up nightly: database dump (`mysqldump`) plus code and uploaded files, stored off-site with at least 7 daily and 4 weekly copies. Include `.env` in a **separate, encrypted** backup because it contains secrets.
- Test a restore quarterly, and verify backups before any migration or release.

## 9. Zero-downtime-ish release steps

1. Build the new release in a sibling directory (`/home/USER/tech_commerce_next`), install dependencies and warm all caches there.
2. Run additive migrations in advance; make code compatible with both old and new schema.
3. Smoke-test the new release via a staging domain or host header before switching.
4. Switch traffic: change the cPanel document root to the new `public/`, or swap a release symlink if cPanel allows it. Keep the previous directory intact.
5. Smoke-test production immediately: home page, `GET /api/catalog/home`, login, cart, checkout quote, payment confirmation, admin login.
6. If anything fails, point the document root back to the previous release and restore its database schema only if the new migrations were destructive. This is why destructive migrations should be split into a later release.
7. After a stable period, remove old releases and prune caches/logs.

## 10. Post-deploy checklist

- `php artisan --version` reports Laravel 12 and PHP 8.4.27+.
- `https://example.com/` and `https://example.com/api/catalog/home` return 200.
- `GET https://example.com/api/docs/openapi` serves the OpenAPI document.
- Scheduler and queue cron entries exist and write no errors.
- `APP_DEBUG=false`, HTTPS forced, backups configured, logs rotating.

## 11. Frontend build step

Run the production asset build before each deployment:

```bash
npm ci
npm run build
npm test
```

Deploy `public/build/` with the release. New product options, the hero wordmark and saved admin views use only existing Laravel/Alpine/Vite assets; no additional queue worker or Redis service is required.
