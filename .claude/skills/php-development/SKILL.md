---
name: php-development
description: Write or modify PHP in the ISW app (router, lib, api, app views, cron) following its procedural, PHP 8.0-compatible, globals-based conventions. Use for any PHP code change in this repository.
---

# PHP development (ISW)

## When to use
Any change to a `.php` file. Combine with `api-development`, `database-development` or `frontend-development` for those areas.

## Read first
- `docs/ai/PHP_CODING_STANDARDS.md` (version compatibility, naming, includes)
- `docs/ai/ARCHITECTURE.md` (which globals and constants exist at which point)
- `docs/ai/PROJECT_CONVENTIONS.md` (helpers to reuse)

## Workflow
1. **Locate the execution path.** Work out which router reaches the file (`router/admin.php`, `router/api.php`, `routerManager.php`, `request/post.php`), or whether Apache serves it directly. Note which constants and globals already exist there: `SITE_ID`, `SITE_APP`, `USER_ID` (only after `LOGIN_CHECK`), `$connection`, `$tableNamePrefix`.
2. **Find reuse.** `grep -rn "function " lib/functions/ lib/modules/` and module helpers (`api/v3/<module>/_*.php`, `*_helper.php`). Require the helper file with its constant, e.g. `require_once UTIL_FUNCTIONS;`.
3. **Match the file.** Use its indentation (tabs or 4 spaces), brace style, naming and comment headers (`/** ... */`). New files use 4 spaces, no closing `?>`, and a short docblock header.
4. **Write PHP 8.0-safe code.** Allowed: `match`, `str_contains`, `?->`, `??`, `fn`, union types. Forbidden: enums, readonly, `never`, `new` in initializers, `f(...)`, typed class constants, property hooks, `array_find`, `json_validate`. Write `?Type $x = null`. Cast before passing possibly-null values to internal functions.
5. **Guard against globals.** Initialise variables, and read request input explicitly with casts instead of relying on `extract()`ed globals.
6. **Shared helpers** go in `if (!function_exists('iswDoThing')) { ... }`, take `$connection` as a parameter and return values.

## Restrictions
- No namespaces, classes, autoloaders, Composer or `declare(strict_types=1)` in new code unless the module already uses them.
- No reformatting of untouched lines. No renaming of legacy identifiers.
- No secrets in code. Never print values from `dbConfig.php`, `config.php` or `lib/configuration/{default,key,secure}.php`.

## Testing
- `php -l <file>` for every changed file. It checks 8.4 syntax only, so manually confirm 8.0 compatibility.
- Exercise the path (page load or curl). Look for PHP notices in output, since they break JSON responses.

## Completion checklist
- [ ] Execution path and available globals verified
- [ ] Existing helpers reused; no duplicate functions
- [ ] File style matched; PHP 8.0-compatible
- [ ] `php -l` passed on all changed files
- [ ] No debug output, no secrets, no unrelated diff
