# Frontend Standards

> Canonical rules: [AGENTS.md](../../AGENTS.md). Verified against source on 2026-12-19. There are two frontends: the **V3 dashboard SPA** and the **visitor themes**. Do not introduce React, Vue, Tailwind builds, bundlers or a second router.

## V3 dashboard (`app/dashboard/v3/default/desktop/`)

### Structure

- Only `default/desktop/` exists. There are about 50 top-level views plus folders such as `packages/`, `integration/<provider>/`, `templates/{page,quote,email,whatsapp…}` and `vendors/`.
- `header.php` holds the `<head>`, global CSS, `#spa-loader-bar`, the `<aside id="sidebar">` (from `dashboard/app/aside/<site_app>.php` or `aside/default.php`, relative to the V3 desktop folder), the mobile menu, and opens `<main><div class="container">`.
- `footer.php` closes the layout and loads **all** JS libraries and page scripts, then `assets/js/<SITE_APP>.js` if it exists.
- Assets live in `assets/css/`, `assets/js/`, `assets/images/` and `assets/audio/`.
- The server renders header + view + footer for every request (`router/admin.php`). A view file `foo.php` is reachable at `/dashboard/foo/`.

### SPA loader (`assets/js/app.js`)

- `loadPage(url, pushState)` fetches the full page with `X-Requested-With` and `X-SPA-Request: 1`. It parses the HTML with `DOMParser`, swaps the inner HTML of **`main .container`**, updates the title, history and active sidebar item, and re-executes `<script>` tags found in the new content.
- After the swap it fires **`jQuery(document).trigger("spa:loaded")`**. This is a jQuery event: a native `document.addEventListener("spa:loaded")` will **not** fire. Listen with `$(document).on("spa:loaded", …)`.
- Navigation is intercepted for same-origin `/dashboard/` links, except `target=_blank`, `download`, **`data-no-spa`** and `/logout/`. Add `data-no-spa` to force a full load.
- On any fetch error or missing container, it falls back to `window.location.href = url`.
- After `spa:loaded`, `initAppComponents()` and `window.initV3PageModules()` run. Page modules can lazy-load scripts with `ensureScriptLoaded(url, cb)`.
- `spa:page-loaded` is listened for but never dispatched (dead code). Do not rely on it.
- The server ignores `X-SPA-Request`, so there is no partial rendering server-side.

### Rules for new or changed V3 UI

1. **No new inline CSS or JS.** No `style="…"`, `<style>`, `on*=` handlers or inline `<script>` in views you create or edit. Existing code has about 196 `style=` attributes, 141 `<script>` blocks and 26 `onclick=` handlers. Do not add more, and do not clean up unrelated ones.
2. Put CSS in `assets/css/<module>.css` and JS in `assets/js/<module>.js`. Reuse `assets/css/admin.css` (about 41k lines with design tokens and utilities) before adding selectors. Scope new selectors under a module container class.
3. **Register new asset files** in `header.php` (CSS) or `footer.php` (JS), next to the existing ones, using the existing `?v=` pattern. Or lazy-load them from `initV3PageModules` with `ensureScriptLoaded`.
4. **Event delegation only:** `$(document).on('click', '.js-lead-save', handler)`. Direct bindings die after an SPA swap.
5. Initialise widgets (Select2, daterangepicker, DataTables, charts) in a function called on both `$(document).ready` and `$(document).on('spa:loaded')`. Make it idempotent, and destroy existing instances before re-initialising.
6. Guard page modules so they only run when their container exists: `if (!$('.leads-page').length) return;`.
7. **Data only through the API:** `$.ajax` or `fetch` to `/api/v3/<module>/<action>/` (slash URL, never `.php`). Views must not run SQL for data that JS loads asynchronously. Server-side PHP in views is acceptable for the initial render and permissions, as existing views do.
8. Avoid `window.location.reload()` for normal interactions. Update the affected DOM region instead.
9. Remove `console.log` and debug code before finishing.

### Global helpers and libraries (verified)

