---
name: api-development
description: Create or modify ISW REST endpoints under api/v3 (or legacy api/ when targeted) with correct routing, unconditional LOGIN_CHECK auth, role and tenant checks, input normalisation, response envelope and API docs. Use for any endpoint work.
---

# API development (ISW)

## When to use
Creating, changing or reviewing a file under `api/`.

## Read first
`docs/ai/API_STANDARDS.md` (routing traps, skeleton, envelope), `docs/ai/DATABASE_STANDARDS.md`, `docs/api/v3-api-specification.md`, `api/v3/README.md`. Reference implementations: `api/v3/leads/list.php` (list), `api/v3/leads/update-status.php` (mutation).

## Workflow
1. **Check for an existing endpoint:** `ls api/v3/<module>/`, `grep -rn "<action>" api/v3 docs/api`. Prefer extending it. Note any `action`-switch modules (e.g. `workflows.php`).
2. **Pick the path.** `api/v3/<module>/<action>.php`, kebab-case. Make sure no **directory** with the same name exists, or Apache bypasses the router.
3. **Skeleton** (copy from `API_STANDARDS.md`):
   - JSON header
   - bootstrap via `lib/configuration/index.php`
   - **unconditional `require_once LOGIN_CHECK;`**
   - `$tblPrefix`, `$siteId`, `$userId`
   - `$accessType` defaulting to `'customer'`
   - method check (405 for anything unsupported)
   - `$reqData` merge
   - int or base64 ID decode
4. **Authorize.** Use the privileged-role list from sibling endpoints. Agents are limited to their own records. Mask or deny PII for `digital_marketing`, following the module. Control-panel work requires `SITE_ID == 1` plus a super-admin role.
5. **Validate** every input: type, length, enum (status codes from `docs/status-codes.md`), and that referenced records exist in the same site.
6. **Query** with tenant scope and prepared statements (`database-development` skill). Use a transaction for multi-step writes.
7. **Respond:** `{status:'success'|'error', message, data, pagination?}` plus an HTTP code and `exit`. Add `msg` only if an existing JS consumer reads it. **Never alter an existing endpoint's shape.** `grep -rn "/api/v3/<module>/<action>" app/` to find consumers.
8. **Public endpoint?** Only for auth, token-addressed customer documents, webhooks or cron. Add a `Public: <reason>` docblock and verify the token or signature with `hash_equals`.
9. **Document:** update `docs/api/v3-api-specification.md` and the `api/v3/README.md` module map, add `add_endpoint()` in `docs/api/generate_openapi.py`, then run `python3 docs/api/generate_openapi.py` from the repo root.

## Restrictions
- Never use the `config.php` + `connection.php` bootstrap, the `lib/session/index.php` LOGIN_CHECK fallback, `if (file_exists(LOGIN_CHECK))`, or an `'administrator'` role default.
- Never return `mysqli_error()`, SQL or stack traces.
- Don't create new endpoints in legacy `api/<feature>/` unless the task targets legacy code.

## Testing
```bash
php -l api/v3/<module>/<action>.php
curl -s -i http://<site>.local/api/v3/<module>/<action>/            # expect 401 JSON
curl -s http://<site>.local/api/v3/<module>/<action>/ -H 'X-Requested-With: XMLHttpRequest' -b 'user_data=…; device_id=…' -d '…'
```
Check the HTTP code, envelope, tenant isolation (no other site's rows), the restricted-role response, and that no PHP notices precede the JSON.

## Completion checklist
- [ ] No duplicate endpoint; no directory collision
- [ ] Unconditional LOGIN_CHECK (or documented, verified public access)
- [ ] Role, tenant and owner checks; PII rule applied
- [ ] Inputs validated; queries prepared or cast and site-scoped
- [ ] Envelope + HTTP code; existing shapes untouched
- [ ] API docs + OpenAPI regenerated; `php -l` and curl checks run
