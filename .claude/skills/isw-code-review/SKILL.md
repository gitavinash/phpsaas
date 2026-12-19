---
name: isw-code-review
description: Review a diff or set of files in the ISW app against its project-specific standards (tenant scoping, LOGIN_CHECK, PHP 8.0 compatibility, envelope, SPA rules, escaping). Use when asked to review changes or before finishing substantial work.
---

# ISW code review

## When to use
Reviewing a branch, diff, PR or file set in this repository. (Named `isw-code-review` to avoid clashing with the built-in `/code-review`.)

## Read first
`AGENTS.md` §18 checklist, `docs/ai/PROJECT_CONVENTIONS.md` (do-not-copy table), and the layer docs for the files involved.

## Workflow
1. `git diff --stat` and `git diff` (or the given range). Classify each file: router/lib (global impact), `api/v3`, legacy api, V3 UI, visitor theme, cron, docs.
2. Check each file against the project-specific points:
   - **Correctness:** the logic does what was asked; status transitions follow `docs/status-codes.md`; callers and JS consumers are still compatible (`grep -rn`).
   - **Tenant isolation:** every new or changed query has `<entity>_site_id = SITE_ID`.
   - **Auth:** unconditional `require_once LOGIN_CHECK;`; role and owner checks; `'customer'` default; PII masking for `digital_marketing`.
   - **SQL:** prepared or cast values, allow-listed identifiers, no new `SELECT *`, no queries in loops, no `mysqli_error()` in responses, transactions for multi-writes.
   - **PHP 8.0 compatibility:** none of the 8.1+ features listed in `PHP_CODING_STANDARDS.md`; no `Type $x = null`.
   - **Style:** matches each file's indentation and naming; no mass reformatting; no renamed legacy identifiers; no closing `?>` in new logic files.
   - **API:** envelope + HTTP code + `exit`; existing response shapes unchanged; slash URLs in JS; docs and OpenAPI updated.
   - **V3 UI:** no new inline CSS/JS; delegated events; `spa:loaded` via jQuery; no Bootstrap; SweetAlert `type`; assets registered.
   - **XSS:** `safe_html()` on new dynamic output.
   - **Hygiene:** no debug output, no `console.log`, no secrets, no credential or `DEVELOPMENT_MODE` edits, no `upload/`, `cache/` or `logs/` files.
3. Run `php -l` on changed PHP and `node --check` on changed JS. Run the V3 compliance script on V3 paths if it is present.
4. Report findings ordered by severity (blocking → should fix → nit), each with `file:line`, the concrete failure scenario and a suggested fix. Separate **new problems introduced by the diff** from **pre-existing issues** in touched files.

## Restrictions
- Review only. Don't edit unless the user asks you to apply fixes.
- Don't flag legacy patterns the diff didn't touch as blocking. List them separately as pre-existing.

## Completion checklist
- [ ] Every changed file reviewed
- [ ] Lint commands run and reported
- [ ] Findings have file:line, scenario and fix; new vs pre-existing separated
