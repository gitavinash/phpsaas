---
name: frontend-development
description: Build or change ISW user interfaces — V3 SPA dashboard views, external CSS/JS modules, AJAX to api/v3 — or public visitor theme templates, following the existing jQuery SPA loader and theme conventions. Use for any UI, CSS, JS or template work.
---

# Frontend development (ISW)

## When to use
Files under `app/**` (views, templates, assets) or `lib/resource/ui/**`.

## Read first
`docs/ai/FRONTEND_STANDARDS.md`. Key files: `app/dashboard/v3/default/desktop/{header.php,footer.php}`, `assets/js/app.js` (SPA loader, helpers, `initV3PageModules`), `assets/css/admin.css` (tokens and utilities).

## Workflow — V3 dashboard
1. **Find the existing page or pattern:** `ls app/dashboard/v3/default/desktop/`, and look for a similar view plus its `assets/js/<module>.js`.
2. **View** `app/dashboard/v3/default/desktop/<page>.php` (URL `/dashboard/<page>/`). Use markup and server-side PHP for the initial render and permissions only. No inline CSS or JS. Wrap the page in a module container class (e.g. `<div class="packages-page">`).
3. **CSS** `assets/css/<page>.css`, scoped under the container. Reuse `admin.css` utilities and `--brand-*` / `--theme-color` tokens. No Bootstrap. Register it in `header.php` next to the other page CSS links.
4. **JS** `assets/js/<page>.js`:
   - guard with `if (!$('.packages-page').length) return;` inside the init;
   - put an idempotent `initPackagesPage()` behind both `$(document).ready` and `$(document).on('spa:loaded', …)`;
   - use delegated events `$(document).on('click', '.js-…', …)`;
   - call `$.ajax` / `fetch` on `/api/v3/<module>/<action>/` (slash URL);
   - give feedback through `popUpMessage()`, or `Swal.fire({type: …})` (v7);
   - for loading states use `disableButtonWithCTA`, then `$(btn).prop('disabled', false)` (the `enableButtonWithCTA` bug).

   Register the file in `footer.php`, or lazy-load it via `initV3PageModules` / `ensureScriptLoaded`.
5. **Navigation.** Add a sidebar link in `dashboard/app/aside/<site_app>.php` (or `default.php`) and the mobile menu. Use `data-no-spa` only for pages that need a full reload.
6. **Escape** every dynamic value in PHP with `safe_html()`. In JS use `.text()` for untrusted data.

## Workflow — visitor themes
Edit inside `app/<app>/visitor/<theme>/desktop/`, using the theme's own CSS framework, `header.php` / `footer.php` partials, `USER_STYLESHEET` / `USER_JS` paths and `DEFAULT_META`. Forms post a hidden `type` (+ `action`) and include `recaptcha_token`. Never copy assets or analytics tags between themes.

## Restrictions
- No new inline `style=`, `<style>`, `on*=` or `<script>` in V3 views. Don't clean up unrelated legacy inline code in the same diff.
- No React, Vue, Tailwind builds, bundlers, a second router, or new global libraries without approval.
- Edit unminified `app.js` / `admin.css`. Don't regenerate the `.min` files.
- No `window.location.reload()` for routine updates. No `console.log` left behind.

## Testing
`node --check assets/js/<page>.js`; `php -l` the view; `python3 .agents/skills/v3-qa-compliance-audit/scripts/audit_compliance.py --path <changed path>` when available. In the browser: direct load **and** SPA navigation, console clean, network 2xx, buttons clicked twice, 768 px and 480 px widths, restricted role.

## Completion checklist
- [ ] Assets external, scoped and registered; no new inline CSS/JS
- [ ] Delegated events; idempotent init on `spa:loaded`
- [ ] Slash API URLs; errors surfaced to the user
- [ ] Output escaped; accessible labels, alt text, aria-labels
- [ ] Checks above executed and reported
