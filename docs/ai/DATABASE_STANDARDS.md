# Database Standards

> Canonical rules: [AGENTS.md](../../AGENTS.md). Verified against source on 2026-12-19. No live database was inspected. Table and column facts come from the schema scripts in `lib/resource/database/` and from the code. **Never invent a table or column. Find it in a schema script or in existing queries first.**

## Engine and connection

- MySQL through **procedural mysqli**. There is no PDO, ORM or query builder anywhere. The MongoDB URL in `dbConfig.php` is unused.
- Connection: `lib/modules/connection.php` calls `mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME)` into global **`$connection`**, then `mysqli_set_charset($connection, 'utf8mb4')`. On failure it shows the DB error template and exits.
- Database names: `isw_app` locally and `isw_saas` in production (`dbConfig.php`). There is one database for all tenants; no separate master DB.
- The runtime does **not** set `sql_mode` or `time_zone`. PHP runs in `Asia/Kolkata`, while MySQL `NOW()` uses the server zone. For timestamps, **prefer PHP-generated `date('Y-m-d H:i:s')`**, or match whatever the surrounding module already does.
- Use the global `$connection`. Some V3 files open their own connection when it is unset (direct-hit fallback). Copy that only when the file can be hit directly.

## Naming

- **Tables:**
  - Core/shared: `TABLE_PREFIX . '<entity>'`, e.g. `isw_site`, `isw_user`, `isw_enquiry`, `isw_link`, `isw_site_configuration`, `isw_log`.
  - App-specific: `$tableNamePrefix . '<entity>'`, i.e. `isw_<app>_<entity>`, e.g. `isw_ims_marble_sales`. `$tableNamePrefix` is set in `router/index.php`.
  - V3 alias: `$tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';`
- **Columns** are prefixed with the entity name:
  - Primary key: `<entity>_id` (BIGINT, AUTO_INCREMENT via a separate `ALTER … MODIFY`).
  - Tenant: `<entity>_site_id`. Ownership: `<entity>_owner_id`, `<entity>_user_id`, `<entity>_relation_id`.
  - Status: `<entity>_status` (int). Soft delete is a status value; there are no `deleted_at` columns.
  - Timestamps vary by table (`_creation`, `_published`, `_modified`, `_time`, `_reg_time`). **Copy the convention of the table you are touching.**
  - Child tables repeat the full parent name: `site_access_site_id`, `site_configuration_key`.
- Engine: InnoDB with `utf8mb4` / `utf8mb4_unicode_ci`. Two legacy tables use latin1 (`ecommerce-database.php`, `pangat-database.php`); leave them as they are.
- **No foreign keys** are declared anywhere. Integrity is enforced in application code, so maintain it in your code: check that parents exist and clean up children.
- Indexes are declared with `ALTER TABLE … ADD KEY / ADD UNIQUE KEY`, including composite keys.

## Multi-tenant scoping (mandatory)

Every `SELECT`, `UPDATE`, `DELETE` and `INSERT` on a tenant table **must** include the site column:

```php
$siteId = (int) SITE_ID;
$sql = "SELECT enquiry_id, enquiry_first_name, enquiry_status
        FROM `{$tblPrefix}enquiry`
        WHERE enquiry_site_id = {$siteId} AND enquiry_id = {$leadId}";
```

- Never take the tenant id from client input. Use `SITE_ID`.
- Global tables (`isw_site`, `isw_user`, `isw_app`, `isw_theme`, `isw_package`, `isw_otp` …) have no site column. Scope them through a join, such as `isw_site_access` for users, or restrict them to `SITE_ID == 1` / control-panel privilege.
- Agent-level visibility (Aleya): sales agents see only their own leads (`enquiry_agent = USER_ID`). Administrators and operations see all leads for the site.

## Query execution

**Existing reality:** about 6,300 `mysqli_query()` calls build SQL by string interpolation. They rely on the global `mysqli_real_escape_string` pass in `router/index.php` plus `(int)` casts. Fewer than 30 prepared statements exist.

**Rules for new or changed queries:**

1. **Prefer prepared statements** for any value that comes from a request, cookie, webhook or external API. Use the procedural style that matches the codebase. The model is `router/search/database.php`:
   ```php
   $stmt = mysqli_prepare($connection, "UPDATE `{$tblPrefix}enquiry` SET enquiry_status = ? WHERE enquiry_id = ? AND enquiry_site_id = ?");
   if (!$stmt) { error_log('prepare failed: ' . mysqli_error($connection)); /* JSON 500 */ }
   mysqli_stmt_bind_param($stmt, 'iii', $status, $leadId, $siteId);
   mysqli_stmt_execute($stmt);
   $affected = mysqli_stmt_affected_rows($stmt);
   mysqli_stmt_close($stmt);
   ```
   `createLog()` in `lib/functions/utils.php` is another example.
