# GitHub Copilot instructions — ISW App

The canonical rules for all AI agents are in **[`AGENTS.md`](../AGENTS.md)**. Detailed standards are in [`docs/ai/`](../docs/ai/). Follow them; this file only highlights what Copilot most often gets wrong in this codebase. Path-specific reminders are in `.github/instructions/*.instructions.md`. If anything here seems to conflict with `AGENTS.md`, `AGENTS.md` and the verified source code win.

## Essentials
- **Custom procedural PHP**, multi-tenant SaaS. No framework, Composer, namespaces or ORM. Don't suggest Laravel/Symfony idioms, PDO or Composer packages.
- **PHP 8.0-compatible syntax only.** Production version unknown; no enums, readonly, `never`, `f(...)`, typed class constants, property hooks, `array_find`, `json_validate`. Write `?Type $x = null`.
- DB access is procedural **mysqli** on global `$connection`. **Every tenant query filters `<entity>_site_id = SITE_ID`.** Prefer `mysqli_prepare` + `mysqli_stmt_bind_param`. Never echo `mysqli_error()`.
- New dashboard endpoints: `api/v3/<module>/<action>.php`, bootstrap `lib/configuration/index.php`, **unconditional `require_once LOGIN_CHECK;`**, role from `$site_access_type`, envelope `{status:'success'|'error', message, data}`. Don't change existing endpoint response shapes.
- V3 dashboard UI: `app/dashboard/v3/default/desktop/`. jQuery SPA (`main .container` swap, `$(document).on('spa:loaded')`), delegated events, external CSS/JS, **no new inline CSS/JS**, no Bootstrap, SweetAlert2 v7 (`type:` not `icon:`). Call `/api/v3/.../` slash URLs, never `.php`.
- Escape output with `safe_html()` / `htmlspecialchars`. Never add or print secrets. `dbConfig.php`, `config.php` and `lib/configuration/{default,key,secure}.php` contain committed credentials.
- Match each file's indentation (tabs in old core files, 4 spaces elsewhere). Never reformat untouched code or rename legacy (even misspelled) identifiers.
- Commit messages: Conventional Commits (`feat:`, `fix:`, `refactor:`).

## Verification (no test suite exists)
`php -l` on changed PHP, `node --check` on changed JS, review `git diff`, curl changed endpoints (slash URL; 401 without cookies), check UI with direct load and SPA navigation. Report exactly what was run.

## Copilot code review focus
Flag missing `LOGIN_CHECK`, missing `site_id` filters, interpolated SQL with request/JSON input, `mysqli_error()` in responses, PHP 8.1+ syntax, new inline CSS/JS in V3 views, `.php` API URLs in JS, unescaped output, secrets, and response-shape changes to existing endpoints.
