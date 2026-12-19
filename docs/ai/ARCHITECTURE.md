# Architecture

> Canonical rules: [AGENTS.md](../../AGENTS.md). Verified against source on 2026-12-19. File references point to where the behaviour is implemented, so re-check them when you change those files.

## Architectural style

The application is a **procedural, front-controller PHP application with file-based routing**. It is not MVC.

- **No controllers or models.** A "handler" is a PHP file that is `require`d. It reads globals, runs SQL and echoes HTML or JSON.
- **Shared state lives in global variables and constants.** Request parameters, the resolved site row, and the logged-in user are `extract()`ed into globals or `define()`d as constants.
- **Views are PHP templates** that mix PHP and HTML. They are resolved by path conventions built from `SITE_APP`, `USER_TYPE`, `SITE_THEME` and `SITE_VERSION`.
- **The V3 dashboard is a hybrid.** It has a server-rendered shell plus a jQuery SPA loader that calls JSON endpoints under `api/v3/`.

Do not add MVC layers, service containers, ORMs or autoloaders. Work within this structure.

## Request lifecycle

```text
HTTP request
  └─ .htaccess
       ├─ real file or directory? → served directly (no router, no config!)  ← api/v3/**/index.php bridges
       ├─ URL contains .php?     → 302 redirect to the slash URL (POST becomes GET!)
       └─ otherwise              → index.php
index.php                         Device class (lib/modules/device.php), then router/index.php
router/index.php
  1. lib/modules/siteStatus.php
       ├─ connection.php → config.php → dbConfig.php   (ROOT, DEVELOPMENT_MODE, DB_*, TABLE_PREFIX, URL constants)
       │    mysqli_connect(...); mysqli_set_charset('utf8mb4')            → global $connection
       ├─ checkMainDomain / checkSubDomain (GET) or getDomainData (POST)
       │    SELECT site + setting + app by SITE_DOMAIN → extract(row)     → $site_id, $app_path, $theme_path …
       └─ every isw_site_configuration row → define(strtoupper(key), value)   (SMTP_*, EMAIL_ENABLE, SMS_* …)
  2. lib/configuration/index.php
       deviceDetect.php ($urlStructure, SITE_VERSION) → default.php (session_start, SITE_ID, SITE_APP,
       SITE_THEME, USER_TYPE from cookie, PAGINATION) → directory.php (path constants) → variables.php
       → key.php → secure.php → facebook.php → google.php
  3. $tableNamePrefix = TABLE_PREFIX . strtolower(SITE_APP) . '_'
  4. Every $_REQUEST value → mysqli_real_escape_string (recursive) → extract($secure)   ← request vars become globals
  5. If $type is set → reCAPTCHA check (production only, only if recaptcha_token was posted) → formManager.php
  6. switch ($urlStructure[0]):  api → router/api.php, dashboard → router/admin.php, login/logout/sso/…,
     amp, sitemap, feed, webhook … default → cache.php → routerManager.php
  7. In DEVELOPMENT_MODE, non-API pages print the execution time. Then mysqli_close.
```

### Visitor (public) pages — `router/routerManager.php`

1. `USER_PATH . <url>` or `<url>.php`, if the file exists in the theme.
2. Otherwise look up `isw_link` by `link_url` and `SITE_ID`, `extract()` the row, and require `ROUTER . <link_type>.php` (post, product, page, category …). If `link_status` is not 200, require `301.php` or `206.php` instead.
3. Otherwise `landing-page.php` for the landing_page app, else `pagination.php` (which is a link resolver, not pagination).

`USER_PATH = /app/<SITE_APP>/visitor/<SITE_THEME>/<SITE_VERSION>/`, falling back to `desktop/`. After that it falls back to `/app/default/visitor/default/desktop/` and then `/app/system/visitor/default/`. In practice only `desktop/` folders exist.

### Dashboard — `router/admin.php`

1. manifest, service worker and editor routes, then **`require_once LOGIN_CHECK`**.
2. Dashboard version comes from `site_dashboard_version`:
   - **V1:** `ADMIN_PATH = /app/<SITE_APP>/<USER_TYPE>/<device>/`
   - **V2/V3:** `ADMIN_DIR = /app/dashboard/v<N>/default/<device>/`
   - It first tries the `/<SITE_APP>/<USER_TYPE>/` variant and falls back to `default/`.
3. View file: `<url>.php`, or `templates/<url><type>.php` when `$type` is set. Fallbacks: `/app/default/<USER_TYPE>/…`, then `404.php`.
4. Output: `header.php` + view + `footer.php`. **The full page is always rendered.** The SPA client extracts `main .container`, and the server ignores `X-SPA-Request`.

### Forms (`type` parameter) — `router/formManager.php` → `router/request/{get,post}.php`

Handler resolution order: `api/<SITE_APP>/<type>/<action>.php` → `api/<type>/<action>.php` → `api/<BASE_URL>.php` → `api/<type>.php`. `post.php` checks the third option first. Failures return JSON `{status, msg}`.

### API — `router/api.php`

