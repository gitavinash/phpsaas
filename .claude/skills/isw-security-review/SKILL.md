---
name: isw-security-review
description: Security-review ISW code or a diff against the platform's real threat surface — missing LOGIN_CHECK, tenant leaks, SQL injection, XSS, CSRF, insecure uploads, secrets, webhook and cron exposure — and report severity-ranked findings. Use when asked for a security review or when touching auth, uploads, payments or public endpoints.
---

# ISW security review

## When to use
An explicit security review, or changes touching auth, sessions, uploads, payments, webhooks, public endpoints or control-panel code. (Named `isw-security-review` to avoid clashing with the built-in `/security-review`.)

## Read first
`docs/ai/SECURITY_STANDARDS.md` (known existing risks and requirements), `docs/ai/API_STANDARDS.md` (auth, public endpoints).

## Workflow
1. **Scope it:** the diff (`git diff`) or the named module.
2. **Check, in order of impact:**
   1. **Authentication:** `grep -L "LOGIN_CHECK" <files>`. Flag conditional guards, the `lib/session/index.php` fallback, and the `config.php` + `connection.php` bootstrap without auth. Public endpoints must verify a token or signature with `hash_equals`.
   2. **Authorization:** role from `$site_access_type` (default least privilege); owner checks for agents; `SITE_ID == 1` + super-admin for the control panel; PII masking for `digital_marketing`.
   3. **Tenant isolation:** every query on tenant tables filters `<entity>_site_id = SITE_ID`; no client-supplied site ids.
   4. **Injection:** interpolated SQL with unescaped JSON-body values; identifiers not allow-listed; `exec`, `eval` and `unserialize` with input.
   5. **XSS:** dynamic output without `safe_html()`; `.html()` with untrusted data; JSON in `<script>` without `JSON_HEX_*`.
   6. **CSRF:** state changes via GET; cookie-authenticated mutations without POST + JSON/XHR.
   7. **Uploads:** no `finfo` check, client filename used, executable extensions, storage outside `upload/<domain>/`.
   8. **Secrets and disclosure:** new keys in tracked files; secrets in logs or responses; `mysqli_error()` or stack traces returned.
   9. **Sessions and passwords:** new cookies without httponly/secure/samesite; password storage not using `password_hash`.
   10. **SSRF and open redirects:** outbound URLs from input; redirects not passed through `iswNormalizeRedirectPath`.
3. For each finding give: severity (critical/high/medium/low), `file:line`, an exploit scenario (who, what request, what impact), and a concrete fix that fits the codebase.
4. Separate **introduced by this change** from **pre-existing** issues.

## Restrictions
- Review and report. Don't fix outside scope unless asked.
- Never print or copy secret values. Refer to the file and constant name only.
- No active exploitation against any non-local environment.

## Completion checklist
- [ ] All ten areas considered for the scope
- [ ] Findings severity-ranked with file:line, scenario and fix
- [ ] New vs pre-existing separated; no secrets disclosed
