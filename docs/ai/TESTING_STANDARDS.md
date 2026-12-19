# Testing Standards

> Canonical rules: [AGENTS.md](../../AGENTS.md). Verified on 2026-12-19.

## Existing state

- **There is no automated test suite.** No PHPUnit, Pest, Codeception, PHPStan, Psalm, PHP-CS-Fixer, ESLint or CI pipeline exists. The only `tests/` folder belongs to the vendored Instamojo SDK.
- Postman: `postman/` is git-ignored and its folders are empty.
- So verification is **syntax checks, targeted HTTP requests, browser checks and diff review**. Do not claim "tests pass" when no tests exist. Say exactly which checks you ran.
- Do not add a test framework, Composer or CI without explicit approval. Proposing one is welcome.

## Required checks for every change

| Check | Command / method | When |
| --- | --- | --- |
| PHP syntax | `php -l path/to/file.php` for **every** changed PHP file | Always |
| PHP 8.0 compatibility | Manually review new syntax against the forbidden list in [PHP_CODING_STANDARDS.md](PHP_CODING_STANDARDS.md#php-version-compatibility). `php -l` only validates 8.4 | Always |
| Diff review | `git diff` and `git status`. No unrelated edits, no debug output, no secrets, no mass reformatting | Always |
| V3 compliance scan | `python3 .agents/skills/v3-qa-compliance-audit/scripts/audit_compliance.py` (checks git-modified files; `--path <dir>` or `--all` for wider scans). This tool is in the git-ignored `.agents/` folder, so it may be missing on other machines | Changes in `app/dashboard/v3/` or `api/v3/` |
| JS syntax | `node --check path/to/file.js` | Changed JS files |
| API behaviour | `curl` against the local vhost (below) | API changes |
| UI behaviour | Browser on the local vhost: console free of errors, network requests return 2xx with the expected JSON, SPA navigation works without a full reload | UI changes |

## API testing with curl

V3 endpoints need a logged-in session (the `user_data` + `device_id` cookies). Log in through the browser on the local vhost and copy the cookies, or test the unauthenticated behaviour:

```bash
# Expect 401 JSON without cookies (proves LOGIN_CHECK is wired)
curl -s -i http://<local-vhost>/api/v3/<module>/<action>/

# Authenticated call (cookies copied from the browser dev tools)
curl -s http://<local-vhost>/api/v3/<module>/<action>/ \
  -H 'X-Requested-With: XMLHttpRequest' \
  -b 'user_data=…; device_id=…' \
  -H 'Content-Type: application/json' -d '{"id": 123}'
```

- Always call the **slash URL**. A `.php` URL is 302-redirected and the POST body is lost.
- Check: HTTP status code, envelope keys (`status`, `message`/`msg`, `data`), that there is no PHP warning text before the JSON, that the response only contains the current site's data, and the 403 behaviour for an unprivileged role.
- Local vhosts are tenant domains such as `ay.local`, `dc.local` and `mgi.local` (see `upload/`). The domain picks the site, and with it the app.

## Database safety while testing

- Test only against the **local** database (`isw_app`, `DEVELOPMENT_MODE = true`). Never point tests at production.
- Never run destructive SQL (`DROP`, `TRUNCATE`, unscoped `DELETE` / `UPDATE`) without explicit approval, even locally.
- Prefer read-only verification queries (`SELECT … WHERE <entity>_site_id = …`).

## Regression thinking

The code relies on globals, `extract()` and include-time side effects, so a change can break distant callers. Before finishing:

- `grep -rn` every function, constant, include path and API URL you changed or removed, across `app/`, `api/`, `lib/`, `router/`, `cron/` and JS assets.
- When you change an endpoint's response, find every JS consumer: `grep -rn "/api/v3/<module>/<action>" app/`.
- When you change shared helpers in `lib/`, remember that every app and theme may call them.
- Check both a V3 dashboard site and a visitor site if `router/` or `lib/configuration/` changed.

## Manual verification checklist (UI)

1. Load the page directly (full load) **and** through SPA navigation from another dashboard page.
2. Open the console: no errors, no stray `console.log`.
3. Network tab: correct `/api/v3/…/` URLs, 2xx responses, correct payloads.
4. Exercise buttons twice. Check the loading state and re-enable behaviour (watch out for the `enableButtonWithCTA` bug).
5. Narrow the viewport to 768 px and 480 px.
6. Log in with a restricted role (agent, digital_marketing) when access rules changed.

## Reporting

In the final report, list each check you actually ran and its result. List anything you could not verify (no browser, no local DB, no credentials for a role) as a limitation, not as a pass.
