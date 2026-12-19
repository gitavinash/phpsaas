---
paths:
  - "**/*.php"
---

# PHP files

Full standard: `docs/ai/PHP_CODING_STANDARDS.md`.

- Target **PHP 8.0** syntax (production version unknown). No enums, readonly, `never`, `f(...)`, typed class constants, property hooks, `array_find`/`json_validate`. Write `?Type $x = null`, never `Type $x = null`.
- Match the edited file's indentation (tabs in old core files, 4 spaces elsewhere). Never reformat untouched lines.
- Procedural style: no new namespaces, classes, autoloaders or Composer.
- `require_once` with path constants (`UTIL_FUNCTIONS`, `LOGIN_CHECK`, `MODULES`…). Helper libraries are not global, so require the one you use.
- Wrap shared helpers in `if (!function_exists('…'))`. Omit closing `?>` in logic files.
- Initialise variables before use, because request params are `extract()`ed into globals.
- Never rename misspelled legacy identifiers (`communicatipn.php`, `$genarateError`, `superwiser`).
- Run `php -l <file>` after editing.
