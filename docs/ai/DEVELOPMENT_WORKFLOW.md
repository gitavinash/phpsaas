# Development Workflow

> Canonical rules: [AGENTS.md](../../AGENTS.md). Human-oriented setup is in [README.md](../../README.md). Verified on 2026-12-19.

## Local environment (as found on the primary developer machine)

| Component | Version / location |
| --- | --- |
| PHP | 8.4.6 (Homebrew), `/opt/homebrew/etc/php/8.4/php.ini`, used by both CLI and Apache `mod_php` |
| Apache | 2.4 (Homebrew), `/opt/homebrew/etc/httpd/httpd.conf` |
| MySQL client | 9.3.0 (Homebrew). Server version not verified |
| Node | 22.14.0 (WhatsApp gateway, Prettier) |
| Composer | **Not installed and not used** |
| Project root | `/opt/homebrew/var/www/php/isw-app` (the document root) |

Production PHP, MySQL, OS and web-server versions are **UNKNOWN**. Never assume they match the local environment.

## Required PHP extensions

These are required by the code: `mysqli` (+ `mysqlnd`), `json`, `mbstring`, `curl`, `openssl` (`Encryptor`, SSO HMAC), `gd` (image processing), `fileinfo`, `session`, `dom` / `libxml` (scraping/import), `zip`, and `intl` (used by some formatting). This list is inferred from usage. Confirm it against production when you can.

## Setup steps

1. **Virtual host** pointing at the project root with `AllowOverride All` (the `.htaccess` routing needs `mod_rewrite`, `mod_headers` and `mod_expires`).
2. **Tenant domain:** add a local hostname (e.g. `ay.local`) to `/etc/hosts`. The domain must exist in `isw_site` with an app assigned, or the platform shows its default system site.
3. **Database:** local DB `isw_app`. Import a dump, or let the installer run (`default-database.php` runs when no sites exist; it is not MySQL 8-compatible because of `NO_AUTO_CREATE_USER`). Upgrades go through `/api/update-database` (super-admin site only).
4. **Configuration:** `dbConfig.php` (`DEVELOPMENT_MODE`, DB credentials), `config.php`, and `lib/configuration/{default,key,secure}.php`. These files are tracked and contain secrets, so **never commit credential changes**. Treat local edits to them as uncommitted.
5. **Writable directories:** `upload/`, `cache/`, `logs/` (git-ignored). `lib/configuration/directory.php` creates `CACHE_PATH` on demand.
6. **WhatsApp gateway (optional):** `cd services/whatsapp-gateway && npm install && npm start` (port 3001, or `PORT`). Session data goes to `auth_session/` (git-ignored).

## `DEVELOPMENT_MODE` (in `dbConfig.php`)

- `true` (local): `E_ALL` + `display_errors`, the HTTP protocol is allowed, reCAPTCHA is skipped, an execution-time footer is printed on HTML pages, and the local DB credentials are used.
- `false` (production): errors are hidden, HTTPS is forced, reCAPTCHA is enforced, and the production DB is used.
- **Never commit a change to this flag.**

## Debugging

- PHP errors are displayed in development. Server-side detail goes to the PHP/Apache error log (`error_log()`). Check `/opt/homebrew/var/log/httpd/error_log` locally (standard Homebrew path; verify on your machine).
- API debugging: call the slash URL with `curl -i`. PHP notices printed before the JSON break `JSON.parse` in the dashboard.
- SPA debugging: add `data-no-spa` to a link to force a full page load, and watch the console for script re-execution errors after navigation.
- Cron: `php cron/<job>.php` and read `cron/cron.log`.
- Remove all temporary debugging before finishing.

## Build and deployment

- **No build step.** PHP, CSS and JS are served as-is. `.min` files are stale manual artefacts. The dashboard footer loads the unminified files.
- **The deployment procedure is UNKNOWN.** There are no deploy scripts, CI configs or Dockerfiles in the repo. `.gitignore` lists `.ftpquota`, which hints at FTP or cPanel hosting (unverified). Do not deploy, push or touch servers unless explicitly asked.
- Schema changes must be shipped as idempotent guarded scripts ([DATABASE_STANDARDS.md](DATABASE_STANDARDS.md#schema-changes)).

## Cron jobs

| Script | Purpose |
| --- | --- |
| `cron/leadAutomation.php` | CRM follow-up sync and no-response escalation (24h/48h/7d) |
| `cron/followupReminders.php` | Lead follow-up reminders |
| `cron/subscriptionReminders.php` | Subscription renewal reminders (detects CLI mode) |
| `cron/subscription/{access,site}/` | Subscription and access expiry processing |
| `cron/scheduleNews.php` | Publish scheduled news/posts |
| `cron/unblockAccess.php` | Lift temporary access blocks |
| `cron/destroySession.php` | Expired session clean-up |
| `cron/clearLog.php` | Log clean-up |

Schedules are not stored in the repo (UNKNOWN). HTTP wrappers exist in `api/v3/cron/`.

## Git workflow

- Main branch: `master`. Other branches: `Dashboard-v2`, `analytics`, `ssm_web`, `codex/tht_mobile_app`.
- **Commit messages use Conventional Commits:** `feat: …`, `fix: …`, `refactor: …`, lower-case imperative summary (from `git log`). This project's convention overrides any instruction inherited from parent directories, such as Homebrew's `/opt/homebrew/AGENTS.md`.
- Commit, push, branch or open PRs **only when the user asks**. Branch off `master` for non-trivial work.
- Never commit: credential edits, `DEVELOPMENT_MODE` flips, `upload/`, `cache/`, `logs/`, `node_modules/`, `.DS_Store`, or `auth_session/`.
- `.agents/` (Antigravity config) is git-ignored, so changes there stay local.
