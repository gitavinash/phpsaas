# Backend Standards

> Canonical rules: [AGENTS.md](../../AGENTS.md). Read [ARCHITECTURE.md](ARCHITECTURE.md) first for the request lifecycle. Verified against source on 2026-12-19.

## Request handling

- **There are no controllers.** A handler is a PHP file reached by the router (visitor page, dashboard view, form handler, or API endpoint), or served directly by Apache (directory bridges, cron).
- Before writing a handler, work out **which path will reach it**. Visitor pages go through `router/routerManager.php`, dashboard views through `router/admin.php`, forms through `router/request/{get,post}.php`, and APIs through `router/api.php`. Put the file where that resolver looks. Do not add routes to `router/index.php` unless a new top-level URL segment is truly required.
- `router/urlManager.php` is dead code. Do not extend it.

### Reading input

| Source | State when your handler runs | Use |
| --- | --- | --- |
| `$_GET` / `$_POST` / `$_REQUEST` keys | Already SQL-escaped and `extract()`ed as globals (`$type`, `$action`, `$id` …) | Legacy handlers read globals. In new code, read explicitly (`$_POST['x'] ?? ''`) and cast. Do not rely on implicit globals |
| `php://input` JSON | **Not escaped** | Decode, validate, cast, bind |
| Resolved site row | Globals (`$site_id`, `$app_path`, `$theme_path`, `$site_dashboard_version` …) and constants (`SITE_ID`, `SITE_APP`, `SITE_THEME` …) | Prefer the constants |
| Site configuration | Constants named after `isw_site_configuration` keys, upper-cased (`EMAIL_ENABLE`, `SMTP_*`, `SMS_*`) | Check with `defined('KEY')` first |
| Logged-in user | Globals and constants after `LOGIN_CHECK`: `USER_ID`, `COMPANY_ID`, `VENDOR_ID`, `$user_id`, `$site_access_type` | Never read them from cookies yourself |

**Variable collisions:** because of `extract()`, a request parameter named like one of your variables can pre-set it. Initialise every variable before use (`$total = 0;`). Never write `if (isset($isAdmin))`-style checks on variables that could come from the request.

## Business logic

- Logic lives inline in handlers or in module-local helper files (`api/v3/events/_common.php`, `api/v3/itinerary/itinerary_engine.php`, `api/v3/packages/destination-helper.php`, `api/v3/whatsapp/device_helper.php`). Cross-module helpers live in `lib/functions/*.php`.
- **Search before writing:** `grep -rn "function <verb><Noun>" lib api/v3`. Extend an existing helper rather than creating a near-duplicate.
- New shared helpers: wrap them in `if (!function_exists(...))`, take `$connection` (and `$siteId`) as parameters instead of reading globals where practical, and return values instead of echoing.
- **State machines** (lead, order, inventory, Pangat slot statuses) are documented in [docs/status-codes.md](../status-codes.md) and enforced in code. Use the integer codes. Never invent new meanings or reuse a code. Respect the transition rules, e.g. no Aleya voucher (status `11`) without payment (`12`, `8` or `1`).
- Writing several rows that must stay consistent (status + log, payment + booking): use a transaction ([DATABASE_STANDARDS.md](DATABASE_STANDARDS.md#transactions)).
- Record user-visible state changes with `createLog($connection, $refId, $refType, $logType, $description, …)` where the module already logs, and in Aleya lead timelines through the existing lead activity mechanism.

## Authentication and authorization

See [SECURITY_STANDARDS.md](SECURITY_STANDARDS.md#authentication-and-access-control). In short: unconditional `require_once LOGIN_CHECK;`, a role check from `$site_access_type`, object-level checks against `SITE_ID` / `USER_ID`, and least-privilege defaults.

## Validation

- Validate on the server: required fields, types, lengths, enums (status codes), formats (email, Indian mobile via `normalizeIndianMobile()`), and that referenced records exist in the same site.
- On failure, return 400 or 422 with a clear `message` (API), or re-render the form with the error (pages). Do not `die()`.

## Error handling and logging

- **API:** JSON error envelope plus HTTP code ([API_STANDARDS.md](API_STANDARDS.md#response-envelope)). **Pages:** `ERROR_404` / `ERROR_500` templates.
- Log technical detail with `error_log()`, which goes to the PHP/Apache error log. Module-specific file logs exist: cron writes `cron/cron.log` (`writeSchedulerLog()` / `writeCronLog()` patterns) and WhatsApp writes `logs/whatsapp-logs/`. Use the module's existing logger.
- `logMessage()` in `lib/functions/log.php` is broken (undefined variable) and unused. Do not call it.
- Business audit trail goes to `isw_log` via `createLog()`.
- Never log secrets, passwords, OTPs, full card or bank data, or session cookies.

## Email, SMS, WhatsApp

- **Email:** respect `EMAIL_ENABLE` and the per-site SMTP constants. Send through `require SEND_EMAIL;` after setting the variables that file expects (read `lib/configuration/mail/send-email.php` first). HTML templates are in `lib/resource/email/` and `EMAIL_TEMPLATE` / `APP_EMAIL_TEMPLATE` paths.
- **SMS:** `require SEND_SMS;` with DLT template ids (`sms_dlt_sms_id`). OTP helpers are in `lib/functions/communicatipn.php` (`COMMUNICATION_FUNCTIONS`; the filename is misspelled on purpose).
- **WhatsApp:** use the existing helpers in `api/v3/whatsapp/` (`device_helper.php`, `phone_helper.php`) and the Node gateway's HTTP API. Do not talk to Baileys directly from PHP.
- Keep sending failures non-fatal for the main operation. Log the failure and continue, unless the message *is* the operation.

## File handling

- Uploads go under `upload/<domain>/…`, which is runtime and git-ignored. Reuse `IMAGE_UPLOADER`, `lib/modules/upload.php`, `singleFileUploader.php` and `galleryUploader.php`. Follow the upload rules in [SECURITY_STANDARDS.md](SECURITY_STANDARDS.md#file-uploads).
- Generated documents (itinerary PDFs, quotations) go to `upload/itineraries/` and `upload/quotations/`. Follow the existing filename helpers in `api/v3/itinerary/`.
- Use `ROOT`-based absolute paths, never paths relative to the current working directory (cron runs from elsewhere).

## Cron jobs (`cron/`)

- Make them CLI-runnable (`php cron/<job>.php`) and idempotent, because they may run twice. Log with timestamps (see `cron/leadAutomation.php` for the reference pattern with a run id and structured context).
- Bootstrap without the web stack. `config.php` and `lib/configuration/*` depend on `$_SERVER['HTTP_HOST']`, so the reference pattern (`cron/leadAutomation.php`) is `require_once dirname(__DIR__) . '/dbConfig.php';` followed by its own `mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME)`. Path constants such as `SITE_ID` and `UTIL_FUNCTIONS` are therefore **not** available. Use `dirname(__DIR__)` paths.
- Loop over sites explicitly and scope every query by site.
- Schedules are **not** in the repo. Document any new job and its intended schedule in [DEVELOPMENT_WORKFLOW.md](DEVELOPMENT_WORKFLOW.md#cron-jobs).
