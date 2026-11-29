# Task Checklist: Alva Resto Ordering Management & Promotional System

## Phase 1: Setup, Architecture, DB Alignment & Core Plumbing
- [x] Inspect workspace, `legacy_frontend/`, PHP 8.2.12 extensions, and Composer 2.10.3
- [x] Lock exact 8-table Supabase schema in `AGENTS.md` and create `CONSTRAINTS.md`, `SPEC.md`, `tasks/plan.md`, `tasks/todo.md`
- [x] Create `.gitignore`, `.env.example`, `composer.json`, `vercel.json`, initialize git, and install Composer dependencies
- [x] Create canonical `database/schema.sql`, idempotent `database/seed.sql` (35 Alva Resto menu items + initial promos), and CLI-only `scripts/create_admin.php`
- [x] Build pure-PHP core (`src/Core/helpers.php`, `src/Config/Env.php`, `src/Config/Database.php`, `src/Core/PgSessionHandler.php`, `src/Core/Csrf.php`, `src/Core/Auth.php`, `src/Core/Logger.php`, `src/Core/View.php`, `src/Core/Router.php`, `src/bootstrap.php`, `api/index.php`)
- [x] **Checkpoint 1A (Pre-`.env`)**: Run `php -l` on all PHP files (0 errors), confirm `legacy_frontend/` untouched, verify `/health` and `/` locally via built-in PHP server
- [x] **Checkpoint 1B (Post-`.env`, after user adds secrets)**: Verify live `/health` (Supabase connection, 8 tables, `php_sessions` column types & session write), apply/verify `database/seed.sql` (35 menu items + 3 promotions verified idempotent); user runs `php scripts/create_admin.php` directly in terminal

## Phase 2: UI/UX, Brand Migration & Public Promotional Pages
- [x] Copy & optimize image assets from `legacy_frontend/` into `public/assets/` (40 WebP files: 39.47 MB -> 3.70 MB)
- [x] Build shared layouts & partials (`main.php`, `admin.php`, navbar, footer, flash)
- [x] Build Home (`/`), About (`/about`), Gallery (`/gallery`), and Contact (`/contact` with PHPMailer + `CONTACT_INQUIRY` log)
- [x] Build Dynamic Menu (`/menu`) with category filter, live search (`menu_search_logs`), trending chips, and Add-to-Cart
- [x] **Checkpoint 2**: Verify responsive UI, zero broken assets (`35/35` Supabase `image_url` verified), HTTP 200 across all public routes with zero PHP errors, and live `menu_search_logs` capture

## Phase 3: Auth, Ordering, Admin CRUD, Logs & PHPMailer
- [x] **Phase 3A — Centralized `MailService`** (`src/Services/MailService.php`: Welcome, Order Confirmation, Order Status Update, Contact Inquiry)
- [x] **Phase 3A — Customer Auth** (`/register`, `/signup`, `/login`, `/logout` with `password_hash`/`password_verify`, `session_regenerate_id(true)`, `activity_logs`)
- [x] **Phase 3A — Cart & Checkout** (`/cart`, `/cart/add`, `/cart/update`, `/cart/remove`, `/cart/clear`, `/checkout` with PDO transaction + server-side price validation + confirmation email)
- [x] **Phase 3A — Customer Order History** (`/orders`, `/orders/cancel` with owner + `pending`-only IDOR guard)
- [x] **Checkpoint 3A**: Full Phase 3A E2E smoke test + live Gmail SMTP verification passed (32/32 assertions)
- [x] **Phase 3B — Admin Dashboard, Menu CRUD, Order Management, Promotions CRUD, Email Center & Activity Logs** (`/admin/*`) + `code-reviewer` audit & hardening fixes
- [x] **Checkpoint 3**: Full customer & admin E2E flows, RBAC, CSRF, and live PHPMailer SMTP verified

## Phase 4: Verification, Hardening & Vercel Launch
- [x] **Phase 4A — Specialist Audits & Remediation** (`security-auditor`, `accessibility-auditor`, `web-performance-auditor`, `test-engineer`, `composer audit`)
- [x] **Phase 4A — Chrome DevTools Verification** (15/15 routes verified at Desktop `1440x900` & Mobile `390x844`: 0 console errors, 0 failed requests, 0 broken images, 0 horizontal overflow)
- [x] **Phase 4A — Vercel Production Hardening & Local Git Commits** (`vercel.json`, `.vercelignore`, secret hygiene verified)
- [x] **Phase 4B — Push to GitHub, Deploy to Vercel & Verify Production Endpoints/Sessions** (Live & verified at `https://alva-resto-silog-house.vercel.app`)

## Phase 5: Final Documentation & Wrap-Up
- [x] Create root `README.md` for instructor review (overview, live URL, core features, tech stack, folder structure, local setup)
- [x] Final project documentation wrap-up complete (presentation deck skipped per project decision)
