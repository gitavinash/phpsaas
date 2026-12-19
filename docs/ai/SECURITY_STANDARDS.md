# Security Standards

> Canonical rules: [AGENTS.md](../../AGENTS.md). Verified against source on 2026-12-19. This document separates **existing state** (what the code does today, which agents must understand) from **requirements for new or changed code**. Do not refactor existing security mechanisms unless the task asks for it. Report risky findings instead.

## Known existing risks (do not copy these patterns)

| Area | Existing state | Evidence |
| --- | --- | --- |
| Secrets in git | DB passwords, MongoDB URI, API keys, encryption key/IV and reCAPTCHA secret are hardcoded in **tracked** files | `dbConfig.php`, `config.php`, `lib/configuration/default.php`, `lib/configuration/secure.php`, `lib/configuration/key.php` |
| Missing auth | About 145 V3 endpoints have no `LOGIN_CHECK`, including `api/v3/control_panel/*`, `api/v3/workflows.php`, several `setting/*` and `dashboard/*` files | `grep -L LOGIN_CHECK api/v3 -r` |
| Broken auth fallback | 11 files fall back to a non-existent `lib/session/index.php` | e.g. `api/v3/itinerary/generate.php` |
| Passwords | Salted SHA-256 compared with loose `==`. `password_hash()` is never called. V3 login also accepts `password_verify` and unsalted SHA-256 | `api/auth/login.php`, `api/v3/auth/login.php` |
| Session cookies | `user_data` (base64 salt key) acts as a bearer credential, together with `device_id` (both httpOnly). `user_type` and the other UI cookies are not httpOnly. `USER_TYPE` is read from the cookie before login is verified | `lib/modules/sso.php`, `lib/configuration/default.php` |
| CSRF | No tokens anywhere | — |
| Request handling | All request input is escaped for SQL and then `extract()`ed into globals, so parameters can overwrite variables such as `$type` and `$action` | `router/index.php`, `router/api.php` |
| reCAPTCHA | Checked only if `recaptcha_token` is posted, so leaving it out bypasses it | `router/index.php` |
| SQL | String-interpolated queries, fewer than 30 prepared statements, about 211 places return `mysqli_error()` to clients | [DATABASE_STANDARDS.md](DATABASE_STANDARDS.md) |
| Output | Most template echoes are unescaped | [FRONTEND_STANDARDS.md](FRONTEND_STANDARDS.md#output-escaping-in-templates) |
| Webhooks and cron | WhatsApp webhook has no signature check. V3 cron wrappers are unauthenticated | `api/v3/whatsapp/webhook.php`, `api/v3/cron/*` |
| CORS | `Access-Control-Allow-Origin: *` on every response | `.htaccess` |
| Hardcoded tenant ids | Site ids 49/234, `SITE_ID == 1` super-admin, `site_app_id == 3` skips verification | `lib/modules/sso.php`, `api/auth/login.php`, `router/api.php` |

When your task touches one of these areas, mention the risk in your final report. Fix it only if it is in scope or the user approves.

## Requirements for new or changed code

### SQL injection
- Use prepared statements (`mysqli_prepare` + `mysqli_stmt_bind_param`) for external input. Otherwise cast with `(int)` / `(float)`, or escape and quote. See [DATABASE_STANDARDS.md](DATABASE_STANDARDS.md#query-execution).
- Check identifiers (sort columns, directions, table suffixes) against allow-lists.
- Always scope by `site_id`. A missing tenant filter is a data-leak vulnerability.

### Authentication and access control
- Every new non-public endpoint and dashboard view must `require_once LOGIN_CHECK;` unconditionally. Dashboard views already get it from `router/admin.php`.
- Check the role from `$site_access_type` (set by `LOGIN_CHECK`). Never trust a role, user id or site id sent by the client or read from the `user_type` cookie.
- Apply object-level checks: the record belongs to `SITE_ID`, and for agents to `USER_ID`.
- Mask PII for `digital_marketing` (see [API_STANDARDS.md](API_STANDARDS.md#authorization)).
- Public endpoints need a verified token or signature, compared with `hash_equals()`.

### Password handling
- New password storage must use `password_hash($password, PASSWORD_DEFAULT)` and `password_verify()`.
- Do **not** change the existing login or hash scheme without an explicit task. Existing users' hashes depend on it, and `api/v3/auth/login.php` already verifies several formats. Any migration must rehash on successful login.
- Never log, echo or return passwords, salt keys, OTPs or session tokens.

### Sessions and cookies
- Reuse the existing SSO and session helpers (`lib/modules/sso.php`, `isw*` functions). Do not create a parallel auth mechanism.
- Credential cookies must be `httponly`, with `secure` set when on HTTPS and `samesite` set to `Lax`, or `None` only when cross-site SSO requires it.

### CSRF
- There is no CSRF framework, and adding one platform-wide is an architectural change that needs approval.
- For new state-changing endpoints:
  - require POST, never GET, for mutations;
  - require a JSON body or the `X-Requested-With: XMLHttpRequest` header for cookie-authenticated V3 mutations, which the dashboard's `$.ajax` already sends;
  - keep cookies `SameSite=Lax` where possible.

### XSS and output escaping
- Escape every dynamic value in HTML with `safe_html()` / `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')`.
- Use `json_encode` with the `JSON_HEX_*` flags for data embedded in `<script>`.
- In JS, use `.text()` for untrusted data.
- The router escapes input for **SQL**, not HTML. Escaped-for-SQL is not safe-for-HTML.

### Input validation
- Validate type, length, format and allowed values on the server, even when the frontend validates.
- Normalise phone numbers with `normalizeIndianMobile()`, validate emails with `filter_var(…, FILTER_VALIDATE_EMAIL)`, and cast IDs and amounts.
- Remember that JSON body values are not escaped by the router.

### File uploads
- Reuse the existing uploaders (`IMAGE_UPLOADER`, `handleFileUpload()` in `lib/modules/upload.php`, `singleFileUploader.php`, `galleryUploader.php`) where they fit.
- For new upload code:
  - check `$_FILES[...]['error']` and enforce a size limit;
  - check the MIME type with `finfo` and use an extension allow-list (never trust the client MIME type or name);
  - generate the stored filename yourself (random or hash), never the user's name;
  - store under `upload/<domain>/…` (tenant-scoped);
  - never allow `.php`, `.phtml`, `.phar`, `.htaccess` or SVG with scripts;
  - never `include` an uploaded file.

### Secrets management
- **Never add new secrets to tracked files.** Read new keys from `isw_site_configuration` (exposed as constants by `siteStatus.php`) or from environment variables via `getenv()`.
- Never print existing secret values in code, logs, docs, commits or chat. Refer to them by constant name.
- Never commit `.env`, credentials, `upload/`, `logs/`, `cache/` or `auth_session/`.

### Error disclosure
- Production has `display_errors = 0` (`DEVELOPMENT_MODE = false`). Never force errors on in production code paths.
- Never return `mysqli_error()`, exception messages from internals, file paths or SQL. Use `error_log()` and a generic message.

### Outbound requests and commands
- Use cURL with timeouts for outbound HTTP, and check URLs built from user input against SSRF (allow-list hosts).
- Never pass user input to `exec`, `shell_exec`, `system`, `eval` or `unserialize`.
