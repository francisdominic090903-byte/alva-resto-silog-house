# AGENTS.md — Alva Resto Ordering Management & Promotional System

This file defines the mandatory architecture, security contract, folder layout, and skill routing rules for all agents working in this repository.

## 1. Project Identity & Hard Constraints
- **Project**: Alva Resto: Web-Based Ordering Management and Promotional System (Alva Resto Silog House, Rodriguez Street, Brgy. 8, San Jose de Buenavista, Antique — Open 24/7).
- **Read-Only Reference**: `legacy_frontend/` is strictly READ-ONLY. Never edit, move, or delete anything inside `legacy_frontend/`. Copy/optimize assets into `public/assets/` instead.
- **Brand Identity**: Preserve Alva Resto's Black (`#000000`), Amber (`#F59E0B` / `amber-400`/`amber-500`), Warm Cream (`#FAF5EB`), and Deep Espresso (`#2C1A12`) visual language, using `Playfair Display` (display) + `Inter` (UI/body).

## 2. Strict Tech Stack & Deployment Architecture
- **Backend**: Pure PHP (HTML5 + Tailwind CSS rendered in server-side PHP views). Do NOT introduce React, Vue, Next.js, Laravel, Symfony, or Node.js backends.
- **PHP Version Compatibility**: Local environment runs **PHP 8.2.12** (`pdo_pgsql`, `openssl`, `mbstring`, `curl` enabled) with **Composer 2.10.3**. Write strict PHP 8.2–8.5 forward-compatible code (explicit `?Type` nullable parameters, no dynamic properties, `declare(strict_types=1);` where appropriate) so code runs cleanly on both local PHP 8.2 and active Vercel PHP runtimes (`vercel-php` on supported Node 22+ runtime).
- **Database**: Supabase PostgreSQL accessed **ONLY** via PHP PDO (`pdo_pgsql`) using `DATABASE_URL` connected to Supabase's Shared Pooler in **Session Mode** (port `5432`, `sslmode=require`, IPv4-compatible, native prepared statements supported). **NEVER** use `mysqli` or `mysql_*`.
- **Serverless Sessions**: Custom PHP `SessionHandlerInterface` backed by PostgreSQL table `php_sessions` so `$_SESSION` persists reliably across Vercel serverless invocations.
- **Email**: `phpmailer/phpmailer` via Composer + `vlucas/phpdotenv` for local `.env` loading (Vercel Environment Variables in production). **NEVER** hardcode SMTP credentials, passwords, or API keys.
- **Vercel Deployment**: Single PHP front-controller (`api/index.php`) + static assets in `public/` configured via `vercel.json` to stay within Vercel's serverless function limits.

Read `CONSTRAINTS.md` before writing code. Do not weaken it to make a change pass.

## 3. Canonical Folder Structure
```text
/
├── AGENTS.md                  # This architecture & governance file
├── CONSTRAINTS.md             # Enforced quality bar & security/perf gates
├── SPEC.md                    # V1 functional and technical specification
├── composer.json              # phpmailer/phpmailer, vlucas/phpdotenv
├── vercel.json                # Single front-controller routing + vercel-php runtime
├── .env.example               # Template for DATABASE_URL, SMTP_*, APP_* (never commit .env)
├── .gitignore                 # Ignores .env, vendor/, logs, OS junk
├── api/
│   └── index.php              # Single Vercel front-controller & router
├── public/
│   └── assets/
│       ├── images/            # Optimized copies of logo, bg, gallery photos
│       ├── menu/              # Optimized copies of dish images
│       └── js/                # Lightweight vanilla JS (cart/search/UI helpers)
├── scripts/
│   └── create_admin.php       # CLI-only admin account provisioning script
├── src/
│   ├── bootstrap.php          # Autoload, env, error handling, PDO, PgSessionHandler, CSRF
│   ├── Config/                # Database.php, Env.php
│   ├── Core/                  # helpers.php, Router.php, PgSessionHandler.php, Csrf.php, Auth.php, View.php, Logger.php
│   ├── Services/              # MailService.php, CartService.php, OrderService.php
│   ├── Controllers/           # PublicController, AuthController, CartController, OrderController, AdminController
│   └── Views/
│       ├── layouts/           # main.php, admin.php, partials/ (navbar, footer, flash)
│       ├── public/            # home, about, menu, gallery, contact
│       ├── auth/              # login, register
│       ├── customer/          # cart, checkout, orders, order_detail
│       ├── admin/             # dashboard, menu, orders, promotions, emails, logs
│       └── emails/            # HTML email templates (welcome, order_confirm, status_update, promo)
├── database/
│   ├── schema.sql             # Canonical PostgreSQL schema (8 Supabase tables)
│   └── seed.sql               # Idempotent seed data for Alva Resto menu items & promos
├── tasks/                     # Plan & checklist artifacts (plan.md, todo.md)
└── legacy_frontend/           # READ-ONLY reference of original static website
```