| Helper / library | Notes |
| --- | --- |
| `disableButtonWithCTA(selector, text)` | Disables the button and sets loading text |
| `enableButtonWithCTA(selector, text)` | **Bug:** it calls `.prop("disabled", true)`, so the button stays disabled. Until that is fixed in a dedicated task, re-enable explicitly with `$(sel).prop('disabled', false)` after calling it |
| `popUpMessage(position, text, type)` | Toast wrapper around SweetAlert, with fallbacks to `swal()` and `alert` |
| `showWarning`, `showPageLoader()` / `hidePageLoader()`, `initializeSelect2*`, `loadExternalJS`, `uploadCSV` | Defined in `app.js` |
| jQuery **3.4.1** | Global `$` |
| SweetAlert2 **7.29.0** (`lib/resource/ui/plugin/sweetalert`) | An old API: the icon option is **`type:`** (`icon:` arrived in v9). Prefer `popUpMessage`, which handles both |
| Select2 4.0.13, Chart.js 3.3.2, DataTables (+ FixedHeader/FixedColumns CDN), moment + daterangepicker, Quill 2.0.2, TinyMCE, Summernote 0.8.18 | Loaded globally in `footer.php` |
| RemixIcon 4.6.0, Flaticon uicons 3.0.0, Inter / Plus Jakarta Sans | Loaded in `header.php` |
| **No Bootstrap, no Flatpickr** in V3 | Do not use Bootstrap classes or JS in V3. Use `admin.css` utilities (`.d-flex`, `.gap-2`, `.mb-10`, `.w-100`, `.btn-*` …) |

### Styling and theming

- Brand colour comes from `--theme-color` (served by `/config.min.css?c=<colour>`). `admin.css` derives `--brand-50…700` with `color-mix`. Use the tokens; never hard-code brand colours.
- Breakpoints in `admin.css` are 1024, 900, 768 and 480 px. `admin_mobile.css` loads only when `SITE_VERSION == 'mobile'`.
- `app.min.js` and `admin.min.css` are **stale** (August builds), and the footer loads the unminified files. Edit the unminified sources. Do not regenerate the `.min` files unless asked.
- Cache busting: assets use `?v=<?php echo time(); ?>`, while `.htaccess` marks `?v=` URLs as immutable. This defeats caching, but it is the existing pattern. For new asset links prefer `assetVersion()` (`lib/functions/utils.php`, content hash) when it is available in that template.

## Visitor themes (`app/<app>/visitor/<theme>/desktop/`)

- Each theme is self-contained: `header.php`, `footer.php`, `index.php`, page templates (`post.php`, `page.php`, `product.php` …), `includes/`, and `assets/{css,js,images}`. Use the `USER_STYLESHEET` / `USER_JS` constants for asset paths.
- Meta and SEO: include `DEFAULT_META` (`lib/resource/meta/index.php`), which emits canonical, SEO, OG/Twitter and schema data from `lib/resource/schema/<link_type>.php`.
- Frameworks differ per theme: Bootstrap 4/5 from `CSS_LIBRARY` (cms), Tailwind CDN (aleya `journey_finders`), plain CSS. **Use whatever the theme already uses.** Never mix frameworks within a theme.
- AMP is vestigial. `router/amp.php` exists but there are no AMP templates, so do not build AMP pages.
- Hard-coded analytics tags exist in some theme headers. Do not copy them into other themes.

## Forms and AJAX (visitor)

- Visitor forms POST a hidden **`type`** field (and often `action`) to the page URL or `/enquiry/`. The router dispatches to `api/<type>/<action>.php`, which returns `{status, msg}`.
- reCAPTCHA v3: put the token in a hidden `recaptcha_token` field (`lib/resource/recaptcha/google/generate-recaptcha.php`). The server verifies it only in production and only if it is present. Include it in every new public form.
- There is **no CSRF protection** anywhere. See [SECURITY_STANDARDS.md](SECURITY_STANDARDS.md#csrf) before adding state-changing forms.

## Output escaping in templates

Most template echoes are raw today. In new and changed template code:

- Wrap every dynamic value in **`safe_html($value)`** (`lib/functions/utils.php`, which is `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')`). Load it with `require_once UTIL_FUNCTIONS;` if needed, or call `htmlspecialchars` directly.
- Attributes: `safe_html()`. URLs: validate the scheme, then `safe_html()`. Inline JSON for JS: `json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)`.
- Rich HTML stored from editors (post bodies) is echoed raw by design. Never echo user-supplied plain-text fields raw.
- In JS, set text with `.text()` or `textContent`. Use `.html()` only with trusted or escaped strings.

## Accessibility

- Give every input a `<label>`, every `<img>` an `alt`, and icon-only buttons an `aria-label`. Use `<button>` for actions and `<a>` for navigation.
- Keep keyboard focus visible. Do not remove outlines without a replacement.
- `<html lang="en">` is hard-coded in the V3 header. Keep it unless the task changes it.
