---
applyTo: "**/*.php"
---

PHP rules for this repo (full detail: `docs/ai/PHP_CODING_STANDARDS.md`, `docs/ai/DATABASE_STANDARDS.md`):

- PHP 8.0-compatible syntax only (production version unknown). No 8.1+ features. `?Type $x = null`, not `Type $x = null`.
- Procedural style. `require_once` with path constants (`UTIL_FUNCTIONS`, `LOGIN_CHECK`, `MODULES`). Helper libraries are loaded on demand. Shared helpers inside `function_exists` guards. No closing `?>` in logic files.
- Match the file's indentation. Don't reformat or rename existing identifiers.
- Request params are SQL-escaped and `extract()`ed into globals by the router. JSON bodies are not. Initialise variables; cast input.
- SQL: tenant filter `<entity>_site_id = SITE_ID`, prepared statements for external input, explicit columns, no queries in loops, never return `mysqli_error()`. Never invent columns. Confirm them in `lib/resource/database/*.php`.
- Never add or print secrets.
