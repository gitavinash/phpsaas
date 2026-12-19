# API Standards

> Canonical rules: [AGENTS.md](../../AGENTS.md). Verified against source on 2026-12-19, covering 258 files in `api/v3` and 391 legacy files in `api/`. The V3 endpoint reference is in [docs/api/v3-api-specification.md](../api/v3-api-specification.md) and [api/v3/README.md](../../api/v3/README.md).

## API families

| Family | Location | Status | Response style |
| --- | --- | --- | --- |
| **V3 REST** | `api/v3/<module>/<action>.php` | **Current. All new dashboard endpoints go here** | JSON, see the envelope below |
| Legacy | `api/<feature>/<action>.php`, `api/<SITE_APP>/…` | Maintained. Still called by about 118 `app/` files | `echo json_encode(['status' => 'success'|'error'|'warning', 'msg' => …])` |
| V2 reports | `api/v2/reports/` | Legacy | — |
| Form handlers | `api/<type>/<action>.php` reached through the `type` parameter | Visitor forms | `{status, msg}` |

Change a legacy endpoint only when the task targets it, and keep its response shape exactly.

## How V3 requests are routed (verified)

1. `.htaccess`: if the path is a **real file or directory**, Apache serves it directly and **skips the router and configuration**. Otherwise the request is rewritten to `index.php`.
2. `.htaccess` redirects any URL containing `.php` (302) to its slash form. **A POST to `…/action.php` becomes a GET to `…/action/` and loses its body.** Frontend code must call slash URLs: `/api/v3/leads/list/`.
3. `router/api.php` `default:` resolves `/api/v3/leads/list/` to `api/v3/leads/list.php` (third lookup step).
4. **Directory collision:** if `api/v3/<module>/<action>/` is also a directory, Apache serves its `index.php` directly. These "bridge" `index.php` files exist for that reason (e.g. `api/v3/whatsapp/chats/index.php`). Do not create a directory with the same name as an endpoint file unless you also add a bridge.
5. Root bridges (`api/v3/auth.php`, `setting.php`, `workflows.php`, `users.php`, `reports.php` …) dispatch by `strpos($_SERVER['REQUEST_URI'], …)`. They only run for the bare module URL, so **a bridge's auth guard does not protect sibling files**.

## Standard V3 endpoint skeleton (new endpoints)

```php
<?php
/**
 * <Purpose>
 * Path: /api/v3/<module>/<action>/
 */

header('Content-Type: application/json; charset=utf-8');

if (!isset($connection)) {
    $configPath = $_SERVER['DOCUMENT_ROOT'] . '/lib/configuration/index.php';
    if (file_exists($configPath)) {
        require_once $configPath;
    }
}

require_once LOGIN_CHECK;            // mandatory unless the endpoint is intentionally public (see below)

$tblPrefix  = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
$siteId     = defined('SITE_ID') ? (int) SITE_ID : 0;
$userId     = defined('USER_ID') ? (int) USER_ID : 0;
$accessType = isset($site_access_type) ? strtolower((string) $site_access_type) : 'customer';   // least privilege default

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$reqData = $_POST;
$rawInput = file_get_contents('php://input');
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $reqData = array_merge($reqData, $decoded);
    }
}
$reqData = array_merge($_GET, $reqData);
```

Rules for the skeleton:

- **Always bootstrap through `lib/configuration/index.php`.** The alternative `config.php` + `connection.php` bootstrap, used in 118 files, does not define `LOGIN_CHECK` or `SITE_ID` context. Do not copy it.
- **Never write a fallback `define('LOGIN_CHECK', …/lib/session/index.php)`.** That file does not exist, and 11 endpoints silently skip authentication because of it. If `LOGIN_CHECK` is undefined, fail with a 500 error.
- **Never use `if (file_exists(LOGIN_CHECK)) require …`.** The guard must be unconditional.
- The default role must be the least privileged (`'customer'`). Never default to `'administrator'`, as `dashboard/kpis.php` does.
- Values from `$reqData` decoded from JSON are **not** escaped by the router. Bind them in prepared statements or cast and escape them.

### Entity IDs

IDs may arrive as an integer or as base64. Decode as existing endpoints do (e.g. `api/v3/leads/update-status.php`):

```php
$rawId = $reqData['id'] ?? null;
$entityId = 0;
if ($rawId !== null && $rawId !== '') {
    $entityId = (!is_numeric($rawId) && base64_encode(base64_decode((string) $rawId, true)) === $rawId)
        ? (int) base64_decode((string) $rawId)
        : (int) $rawId;
}
```

