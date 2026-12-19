---
paths:
  - "api/**/*.php"
---

# API endpoints

Full standard: `docs/ai/API_STANDARDS.md`. Endpoint reference: `docs/api/v3-api-specification.md`.

- New dashboard endpoints: `api/v3/<module>/<action>.php` only. Legacy `api/<feature>/` is maintained in place. Keep its `{status, msg}` shape.
- Bootstrap via `lib/configuration/index.php`, then **unconditional** `require_once LOGIN_CHECK;`. Never use the `lib/session/index.php` fallback (missing file) or `if (file_exists(LOGIN_CHECK))`.
- Role from `$site_access_type`, defaulting to `'customer'`. Check privileges before mutations. Mask PII for `digital_marketing`. Object-level checks on `SITE_ID`/`USER_ID`.
- Input: merge `$_POST` + JSON body + `$_GET`. IDs may be int or base64.
- New envelope `{status:'success'|'error', message, data, pagination?}` + real HTTP code + `exit`. **Never change an existing endpoint's response shape.**
- A directory named like an endpoint bypasses the router (Apache serves its `index.php`). Root bridge auth does not protect sibling files.
- After changes: update `docs/api/v3-api-specification.md`, `api/v3/README.md`, `docs/api/generate_openapi.py`, then `python3 docs/api/generate_openapi.py`.
