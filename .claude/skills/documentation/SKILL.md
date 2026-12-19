---
name: documentation
description: Keep ISW documentation and AI agent instructions in sync with the code — docs/ai, docs/status-codes.md, API spec/OpenAPI, README, AGENTS.md, CLAUDE.md, .claude, .cursor, .github and .agents configs — without duplicating facts. Use after architectural or convention changes, or when docs disagree with code.
---

# Documentation and instruction maintenance (ISW)

## When to use
- After changing architecture, routing, shared helpers, the API envelope, schema conventions, status codes, or dev workflow.
- When documentation is found to disagree with the code.
- When the user asks for documentation.

## Read first
`AGENTS.md` §16 and the ownership map below.

## Ownership map (one home per fact)

| Fact | Canonical home | Referenced by |
| --- | --- | --- |
| Global agent rules | `AGENTS.md` | `CLAUDE.md` (imports it), `.github/copilot-instructions.md`, `.cursor/rules/00-project.mdc`, `.agents/rules/00-canonical-agents-md.md` |
| Architecture and lifecycle | `docs/ai/ARCHITECTURE.md` | AGENTS.md §4 summary |
| PHP version and style | `docs/ai/PHP_CODING_STANDARDS.md` | AGENTS.md §3, `.claude/rules/php.md`, `.cursor/rules/php.mdc`, `.github/instructions/php.instructions.md` |
| SQL and schema | `docs/ai/DATABASE_STANDARDS.md` | `.claude/rules/database.md`, Cursor and Copilot equivalents |
| API rules | `docs/ai/API_STANDARDS.md` | `.claude/rules/api.md`, Cursor and Copilot equivalents, `api/v3/AGENTS.md` |
| Endpoint catalogue | `docs/api/v3-api-specification.md` + `docs/api/generate_openapi.py` → `v3-openapi.json` | `api/v3/README.md` |
| UI rules | `docs/ai/FRONTEND_STANDARDS.md` | `.claude/rules/frontend.md`, Cursor and Copilot equivalents, `app/dashboard/v3/AGENTS.md`, `.agents/rules/v3-frontend-spa-guidelines.md` |
| Status codes | `docs/status-codes.md` | `.agents/rules/crm-business-logic.md` |
| Human setup | `README.md` | `docs/ai/DEVELOPMENT_WORKFLOW.md` |

## Workflow
1. Identify which facts changed, and verify them in code (`file:line`).
2. Update the canonical home first. Then update only the short references that state the changed fact. Search for stale copies with `grep -rn "<old fact>" AGENTS.md CLAUDE.md docs .claude .cursor .github .agents api/v3/AGENTS.md app/dashboard/v3/AGENTS.md`.
3. Keep agent files thin: rules are reminders plus links, not copies of the docs.
4. Mark unverified information as **UNKNOWN** or **Inferred**. Never present assumptions as facts.
5. Never include secret values. Refer to constant names.
6. Validate:
   - Markdown renders;
   - YAML frontmatter parses (`.claude/skills/*/SKILL.md`, `.claude/rules/*.md`, `.cursor/rules/*.mdc`, `.github/instructions/*.md`);
   - relative links resolve.
7. If you regenerate OpenAPI, run `python3 docs/api/generate_openapi.py` from the repo root.

## Restrictions
- `.agents/` is git-ignored, so edits there stay local. Mention this when you change it.
- Don't rewrite docs wholesale for style. Make targeted edits.

## Completion checklist
- [ ] Canonical doc updated with verified facts
- [ ] References updated; no contradictions remain (grep check)
- [ ] Frontmatter and links validated
- [ ] No secrets; unknowns labelled
