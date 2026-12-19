# Project Overview

> Part of the AI instruction system. Canonical rules: [AGENTS.md](../../AGENTS.md). Last verified against source: 2026-12-19.

## What the application is

ISW is a **multi-tenant PHP SaaS platform** developed by Blumox Technologies. One codebase and one MySQL database serve many websites (tenants). Each website:

- has a row in `isw_site`, and is resolved **by its HTTP host** on every request.
- runs exactly one **app**, a folder under `app/`, chosen by the `app_path` value of the site's app.
- uses a **theme**, a folder under `app/<app>/visitor/`, for its public pages.
- has a **dashboard** for logged-in staff (V1 per-app, V2, or the current **V3 SPA** in `app/dashboard/v3/`).

Site `SITE_ID = 1` is the platform super-admin (control panel).

## Major business modules (apps)

| App folder | Business purpose |
| --- | --- |
| `aleya` | Travel CRM: enquiries/leads, itineraries, quotations, payments, vouchers ("Aleya") |
| `cms`, `ngo_cms`, `nms` | Websites, blogs and news publishing |
| `ecommerce`, `ecom_gift`, `grocery` | Online stores, cart and checkout |
| `logistics` | Orders and delivery lifecycle |
| `pangat` | Slot and venue booking with availability blocking |
| `ims_marble` | Marble/stone inventory (batches, sales) |
| `link_shortener` | URL shortener and free tools hub |
| `landing_page` | AI landing-page builder |
| `events`, `forum`, `classified`, `visa`, `hms`, `spa`, `lab_testing`, `thedoctorzone`, `dermatologist`, `flight_booking`, `digital_menu`, `domainwale`, `astro_client`, `tarotbysid`, `batchno`, `cartt` | Vertical-specific sites |
| `system` | Platform default/fallback app (login, errors, onboarding) |
| `default` | Shared fallback views (cart, checkout, itineraries, vendor/author areas) |
| `dashboard` | Dashboard shells: `v2/` and `v3/` (V3 is the current SPA) |

Status codes for leads, orders, carts, websites, inventory and bookings: [docs/status-codes.md](../status-codes.md).

## Technology stack

| Layer | Technology (verified) |
| --- | --- |
| Language | PHP, procedural; no framework, no Composer, no namespaces in first-party code |
| PHP runtime | Local CLI and Apache: **PHP 8.4.6** (Homebrew, `mod_php`). Production: **UNKNOWN**. Code requires **≥ 8.0**. See [PHP_CODING_STANDARDS.md](PHP_CODING_STANDARDS.md#php-version-compatibility) |
| Web server | Apache 2.4 with `mod_rewrite` (front controller), `mod_headers`, `mod_expires` |
| Database | MySQL (local client 9.3.0; production version UNKNOWN) through procedural **mysqli**, charset `utf8mb4`. MongoDB URL is configured but **unused** |
| Dashboard frontend | Server-rendered PHP shell + jQuery 3.4.1 SPA loader, SweetAlert2 7.29.0, Select2 4.0.13, Chart.js 3.3.2, DataTables, Quill/TinyMCE/Summernote, RemixIcon/Flaticon. **No Bootstrap in V3** |
| Visitor frontend | Per-theme: Bootstrap 4/5 (bundled), Tailwind CDN in some themes, jQuery |
| Email | PHPMailer (bundled in `lib/configuration/mail/`), ZeptoMail webhook |
| SMS / WhatsApp | MSG91 / Nimbus SMS gateways; Node.js WhatsApp gateway (`services/whatsapp-gateway/`, Express 5 + Baileys) |
| Payments | Razorpay, Instamojo, Cashfree, PhonePe (bundled SDKs in `lib/resource/payment-gateway/`) |
| AI | OpenAI ChatGPT integration (`lib/modules/chatgpt.php`), AI itinerary and landing-page builders |
| Tooling | Prettier + `@prettier/plugin-php` in `node_modules` (no config file, no `package.json`). No PHPUnit, PHPStan or CI |

## Entry points

| Entry point | Purpose |
| --- | --- |
| `index.php` | Front controller for every rewritten request (see `.htaccess`) |
| Real files/directories | Served directly by Apache, **bypassing the router**. This includes `api/v3/**/index.php` bridge files |
| `cron/*.php` | CLI scheduled jobs (no crontab is committed; schedules UNKNOWN) |
| `services/whatsapp-gateway/server.js` | Node service on `127.0.0.1:3001` |
| `docs/api/generate_openapi.py` | Generates `docs/api/v3-openapi.json` |

## Directory map

```text
index.php, config.php, dbConfig.php, .htaccess   Front controller, config, DB credentials, rewrite rules
router/        URL routing: index.php → routerManager.php, admin.php, api.php, request/{get,post}.php …
lib/
  configuration/  Bootstrap constants (default, directory, deviceDetect, keys), mail/ (PHPMailer), sms/
  modules/        Reusable modules: connection, isLogin (LOGIN_CHECK), sso, uploads, siteStatus, chatgpt …
  functions/      Helper libraries loaded on demand: utils, data, menu, user, search, aleya, communicatipn
  resource/       Third-party SDKs, payment gateways, email templates, PWA, meta/schema, database/ schema scripts
api/           Legacy per-feature endpoints; api/<SITE_APP>/ app-specific endpoints
  v2/reports/   Legacy V2 reports
  v3/           Current REST API (258 files) for the V3 dashboard
app/<app>/     Apps: <user_type>/desktop/ (V1 dashboard), visitor/<theme>/desktop/ (public site)
app/dashboard/v3/default/desktop/   V3 SPA dashboard (views, header/footer, assets/css, assets/js)
cron/          Scheduled jobs (lead automation, reminders, subscription expiry …)
services/whatsapp-gateway/   Node.js WhatsApp service
docs/          status-codes.md, api/ (V3 spec + OpenAPI), ai/ (this instruction system)
.agents/       Antigravity rules/skills (git-ignored, local only)
upload/ cache/ logs/   Runtime data (git-ignored)
```

## Dependencies

- **No Composer.** Third-party PHP libraries are vendored by hand (PHPMailer, Razorpay SDK + Requests 2.0.4, Instamojo). Do not add Composer without explicit approval.
- **Frontend libraries** are bundled under `lib/resource/ui/` (`js/`, `css/`, `plugin/`) or loaded from CDNs in `header.php` and `footer.php`.
- **Node** is used only for `services/whatsapp-gateway` (Express 5, Baileys 6.7, pino, qrcode) and Prettier.

## Related documents

[ARCHITECTURE.md](ARCHITECTURE.md) · [PROJECT_AUDIT.md](PROJECT_AUDIT.md) · [DEVELOPMENT_WORKFLOW.md](DEVELOPMENT_WORKFLOW.md) · [README.md](../../README.md)
