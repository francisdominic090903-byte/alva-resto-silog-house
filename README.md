# Alva Resto: Web-Based Ordering Management and Promotional System

A full-stack Pure PHP web application built for **Alva Resto Silog House** (Rodriguez Street, Brgy. 8, San Jose de Buenavista, Antique — Open 24/7). This project upgrades Alva Resto's static promotional website into a production ordering, customer account, analytics, and email notification platform deployed on Vercel with Supabase PostgreSQL.

**Live Production Site:** https://alva-resto-silog-house.vercel.app

---

## Core Features

### 1. Public Storefront & Promotional Pages
- **Homepage (`/`)**: Black-and-amber Alva Resto brand experience with live active promotions banner, featured bestsellers, and quick ordering links.
- **Dynamic Menu (`/menu`)**: 35 seeded Filipino comfort dishes across 6 categories (*Silog Classics*, *Rice Bowls & Specials*, *Soups & Noodles*, *Unli & Sizzling*, *99ers Combos*, *Snacks & Add-ons*) with category filtering, keyword search, trending search chips, real-time availability badges, and instant Add-to-Cart actions. Every menu search is logged to `menu_search_logs` for demand analytics.
- **About (`/about`) & Gallery (`/gallery`)**: Brand story, 24/7 dining highlights, and optimized WebP customer and menu photography.
- **Contact (`/contact`)**: Store details, embedded Google Map, and a CSRF-protected inquiry form that sends email via PHPMailer and logs `CONTACT_INQUIRY` to `activity_logs`.

