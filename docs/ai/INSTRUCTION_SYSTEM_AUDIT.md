# AI Instruction System — Final Audit Report

> Created 2026-12-19, when the cross-agent instruction system was set up. Findings about the codebase itself are in [PROJECT_AUDIT.md](PROJECT_AUDIT.md).

## Design

- **One canonical source:** [`AGENTS.md`](../../AGENTS.md). It is read natively by Codex, Copilot (coding agent, CLI and VS Code), Cursor, Antigravity, and Gemini CLI (via `.gemini/settings.json`). Claude Code imports it through `@AGENTS.md` in `CLAUDE.md`.
- **Detail lives once,** in `docs/ai/*.md`. Agent-specific files are thin: short path-scoped reminders plus links.
- **Precedence:** user request (unless unsafe) > `AGENTS.md` > tool-specific files > `docs/ai`. The verified source code beats all documentation.
- **Parent-directory override:** the repo sits under `/opt/homebrew`, whose `CLAUDE.md` and `AGENTS.md` (Homebrew's) leak into Claude Code sessions. `AGENTS.md`, `CLAUDE.md`, the Cursor core rule and the Antigravity core rule all explicitly tell agents to ignore them.

## Files created

| File | Purpose |
| --- | --- |
| `AGENTS.md` | Canonical rules (18 sections) |
| `CLAUDE.md` | Imports AGENTS.md. Claude precedence, doc map, skills, workflow, safety |
| `api/v3/AGENTS.md`, `app/dashboard/v3/AGENTS.md` | Nested directory-specific rules (Codex, Copilot, Cursor and others read nested AGENTS.md) |
| `docs/ai/PROJECT_OVERVIEW.md`, `PROJECT_AUDIT.md`, `ARCHITECTURE.md`, `PHP_CODING_STANDARDS.md`, `BACKEND_STANDARDS.md`, `DATABASE_STANDARDS.md`, `API_STANDARDS.md`, `FRONTEND_STANDARDS.md`, `SECURITY_STANDARDS.md`, `TESTING_STANDARDS.md`, `DEVELOPMENT_WORKFLOW.md`, `PROJECT_CONVENTIONS.md`, `ARCHITECTURE_DECISIONS.md`, `INSTRUCTION_SYSTEM_AUDIT.md` | Technical reference |
| `.claude/settings.json` | Allows lint and read-only git commands. Asks before `mysql`, commit, push and OpenAPI regeneration. Denies force-push and `reset --hard` |
| `.claude/rules/{php,backend,database,api,frontend,security}.md` | Path-scoped reminders (`paths:` frontmatter) |
| `.claude/skills/<13 skills>/SKILL.md` | php-development, feature-development, bug-fixing, api-development, database-development, frontend-development, isw-code-review, testing, refactoring, debugging, performance-optimization, isw-security-review, documentation |
| `.github/copilot-instructions.md`, `.github/instructions/{php,api,frontend}.instructions.md` | Copilot repo-wide and path-specific (`applyTo`) instructions |
| `.cursor/rules/{00-project,php,api,frontend,security}.mdc` | Cursor project rules (one always-apply core rule, the rest glob-scoped) |
| `.gemini/settings.json` | Points Gemini CLI at `AGENTS.md` (`context.fileName`) |
| `.agents/rules/00-canonical-agents-md.md` | Always-on Antigravity rule pointing at `AGENTS.md` (local only; `.agents/` is git-ignored) |

## Files modified

| File | Change |
| --- | --- |
| `README.md` | Added links to `AGENTS.md` and `docs/ai/` in its Documentation table |
| `.agents/rules/v3agent.md` | Corrected path case (`app/dashboard/v3`, `api/v3`). Clarified that the rules apply to new and changed code. Linked the canonical docs |
| `.agents/rules/v3-frontend-spa-guidelines.md` | Corrected the SPA container (`main .container`), the jQuery-only `spa:loaded`, the `enableButtonWithCTA` bug, SweetAlert v7 `type:`, slash URLs and the no-Bootstrap rule |
| `.agents/rules/api-backend-guidelines.md` | Corrected the `.php` URL claim (302 redirect). Added the unconditional LOGIN_CHECK rule, the least-privilege role default and existing-shape preservation |
| `.agents/skills/crm-lead-lifecycle-manager/SKILL.md` | Replaced two non-existent endpoints with the real ones. Switched to slash URLs |
| `.agents/README.md` | Added a canonical-source note |

A backup of the original `.agents/` folder was taken before editing (in the session scratchpad, which is temporary). No other existing agent configuration existed, so nothing was overwritten.

## Validation performed

| Check | Result |
| --- | --- |
| Markdown code-fence balance (51 files) | Pass |
| Relative links resolve (51 files) | Pass |
| Required frontmatter keys (`paths`, `name`/`description`, `applyTo`, `description`/`alwaysApply`) | Pass |
| Skill `name` matches its directory; description ≤ 1024 characters | Pass |
| Strict YAML parse of frontmatter (Ruby Psych, 32 files) | Pass, except `.cursor/rules/php.mdc`. `globs: **/*.php` is not strict YAML (`*` starts an alias). This is intentional: Cursor's frontmatter parser expects unquoted globs, and that is the format Cursor itself writes |
| JSON validity (`.claude/settings.json`, `.gemini/settings.json`) | Pass |
| Secret scan: 16 secret constant values vs. all new/edited docs | No secret values reproduced (the only matches were the public credit URL and a commented-out key equal to the public brand domain) |
| No application source, dependency or production config modified | Pass. `git diff` lists only `README.md` among tracked files |
| Cross-file consistency | PHP 8.0 policy, envelope rule, LOGIN_CHECK rule, SPA facts and Conventional Commits are stated identically in AGENTS.md, the docs and every agent file |

## Built-in name collisions avoided

The review skills are named `isw-code-review` and `isw-security-review`, so they don't shadow Claude Code's built-in `/code-review` and `/security-review`. A `testing.md` Claude rule was not created: verification is global (AGENTS.md §13) and procedural (the `testing` skill), so a path rule would only duplicate it.

## Known limitations of this system

- The production PHP and MySQL versions are UNKNOWN. The PHP 8.0 ceiling is a conservative assumption and should be relaxed once production is verified (update `PHP_CODING_STANDARDS.md` and AGENTS.md §3).
- `.agents/` is git-ignored, so the Antigravity rules and the V3 compliance script exist only on this machine. Antigravity still gets the canonical rules from the committed `AGENTS.md`.
- Format support for Antigravity's `trigger:` values was taken from the existing working files. Its public docs did not list the values.
- No automated test suite exists, so the instruction system relies on manual verification steps.
- Facts carry dates. Re-verify the file references when the referenced code changes (the `documentation` skill covers this).
