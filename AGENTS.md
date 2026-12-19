# AGENTS.md — ISW App

This is the **canonical instruction file** for every AI coding agent working in this repository: Claude Code, OpenAI Codex, GitHub Copilot, Cursor, Google Antigravity, Gemini CLI and others. Agent-specific files (`CLAUDE.md`, `.github/copilot-instructions.md`, `.cursor/rules/`, `.agents/rules/`, `.claude/`) only point here or add tool-specific mechanics. If they ever conflict with this file, this file wins. **The verified source code wins over all documentation.**

> **Parent-directory instructions do not apply.** This repo sits inside a Homebrew prefix. `/opt/homebrew/CLAUDE.md` and `/opt/homebrew/AGENTS.md` describe the Homebrew Ruby project. **Ignore them entirely** (no `./bin/brew`, no Ruby/Sorbet rules, and this project *does* use Conventional Commit prefixes).

## 1. Project overview

ISW is a **multi-tenant PHP SaaS platform**. One codebase and one MySQL database serve many websites. Each site is resolved by its HTTP host, runs one **app** (`app/<app>/`: Aleya travel CRM, CMS, e-commerce, logistics, Pangat bookings, IMS marble, link shortener …), and has a staff dashboard. The current dashboard is the **V3 SPA**, backed by the **V3 REST API**. Details: [docs/ai/PROJECT_OVERVIEW.md](docs/ai/PROJECT_OVERVIEW.md).

## 2. Technology stack

Procedural PHP (no framework, no Composer, no namespaces) · Apache + `.htaccess` front controller · MySQL via procedural **mysqli** (`utf8mb4`) · V3 dashboard: jQuery 3.4.1, SweetAlert2 7.29.0, Select2, Chart.js 3, DataTables, no Bootstrap · visitor themes: per-theme CSS (Bootstrap 4/5, Tailwind CDN) · PHPMailer, SMS gateways, Razorpay/Instamojo/Cashfree/PhonePe · Node.js WhatsApp gateway (`services/whatsapp-gateway`). No automated tests or CI.

## 3. PHP runtime requirements

