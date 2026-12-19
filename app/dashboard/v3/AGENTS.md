# AGENTS.md — app/dashboard/v3 (directory-specific)

Extends the root [`AGENTS.md`](../../../AGENTS.md). Full rules: [`docs/ai/FRONTEND_STANDARDS.md`](../../../docs/ai/FRONTEND_STANDARDS.md).

- Views: `default/desktop/<page>.php`, served at `/dashboard/<page>/` by `router/admin.php` inside `header.php` + view + `footer.php` (always full HTML; the server ignores `X-SPA-Request`).
- SPA loader: `default/desktop/assets/js/app.js` swaps `main .container` and fires the **jQuery** event `spa:loaded`. Use `$(document).on('spa:loaded', init)` plus `$(document).ready(init)`. Make `init` idempotent and guarded by the page container. Use delegated events only. `data-no-spa` forces a full load.
- **No new inline CSS/JS** in views. CSS in `assets/css/<page>.css` (registered in `header.php`), JS in `assets/js/<page>.js` (registered in `footer.php` or lazy-loaded via `ensureScriptLoaded`). Legacy inline code exists; don't add to it, and don't clean it up outside your task.
- Data only through `/api/v3/<module>/<action>/` slash URLs.
- No Bootstrap. Use `assets/css/admin.css` utilities and `--brand-*` / `--theme-color` tokens. SweetAlert2 is v7 (`type:`); prefer `popUpMessage()`. `enableButtonWithCTA` leaves the button disabled, so re-enable with `.prop('disabled', false)`.
- Sidebar: `default/desktop/dashboard/app/aside/<site_app>.php` (or `default.php`) plus `dashboard/app/mobile-menu/`.
- Edit unminified `app.js` / `admin.css`. The `.min` files are stale; don't regenerate them.
- Escape PHP output with `safe_html()`. Verify with `node --check`, `php -l`, the compliance script, and the browser (direct load and SPA navigation).
