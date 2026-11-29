# Implementation Plan: Alva Resto Ordering Management & Promotional System

Source spec: [SPEC.md](../SPEC.md)

## Overview
Upgrade Alva Resto Silog House's static promotional website into a Pure PHP 8.2–8.5 full-stack ordering, promotional, analytics, and email notification platform powered by Supabase PostgreSQL (`pdo_pgsql` Session Mode pooler), custom PostgreSQL PHP sessions (`php_sessions`), PHPMailer SMTP, and Vercel's single front-controller architecture.

## Architecture Decisions
- **Pure PHP + Front Controller (`api/index.php`)**: Keeps Vercel serverless function count at 1 and aligns directly with semester PHP curriculum.
- **Exact 8-Table Supabase Alignment**: Strict mapping to `users`, `php_sessions`, `menu_items`, `promotions`, `orders`, `order_items`, `menu_search_logs`, and `activity_logs` with zero unapproved schema drift.
- **Database-Backed Sessions (`PgSessionHandler`)**: Eliminates ephemeral `/tmp` session loss across Vercel serverless invocations.
- **35 Flat Menu Item Rows**: Multi-variant dishes (Tapsilog Pork/Beef, Inasal variants, Kare-Kare variants, Pares/Lomi/Batchoy/Burger sizes) are modeled as individual `menu_items` rows sharing their dish photo for simple CRUD and accurate "Most Ordered" analytics.
- **Security by Default**: PDO prepared statements only, `hash_equals()` CSRF on all POST requests, `e()` output escaping, `password_hash()`/`password_verify()`, `session_regenerate_id(true)`, and server-side checkout price re-validation.

## Task List

### Phase 1: Setup, Architecture, DB Alignment & Core Plumbing
- [ ] Task 1: Governance, Constraints, Spec & Task Docs (`AGENTS.md`, `CONSTRAINTS.md`, `SPEC.md`, `tasks/plan.md`, `tasks/todo.md`)
- [ ] Task 2: Project Config & Dependencies (`.gitignore`, `.env.example`, `composer.json`, `vercel.json`, `git init`, `composer install`)
- [ ] Task 3: Canonical DB Schema, Idempotent Seed & CLI Admin Script (`database/schema.sql`, `database/seed.sql`, `scripts/create_admin.php`)
- [ ] Task 4: Core Pure-PHP Infrastructure (`src/Core/*`, `src/Config/*`, `src/bootstrap.php`, `api/index.php` with `/health` and `/`)
- [ ] Checkpoint 1A (Pre-`.env`): `php -l` zero errors, `legacy_frontend/` untouched, `/health` and `/` return HTTP 200 locally
- [ ] Checkpoint 1B (Post-`.env`): Live `/health` confirms Supabase connection, 8 tables verified, `database/seed.sql` applied, admin provisioned via `scripts/create_admin.php`

### Phase 2: UI/UX, Brand Migration & Public Promotional Pages
- [ ] Task 5: Copy & optimize image assets from `legacy_frontend/` to `public/assets/`
- [ ] Task 6: Shared PHP layouts & partials (`main.php`, `admin.php`, navbar, footer, flash) preserving Black/Amber/Cream/Espresso branding
- [ ] Task 7: Public Home (`/`), About (`/about`), Gallery (`/gallery`), Contact (`/contact` + PHPMailer + `CONTACT_INQUIRY` log)
- [ ] Task 8: Dynamic Menu (`/menu`) with category pills, live search logged to `menu_search_logs`, trending search chips, and Add-to-Cart forms
- [ ] Checkpoint 2: All public pages responsive with zero broken assets and fast WebP loads

### Phase 3: Auth, Ordering, Admin CRUD, Logs & PHPMailer
- [ ] Task 9: Customer Auth (`/register`, `/login`, `/logout`) + `MailService` welcome email + `activity_logs`
- [ ] Task 10: Session Cart & Checkout (`/cart`, `/checkout`) with DB transaction + server-side price validation + itemized confirmation email
- [ ] Task 11: Customer Order History (`/orders`, `/orders/{id}`) + pending-order POST+CSRF cancellation
- [ ] Task 12: Admin Analytics Dashboard (`/admin`) — KPIs, Most Ordered, Most Searched & Zero-Match Demand
- [ ] Task 13: Admin Menu CRUD (`/admin/menu`) + Order Management (`/admin/orders` with auto status-update email)
- [ ] Task 14: Admin Promotions CRUD (`/admin/promotions`), Email Center (`/admin/emails`), and Activity Logs (`/admin/logs`)
- [ ] Checkpoint 3: End-to-end customer & admin flows verified with real Supabase rows and SMTP emails

### Phase 4: Verification, Hardening & Vercel Launch
- [ ] Task 15: Run specialist audits (`security-auditor`, `code-reviewer`, `accessibility-auditor`, `web-performance-auditor`, `test-engineer`) and fix findings
- [ ] Task 16: Live browser verification via Chrome DevTools MCP (`browser-testing-with-devtools`)
- [ ] Task 17: Clean git commits & Vercel production deployment (`vercel.json` + production Env Vars)
- [ ] Checkpoint 4: Production Vercel URL verified end-to-end

### Phase 5: Class Defense Presentation & Documentation
- [ ] Task 18: Architecture Decision Records (`docs/adr/`) and project `README.md`
- [ ] Task 19: Interactive HTML class defense presentation deck (`slides`)

## Risks and Mitigations
| Risk | Impact | Mitigation |
|---|---|---|
| Supabase RLS enabled on all 8 tables | High | Verify connection role (`postgres` / pooler role) bypasses RLS or ensure queries work cleanly during Checkpoint 1B `/health` |
| `php_sessions.last_activity` column type mismatch (`INTEGER` vs `TIMESTAMPTZ`) | High | Inspect `information_schema.columns` in `/health` during Checkpoint 1B and align `PgSessionHandler` immediately |
| Oversized legacy `.webp` files (up to 8.76 MB) | Medium | Optimize copies into `public/assets/` during Phase 2 without touching `legacy_frontend/` |
| Vercel `vercel-php` Node runtime deprecation | Medium | Target `vercel-php@0.9.0` with PHP 8.2–8.5 forward-compatible code and verify live Vercel build in Phase 4 |