1. Set the JSON header, then escape and `extract()` `$_GET` again.
2. Special cases: `secure` (requires LOGIN_CHECK), `update-database` (only `SITE_ID == 1`), `notification`.
3. `default:` tries, in order:
   1. `api/<SITE_APP>/<path>.php`
   2. `api/<SITE_APP>/<last>.php`
   3. **`api/<path>.php`** — this is how `/api/v3/<module>/<action>/` resolves
   4. `api/<last>.php`
   5. 404 JSON
4. The router does **not** add authentication. Each endpoint must `require_once LOGIN_CHECK` itself.

Details: [API_STANDARDS.md](API_STANDARDS.md).

## Authentication and session (`LOGIN_CHECK` = `lib/modules/isLogin.php`)

- Cookie-based. `user_data` holds base64(`user_salt_key`) and `device_id` must match an active `isw_user_sessions` row; both cookies are httpOnly. The site link is resolved through `isw_site_access` (`iswValidateCurrentSiteSession` in `lib/modules/sso.php`).
- On success it sets globals `$user_id`, `$site_access_type` (the role, lowercased), `$company_id`, `$site_dashboard_version`, and constants `USER_ID`, `COMPANY_ID`, `VENDOR_ID`.
- On failure: under `/api/v3/` it returns JSON 401/403 (`{status:'error', status_code, message, msg}`). Otherwise it redirects to `/login/` or `/sso/check/`.
- **SSO:** sites in a parent group share sessions, using HMAC-signed hops and single-use DB tokens (`lib/modules/sso.php`, helpers prefixed `isw*`).
- **Roles** (`$site_access_type`) include administrator, admin, superadmin, operations, agent, sales_executive, team_lead, accounts, accountant, digital_marketing, customer, subscriber, reception, and legacy misspellings `superwiser` and `receiption`. Checks are inline string comparisons; there is no permission table or middleware.

## Multi-tenancy

- Single database. The tenant key is `SITE_ID` (from the resolved site). App tables are `isw_<app>_<entity>` and core tables are `isw_<entity>`.
- Isolation is **manual**: every query must add `<entity>_site_id = SITE_ID`. Nothing enforces it centrally.
- Global tables without a site column: `isw_site`, `isw_user`, `isw_app`, `isw_theme`, `isw_user_type`, `isw_package`, `isw_otp`, `isw_site_installation`.
- `SITE_ID == 1` is the super-admin and owns `api/v3/control_panel/*`.

## Shared components

| Component | Location | How it is used |
| --- | --- | --- |
| Path constants | `lib/configuration/directory.php` | `MODULES`, `FUNCTIONS`, `API_MODULES`, `ROUTER`, `RESOURCE`, `USER_PATH`, `ADMIN_DIR`, `LOGIN_CHECK`, `ERROR_404/500` … |
| Helper libraries | `lib/functions/*.php` | **Loaded on demand:** `require_once UTIL_FUNCTIONS` / `DATA_FUNCTIONS` / `MENU_FUNCTIONS` / `USER_FUNCTIONS` / `SEARCH_FUNCTIONS` / `ALEYA_FUNCTIONS` / `COMMUNICATION_FUNCTIONS` |
| Email | `SEND_EMAIL` (`lib/configuration/mail/send-email.php`) | Set `$toAddress`, subject and body variables, then `require SEND_EMAIL` (include-as-function) |
| SMS | `SEND_SMS` (`lib/configuration/sms/send-sms.php`) | Same include pattern |
| Image upload | `IMAGE_UPLOADER` (`lib/modules/imageUploader.php`) | Include script that processes `$_FILES` |
| Activity log | `createLog()` in `lib/functions/utils.php` | Prepared INSERT into `isw_log` |
| Encryption | `Encryptor` (`lib/modules/encryptor.php`) | AES via openssl |
| Site config | `isw_site_configuration` → constants | Read as constants (e.g. `EMAIL_ENABLE`), not queried again |

## External integrations

Payment gateways (Razorpay, Instamojo, Cashfree, PhonePe), PHPMailer SMTP and ZeptoMail webhooks, MSG91/Nimbus SMS, the WhatsApp gateway (`services/whatsapp-gateway`, plus `api/v3/whatsapp/*` with `device_helper.php`), Facebook lead capture (`router/capture-facebook-lead.php`), Google OAuth/reCAPTCHA, HERE Maps, Pexels, OpenAI, and Contlo.

## Architectural boundaries (for new work)

| Concern | Put new code in |
| --- | --- |
| V3 dashboard UI | `app/dashboard/v3/default/desktop/` (views) + `assets/css/`, `assets/js/` |
| JSON for the V3 dashboard | `api/v3/<module>/<action>.php` |
| Public site pages | `app/<app>/visitor/<theme>/desktop/` |
| Legacy dashboards and APIs | Extend in place only. Do not build new features there unless the task targets them |
| Shared PHP helpers | `lib/functions/<area>.php` (guard with `function_exists`) or a module-local `_helper.php` |
| Scheduled jobs | `cron/` |
| Schema changes | An idempotent guarded script, following the pattern in [DATABASE_STANDARDS.md](DATABASE_STANDARDS.md#schema-changes) |
