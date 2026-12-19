---
name: testing
description: Verify ISW changes in the absence of an automated test suite — php -l, PHP 8.0 syntax review, node --check, V3 compliance scan, curl API checks, and browser/SPA checks — and report exactly what was run. Use before declaring any change complete.
---

# Testing and verification (ISW)

## When to use
Before finishing any change, or when the user asks to test or verify something.

## Read first
`docs/ai/TESTING_STANDARDS.md`.

## Workflow
1. **List the changed files:** `git status --short` and `git diff --name-only`.
2. **Static checks:**
   ```bash
   for f in $(git diff --name-only --diff-filter=ACM | grep '\.php$'); do php -l "$f"; done
   for f in $(git diff --name-only --diff-filter=ACM | grep '\.js$'); do node --check "$f"; done
   ```
   Then manually scan new PHP for 8.1+ syntax (see `PHP_CODING_STANDARDS.md`).
3. **V3 compliance** (if `.agents/` exists locally): `python3 .agents/skills/v3-qa-compliance-audit/scripts/audit_compliance.py`. It scans git-modified files; use `--path <dir>` for a specific area.
4. **API checks:**
   - curl the slash URL without cookies and expect 401 JSON;
   - curl with session cookies (`user_data`, `device_id`, copied from a local browser session) for the happy path, validation errors (400/422) and a restricted role (403);
   - confirm the envelope, no PHP notices before the JSON, and only current-site data.
5. **UI checks** (when a browser is available):
   - direct load **and** SPA navigation from another dashboard page;
   - console clean; network calls 2xx;
   - double-click buttons;
   - 768 px and 480 px widths.
6. **Regression:** `grep -rn` the changed function, constant or URL and spot-check one other consumer.
7. **Report:** list every check with its result. List everything not run (no browser, no DB, no credentials) as a limitation.

## Restrictions
- Only the local environment (`DEVELOPMENT_MODE = true`, DB `isw_app`). Never production.
- No destructive SQL to create test data without approval. Prefer existing local records.
- Never claim "tests pass". There is no suite, so name the specific checks.
- Don't install PHPUnit, Composer or CI without approval. Proposing it is fine.

## Completion checklist
- [ ] `php -l` / `node --check` on all changed files, with outputs seen
- [ ] PHP 8.0 syntax reviewed
- [ ] Relevant curl and browser checks run, or explicitly reported as not run
- [ ] Results reported honestly with limitations
