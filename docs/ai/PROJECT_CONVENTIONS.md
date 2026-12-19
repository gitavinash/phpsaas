# Project Conventions

> Canonical rules: [AGENTS.md](../../AGENTS.md). This document lists **what to reuse** and **which patterns to prefer or avoid**. Verified on 2026-12-19. Re-verify a helper's signature before calling it.

## Reusable helpers

Load a helper file with its constant before calling its functions. Most are **not** loaded globally.

| Function / include | File (constant) | Purpose |
| --- | --- | --- |
| `safe_html($s)` | `lib/functions/utils.php` (`UTIL_FUNCTIONS`) | HTML escape (`ENT_QUOTES`, UTF-8) |
| `createLog($connection, $refId, $refType, $logType, $description, $internal = '', $siteId = null, $userId = null)` | `UTIL_FUNCTIONS` | Activity/audit log into `isw_log` (prepared) |
| `assetVersion($relativePath, $basePath = null)` | `UTIL_FUNCTIONS` | Content-hash cache-busting URL for assets |
| `normalizeIndianMobile($input)` | `UTIL_FUNCTIONS` | Normalises to a 10-digit Indian mobile, or fails |
| `getInitials()`, `longToShortUrl()`, `shortToLongUrl()`, `getLinkShortenerBaseUrl()`, `get_object_from_constant()` | `UTIL_FUNCTIONS` | Misc utilities |
| `getData()`, `getCategories()`, `getEvents()`, `getTestimonials()`, `getSlider()`, `similarArticles()`, `authorInfo()`, `popularTags()`, `publishedTimeAgo()`, `timeToRead()`, `trimParagraph()` | `lib/functions/data.php` (`DATA_FUNCTIONS`) | Visitor-theme content fetchers and formatters |
| `generateMenu()`, `render_*_menu()` | `lib/functions/menu.php` (`MENU_FUNCTIONS`) | Menu rendering |
| `registerUserByMobile($connection, $mobile, …)` | `lib/functions/user.php` (`USER_FUNCTIONS`) | Create or find a user by mobile |
| `iswGetDuplicateRecord()`, `iswGenerateUniqueDuplicateSlug()`, `iswNormalizeInt()`, `iswNormalizeDecimal()` | `lib/functions/duplicate.php` | Record duplication helpers |
| `sendOTPviaEmail()`, `sendOTPviaMSG91()`, `sendOTPviaNimbus()` | `lib/functions/communicatipn.php` (`COMMUNICATION_FUNCTIONS`) | OTP delivery |
| Aleya helpers | `lib/functions/aleya.php` (`ALEYA_FUNCTIONS`) | Travel CRM shared logic |
| `isw*` SSO/session helpers (`iswValidateCurrentSiteSession`, `iswResolveSiteAccessForUser`, `iswNormalizeRedirectPath` …) | `lib/modules/sso.php` | Session, SSO and safe redirects |
| `Encryptor::encrypt()` / `decrypt()` | `lib/modules/encryptor.php` | AES encryption |
| `require SEND_EMAIL;` | `lib/configuration/mail/send-email.php` | PHPMailer send (include-as-function; read it for the expected variables) |
| `require SEND_SMS;` | `lib/configuration/sms/send-sms.php` | SMS send (include-as-function) |
| `require IMAGE_UPLOADER;`, `handleFileUpload()` | `lib/modules/imageUploader.php`, `lib/modules/upload.php` | Uploads |
| `require_once LOGIN_CHECK;` | `lib/modules/isLogin.php` | Auth guard, sets `USER_ID` and `$site_access_type` |
| `columnExists($conn, $table, $column)` pattern | `api/v3/leads/migrate-crm-schema.php` | Guarded schema migration pattern (copy the approach, not the global function) |
| V3 module helpers | `api/v3/events/_common.php` (`evJsonResponse`, `evGetContext`), `api/v3/whatsapp/{device,phone,qr}_helper.php`, `api/v3/integration/workflow_helper.php`, `api/v3/itinerary/itinerary_engine.php`, `api/v3/packages/destination-helper.php`, `api/v3/control_panel/schema_helper.php` | Reuse inside their module |
| JS: `disableButtonWithCTA`, `enableButtonWithCTA` (buggy, see frontend doc), `popUpMessage`, `showPageLoader` / `hidePageLoader`, `initializeSelect2*`, `ensureScriptLoaded`, `loadExternalJS` | `app/dashboard/v3/default/desktop/assets/js/app.js` | V3 UI helpers |

