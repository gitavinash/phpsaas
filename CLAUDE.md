# CLAUDE.md — ISW App

@AGENTS.md

The canonical project rules are imported above from `AGENTS.md`. This file adds only Claude Code-specific mechanics. Do not duplicate `AGENTS.md` rules here.

## Precedence

1. The user's explicit request in this session, unless it creates a security, data-integrity or architectural problem. If it does, raise the conflict first.
2. This repository's `AGENTS.md` / `CLAUDE.md`, plus path-scoped `.claude/rules/`.
3. `docs/ai/*` reference documents.

**Ignore `/opt/homebrew/CLAUDE.md` and `/opt/homebrew/AGENTS.md`.** Claude Code loads them because this repo sits under the Homebrew prefix, but they belong to the Homebrew Ruby project. Never run `./bin/brew` for this project. Commit messages here **do** use Conventional Commit prefixes.

## How to find the right documentation

| Task touches | Read first |
| --- | --- |
| Anything | `AGENTS.md` (loaded), then `docs/ai/PROJECT_CONVENTIONS.md` to find reusable code |
| Routing, bootstrap, auth flow | `docs/ai/ARCHITECTURE.md` |
| `api/**` | `docs/ai/API_STANDARDS.md`, `docs/api/v3-api-specification.md`, `api/v3/README.md` |
| SQL or schema | `docs/ai/DATABASE_STANDARDS.md`, the relevant `lib/resource/database/*.php` |
| `app/dashboard/v3/**`, visitor themes | `docs/ai/FRONTEND_STANDARDS.md` |
| Auth, uploads, input, secrets | `docs/ai/SECURITY_STANDARDS.md` |
| Lead/order/inventory/booking statuses | `docs/status-codes.md` |
| Setup, debugging, git | `docs/ai/DEVELOPMENT_WORKFLOW.md` |
| Verification | `docs/ai/TESTING_STANDARDS.md` |

Path-scoped rules in `.claude/rules/` load automatically when you work on matching files. They are short reminders and link to the docs above.

## Project skills (`.claude/skills/`)

Use the matching skill instead of improvising a workflow:

| Skill | Use for |
| --- | --- |
| `php-development` | Any PHP change (PHP 8.0 compatibility, includes, globals) |
| `feature-development` | New features end-to-end (API + V3 UI + docs) |
| `bug-fixing` | Reproducing and fixing defects with minimal diffs |
| `api-development` | Creating or changing `api/v3` endpoints |
| `database-development` | Queries, schema changes, migrations |
| `frontend-development` | V3 SPA views/JS/CSS and visitor themes |
| `isw-code-review` | Reviewing a diff against project standards |
| `testing` | Verifying changes (lint, curl, browser, compliance scan) |
| `refactoring` | Behaviour-preserving restructuring |
| `debugging` | Diagnosing runtime issues (router, SPA, JSON, sessions) |
| `performance-optimization` | Slow pages, queries, assets |
| `isw-security-review` | Security audit of a change or module |
| `documentation` | Keeping `docs/ai`, API docs and agent configs in sync |

The review skills use the `isw-` prefix so they don't collide with Claude Code's built-in `/code-review` and `/security-review` commands.

## Claude Code workflow

1. **Explore before editing.** Use Grep/Glob for existing helpers, endpoints and JS consumers. For broad sweeps across `app/` (2,300+ files), delegate to an Explore subagent and keep the conclusions.
2. **Plan non-trivial work.** List the files to touch, the reused helpers, the schema impact and the verification steps.
3. **Edit minimally** with Edit and match each file's existing indentation. Never run Prettier on whole files.
4. **Verify** with the commands in `AGENTS.md` §13: `php -l <file>`, `node --check <file>`, `git diff`, and the V3 compliance script when relevant.
5. **Report** in the format from `AGENTS.md` §18. State plainly which checks ran and which could not.

## Safety in this repository

- **Never `cat` or print** `dbConfig.php`, `config.php`, `lib/configuration/{default,key,secure}.php` or `.env` values into the conversation. Grep for constant **names** only (`grep -n "define('DB_"` is fine, but redact the values).
- Never run `mysql` commands that write or alter (`INSERT`, `UPDATE`, `DELETE`, `ALTER`, `DROP`, `TRUNCATE`) without explicit approval. Read-only `SELECT` against the **local** DB only, when the user asks.
- Never start or stop Apache or MySQL, edit `httpd.conf` / `php.ini`, or deploy, unless asked.
- `.agents/` is git-ignored Antigravity config. Keep it consistent with `AGENTS.md` when facts change, but remember those edits stay local.

## Memory and drift

When you learn a durable project fact (a production PHP version, a deploy method, a corrected convention), update the relevant `docs/ai/` file in the same change. Do not keep it only in personal memory.