2. When you extend an existing interpolated query and converting it is out of scope:
   - cast integers with `(int)` and decimals with `(float)`;
   - escape strings with `mysqli_real_escape_string($connection, trim((string) $v))` and wrap them in quotes;
   - never interpolate raw `$_GET`, `$_POST` or `php://input` values.
3. **Watch for double escaping.** The router already escapes `$_REQUEST`, so values from `extract()`ed globals are already escaped. Values read from `php://input` JSON are **not** escaped. Do not escape a value that will be bound in a prepared statement.
4. Identifiers cannot be bound (`ORDER BY` column, sort direction, table name). Check them against a hard-coded allow-list.
5. **Select only the columns you need** in new queries. There are about 600 `SELECT *` already; do not add more.
6. **No queries inside loops** over result sets. Use `IN (…)` or a `JOIN`, then map in PHP.
7. Check results: `if ($res === false) { error_log(mysqli_error($connection)); /* return error */ }`. **Never send `mysqli_error()` to the client.** About 211 legacy places do this; do not copy them.

## Transactions

Use transactions for multi-statement writes that must be atomic, such as payments, bookings, inventory movements or status-plus-log updates. The existing pattern is raw SQL:

```php
mysqli_query($connection, "START TRANSACTION");
// ... statements, checking each result ...
if ($ok) { mysqli_query($connection, "COMMIT"); } else { mysqli_query($connection, "ROLLBACK"); }
```

`mysqli_begin_transaction()`, `mysqli_commit()` and `mysqli_rollback()` are also acceptable (see `app/spa/visitor/default/desktop/import.php`). Tables are InnoDB, so transactions work.

## Pagination

- Global constants: `PER_PAGE_LIMIT` (site setting, default 10), `PAGE_NO` (from `?page`) and `PAGINATION` (`"LIMIT $offset, PER_PAGE_LIMIT"`), defined in `lib/configuration/default.php`. Visitor listings use these.
- V3 endpoints compute their own: `$page = max(1, (int) ($_GET['page'] ?? 1)); $limit = min(100, max(1, (int) ($_GET['limit'] ?? 20))); $offset = ($page - 1) * $limit;`
- Return pagination metadata as described in [API_STANDARDS.md](API_STANDARDS.md#pagination).
- Clamp `limit` and run a separate `COUNT(*)` with the same `WHERE`.

## Schema changes

There is **no migration framework**: no version table and no `.sql` files. These mechanisms exist:

| Mechanism | Where | Notes |
| --- | --- | --- |
| Fresh install | `lib/resource/database/default-database.php` (runs when no sites exist), then `repair-database.php` | Uses `NO_AUTO_CREATE_USER` in `SQL_MODE`, which **fails on MySQL 8+** |
| Repair/upgrade | `repair-database.php` via `/api/update-database` (only `SITE_ID == 1`) | Append-only `CREATE TABLE IF NOT EXISTS` / `ALTER`. Errors are ignored |
| Per-module guarded migration (**preferred for new work**) | `api/v3/leads/migrate-crm-schema.php`, `api/v3/whatsapp/db_init.php`, `api/v3/vehicles/schema.php` | Checks `SHOW COLUMNS … LIKE` / `SHOW INDEX` before each `ALTER`. Idempotent |

Rules:
- New schema changes must be **idempotent and guarded**: check whether the column or index exists first, then `ALTER`. Follow `columnExists()` in `api/v3/leads/migrate-crm-schema.php`.
- Add new tables with `CREATE TABLE IF NOT EXISTS`, InnoDB, `utf8mb4_unicode_ci`, the entity-prefixed columns, a `<entity>_site_id` column and an index on it.
- Also add the change to the relevant `lib/resource/database/*.php` script, so fresh installs get it.
- **Never run DDL or destructive DML (`DROP`, `TRUNCATE`, `DELETE` without a site/id `WHERE`) against any database without explicit authorization.** Never run anything against production.

## Performance checklist

- Index every new `WHERE` / `JOIN` / `ORDER BY` column combination that you introduce. The tenant column usually leads composite indexes.
- Avoid correlated subqueries per row. `api/v3/control_panel/sites.php` is an example to avoid.
- Paginate every list endpoint.
- Cache configuration that rarely changes in constants. Site config is already exposed as constants by `siteStatus.php`; do not query `isw_site_configuration` again.
