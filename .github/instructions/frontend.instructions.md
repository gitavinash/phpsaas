---
applyTo: "app/**/*.php,app/**/*.js,app/**/*.css"
---

Frontend rules (full detail: `docs/ai/FRONTEND_STANDARDS.md`):

- V3 dashboard (`app/dashboard/v3/default/desktop/`): no new inline `style=`, `<style>`, `on*=` or `<script>`. CSS in `assets/css/<module>.css`, JS in `assets/js/<module>.js`, registered in `header.php`/`footer.php` or lazy-loaded.
- Delegated jQuery events. Init on `$(document).ready` and `$(document).on('spa:loaded', …)` (jQuery event). SPA container is `main .container`.
- Data via `/api/v3/<module>/<action>/` slash URLs. No Bootstrap in V3: use `admin.css` utilities and `--brand-*` tokens. SweetAlert2 v7 uses `type:`. Prefer `popUpMessage()`. `enableButtonWithCTA` leaves buttons disabled.
- Visitor themes: use the theme's own framework, partials and `DEFAULT_META`. Forms post a hidden `type` + `recaptcha_token`.
- Escape output with `safe_html()`. Use `.text()` for untrusted data in JS. No `console.log` left behind.
