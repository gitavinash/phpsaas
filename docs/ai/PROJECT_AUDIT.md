# Project Audit

> Read-only audit performed 2026-12-19 by an AI agent, to establish the AI instruction system. No application code, database, dependency or production configuration was changed. Secrets were seen but are **not** reproduced here.

## Scope and method

| Area | Method | Status |
| --- | --- | --- |
| Runtime and environment | `php -v` / `-m`, `php --ini`, Apache config, repo search for Docker, Composer and ini files | ✅ |
| Structure and entry points | Directory survey, `.htaccess`, `index.php`, router chain | ✅ |
| Architecture and request lifecycle | Read `router/*`, `lib/configuration/*`, `lib/modules/{connection,siteStatus,isLogin,sso}.php` | ✅ |
| Coding patterns | Sampled files in `router/`, `lib/`, `api/v3/` and `app/`; grep statistics | ✅ |
| Database | Schema scripts in `lib/resource/database/`, query pattern statistics. **No live DB inspected** | ✅ (static) |
| API | 258 V3 files sampled and grepped, legacy `api/`, `router/api.php` | ✅ |
| Frontend | V3 dashboard shell, `app.js`, asset loading, two visitor themes, inline-code counts | ✅ |
| Security and infrastructure | Auth, cookies, password hashing, CSRF, uploads, secrets, CORS, webhooks, cron | ✅ |
| Existing agent config | `.agents/` (Antigravity), parent `/opt/homebrew/{CLAUDE,AGENTS}.md` | ✅ |
| Production environment | Not reachable from the repo | ❌ UNKNOWN |

## Size

About 3,500 first-party PHP files: `app/` 2,342, `api/` 649 (V3: 258), `lib/` 423, `router/` 69, `cron/` 9. There are 37 app folders.

## Key findings

### Runtime
- PHP 8.4.6 locally (CLI = Apache `mod_php`). **Production PHP is UNKNOWN.** The code requires ≥ 8.0, and no 8.1+ features are used in first-party code. Policy: write PHP 8.0-compatible code.
- No Composer, no autoloader, no namespaces in first-party code. Libraries are vendored by hand.
- No test framework, static analysis, formatter configuration or CI.

### Architecture
- Procedural front controller with file-based routing. Globals come from `extract()` of request data and DB rows, plus runtime `define()`s.
- Multi-tenant by host name, with one database. Tenant isolation is by manual `site_id` filters.
- The V3 dashboard is a server-rendered shell plus a jQuery SPA loader that consumes `api/v3`.

### Inconsistencies
- Indentation: tabs in core files, 4 spaces in newer code.
- V3 bootstrap comes in two styles; the `config.php` + `connection.php` style lacks `LOGIN_CHECK`.
- V3 response envelope: string vs numeric `status`, and `msg` vs `message`.
- Role default varies (`customer` vs `administrator`).
- Input parsing varies per endpoint (only 10 use the documented `$reqData` merge).
- Timestamp column naming varies by table.
- Visitor themes mix Bootstrap 4, Bootstrap 5, Tailwind CDN and plain CSS.

### Inaccuracies found in the pre-existing `.agents/` rules (corrected in this system)

| Claim | Reality |
| --- | --- |
| SPA swaps `#content_wrapper` / `.main_container` | It swaps `main .container` |
| Server handles `X-SPA-Request` | The server ignores it and always renders the full page |
| `enableButtonWithCTA` re-enables the button | Bug: it sets `disabled = true` |
| `Swal.fire({icon: …})` | SweetAlert2 is 7.29.0, so the option is `type:` (`popUpMessage` handles both) |
| `.php` and slash URLs both work | `.php` URLs are 302-redirected and the POST body is lost |
| Skill endpoints `integration/create-payment-link.php`, `packages/generate-voucher.php` | These don't exist. The real ones are `leads/payment-link.php`, `operations/voucher.php` |
| "Zero inline CSS/JS" describes the codebase | It is a rule for new code only. Existing V3 views contain inline code |
| Path `app/dashboard/V3`, `/API/v3/` | The real paths are lower case: `app/dashboard/v3`, `api/v3` |

### Security (high-level; details in [SECURITY_STANDARDS.md](SECURITY_STANDARDS.md))

| Severity | Finding |
| --- | --- |
| Critical | About 145 V3 endpoints lack authentication, including `api/v3/control_panel/*` (platform-wide data) and `api/v3/workflows.php` |
| Critical | Production DB password, MongoDB URI, encryption keys and API keys are committed to git |
| High | 11 endpoints fall back to a non-existent `LOGIN_CHECK` file, which skips auth when they are hit directly |
| High | No CSRF protection. reCAPTCHA can be bypassed by leaving out the token |
| High | Salted SHA-256 passwords with loose comparison. `password_hash` is unused |
| Medium | About 211 responses leak `mysqli_error()`. Webhook without signature verification. Unauthenticated cron HTTP wrappers |
| Medium | Global `extract()` of request data lets parameters overwrite variables |
| Low | CORS `*` globally. Inline scripts. Stale minified assets |

### Agent-environment finding
The project lives under `/opt/homebrew`, so Claude Code also loads Homebrew's `/opt/homebrew/CLAUDE.md` → `/opt/homebrew/AGENTS.md`. Those are instructions for the Homebrew Ruby project: they forbid conventional-commit prefixes and tell agents to run `./bin/brew`. The new project `CLAUDE.md` and `AGENTS.md` explicitly override them.

## Unknowns and assumptions

| Unknown | Assumption used until resolved |
| --- | --- |
| Production PHP version | ≥ 8.0, so target 8.0 syntax |
| Production MySQL version, `sql_mode`, time zone | MySQL 5.7/8 compatible SQL. Prefer PHP-generated timestamps |
| Deployment method | Manual (FTP/cPanel inferred). Agents never deploy |
| Cron schedules | Not in the repo. Agents don't change schedules |
| Required PHP extension list | Inferred from usage (see DEVELOPMENT_WORKFLOW.md) |
| Exact live schema | Schema scripts plus runtime migrations. Verify columns in code before use |
