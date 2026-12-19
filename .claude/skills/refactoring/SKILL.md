---
name: refactoring
description: Restructure ISW code without changing behaviour — extract helpers, remove duplication, convert interpolated SQL to prepared statements, move inline V3 CSS/JS to external files — in small, verifiable steps. Use only when the user asks for a refactor or cleanup.
---

# Refactoring (ISW)

## When to use
Only when the user explicitly asks for a refactor or cleanup. Never as a side effect of a feature or bug fix.

## Read first
`docs/ai/PROJECT_CONVENTIONS.md` (preferred and deprecated patterns), `docs/ai/ARCHITECTURE_DECISIONS.md` (what is intentional), and the layer docs.

## Workflow
1. **Pin the behaviour first.** Record the current outputs: HTTP codes and JSON for endpoints (curl), rendered pages, side effects (rows written, emails sent).
2. **Map every dependency.** The code relies on globals, `extract()`, include order and runtime `define()`s. `grep -rn` every function, variable, constant and include path you will move, including JS consumers and `app/**` templates.
3. **Small steps.** One kind of change per commit-sized step. Keep the file's indentation and style.
4. **Safe refactors in this codebase:**
   - Extract a repeated block into `lib/functions/<area>.php` or a module `_helper.php`, behind a `function_exists` guard, taking `$connection` as a parameter.
   - Convert interpolated SQL to `mysqli_prepare` with identical semantics: same columns, ordering and NULL handling. Watch for values that were already escaped by the router.
   - Move V3 inline CSS to `assets/css/` and inline handlers to delegated listeners in `assets/js/`, then verify after SPA navigation.
5. **Do not refactor:**
   - response envelopes or keys of existing endpoints;
   - routing (`router/index.php` dispatch, `.htaccess`);
   - the auth or password scheme;
   - misspelled public identifiers;
   - the dashboard version mechanism;

   unless the user asks for exactly that and accepts the risk.
6. **Re-run the pinned checks** and compare.

## Restrictions
- No architecture changes: no namespaces, classes, autoloaders, Composer or frameworks.
- PHP 8.0 compatibility. No mass formatting.
- If a refactor reveals a bug, report it. Fix it separately if asked.

## Testing
Use the `testing` skill, plus a before/after comparison of the pinned outputs.

## Completion checklist
- [ ] Behaviour pinned before and verified after
- [ ] All references updated (PHP, templates, JS)
- [ ] No public contract changed
- [ ] Lint and verification checks executed and reported
