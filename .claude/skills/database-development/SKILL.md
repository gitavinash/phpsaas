---
name: database-development
description: Write or change SQL and schema for the ISW app — tenant-scoped mysqli queries, prepared statements, transactions, indexes, and idempotent guarded schema migrations. Use whenever a task adds or changes queries, tables, columns or indexes.
---

# Database development (ISW)

## When to use
New or changed queries, new tables or columns, indexes, data fixes, performance work on SQL.

## Read first
`docs/ai/DATABASE_STANDARDS.md`. Schema sources: `lib/resource/database/*.php` (`default-database.php`, `repair-database.php`, per-app files) and runtime migrations (`api/v3/leads/migrate-crm-schema.php`, `api/v3/whatsapp/db_init.php`, `api/v3/vehicles/schema.php`).

## Workflow
1. **Confirm the schema.** `grep -rn "<table_or_column>" lib/resource/database api/v3` to find the CREATE/ALTER and existing usage. **If you can't find a column, it doesn't exist.** Don't invent one. Read-only `SHOW COLUMNS` on the **local** DB is fine if the user allows DB access.
2. **Name correctly.** Core table `TABLE_PREFIX . 'entity'`, app table `$tableNamePrefix . 'entity'`, entity-prefixed columns, `<entity>_site_id`, `<entity>_status`, and the table's existing timestamp style.
3. **Write the query:**
   - filter `<entity>_site_id = SITE_ID` (int);
   - use `mysqli_prepare` / `mysqli_stmt_bind_param` (types `i`, `d`, `s`) for external values, as in `router/search/database.php`;
   - list explicit columns; allow-list ORDER BY; paginate with a clamped `LIMIT ?, ?` or int-cast values;
   - check `false` results and `error_log(mysqli_error($connection))` — never echo it.
4. **Atomicity.** `START TRANSACTION` … `COMMIT` / `ROLLBACK` for multi-statement writes (payments, bookings, inventory, status + log).
5. **Schema change:**
   - Write an idempotent script: for each column or index, check `SHOW COLUMNS FROM t LIKE 'c'` / `SHOW INDEX FROM t WHERE Key_name = 'k'`, then `ALTER`. New tables use `CREATE TABLE IF NOT EXISTS`, InnoDB, `utf8mb4_unicode_ci`, a `<entity>_site_id` column with an index, and no FKs (project convention).
   - Put it in the module (`api/v3/<module>/…schema/migrate…php`, following existing examples) **and** mirror the change into the matching `lib/resource/database/*.php` for fresh installs.
   - **Do not execute it.** Ask the user to run it, or get explicit approval before running it locally.
6. **Indexes.** For new filter and join patterns, add composite indexes with the site column first.

## Restrictions
- No DDL, `DELETE`, `UPDATE` or `TRUNCATE` execution without explicit approval. Nothing ever against production.
- No PDO, ORM or query builder. No foreign keys (not the project convention).
- Don't change charset or engine of existing tables. Don't edit old repair entries; append new ones.

## Testing
`php -l` the changed files. If DB access is approved, run the query or migration on the **local** DB twice to prove idempotency, and `EXPLAIN` the new heavy queries.

## Completion checklist
- [ ] Every table and column verified to exist (or created by a guarded migration)
- [ ] Tenant scope on every statement; prepared or cast values
- [ ] No `mysqli_error()` leaks; transactions where needed
- [ ] Migration idempotent, mirrored to `lib/resource/database/`, not run without approval
- [ ] Indexes considered; no N+1
