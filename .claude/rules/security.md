---
paths:
  - "api/**/*.php"
  - "lib/modules/**/*.php"
  - "router/**/*.php"
  - "app/**/*.php"
---

# Security reminders

Full standard: `docs/ai/SECURITY_STANDARDS.md`. Many existing files violate these rules. **Do not copy existing patterns blindly**, and report issues you notice.

- AuthN: unconditional `LOGIN_CHECK` on non-public endpoints. AuthZ: role + tenant + owner checks. Never trust role, site or user ids from the client or the `user_type` cookie.
- SQL: prepared statements / casts, `site_id` scoping. XSS: `safe_html()` on every dynamic output. The router escapes for SQL, not HTML.
- Mutations are POST only. Public endpoints, webhooks and cron triggers verify a secret with `hash_equals`.
- Uploads: `finfo` MIME + extension allow-list, generated filenames, never executable types, stored under `upload/<domain>/`.
- New passwords: `password_hash`/`password_verify`. Do not change the legacy login hash scheme without a task.
- Never add secrets to tracked files. Never print existing secret values. Never return `mysqli_error()`, stack traces or paths.
- No user input to `exec`/`shell_exec`/`eval`/`unserialize`. Outbound URLs from input need host allow-lists.