### 2. Customer Accounts, Cart, Checkout & Order History
- **Authentication (`/register`, `/login`, `/logout`)**: Secure account creation and sign-in using `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, rolling rate limiting, and branded welcome emails.
- **Session Cart & Transactional Checkout (`/cart`, `/checkout`)**: Persistent PostgreSQL-backed session cart supporting quantity updates, removal, and dine-in / pickup / delivery checkout. Totals and item availability are always re-fetched and calculated server-side inside a PostgreSQL transaction before saving to `orders` and `order_items`, followed by an itemized order confirmation email.
- **Order History (`/orders`)**: Customers can track live order statuses (`pending`, `preparing`, `ready`, `completed`, `cancelled`) and cancel their own `pending` orders via CSRF-protected POST requests.

### 3. Admin Panel, Analytics & Email Center (`/admin/*`)
All `/admin*` routes strictly enforce server-side `Auth::requireAdmin()` role verification against PostgreSQL:
- **Analytics Dashboard (`/admin`)**: Real-time KPI cards (*Registered Users*, *Total Orders*, *Pending Orders*, *Completed Revenue*), *Most Ordered Menu Items*, *Most Searched / Requested Keywords* (flagging `0`-match queries as unmet customer demand), and *Recent 10 Orders*.
- **Menu Management (`/admin/menu`)**: Full CRUD for dishes, pricing, categories, availability/featured toggles, and optimized local WebP asset selection or external HTTPS image URLs.
- **Order Management (`/admin/orders`)**: Filterable/searchable order queue with status progression and automated customer status-update emails.
- **Promotions Management (`/admin/promotions`)**: Full CRUD and active/inactive toggles controlling storefront promotional banners.
- **Promotional Email Center (`/admin/emails`)**: Branded HTML + plain-text broadcast composer via PHPMailer (`SMTPKeepAlive`) for sending campaigns to all registered customers or testing delivery to a single email address.
- **System Activity Logs (`/admin/logs`)**: Searchable audit trail recording logins, failed logins, signups, order placements, status updates, CRUD actions, contact inquiries, and email dispatches.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | Pure PHP (PHP 8.5 via `vercel-php@0.9.0` on Vercel; PHP 8.2+ compatible locally), single serverless front-controller (`api/index.php`) |
| **Database** | Supabase PostgreSQL via PHP PDO (`pdo_pgsql`, Shared Pooler Session Mode, port `5432`, `sslmode=require`) |
| **Sessions** | Custom `SessionHandlerInterface` (`src/Core/PgSessionHandler.php`) backed by the `php_sessions` table for stateless serverless persistence |
| **Frontend** | Server-rendered HTML5, Tailwind CSS, Playfair Display & Inter typography, lightweight vanilla JS (`public/assets/js/app.js`), and compressed WebP media |
| **Email & Config** | `phpmailer/phpmailer` (Gmail SMTP / STARTTLS) + `vlucas/phpdotenv` |
| **Deployment** | Vercel Edge CDN (`public/` static output) + Vercel Serverless PHP (`api/index.php`) |

### Security Controls Implemented
- **Prepared Statements Only**: All database queries use PDO prepared statements (`$pdo->prepare()`) with bound parameters across the 8 Supabase tables (`users`, `php_sessions`, `menu_items`, `promotions`, `orders`, `order_items`, `menu_search_logs`, `activity_logs`).
- **CSRF Protection**: Every state-changing `POST` route verifies a per-session token using `hash_equals()`.
- **Output Escaping**: All dynamic HTML and email template output is escaped through `e()` (`htmlspecialchars` with `ENT_QUOTES | ENT_SUBSTITUTE`, `UTF-8`).
- **Hardened Sessions & Headers**: `HttpOnly`, `SameSite=Lax`, and HTTPS `Secure` cookies; strict mode enabled; `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and `Permissions-Policy` headers configured in both PHP and `vercel.json`.

---

## Folder Structure

```text
/
├── api/
│   └── index.php                 # Single Vercel front-controller & HTTP router
├── database/
│   ├── schema.sql                # Canonical 8-table PostgreSQL schema
│   └── seed.sql                  # Idempotent seed data (35 menu items + 3 promotions)
├── public/
│   └── assets/
│       ├── css/alva.css          # Custom accessibility & brand styles
│       ├── images/               # Optimized logo, hero background & gallery WebPs
│       ├── js/app.js             # Mobile menu toggle & lightweight UI helpers
│       └── menu/                 # Optimized WebP dish photography
├── scripts/
│   ├── create_admin.php          # CLI-only admin account provisioning script
│   └── optimize_assets.php       # Asset compression utility
├── src/
│   ├── bootstrap.php             # Autoload, env, headers, PDO, PgSessionHandler, CSRF
│   ├── Config/                   # Database.php, Env.php
│   ├── Core/                     # Auth, Csrf, Logger, PgSessionHandler, Router, View, helpers
│   ├── Services/                 # CartService, MailService, OrderService
│   ├── Controllers/              # PublicController, AuthController, CartController, OrderController, AdminController
│   └── Views/
│       ├── layouts/              # main.php, admin.php, partials/ (navbar, flash, footer)
│       ├── public/               # home, about, menu, gallery, contact
│       ├── auth/                 # login, register
│       ├── customer/             # cart, orders
│       └── admin/                # dashboard, menu, orders, promotions, emails, logs
├── tasks/                        # Project plan (plan.md) & checklist (todo.md)
├── .env.example                  # Environment variable template (safe placeholders only)
├── .vercelignore                 # Excludes dev/docs/legacy folders from Vercel bundle
├── composer.json                 # phpmailer/phpmailer & vlucas/phpdotenv
└── vercel.json                   # Vercel outputDirectory, vercel-php@0.9.0 runtime & rewrites
```

---

## Quick Local Setup

### Prerequisites
- **PHP 8.2+** with extensions: `pdo_pgsql`, `openssl`, `mbstring`, `curl`
- **Composer**
- A **Supabase PostgreSQL** project (Shared Pooler — Session Mode URI on port `5432` with `sslmode=require`)
- An **SMTP account** (e.g., Gmail with a 16-character App Password)

### Steps
1. **Install PHP dependencies:**
   ```bash
   composer install
   ```
2. **Configure environment variables:**
   Copy `.env.example` to `.env` and fill in your local/Supabase/SMTP values (never commit `.env`):
   ```bash
   cp .env.example .env
   ```
   Reference keys in `.env.example`:
   - `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`
   - `DATABASE_URL`
   - `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_ENCRYPTION`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME`
3. **Initialize and seed the database:**
   Run `database/schema.sql` and `database/seed.sql` in the Supabase SQL Editor (or via `psql`) to create the 8 tables and load all 35 menu items and initial promotions.
4. **Create an administrator account (CLI only):**
   ```bash
   php scripts/create_admin.php
   ```
5. **Start the local development server:**
   ```bash
   php -S 127.0.0.1:8000 -t public api/index.php
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Production Deployment Notes

The repository is configured for zero-build deployment on **Vercel**:
- Framework Preset: `Other` (no build command; `outputDirectory` set to `public` in `vercel.json`)
- PHP Serverless Runtime: `vercel-php@0.9.0` mapped to `api/*.php`
- Set all production environment variables (`APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `DATABASE_URL`, `SMTP_*`) in **Vercel Project Settings → Environment Variables**.
