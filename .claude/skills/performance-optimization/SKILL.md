---
name: performance-optimization
description: Improve performance of ISW pages, endpoints, queries and assets — N+1 queries, missing indexes, SELECT *, unpaginated lists, correlated subqueries, global asset bloat — with measured before/after results. Use when something is slow or the user asks to optimise.
---

# Performance optimization (ISW)

## When to use
A slow page or endpoint, heavy queries, a large dashboard payload, or an explicit optimisation request.

## Read first
`docs/ai/DATABASE_STANDARDS.md` (performance checklist), `docs/ai/FRONTEND_STANDARDS.md` (asset loading), `AGENTS.md` §14.

## Workflow
1. **Measure first.**
   - Endpoint time: `curl -s -o /dev/null -w '%{time_total}\n' …`.
   - In `DEVELOPMENT_MODE`, HTML pages print their execution time.
   - Count queries by reading the handler.
   - Use `EXPLAIN` on the local DB (with permission).
2. **Typical hotspots in this codebase:**
   - correlated subqueries per row (e.g. `api/v3/control_panel/sites.php`) → replace with grouped `JOIN`s or a second query plus PHP mapping;
   - queries in loops (`lib/functions/data.php` patterns) → batch with `IN (…)`;
   - `SELECT *` on wide tables → explicit columns;
   - missing indexes for `<entity>_site_id + filter` combinations → composite index via a guarded migration (`database-development`);
   - unpaginated lists → page/limit with clamps;
   - site configuration re-queried → use the constants `siteStatus.php` already defined;
   - V3 `footer.php` loads ~50 scripts globally with `?v=time()` → lazy-load new modules with `ensureScriptLoaded`; use `assetVersion()` for new asset links.
3. Change one thing at a time and re-measure.
4. Keep results identical: same rows, order and response shape.

## Restrictions
- No caching layers (Redis, APCu), CDNs, build pipelines or server config changes without approval.
- Don't change global asset loading for all pages without approval; propose it instead.
- Index and schema changes follow the `database-development` approval rule.

## Testing
Before/after timings and query counts; response diff (identical JSON); `php -l`; SPA check for UI changes.

## Completion checklist
- [ ] Baseline and after measurements reported
- [ ] Output unchanged
- [ ] Migrations guarded and approved
- [ ] Verification executed