## 4. Mandatory Security & Quality Rules
1. **Prepared Statements Only**: Every SQL query must use PDO prepared statements (`$pdo->prepare()` + bound parameters). Zero raw SQL string interpolation.
2. **Schema Truth (Exact 8 Supabase Tables — Do NOT rename or add `categories`)**:
   - `users` (`id`, `fullname`, `email`, `phone`, `address`, `password_hash`, `role`, `created_at`)
   - `php_sessions` (`id`, `data`, `last_activity`)
   - `menu_items` (`id`, `name`, `category`, `description`, `price`, `image_url`, `is_available`, `is_featured`, `created_at`, `updated_at`) — stores category text directly in `menu_items.category`
   - `promotions` (`id`, `title`, `subtitle`, `badge_text`, `discount_label`, `is_active`, `starts_at`, `ends_at`, `created_at`)
   - `orders` (`id`, `order_code`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `order_type`, `delivery_address`, `payment_method`, `notes`, `total_amount`, `status`, `created_at`, `updated_at`)
   - `order_items` (`id`, `order_id`, `menu_item_id`, `item_name`, `unit_price`, `quantity`, `subtotal`)
   - `menu_search_logs` (`id`, `query_text`, `normalized_query`, `matched_count`, `user_id`, `searched_at`)
   - `activity_logs` (`id`, `user_id`, `actor_email`, `action`, `details`, `ip_address`, `created_at`)
   - Contact form inquiries submit via POST + CSRF, email `SMTP_USER` via PHPMailer, and log `'CONTACT_INQUIRY'` to `activity_logs` (no extra table).
3. **CSRF Protection**: Every state-changing request (`POST`) must validate a per-session CSRF token via `hash_equals()`. Never execute deletes, status updates, or mutations on `GET`.
4. **Output Escaping**: Escape all dynamic output rendered into HTML or email templates using a shared helper `e(string $val): string` wrapping `htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
5. **Authentication & Sessions**:
   - Use `password_hash($pw, PASSWORD_DEFAULT)` and `password_verify()`.
   - Call `session_regenerate_id(true)` on login/signup and clear session cookies cleanly on logout.
   - Enforce `HttpOnly`, `SameSite=Lax`, and `Secure` (when HTTPS) session cookies.
   - Enforce strict role checks (`role === 'admin'`) server-side on every `/admin/*` route and action.
6. **Server-Side Integrity**: Cart checkout MUST re-fetch dish prices and availability from PostgreSQL on the server; never trust client-submitted prices or totals.
7. **Audit Logging**: Record logins, signups, failed logins, order placements, order status changes, menu/promo CRUD, and sent emails in `activity_logs`.
8. **PHP Lint Gate**: Run `php -l <file>` after creating or editing any PHP file; zero syntax errors permitted.
9. **Anti-Hallucination**: Always inspect actual files before referencing paths, image filenames, menu items, or schema columns.

## 5. Skill Routing & Specialist Agent Policy
Always prioritize the Pure PHP + Supabase + Vercel rules above generic skill defaults. Activate ONLY the phase-appropriate skills:

- **Phase 1 — Setup, Architecture & DB**:
  - Skills: `using-agent-skills`, `constraint-driven-development`, `source-driven-development`, `spec-driven-development`, `planning-and-task-breakdown`.
- **Phase 2 — UI/UX, Brand & Public/Promo Pages**:
  - Skills: `ui-ux-pro-max`, `design-system`, `brand`, `banner-design`, `ui-styling`, `frontend-ui-engineering` (strictly HTML5 + Tailwind CSS inside PHP views).
- **Phase 3 — Auth, Ordering, Admin CRUD, Analytics, Logs & PHPMailer**:
  - Skills: `incremental-implementation`, `api-and-interface-design`, `security-and-hardening`, `doubt-driven-development`.
- **Phase 4 — Verification, Hardening & Vercel Launch**:
  - Skills: `browser-testing-with-devtools`, `debugging-and-error-recovery`, `accessibility-engineering`, `code-review-and-quality`, `performance-optimization`, `git-workflow-and-versioning`, `shipping-and-launch`.
  - Specialist Subagents: `security-auditor`, `code-reviewer`, `accessibility-auditor`, `web-performance-auditor`, `test-engineer`.
- **Phase 5 — Defense Presentation & Documentation**:
  - Skills: `slides`, `documentation-and-adrs`.
- **Excluded Skills (DO NOT activate)**:
  - `mcp-app-development`, `swarm_pane`, `swarm_monitor`, `migrate-workflows`, `migrate-agent-settings`, `deprecation-and-migration`, `ci-cd-and-automation`.
