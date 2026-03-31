# Shopify Logs Manager

Internal **multi-store** console for your support team: connect many Shopify shops, assign staff to stores, ingest **product** webhooks, keep **before/after** audit history, and optionally **rollback** via the Admin API.

Built with **Laravel**, **MySQL** (or SQLite for local dev), **Blade**, **Bootstrap 5**, and a custom admin theme (`resources/css/admin.css`).

---

## Features

- **Users & roles:** Super Admin, Admin, Support Staff — with policies and store-scoped data for support.
- **Stores:** Encrypted Admin API token and API client secret (webhook HMAC); active/inactive; team assignments.
- **Webhooks:** Single URL for all shops — resolved by `X-Shopify-Shop-Domain`; HMAC verification; idempotency; queued processing (`shopify-webhooks` queue).
- **Audit trail:** Product snapshots, field-level diffs (including variants, images, tags), paginated activity UI.
- **Dashboard:** Store scope, recent changes, webhook failures, summaries.
- **Auth:** Session login, forgot/reset password, profile.

---

## Requirements

- PHP **8.3+**, **Composer**
- **Node.js + npm** (optional but recommended for `npm run dev` / `npm run build` and Vite)
- **MySQL** in production (or **SQLite** for quick local use)

---

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure `.env` — at minimum `APP_URL`, `DB_*`, and `QUEUE_CONNECTION=database` (or `redis` in production).

```bash
php artisan migrate
php artisan db:seed
```

### First login (after `db:seed`)

| | Default |
|---|--------|
| **Email** | `admin@example.com` |
| **Password** | `ChangeMeNow!123` |

Override with `.env`:

```env
SEED_SUPER_ADMIN_EMAIL=you@company.com
SEED_SUPER_ADMIN_PASSWORD=your-secure-password
```

Then run `php artisan db:seed` again (the seeder uses `updateOrCreate` on that email).

---

## Queue worker (required for webhooks)

Webhooks enqueue `ProcessShopifyWebhookJob`. Without a worker, payloads stay queued.

```bash
php artisan queue:work --queue=shopify-webhooks,default
```

Use a process manager (Supervisor, systemd, etc.) in production.

---

## Shopify setup

1. In the app, **Stores → Add store**: `myshopify` domain, **Admin API access token**, and **API client secret** (same secret Shopify uses to sign webhooks).
2. In **Shopify Admin** (or Partner app), register the webhook URL (same for every shop):

   `https://your-app-domain/webhooks/shopify`

3. Subscribe to at least: `products/create`, `products/update`, `products/delete`.

API version is configurable in `.env`:

```env
SHOPIFY_API_VERSION=2024-10
```

---

## Frontend assets

The UI uses **Bootstrap 5** (CDN) plus project styles:

- **Source:** `resources/css/admin.css`
- **Vite:** listed in `vite.config.js`; run `npm install`, then `npm run dev` or `npm run build`.
- **Fallback:** if there is no Vite build or hot file, layouts load `public/css/admin.css`. After editing `resources/css/admin.css`, copy to `public/css/admin.css` or run a Vite build so the fallback stays current.

---

## Project layout (high level)

| Area | Path |
|------|------|
| Web UI & auth | `routes/web.php`, `app/Http/Controllers/` |
| Webhook ingress | `app/Http/Controllers/Webhook/ShopifyWebhookController.php` |
| Queue job | `app/Jobs/ProcessShopifyWebhookJob.php` |
| Snapshot & diff | `app/Services/ProductSnapshotService.php`, `ProductDiffService.php`, `ProductNormalizer.php` |
| Rollback | `app/Services/ProductRollbackService.php` |
| Policies | `app/Policies/` |
| Migrations | `database/migrations/` |
| Seeders | `database/seeders/DatabaseSeeder.php`, `RoleSeeder.php` |
| Views | `resources/views/` |

---

## Security notes

- Rotate seeded credentials immediately in production.
- Keep `APP_DEBUG=false` and use HTTPS in production.
- Store tokens rely on Laravel encryption (`APP_KEY` must be stable and secret).

---

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT). This application’s license follows your organization’s policy unless stated otherwise.
