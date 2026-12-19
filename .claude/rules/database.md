---
paths:
  - "api/**/*.php"
  - "lib/**/*.php"
  - "router/**/*.php"
  - "cron/**/*.php"
---

# SQL in PHP

Full standard: `docs/ai/DATABASE_STANDARDS.md`.

- Every query on a tenant table filters `<entity>_site_id = SITE_ID` (cast to int). Never trust a client-supplied site id.
- New or changed queries with external input use `mysqli_prepare` + `mysqli_stmt_bind_param` (model: `router/search/database.php`). Otherwise use `(int)`/`(float)` casts or escape and quote. JSON-body values are NOT pre-escaped. Values from `extract()`ed globals ARE.
- Allow-list identifiers (ORDER BY column/direction). No new `SELECT *`. No queries inside loops.
- Tables `isw_<entity>` / `isw_<app>_<entity>`, columns entity-prefixed. **Never invent a column.** Confirm it in `lib/resource/database/*.php` or existing queries.
- Never echo `mysqli_error()` to clients. Use `error_log()`.
- Multi-statement writes: `START TRANSACTION` … `COMMIT`/`ROLLBACK`.
- Schema changes: idempotent guarded scripts (`SHOW COLUMNS … LIKE` before `ALTER`), mirrored into `lib/resource/database/`. Never run DDL or destructive SQL without explicit approval.