- Local CLI and Apache: **PHP 8.4.6**. **Production: UNKNOWN.** First-party code already needs **≥ 8.0**.
- **Write PHP 8.0-compatible code.** Do not use 8.1+ features: enums, readonly, `never`, `new` in initializers, first-class callables `f(...)`, typed class constants, property hooks, `array_find`, `json_validate` …. Avoid 8.x deprecations, e.g. write `?Type $x = null`, not `Type $x = null`. Full list: [docs/ai/PHP_CODING_STANDARDS.md](docs/ai/PHP_CODING_STANDARDS.md#php-version-compatibility).
- `php -l` only proves 8.4 syntax, so review new syntax manually.
- Never change PHP versions, `php.ini` or server config without explicit authorization.

## 4. Architecture overview

`.htaccess` → `index.php` → `router/index.php`:

1. `siteStatus.php` connects (`$connection`) and resolves the site by domain. It `extract()`s the site row and turns site config rows into constants.
2. `lib/configuration/index.php` defines `SITE_ID`, `SITE_APP`, `USER_TYPE`, `SITE_VERSION` and the path constants.
3. Every request value is SQL-escaped and `extract()`ed into globals.
4. A dispatch switch sends requests to `router/api.php` (`/api/…`), `router/admin.php` (`/dashboard/…`), `routerManager.php` (visitor pages) or `formManager.php` (`type` forms).

**Real files and directories bypass the router.** URLs containing `.php` are 302-redirected to slash URLs, which drops POST bodies. Auth is `require_once LOGIN_CHECK;` (`lib/modules/isLogin.php`), which sets `USER_ID` and `$site_access_type`. Details: [docs/ai/ARCHITECTURE.md](docs/ai/ARCHITECTURE.md).

## 5. Directory structure

| Path | Responsibility |
| --- | --- |
| `router/` | Routing and dispatch |
| `lib/configuration/` | Bootstrap constants, keys, mail/SMS senders |
| `lib/modules/` | Connection, auth (`isLogin.php`, `sso.php`), uploads, site status |
| `lib/functions/` | Helper libraries, **loaded on demand** (`require_once UTIL_FUNCTIONS;` …) |
| `lib/resource/` | Vendored SDKs, payment gateways, email templates, meta/schema, `database/` schema scripts |
| `api/v3/<module>/<action>.php` | **Current REST API** (all new dashboard endpoints) |
| `api/<feature>/`, `api/<app>/`, `api/v2/` | Legacy APIs and form handlers (maintain in place) |
| `app/dashboard/v3/default/desktop/` | **V3 SPA dashboard** (views + `assets/css`, `assets/js`) |
| `app/<app>/visitor/<theme>/desktop/` | Public site themes |
| `app/<app>/<user_type>/desktop/`, `app/dashboard/v2/` | Legacy dashboards |
| `cron/` | Scheduled CLI jobs |
| `docs/` | `status-codes.md`, `api/` (V3 spec, OpenAPI), `ai/` (agent docs) |
| `upload/`, `cache/`, `logs/` | Runtime data (git-ignored, never commit) |

## 6. Coding conventions

- **Follow the file you are editing:** its indentation (tabs in old core files, 4 spaces elsewhere), brace style and naming. New files use 4 spaces.
- Functions are camelCase, with an `isw` prefix for shared platform helpers. Constants are UPPER_SNAKE. Files are kebab-case in `router/`, `api/` and `app/`, camelCase in `lib/`.
- Omit the closing `?>` in logic files. Wrap shared helpers in `function_exists` guards. Include with `require_once` plus path constants.
- **Never mass-format and never rename existing identifiers**, including misspelled ones (`communicatipn.php`, `$genarateError`, roles `superwiser` / `receiption`).

## 7. PHP development standards

Stay procedural: no new classes, namespaces, autoloaders or Composer unless the module already uses them. Cast input explicitly and use `===` in new code. Initialise every variable, because `extract()` means request parameters can pre-set globals. Never leave debug output behind. See [docs/ai/PHP_CODING_STANDARDS.md](docs/ai/PHP_CODING_STANDARDS.md) and [docs/ai/BACKEND_STANDARDS.md](docs/ai/BACKEND_STANDARDS.md).

## 8. Database standards

- Tables are `isw_<entity>` (core) or `isw_<app>_<entity>` (`$tableNamePrefix`). Columns are entity-prefixed (`enquiry_id`, `enquiry_site_id`, `enquiry_status`). There are no foreign keys.
- **Every query on a tenant table filters `<entity>_site_id = SITE_ID`.** Never take the tenant id from the client.
- **Use prepared statements** (`mysqli_prepare` + `mysqli_stmt_bind_param`) for external input in new or changed queries. Otherwise use `(int)` casts or escape and quote. Allow-list identifiers. No `SELECT *` and no queries in loops in new code.
- Never return `mysqli_error()` to clients. Use transactions for multi-statement writes.
- Schema changes must be **idempotent, guarded scripts** (`SHOW COLUMNS` before `ALTER`), mirrored into `lib/resource/database/`. **Never run DDL or destructive SQL without explicit approval. Never touch production data.**
- **Never invent tables or columns.** Find them in the schema scripts or in existing queries.

Details: [docs/ai/DATABASE_STANDARDS.md](docs/ai/DATABASE_STANDARDS.md).

## 9. API development standards

- New dashboard endpoints go in `api/v3/<module>/<action>.php`. Bootstrap with `lib/configuration/index.php` and an **unconditional `require_once LOGIN_CHECK;`** (public endpoints only with a documented and verified token or signature). Check the role from `$site_access_type`, defaulting to the least privileged, and mask PII for `digital_marketing`.
- Accept JSON and form input, and integer or base64 IDs. One action per file; return 405 for unsupported methods.
- New envelope: `{status: 'success'|'error', message, data, pagination?}` with a real HTTP status code. **Never change an existing endpoint's response shape**, because the JS depends on it (legacy shapes use `msg` and numeric `status`).
- Frontend calls slash URLs (`/api/v3/leads/list/`), never `.php`.
- Update `docs/api/v3-api-specification.md`, `api/v3/README.md` and `docs/api/generate_openapi.py` (hand-maintained), then run `python3 docs/api/generate_openapi.py`.

Details: [docs/ai/API_STANDARDS.md](docs/ai/API_STANDARDS.md).

## 10. Frontend standards

- **V3 dashboard:**
  - Views go in `app/dashboard/v3/default/desktop/`, CSS in `assets/css/<module>.css`, JS in `assets/js/<module>.js`. Register them in `header.php` / `footer.php` or lazy-load them.
  - **No new inline CSS or JS.** Use event delegation (`$(document).on(…)`) and re-initialise on `$(document).on('spa:loaded', …)`, which is a jQuery event.
  - Load data only via `/api/v3/`. Use `admin.css` tokens and utilities. No Bootstrap in V3.
  - SweetAlert 7 takes `type:`; prefer `popUpMessage()`. `enableButtonWithCTA` is buggy and leaves the button disabled.
- **Visitor themes:** use the theme's own framework and partials, plus `DEFAULT_META`. Forms post a hidden `type` field with a `recaptcha_token`.
- **Escape all dynamic output** with `safe_html()` / `htmlspecialchars`.

Details: [docs/ai/FRONTEND_STANDARDS.md](docs/ai/FRONTEND_STANDARDS.md).

## 11. Security requirements

- Authenticate and authorize every non-public endpoint, with tenant **and** owner checks on every record.
- Prepared statements, output escaping, server-side validation.
- New passwords use `password_hash` / `password_verify`. Do not alter the existing login hash scheme without a task.
- Uploads: `finfo` MIME check, extension allow-list, generated names, never executable.
- Mutations are POST only. Webhooks and cron endpoints verify a secret with `hash_equals`.
- **Never add secrets to tracked files, and never print existing secret values** (they are committed in `dbConfig.php`, `config.php`, `lib/configuration/{default,key,secure}.php`). Refer to them by constant name.
- Many existing endpoints lack auth or leak errors. **Do not copy existing patterns blindly.** Report security issues you notice.

Details: [docs/ai/SECURITY_STANDARDS.md](docs/ai/SECURITY_STANDARDS.md).

## 12. Error handling and logging

APIs return the JSON error envelope plus an HTTP code and `exit`. Pages use `ERROR_404` / `ERROR_500`. Log technical detail with `error_log()` or the module's logger (`cron/cron.log` pattern, WhatsApp logs). Write business audit entries with `createLog()`. Never log secrets, passwords, OTPs or cookies. `logMessage()` in `lib/functions/log.php` is broken; don't use it.

## 13. Testing and quality requirements

There is **no test suite**. Required for every change:
- `php -l` on each changed PHP file, and a manual PHP 8.0 syntax review;
- `node --check` on changed JS;
- `git diff` review;
- for V3 work, `python3 .agents/skills/v3-qa-compliance-audit/scripts/audit_compliance.py` (local tool; may be absent);
- curl checks of changed APIs (slash URLs; 401 without cookies);
- browser checks of changed UI (full load **and** SPA navigation, console, network).

**Never claim a check passed unless you ran it.** Details: [docs/ai/TESTING_STANDARDS.md](docs/ai/TESTING_STANDARDS.md).

## 14. Performance requirements

Paginate lists (clamp `limit`), select explicit columns, index new filter/join columns with the site column first, avoid N+1 queries and per-row subqueries, read site config from constants rather than re-querying, and don't add global assets that every dashboard page loads unless they're needed there (prefer lazy loading).

## 15. Git and change management

- Make minimal, targeted diffs with no unrelated refactors or reformatting.
- **Conventional Commits** (`feat:`, `fix:`, `refactor:` + lower-case summary).
- Commit, push, branch or open PRs **only when asked**.
- Never commit credential edits, `DEVELOPMENT_MODE` flips, `upload/`, `cache/`, `logs/`, `node_modules/` or session data.

Workflow: [docs/ai/DEVELOPMENT_WORKFLOW.md](docs/ai/DEVELOPMENT_WORKFLOW.md).

## 16. Documentation maintenance (prevent drift)

When a change alters architecture, conventions, shared helpers, routing, the API envelope, schema conventions or status codes:
- update the matching `docs/ai/*.md` file, `docs/status-codes.md` or the API docs in the **same change**;
- update this file if a global rule changes;
- update `CLAUDE.md`, `.claude/`, `.cursor/rules/`, `.github/` and `.agents/` only where they reference the changed fact.

If documentation and code disagree, **inspect the code, follow the verified behaviour** (or the user's request), and fix the documentation. Keep facts in one place and link to them rather than duplicating them.

## 17. AI agent behavioural rules

**Before work:** read this file and the relevant `docs/ai/` document. Understand the request. Find existing implementations (`grep -rn` in `api/v3`, `lib/`, `app/dashboard/v3`) and reuse them ([docs/ai/PROJECT_CONVENTIONS.md](docs/ai/PROJECT_CONVENTIONS.md)). Identify affected files, callers and JS consumers. Note compatibility risks.

**During work:**
- Follow the existing architecture and stay on PHP 8.0. Make the smallest correct change.
- Preserve business logic and backward compatibility. No new dependencies without justification and approval.
- Never invent DB fields, endpoints, helpers or behaviour.
- Respect lifecycle status codes ([docs/status-codes.md](docs/status-codes.md)).
- If an instruction conflicts with the user's explicit request, follow the user unless that creates a security, data-integrity or architectural problem. If it does, raise the conflict first.

**Never, without explicit authorization:** run destructive DB operations, touch production, deploy, change runtime or server config, change dependencies, rotate or expose secrets, or force-push.

## 18. Final verification checklist and report

Before finishing, confirm:
- [ ] Changed files reviewed in `git diff`, with no unrelated edits, debug code or secrets.
- [ ] `php -l` (and `node --check`) passed for every changed file, and syntax is PHP 8.0-compatible.
- [ ] Every new query is tenant-scoped and parameterised or cast. Every new endpoint authenticates, authorizes and uses the envelope.
- [ ] No new inline CSS/JS in V3. Output is escaped. SPA navigation still works.
- [ ] Relevant manual/curl/browser checks were run, or reported as not run.
- [ ] Affected documentation was updated.

Final response must include: **summary · files created · files modified · key decisions · checks executed and their results · risks · remaining limitations.**
