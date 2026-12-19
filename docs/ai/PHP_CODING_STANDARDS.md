# PHP Coding Standards

> Canonical rules: [AGENTS.md](../../AGENTS.md). Derived from the existing source on 2026-12-19. Where the codebase is inconsistent, **new code follows the "new code" column**.

## PHP version compatibility

| Fact | Value | Evidence |
| --- | --- | --- |
| Local CLI | PHP 8.4.6 (Homebrew, NTS, OPcache) | `php -v` |
| Local Apache | Same Homebrew PHP (`libphp.so` via `mod_php`) | `/opt/homebrew/etc/httpd/httpd.conf` |
| Production | **UNKNOWN** | No Dockerfile, `.php-version`, deploy script or composer platform config in the repo |
| Effective minimum | **PHP 8.0** | First-party code already uses `str_contains`/`str_starts_with` (`api/v3/leads/*`), `match` expressions (`app/cms/administrator/desktop/dashboard.php`), and nullsafe `?->` (`lib/modules/import/product/amazon.php`) |
| 8.1+ features in first-party code | None found | No enums, readonly properties, `never`, or first-class callable syntax |

**Target PHP 8.0 syntax and functions** until someone confirms the production version:

- **Allowed (8.0):** `match`, `str_contains`, `str_starts_with`, `str_ends_with`, nullsafe `?->`, named arguments, union types, `mixed`, the `static` return type, constructor property promotion, trailing commas in parameter lists, `??` / `??=`, arrow functions `fn`, and `[$a, $b] = …` destructuring.
- **Do not use (8.1+):** enums, `readonly` properties or classes, the `never` type, `new` in initializers, first-class callable syntax `foo(...)`, pure intersection types, `array_is_list()`, DNF types, typed class constants, `json_validate()`, `#[\Override]`, property hooks, asymmetric visibility, `array_find()`/`array_any()`, `mb_trim()`, or `new Foo()->bar()` without parentheses.
- **Avoid 8.x deprecations,** so code stays forward-compatible with the local 8.4:
  - Implicitly nullable parameters (`function f(Type $x = null)`) are deprecated in 8.4. Write `?Type $x = null` instead.
  - Dynamic properties on classes are deprecated in 8.2.
  - `${var}` string interpolation is deprecated in 8.2. Use `{$var}`.
  - Passing `null` to non-nullable internal function parameters is deprecated in 8.1. Cast first, e.g. `trim((string) $x)`.
- `php -l` locally only checks against 8.4. It does **not** prove 8.0 compatibility, so review new syntax manually against the lists above.
- Never change the PHP version, `php.ini`, or Apache PHP configuration without explicit authorization.

## Paradigm

- Procedural PHP. There are only four first-party classes (`Device`, `Encryptor`, `order.php`, `users.php`).
- **0 namespaces, no autoloader, no Composer.** Namespaces exist only inside vendored SDKs under `lib/resource/` and in PHPMailer.
- Do not introduce namespaces, PSR-4 autoloading or classes for new features unless the surrounding module already uses them. Write functions and procedural handler files.

## PSR evaluation

| Standard | Applies? | Decision |
| --- | --- | --- |
| PSR-1 (basic coding) | Partly | Follow its spirit: `<?php` tag, UTF-8 without BOM, no side effects in pure helper files. "Files either declare symbols or cause side effects" does **not** fit handler files. Handlers are side effects by design. |
| PSR-4 (autoloading) | No | There is no autoloader. Use `require_once` with path constants. |
| PSR-12 (style) | Partly | Use 4-space indentation and PSR-12 spacing in **new** files. Do not reformat existing files to PSR-12. Formatting diffs hide real changes. |

## File structure

- Start with `<?php` on line 1. In logic-only files (`api/`, `lib/`, `router/`), **omit the closing `?>`**. This matches 100% of `api/v3` and `lib/functions`.
- Templates (`app/**`) mix PHP and HTML. A closing `?>` is normal there.
- Put an optional docblock header at the top of new endpoints and helpers, describing purpose and path, like `api/v3/auth.php` and `cron/leadAutomation.php`.
- Use **no** `declare(strict_types=1)`. Only one file has it, and adding it changes coercion behaviour across includes.

## Formatting

