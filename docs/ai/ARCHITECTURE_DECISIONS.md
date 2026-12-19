# Architecture Decisions

> Canonical rules: [AGENTS.md](../../AGENTS.md). Recorded 2026-12-19 from a source audit. **Verified** means the decision is visible in code. **Inferred** means it is likely intent but not documented by the team. **Open** means it needs a human decision. Do not present inferred items as confirmed.

## Verified decisions

| ID | Decision | Evidence |
| --- | --- | --- |
| V-01 | Framework-less procedural PHP with a front controller and file-based routing | `index.php`, `router/*`, no framework or Composer |
| V-02 | One database for all tenants. Tenant resolved by HTTP host. Isolation through `<entity>_site_id` columns | `lib/modules/siteStatus.php`, `checkMainDomain.php`, schema scripts |
| V-03 | One app per site, chosen from the DB (`app_path`). Views resolved by `SITE_APP` / `USER_TYPE` / `SITE_THEME` / `SITE_VERSION` path conventions | `lib/configuration/{default,directory}.php` |
| V-04 | Procedural mysqli with a global `$connection` and `utf8mb4`. No ORM, no PDO | `lib/modules/connection.php` |
| V-05 | Site configuration stored as key/value rows and exposed as PHP constants | `siteStatus.php` |
| V-06 | Cookie-based auth with DB-backed device sessions and cross-site SSO for site groups | `lib/modules/isLogin.php`, `lib/modules/sso.php` |
| V-07 | Dashboard versioning per site (`site_dashboard_version`). V3 is a server-rendered shell plus a jQuery SPA loader | `router/admin.php`, `assets/js/app.js` |
| V-08 | The V3 dashboard consumes JSON from `api/v3/`, one action per file | `api/v3/**` |
| V-09 | No foreign keys. Integrity is maintained in application code | Schema scripts (0 `FOREIGN KEY`) |
| V-10 | Schema evolution through append-only repair scripts and per-module guarded migrations. No migration framework | `repair-database.php`, `migrate-crm-schema.php` |
| V-11 | Third-party PHP libraries are vendored by hand, not managed by Composer | `lib/resource/payment-gateway/*`, `lib/configuration/mail/` |
| V-12 | Integer status codes model business lifecycles | `docs/status-codes.md`, status columns |
| V-13 | WhatsApp is handled by a separate Node service (Baileys) | `services/whatsapp-gateway/` |
| V-14 | Conventional Commits for commit messages | `git log` |

## Inferred decisions

| ID | Inference | Basis |
| --- | --- | --- |
| I-01 | V3 dashboard and V3 API are the strategic direction. V1/V2 and legacy `api/` are maintenance-only | Recent commits target V3; existing `.agents` rules mandate V3 |
| I-02 | Minimum PHP is 8.0 in production | First-party PHP 8.0 syntax exists in production-facing code. The production version is not verified |
| I-03 | Global input escaping plus `extract()` was the original anti-SQL-injection strategy | `router/index.php` |
| I-04 | Base64 entity IDs in V3 are for URL obfuscation, not security | Usage pattern |
| I-05 | Hosting is shared/cPanel-style with FTP deploys | `.ftpquota` in `.gitignore`; no deploy tooling |
| I-06 | MongoDB was planned for analytics but never adopted | `MONGO_DB_CONNECTION_URL` defined, no usage |

## Open questions (need a human decision)

| ID | Question | Impact |
| --- | --- | --- |
| Q-01 | What exact PHP version runs in production? | Lets agents use 8.1+ features. Until answered, code must stay 8.0-compatible |
| Q-02 | What MySQL/MariaDB version runs in production, and what is its `sql_mode` and time zone? | Installer compatibility, date handling |
| Q-03 | Should secrets move out of tracked files (env / untracked config) and be rotated? | High-severity exposure today |
| Q-04 | Should the roughly 145 unauthenticated V3 endpoints (including `control_panel/*` and `workflows.php`) get `LOGIN_CHECK` + role checks? | Critical security exposure |
| Q-05 | Standardise the V3 envelope (`status` string + `message`) and migrate the JS consumers? | Consistency. Breaking change if done carelessly |
| Q-06 | Adopt a CSRF token mechanism? | Security for cookie-authenticated mutations |
| Q-07 | Migrate password hashing to `password_hash` with rehash-on-login? | Security |
| Q-08 | Should `.agents/` (Antigravity config) be committed instead of git-ignored, so the team shares it? | Cross-agent consistency |
| Q-09 | Introduce automated checks (PHPStan level 0–1, `php -l` in CI, PHPUnit for helpers)? | Quality |
| Q-10 | Fix `enableButtonWithCTA` (it leaves the button disabled) and the `?v=time()` cache busting? | UX and performance |
| Q-11 | Where are cron schedules defined in production? | Operations |

## Technical limitations

- Global state (`extract()`, constants defined at runtime) makes behaviour depend on include order and request parameters.
- A request-level SQL escape plus per-file escaping risks double-escaping and gives a false sense of safety.
- No automated tests, so every change is verified manually.
- Directory/file name collisions under `api/v3/` bypass the router.
- `.php` URLs are 302-redirected, which drops POST bodies.
- The installer is incompatible with MySQL 8 (`NO_AUTO_CREATE_USER`).
- `router/admin.php` lowercases absolute paths, which breaks on case-sensitive filesystems if `ROOT` contains uppercase letters.
