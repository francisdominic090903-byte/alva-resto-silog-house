# Constraints

Last reviewed: 2026-11-29 by Alva Resto Team

## Floor (always enforced, no setup required)
- `legacy_frontend/` is strictly READ-ONLY — never edit, move, or delete any file inside it.
- No secrets, passwords, SMTP credentials, or `DATABASE_URL` strings in source code or SQL seeds.
- No raw SQL string interpolation — every SQL query must use PDO prepared statements (`$pdo->prepare()` + bound parameters).
- No state-changing mutations (`DELETE`, status update, CRUD create/edit) on `GET` requests.
- No unescaped dynamic values in HTML or email views — always use `e()`.
- No unimplemented stubs (`throw new \RuntimeException('Not implemented')`, empty `catch {}`).
- This file (`CONSTRAINTS.md`) does not get weakened to make a change pass.

## Enforced with Numbers & Commands

| Dimension | Rule | Checked by | Runs at |
|-----------|------|-----------|---------|
| PHP Syntax | Zero syntax errors in all PHP files | `Get-ChildItem -Recurse -Filter *.php api,src,scripts \| ForEach-Object { php -l $_.FullName }` | Every edit / task end |
| PHP Compatibility | Strict PHP 8.2–8.5 forward-compatible code (`declare(strict_types=1);`, explicit `?Type`, no dynamic properties) | `php -l` + `code-reviewer` agent | Every PHP edit |
| Schema Truth | Queries reference ONLY the 8 exact Supabase tables (`users`, `php_sessions`, `menu_items`, `promotions`, `orders`, `order_items`, `menu_search_logs`, `activity_logs`) | `/health` `information_schema` check + code review | Phase 1 & Phase 4 |
| Security: CSRF & Auth | All `POST` routes verify CSRF via `hash_equals()`; `/admin/*` enforces `role === 'admin'`; checkout re-fetches DB prices | `security-auditor` subagent + manual HTTP test | Phase 3 & Phase 4 |
| Accessibility | Zero critical or serious WCAG 2.2 AA violations | `accessibility-auditor` + Chrome DevTools inspection | Phase 4 |
| Performance | `LCP <= 2500ms`, `CLS <= 0.1`, optimized `.webp` images in `public/assets/` | `web-performance-auditor` + Chrome DevTools | Phase 2 & Phase 4 |

## Measured, Not Yet Enforced

| Metric | Today | Direction |
|--------|-------|-----------|
| Menu image payload | Legacy `.webp` up to 8.76 MB | Must be reduced significantly when copied to `public/assets/menu/` |
| PHP serverless functions | 1 (`api/index.php`) | Must stay `<= 12` (Vercel Hobby limit) |

## Exceptions

| ID | Rule | Path | Reason | Owner | Expires |
|----|------|------|--------|-------|---------|
| — | None | — | — | — | — |