| Aspect | Existing code | New code |
| --- | --- | --- |
| Indentation | Tabs in older core files (`router/index.php`, `router/admin.php`, `lib/configuration/directory.php`, `lib/modules/isLogin.php`). 4 spaces in `api/v3`, `lib/functions`, `lib/modules/sso.php` and dashboard V3 | **Match the file you are editing.** New files use 4 spaces |
| Braces | Opening brace on the same line for control structures. Both styles appear for functions | Same line for control structures. For functions, follow the file |
| Line length | Not enforced | Keep lines readable (about 120 characters) |
| Formatter | Prettier + `@prettier/plugin-php` are installed but there is no config | **Never mass-format.** Format only the lines you changed |

## Naming

| Element | Convention | Examples |
| --- | --- | --- |
| Functions (new) | camelCase, with an `isw` prefix for shared platform helpers | `iswValidateCurrentSiteSession`, `iswGetDuplicateRecord`, `createLog`, `getData` |
| Functions (legacy) | Some snake_case. Keep it; do not rename | `safe_html`, `is_menu_active`, `get_object_from_constant` |
| Local variables | camelCase | `$siteId`, `$tblPrefix`, `$reqData` |
| Globals from DB rows | snake_case column names (from `extract()`) | `$site_id`, `$site_access_type`, `$app_path` |
| Constants | UPPER_SNAKE_CASE, `define()`d | `SITE_ID`, `TABLE_PREFIX`, `LOGIN_CHECK`, `UTIL_FUNCTIONS` |
| Files: router, api, views | kebab-case | `forgot-password.php`, `update-status.php` |
| Files: lib | camelCase | `siteStatus.php`, `isLogin.php`, `imageUploader.php` |
| Module-local helpers | `_`-prefix or `*_helper.php` | `api/v3/events/_common.php`, `api/v3/whatsapp/device_helper.php` |
| DB tables and columns | See [DATABASE_STANDARDS.md](DATABASE_STANDARDS.md#naming) | `isw_enquiry.enquiry_site_id` |

**Never rename existing misspelled identifiers.** Callers depend on them, and some are part of the API or URL surface: `communicatipn.php`, `COMMUNICATION_FUNCTIONS`, `$genarateError`, `ENCRYPTION_LENGHT`, `$displaErrorInJSON`, and the roles `superwiser` and `receiption`.

## Includes

- Use `require_once` with path constants from `lib/configuration/directory.php`, for example `require_once UTIL_FUNCTIONS;`, `require_once LOGIN_CHECK;`, `require_once MODULES . 'sso.php';`. Use `__DIR__` for siblings in the same module.
- Helper libraries are **not loaded globally**. Require the one you need (`UTIL_FUNCTIONS` for `safe_html`, `createLog`, `assetVersion`, `normalizeIndianMobile` …).
- Wrap shared helper definitions in `if (!function_exists('name')) { … }`. Files are included from many entry paths, and a redeclaration is fatal.
- Email and SMS are "include-as-function". Set the expected variables, then `require SEND_EMAIL;` or `require SEND_SMS;`. Read the include file first to see which variables it expects.

## Types

- Typing in new functions is **optional but encouraged**. Use parameter and return types allowed by PHP 8.0 (`string`, `int`, `array`, `bool`, `?int`, union types, `mixed`). About 245 newer functions already declare return types.
- Cast request input explicitly: `(int)` for IDs, `(float)` for amounts, `trim((string) …)` for text.
- Use strict comparison (`===`) in new code. Do not "fix" loose comparisons in legacy auth code without a dedicated task (see [SECURITY_STANDARDS.md](SECURITY_STANDARDS.md)).

## Error handling

- There is no global error or exception handler. Display is controlled by `DEVELOPMENT_MODE` in `dbConfig.php` (`E_ALL` + display locally, `0` in production).
- **API endpoints:** catch failures and return the JSON error envelope with an `http_response_code`. Log internals with `error_log()`. Never echo `mysqli_error()` to the client.
- **Pages:** `http_response_code(404); include_once ERROR_404; exit();` (or `ERROR_500`).
- Wrap risky integration calls (cURL, gateways, file I/O) in `try`/`catch (Throwable $e)`.
- Do not use `@` error suppression in new code, except where it matches an established local pattern such as `@setcookie` in auth.
- Do not leave `var_dump`, `print_r` or `die('debug')` behind.

## Comments

- Use the existing one-line `/** Short sentence */` block headers before logical sections.
- Write docblocks for new shared helpers: purpose, parameters, return value.
- Comment *why*, not *what*. Do not leave commented-out experiments.
