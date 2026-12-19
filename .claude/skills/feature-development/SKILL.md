---
name: feature-development
description: Build a new feature in the ISW platform end-to-end — V3 API endpoint(s), V3 SPA dashboard UI, schema change if needed, and docs — while reusing existing modules. Use when the user asks for new functionality.
---

# Feature development (ISW)

## When to use
New capability spanning more than one layer, e.g. a dashboard screen with its API, or a new lead action.

## Read first
`AGENTS.md` §17–18, `docs/ai/PROJECT_CONVENTIONS.md`, then the layer docs: `API_STANDARDS.md`, `FRONTEND_STANDARDS.md`, `DATABASE_STANDARDS.md`. For lifecycle features also read `docs/status-codes.md`.

## Workflow
1. **Clarify scope.** Which app(s) (`SITE_APP`), which roles (`$site_access_type`), and which dashboard: V3 (default for new work) or a legacy one the user names.
2. **Inventory existing code.**
   - `ls api/v3/<module>/`, `grep -rn "<keyword>" api/v3 app/dashboard/v3/default/desktop lib/functions`
   - check `docs/api/v3-api-specification.md`
   - Extend existing endpoints and views when they fit.
3. **Data model.** Find the tables in `lib/resource/database/*.php` or existing queries. If new columns or tables are required, use the `database-development` skill. They must be guarded, idempotent and approved before running.
4. **API.** Use the `api-development` skill: `api/v3/<module>/<action>.php`, auth, roles, tenant scoping, envelope.
5. **UI.** Use the `frontend-development` skill: view in `app/dashboard/v3/default/desktop/`, external CSS/JS, delegation, `spa:loaded`, slash API URLs. Add sidebar entries in `app/dashboard/v3/default/desktop/dashboard/app/aside/<site_app>.php` (or `aside/default.php`) and the matching `dashboard/app/mobile-menu/` file, following the existing markup.
6. **Status and side effects.** Respect status transitions. Log changes with `createLog()` and lead timelines where the module does. Send email, SMS or WhatsApp only through the existing helpers.
7. **Docs.** Update the API spec, `api/v3/README.md`, the OpenAPI generator list, and `docs/status-codes.md` if statuses changed.

## Restrictions
- No new frameworks, libraries, Composer or global assets without approval.
- Do not touch legacy V1/V2 dashboards unless asked.
- Do not change existing endpoint response shapes.

## Testing
Use the `testing` skill: `php -l`, `node --check`, compliance scan, curl (401 unauthenticated plus the happy path), browser (direct load and SPA navigation, console, network, restricted role).

## Completion checklist
- [ ] Reused existing modules where possible
- [ ] Endpoint authenticated, authorized, tenant-scoped, enveloped
- [ ] UI has no new inline CSS/JS and survives SPA navigation
- [ ] Schema changes guarded and approved
- [ ] Docs updated; final report per AGENTS.md §18