Base64 IDs are obfuscation, not security. Still scope every lookup by `site_id`.

## Authorization

- Authentication (`LOGIN_CHECK`) only proves a valid session for the site. **Check the role** before reads of sensitive data and before every mutation:
  `$isPrivileged = in_array($accessType, ['administrator', 'admin', 'superadmin', 'super_administrator', 'operations', 'owner'], true);`
  Copy the role list used by sibling endpoints in the same module.
- Agents only touch their own records, e.g. leads where `enquiry_agent = $userId`, unless they are privileged.
- **PII masking:** when `$accessType === 'digital_marketing'`, omit or mask customer phone, mobile, email and address fields. Some modules deny that role entirely (`leads/list.php` returns 403). Follow the module.
- Control-panel and platform-wide operations require `SITE_ID == 1` **and** a super-admin role.

## Public endpoints

Nothing in code marks an endpoint as public; the only convention is a docblock comment. Public endpoints are allowed only for: auth (`auth/*`), customer-facing documents looked up by a token or ref id (`itinerary/show.php`, `operations/voucher-show.php`, `invoice-show.php`), signed public stories, webhooks and cron triggers. For any public endpoint:

- State `Public: <reason>` in the docblock.
- Verify a secret: an HMAC signature, a webhook token compared with `hash_equals`, or a cron token.
- Expose only what the token entitles.
- Never use a public endpoint for mutations that are not token-bound.

## HTTP methods

- One action per file. Branch on `$method` with `if/elseif` (the dominant style). Return **405** for methods you don't support.
- Use GET for reads and POST for writes. PUT and DELETE are allowed by CORS, but few endpoints use them; copy siblings.
- Some modules use an `action` parameter switch (`workflows.php`). Extend those in place instead of adding parallel files.

## Response envelope

The existing code is inconsistent: `status` is a string in 219 files but numeric (`200`) in 45; the message key is `msg` in 119 files and `message` in 75. **Do not change the shape of an existing endpoint.** Frontend JS reads those exact keys.

**New V3 endpoints:**

```php
// Success
http_response_code(200);              // 201 for creates
echo json_encode([
    'status'  => 'success',
    'message' => 'Lead updated.',
    'data'    => $payload,
    // 'pagination' => [...] for lists
]);
exit;

// Error
http_response_code(422);              // 400 bad input, 401 unauthenticated, 403 forbidden, 404 missing, 405 method, 409 conflict, 422 validation, 500 server
echo json_encode([
    'status'  => 'error',
    'message' => 'Mobile number is required.',
    // 'errors' => ['field' => 'reason'] optional
]);
exit;
```

- If the new endpoint is consumed by existing JS that reads `msg`, also include `'msg'` with the same text. `isLogin.php` does this already.
- Always set a real HTTP status code, and always `exit` after echoing.
- Never include SQL, `mysqli_error()`, stack traces, file paths or credentials in responses. Log them with `error_log()`.
- Use `json_encode($x, JSON_UNESCAPED_UNICODE)` when the payload contains Hindi or other non-ASCII text, if sibling endpoints do.

## Pagination

Input is `page` (1-based) and `limit`, clamped. Output uses the shape already used by `api/v3/leads/list.php`:

```php
'pagination' => [
    'current_page'  => $page,
    'total_pages'   => $totalPages,
    'total_records' => $totalRecords,
    'limit'         => $limit,
    'offset'        => $offset,
],
```

## Webhooks, cron, CORS

- Webhooks: `api/v3/whatsapp/webhook.php` (no signature check today), `api/v3/notifications/zeptomail-webhook.php` (shared token), `router/webhook.php` → `capture-facebook-lead`. New webhooks must verify a signature or token.
- Cron HTTP wrappers (`api/v3/cron/*`) are unauthenticated today. New ones must require a secret token, or be CLI-only (`php_sapi_name() === 'cli'`).
- CORS: `.htaccess` sends `Access-Control-Allow-Origin: *` globally. Do not add PHP CORS headers. Cookie-authenticated endpoints still rely on browser same-site cookie rules.

## Documentation

- After adding or changing a V3 endpoint, update `docs/api/v3-api-specification.md` and the module map in `api/v3/README.md`.
- `docs/api/generate_openapi.py` is a **hand-maintained list** of `add_endpoint()` calls. It does not scan PHP and covers about 38 of the 258 endpoints. Add the endpoint there, then run it from the repo root: `python3 docs/api/generate_openapi.py`. It rewrites `docs/api/v3-openapi.json`.
- `postman/` is git-ignored and empty. Do not rely on it.
