---
paths:
  - "router/**/*.php"
  - "lib/**/*.php"
  - "cron/**/*.php"
  - "index.php"
  - "config.php"
  - "dbConfig.php"
---

# Router, lib and cron

Full standards: `docs/ai/ARCHITECTURE.md`, `docs/ai/BACKEND_STANDARDS.md`.

- `router/` and `lib/configuration/` affect **every site and app**. Change them only when the task requires it, then verify a dashboard site and a visitor site.
- Bootstrap order matters (siteStatus → configuration → request extract → dispatch). Constants defined late are not available earlier.
- `lib/functions/*` are shared by all apps, so keep signatures backward compatible. `grep -rn` all callers before changing one.
- `dbConfig.php`, `config.php`, `lib/configuration/{default,key,secure}.php` contain committed secrets. **Never print their values, never add new secrets, never commit `DEVELOPMENT_MODE` or credential edits.**
- Cron jobs: CLI-runnable, idempotent, `require dirname(__DIR__) . '/dbConfig.php'` + own `mysqli_connect` (no `HTTP_HOST`), loop sites explicitly, log with timestamps (see `cron/leadAutomation.php`).
- `router/urlManager.php` is dead code. `logMessage()` in `lib/functions/log.php` is broken.