Some module helpers create DB tables when they are loaded (`initAutomationWorkflowTables`, `ensureControlPanelTables`). Be aware that including them has side effects.

## Preferred patterns (copy these)

| Need | Reference implementation |
| --- | --- |
| V3 list endpoint with auth, roles, PII rules, pagination | `api/v3/leads/list.php` |
| V3 status update with base64/int id and validation | `api/v3/leads/update-status.php` |
| Prepared statements with dynamic parameters | `router/search/database.php` |
| Guarded idempotent schema change | `api/v3/leads/migrate-crm-schema.php`, `api/v3/whatsapp/db_init.php` |
| Structured cron with run id and logging | `cron/leadAutomation.php` |
| SPA page module (delegation, `spa:loaded`, lazy init) | `initV3PageModules` in `assets/js/app.js` and the existing `assets/js/<module>.js` files |
| Session-aware auth flow | `lib/modules/sso.php` + `lib/modules/isLogin.php` |

## Deprecated or inconsistent patterns (do not copy)

| Pattern | Why | Use instead |
| --- | --- | --- |
| `config.php` + `connection.php` bootstrap in V3 endpoints | Leaves `LOGIN_CHECK` and the context undefined | `lib/configuration/index.php` bootstrap |
| `define('LOGIN_CHECK', …'/lib/session/index.php')` fallback | The file doesn't exist, so auth is skipped | Unconditional `require_once LOGIN_CHECK;` |
| `if (file_exists(LOGIN_CHECK))` | Optional auth | Unconditional require |
| Default role `'administrator'` | Privilege escalation | `'customer'` default |
| Returning `mysqli_error()` | Information disclosure | `error_log()` + generic message |
| `'status' => 200` + `msg` in **new** endpoints | Inconsistent envelope | `'status' => 'success'` + `message` (keep old shapes on old endpoints) |
| Interpolated SQL with raw input | Injection | Prepared statements / casts |
| `SELECT *`, queries in loops, per-row correlated subqueries | Performance | Explicit columns, `IN` / `JOIN` |
| Inline `style=`, `onclick=`, `<script>` in V3 views | V3 rules | External CSS/JS + delegation |
| Native `addEventListener('spa:loaded')` | Never fires (jQuery trigger) | `$(document).on('spa:loaded', …)` |
| `.php` URLs in fetch/AJAX | 302 redirect drops the POST body | Slash URLs |
| `?v=<?php echo time(); ?>` on new assets | Kills caching | `assetVersion()` where available, otherwise follow the file |
| `logMessage()` in `lib/functions/log.php` | Broken | Module logger / `error_log()` |
| `router/urlManager.php` | Dead code | `routerManager.php` |
| Hard-coding site ids (49, 234 …) | Tenant coupling | Site configuration constants / DB lookups |
| Renaming misspelled identifiers (`communicatipn`, `$genarateError`, `superwiser`, `receiption`, `ENCRYPTION_LENGHT`) | Breaks callers | Leave them as they are |

## Status codes

Integer status columns are the single source of truth for lifecycles. See [docs/status-codes.md](../status-codes.md) (leads 0–18, orders 0–11, cart, website, IMS inventory, tour packages, Pangat slots and block types). Aleya's runtime status labels and config are served by `api/v3/leads/status-config.php`.
