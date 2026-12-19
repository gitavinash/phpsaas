---
name: debugging
description: Diagnose runtime problems in the ISW app — wrong site/app resolution, routing misses, 302/404s, broken JSON, auth/session failures, SPA navigation glitches, cron failures — by tracing the actual request path. Use when behaviour is unexplained, before attempting a fix.
---

# Debugging (ISW)

## When to use
Unexpected behaviour whose cause isn't obvious. Pair with `bug-fixing` for the fix.

## Read first
`docs/ai/ARCHITECTURE.md` (lifecycle and resolution order), `docs/ai/DEVELOPMENT_WORKFLOW.md` (debugging section).

## Diagnosis map

| Symptom | Likely cause | How to confirm |
| --- | --- | --- |
| Wrong site, app or theme shown | Domain not in `isw_site`, or a www/subdomain mismatch | Check `SITE_DOMAIN` / `SITE_APP` constants; `lib/modules/checkMainDomain.php` query |
| API returns HTML, or a 404 JSON "Not found" | Router lookup order missed the file; `.php` URL redirected; wrong module path | `curl -i` the **slash** URL; walk the `router/api.php` default-branch steps |
| POST arrives empty | URL contained `.php` → 302 → GET | `curl -i -X POST …/x.php` shows `Location:` |
| Endpoint runs without config or auth | A directory with the same name → Apache served its `index.php` directly | `ls api/v3/<module>/<action>/` |
| `JSON.parse` error in the dashboard | PHP notice or warning echoed before the JSON (`DEVELOPMENT_MODE` displays errors) | `curl -s` the endpoint and look at the first bytes |
| 401/403 or redirect to `/login/` | `user_data` / `device_id` cookies missing or mismatched, no `site_access` row, SSO group mismatch | `lib/modules/isLogin.php`, `iswValidateCurrentSiteSession` in `lib/modules/sso.php` |
| Dashboard shows a view from the wrong version | `site_dashboard_version` value; `/<SITE_APP>/<USER_TYPE>/` variant exists | `router/admin.php` resolution and `lib/configuration/directory.php` |
| Handlers stop working after SPA navigation | Direct bindings, or native `spa:loaded` listener | Move to `$(document).on`; listen with jQuery |
| Button stuck disabled | `enableButtonWithCTA` bug | `app.js` lines 4–8 |
| Variable has an unexpected value | `extract()` of request params or DB row overwrote it | Search the request for a key with the same name |
| Data from another tenant appears, or rows are missing | Missing or wrong `site_id` filter; `TABLE_PREFIX` fallback `''` vs `'isw_'` | Read the SQL |
| Timestamps off by hours | MySQL `NOW()` (server time zone) vs PHP `Asia/Kolkata` | Compare `SELECT NOW()` with `date()` |
| Cron fails | Running without `HTTP_HOST`; relative paths | Run `php cron/<job>.php`; read `cron/cron.log` |

## Workflow
1. Reproduce with the exact domain, URL, method, role and payload.
2. Trace the path through the router to the handler. Read the code instead of guessing.
3. Add temporary instrumentation only if needed (`error_log('[dbg] …')`), and **remove it** afterwards.
4. Confirm the root cause with evidence (output, log line, query result) before proposing a fix.

## Restrictions
- Never print secrets while debugging (DB credentials, cookies, API keys).
- Read-only DB queries on the local DB only, with permission. No server or config changes.

## Completion checklist
- [ ] Root cause confirmed with evidence
- [ ] All temporary instrumentation removed
- [ ] Findings explained; fix handed to `bug-fixing`, or applied if asked
