---
name: bug-fixing
description: Diagnose and fix a defect in the ISW app with a minimal, root-cause diff that preserves existing behaviour and response shapes. Use when the user reports something broken or wrong.
---

# Bug fixing (ISW)

## When to use
A reported defect: wrong data, PHP error, broken dashboard interaction, failed API call, wrong status transition.

## Read first
`docs/ai/ARCHITECTURE.md` (request path), `docs/ai/PROJECT_CONVENTIONS.md` (known pitfalls), plus the layer doc for the affected area. Use the `debugging` skill for diagnosis techniques.

## Workflow
1. **Reproduce or trace.** Identify the URL, site domain (which app), role and inputs. Follow the code path from the router to the handler and the SQL.
2. **Check known traps first:**
   - `.php` URL → 302 redirect drops the POST body (call the slash URL)
   - directory/file collision under `api/v3/` bypasses the router
   - `extract()`ed request params overwriting variables
   - double-escaped input (router escape + manual escape) or unescaped JSON-body input
   - missing `site_id` scope, or a wrong `TABLE_PREFIX` fallback (`''` vs `'isw_'`)
   - PHP notices printed before JSON
   - SPA: direct event bindings lost after the swap, native `spa:loaded` listeners, the `enableButtonWithCTA` bug
   - SweetAlert v7 `type` vs `icon`
3. **Find the root cause.** Don't patch symptoms. Search for the same bug pattern in sibling files and **report** them. Fix them only if they're in scope.
4. **Fix minimally.** Keep response shapes, status codes, function signatures and file style unchanged unless they *are* the bug.
5. **Check callers.** `grep -rn` the changed function, endpoint URL or constant across `app/`, `api/`, `lib/` and JS.

## Restrictions
- No opportunistic refactors or reformatting in the same diff.
- Don't "fix" legacy security patterns (auth scheme, envelopes) outside the bug's scope. Report them instead.
- No destructive data fixes without approval. Propose the SQL and let the user run or approve it.

## Testing
Re-run the reproduction. `php -l` / `node --check` changed files. Run a regression check on one other consumer of the changed code.

## Completion checklist
- [ ] Root cause identified and explained
- [ ] Minimal fix; no behaviour change beyond the bug
- [ ] Callers checked; sibling occurrences reported
- [ ] Verification actually executed and reported
