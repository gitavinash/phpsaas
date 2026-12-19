---
applyTo: "api/**/*.php"
---

API rules (full detail: `docs/ai/API_STANDARDS.md`):

- New dashboard endpoints only in `api/v3/<module>/<action>.php`. Legacy `api/<feature>/` keeps its `{status, msg}` shape.
- Bootstrap via `lib/configuration/index.php`, then unconditional `require_once LOGIN_CHECK;`. Never the `lib/session/index.php` fallback or `if (file_exists(LOGIN_CHECK))`.
- `$accessType` from `$site_access_type`, default `'customer'`. Role, tenant and owner checks. Mask PII for `digital_marketing`.
- Merge `$_POST` + JSON body + `$_GET`. IDs may be int or base64. 405 for unsupported methods.
- New envelope `{status:'success'|'error', message, data, pagination?}` + HTTP code + `exit`. Never change existing endpoint shapes.
- A directory named like an endpoint bypasses the router. `.php` URLs are 302-redirected.
- Update `docs/api/v3-api-specification.md`, `api/v3/README.md` and `docs/api/generate_openapi.py`.
