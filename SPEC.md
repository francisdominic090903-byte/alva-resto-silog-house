# Spec: Alva Resto Ordering Management & Promotional System — V1

## Objective
Upgrade the static promotional website (`legacy_frontend/`) of **Alva Resto Silog House** (Rodriguez Street, Brgy. 8, San Jose de Buenavista, Antique — Open 24/7) into a full-stack Pure PHP web application backed by Supabase PostgreSQL, serverless-safe database sessions, PHPMailer SMTP notifications, and Vercel deployment.

The system serves two user groups:
1. **Customers / Guests**: Browse promos, explore the dynamic menu (category filter + logged live search + trending chips), register/login, manage a persistent cart, place Dine-in / Pickup / Delivery orders with server-side price validation, track/cancel pending orders, and submit contact inquiries.
2. **Administrators (`role = 'admin'`)**: Monitor KPIs, Most Ordered dishes, and Most Searched / Zero-Match demand keywords; manage Menu Items CRUD, Order statuses (with auto-email updates), Promotional Banners CRUD, Promotional Email Center (single or broadcast), and filterable System Activity Logs.

## Tech Stack
- **Language / Views**: Pure PHP 8.2–8.5 (`PHP 8.2.12` local, `vercel-php@0.9.0` on Vercel), HTML5 + Tailwind CSS + Flowbite + FontAwesome + SweetAlert2 inside server-side PHP views.
- **Database**: Supabase PostgreSQL via PDO (`pdo_pgsql`) over Session Mode Pooler (`port 5432`, `sslmode=require`, `PDO::ATTR_EMULATE_PREPARES => false`).
- **Sessions**: Custom `\SessionHandlerInterface` (`PgSessionHandler`) persisted to `php_sessions`.
- **Dependencies (`composer.json`)**: `phpmailer/phpmailer` (`^6.9`), `vlucas/phpdotenv` (`^5.6`).
- **Hosting**: Vercel single front-controller (`api/index.php`) + static `public/` assets (`vercel.json`).

## Commands
```powershell
# Install PHP dependencies
composer install --no-interaction

# Lint all PHP files
Get-ChildItem -Recurse -Filter *.php api,src,scripts | ForEach-Object { php -l $_.FullName }

# Run local development server (mimicking Vercel routing)
php -S 127.0.0.1:8000 -t public api/index.php

# Provision an admin account (CLI only)
php scripts/create_admin.php --name="Admin Name" --email="admin@example.com" --password="StrongPassword123"
```

## Project Structure
- `api/index.php` — Single Vercel serverless front-controller & built-in dev server passthrough.
- `public/assets/` — Optimized static images, menu photos, and lightweight vanilla JS.
- `src/Config/` — Environment (`Env.php`) and PDO PostgreSQL connection (`Database.php`).
- `src/Core/` — `helpers.php`, `Router.php`, `View.php`, `PgSessionHandler.php`, `Csrf.php`, `Auth.php`, `Logger.php`.
- `src/Services/` — `MailService.php`, `CartService.php`, `OrderService.php` (Phase 3).
- `src/Controllers/` — Route controllers (`PublicController`, `AuthController`, `CartController`, `OrderController`, `AdminController`).
- `src/Views/` — Server-rendered PHP templates (`layouts/`, `public/`, `auth/`, `customer/`, `admin/`, `emails/`).
- `database/` — Canonical `schema.sql` and idempotent `seed.sql` matching the 8 Supabase tables.
- `scripts/` — CLI maintenance scripts (`create_admin.php`).
- `legacy_frontend/` — Read-only reference of the original static site.

## Code Style
```php
<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function verify(?string $submittedToken): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($submittedToken) || $sessionToken === '' || $submittedToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $submittedToken);
    }
}
```
- Strict types (`declare(strict_types=1);`), explicit `?Type` nullable hints, typed properties, no dynamic properties.
- Every SQL statement uses `$pdo->prepare()` + bound parameters.
- Every view output uses `e($value)`.

## Verification Strategy
- **Static**: `php -l` across all `.php` files after every edit.
- **Database & Session Smoke**: `GET /health` verifies `pdo_pgsql`, `openssl`, `mbstring`, `curl`, live Supabase connection, presence of all 8 tables, and session persistence in `php_sessions`.
- **Functional & Security (Phase 3–4)**: End-to-end customer & admin verification via Chrome DevTools, CSRF rejection checks, server-side checkout price integrity checks, and specialist subagent audits (`security-auditor`, `code-reviewer`, `accessibility-auditor`, `web-performance-auditor`, `test-engineer`).

## Boundaries
- **Always**: Use prepared statements, POST + CSRF on mutations, `e()` escaping, `password_hash()` / `password_verify()`, `session_regenerate_id(true)` on auth, and `php -l` after PHP edits.
- **Ask First**: Any change to the 8 Supabase table/column names, adding Composer packages, or deploying to production Vercel.
- **Never**: Modify `legacy_frontend/`, use `mysqli`, hardcode secrets/passwords, trust client-submitted order prices, or invent unapproved database tables/columns.

## Success Criteria
1. All 8 Supabase tables connect cleanly via Session Mode Pooler (`port 5432`, `sslmode=require`) and `php_sessions` persists across requests.
2. Customers can register, log in, search/filter the 35 seeded Alva Resto dishes, add to cart, checkout with server-validated totals, receive PHPMailer emails, and track/cancel pending orders.
3. Admins can view KPI/search demand analytics, manage menu items & promotions, update order statuses (triggering email), broadcast promos, and audit `activity_logs`.
4. Deployed on Vercel with zero fatal errors, passing accessibility/security/performance audits.

## Out of Scope (Deferred to V2)
- Online payment gateway webhooks (GCash/PayMaya live API) — V1 records payment method (`cash`, `gcash_manual`, etc.) for staff verification.
- Separate `categories` or `contact_messages` tables — V1 uses `menu_items.category` and `activity_logs` (`CONTACT_INQUIRY`).
- Real-time WebSocket kitchen display — V1 uses page refresh / status polling.
