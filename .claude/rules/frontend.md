---
paths:
  - "app/**/*.php"
  - "app/**/*.js"
  - "app/**/*.css"
  - "lib/resource/ui/**"
---

# Frontend (V3 dashboard and visitor themes)

Full standard: `docs/ai/FRONTEND_STANDARDS.md`.

**V3 dashboard (`app/dashboard/v3/default/desktop/`):**
- No new inline `style=`, `<style>`, `on*=` or `<script>`. CSS goes in `assets/css/<module>.css` and JS in `assets/js/<module>.js`, registered in `header.php`/`footer.php` or lazy-loaded via `ensureScriptLoaded`.
- Delegated events `$(document).on(...)`. Re-init widgets on `$(document).on('spa:loaded', ...)` (jQuery event. Native listeners never fire). SPA container is `main .container`. `data-no-spa` forces a full load.
- Data via `/api/v3/<module>/<action>/` (slash URL, never `.php`).
- No Bootstrap. Use `admin.css` utilities and `--brand-*` tokens. SweetAlert2 is v7 (`type:` not `icon:`). Prefer `popUpMessage()`. `enableButtonWithCTA` leaves the button disabled, so re-enable explicitly.
- Edit unminified `app.js`/`admin.css`. Do not regenerate stale `.min` files.

**Visitor themes (`app/<app>/visitor/<theme>/desktop/`):** use the theme's own framework and partials, plus `DEFAULT_META`. Forms post hidden `type` (+ `recaptcha_token`).

**Everywhere:** escape dynamic output with `safe_html()`/`htmlspecialchars`. Use `.text()` in JS for untrusted data. Remove `console.log`. Run `node --check` on changed JS.
