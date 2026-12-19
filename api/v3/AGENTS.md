# AGENTS.md — api/v3 (directory-specific)

Extends the root [`AGENTS.md`](../../AGENTS.md). Full rules: [`docs/ai/API_STANDARDS.md`](../../docs/ai/API_STANDARDS.md). Endpoint catalogue: [`README.md`](README.md), [`docs/api/v3-api-specification.md`](../../docs/api/v3-api-specification.md).

- One action per file: `<module>/<action>.php`, reached at `/api/v3/<module>/<action>/` through `router/api.php`. Never create a directory with the same name as an endpoint: Apache would serve it directly, bypassing router and config.
- Bootstrap with `lib/configuration/index.php`, then **unconditional** `require_once LOGIN_CHECK;`. Do not copy the `config.php` + `connection.php` bootstrap, the `lib/session/index.php` fallback, or `if (file_exists(LOGIN_CHECK))` seen in older files. Public endpoints need a `Public:` docblock and a verified token or signature.
- `$accessType` from `$site_access_type`, default `'customer'`. Role, tenant (`SITE_ID`) and owner (`USER_ID`) checks. PII masking for `digital_marketing`.
- Values from the JSON body are not pre-escaped. Use prepared statements, tenant-scope every query, never return `mysqli_error()`.
- New responses `{status:'success'|'error', message, data, pagination?}` + HTTP code. **Existing endpoints keep their exact shape** (`msg`, numeric `status`), because dashboard JS depends on them.
- Module helpers (`_common.php`, `*_helper.php`) may create tables when included. Read them before requiring them.
- After changes: update `README.md`, `docs/api/v3-api-specification.md` and `docs/api/generate_openapi.py`, then run `python3 docs/api/generate_openapi.py` from the repo root. Verify with `php -l` and curl against the slash URL.
