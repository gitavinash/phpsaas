# ISW App

A multi-tenant PHP SaaS platform. One codebase serves many websites, and each site runs one **app**: CMS, Aleya travel CRM, e-commerce, logistics, Pangat bookings, IMS marble inventory, link shortener, and others. The app is chosen from the requesting domain. The platform also includes a V3 single-page dashboard, a REST API, cron automations and a Node.js WhatsApp gateway.

---

## Tech Stack

| Layer        | Technology                                                    |
| ------------ | ------------------------------------------------------------- |
| Backend      | PHP 8.x (no framework, procedural and module-based)           |
| Web server   | Apache with `mod_rewrite`, `mod_headers` and `mod_expires`    |
| Database     | MySQL / MariaDB (`isw_` table prefix), MongoDB (optional)     |
| Frontend     | Server-rendered PHP views, jQuery, V3 SPA dashboard           |
| Services     | Node.js WhatsApp gateway (Express + Baileys)                  |
| API docs     | OpenAPI 3.1 spec and a Postman workspace                      |

---

## Getting Started

### 1. Prerequisites

- PHP 8.x with `mysqli`, `curl`, `gd`, `mbstring` and `json`
- Apache with `AllowOverride All`, so that `.htaccess` routing works
- MySQL / MariaDB
- Node.js 18+ (only for the WhatsApp gateway)
- MongoDB (optional, used by some analytics features)

### 2. Configure

| File                           | Purpose                                                                      |
| ------------------------------ | ---------------------------------------------------------------------------- |
| `dbConfig.php`                 | `DEVELOPMENT_MODE` flag, MySQL and MongoDB credentials, `TABLE_PREFIX`       |
| `config.php`                   | Timezone, auth paths, third-party API keys, URL constants                    |
| `lib/configuration/key.php`    | Integration keys (Google, reCAPTCHA, and so on)                              |

Set `DEVELOPMENT_MODE` to `true` locally. This turns on error display, allows plain HTTP and skips reCAPTCHA checks.

> ⚠️ Never commit real production credentials. Keep environment-specific values out of version control.

### 3. Database

Create the database named in `dbConfig.php` and import a dump. Per-app schema helpers are in [lib/resource/database/](lib/resource/database/). A super-admin site (`SITE_ID = 1`) can run schema repairs through `/api/update-database`.

### 4. Virtual hosts

Sites are resolved **by domain**. Point a local hostname (for example `ay.local`, `dc.local` or `mgi.local`) at the project root, and make sure that domain exists in the sites table with the correct app assigned:

```apache
<VirtualHost *:80>
    ServerName ay.local
    DocumentRoot "/opt/homebrew/var/www/php/isw-app"
    <Directory "/opt/homebrew/var/www/php/isw-app">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add the hostname to `/etc/hosts`, then restart Apache.

### 5. Writable directories

`upload/`, `cache/` and `logs/` must be writable by the web server. They are git-ignored.

### 6. WhatsApp gateway (optional)

```bash
cd services/whatsapp-gateway
npm install
npm start            # listens on http://127.0.0.1:3001 (override with PORT)
```

Session data is kept in `auth_session/`, which is git-ignored.

---

## How a Request Flows

```text
.htaccess  →  index.php  →  router/index.php
                               ├─ lib/modules/siteStatus.php   (resolve site by domain, check status)
                               ├─ lib/configuration/index.php  (constants: SITE_ID, SITE_APP, USER_TYPE …)
                               ├─ sanitize request input
                               └─ router/routerManager.php     (dispatch by URL segment)
                                     ├─ router/api.php        → api/…
                                     ├─ router/admin.php      → app/<SITE_APP>/<USER_TYPE>/…
                                     └─ page/post/product/…   → app/<SITE_APP>/visitor/<theme>/<device>/…
```

Key runtime constants:

- **`SITE_ID`** is the current tenant. Every query must be scoped by `site_id`.
- **`SITE_APP`** is the app folder under `app/`, for example `aleya`, `cms` or `ecommerce`. It defaults to `system`.
- **`USER_TYPE`** is the role folder, for example `visitor`, `administrator` or `vendor`.
- **`SITE_VERSION`** is `desktop`, `mobile`, `tablet` or `amp`. It is detected per request and falls back to `desktop`.

---

## Project Structure

```text
├── index.php              # Front controller
├── config.php             # Global config & URL constants
├── dbConfig.php           # DB credentials & environment mode
├── router/                # URL routing (one file per route type)
├── app/                   # Apps: app/<app>/<user_type>/<theme>/<device>/
│   ├── dashboard/v3/      # V3 SPA dashboard
│   ├── aleya/             # Travel CRM
│   ├── cms/ ecommerce/ logistics/ pangat/ ims_marble/ link_shortener/ …
│   └── system/            # Default platform app
├── api/                   # Legacy API modules (per feature)
│   ├── v2/                # Reports
│   └── v3/                # Current REST API (see api/v3/README.md)
├── lib/
│   ├── configuration/     # Bootstrap: constants, directories, keys, mail/SMS config
│   ├── functions/         # Shared helpers (users, menus, search, Aleya logic…)
│   ├── modules/           # Reusable modules (auth, uploads, SSO, orders, AI…)
│   └── resource/          # Payment gateways, email templates, PWA, schema, DB scripts
├── cron/                  # Scheduled jobs
├── services/
│   └── whatsapp-gateway/  # Node.js WhatsApp service
├── docs/                  # API spec, OpenAPI JSON, status codes
├── postman/               # Postman collections & environments (git-ignored)
├── .agents/               # AI agent rules, personas & skills
├── upload/ cache/ logs/   # Runtime data (git-ignored)
```

---

## Cron Jobs

Schedule these with the system crontab, for example `php /path/to/isw-app/cron/<job>.php`:

| Script                         | Purpose                                                          |
| ------------------------------ | ---------------------------------------------------------------- |
| `leadAutomation.php`           | CRM follow-up sync, no-response escalation (24h / 48h / 7d)      |
| `followupReminders.php`        | Lead follow-up reminders                                         |
| `subscriptionReminders.php`    | Subscription renewal reminders                                   |
| `subscription/`                | Site and access subscription processing                          |
| `scheduleNews.php`             | Publish scheduled news/posts                                     |
| `unblockAccess.php`            | Lift temporary access blocks                                     |
| `destroySession.php`           | Clean up expired sessions                                        |
| `clearLog.php`                 | Rotate and clear logs                                            |

Cron output is written to `cron/cron.log`.

---

## Development Conventions

The full rules are in [.agents/rules/](.agents/rules/). In summary:

- **Multi-tenancy:** every SQL query includes a `site_id` condition.
- **Auth:** protected endpoints require `LOGIN_CHECK`.
- **API responses:** V3 endpoints return the unified JSON envelope described in the API spec.
- **Frontend (V3 SPA):** no inline CSS or JS. Styles go in `assets/css/` and scripts in `assets/js/`. Use delegated `$(document)` handlers and the `spa:loaded` event.
- **No direct SQL in views.** Data access belongs in `api/` or `lib/`.
- **Status codes:** use the documented integer values. Never invent new meanings for existing codes.

Scaffolding skills for new V3 endpoints and SPA pages, plus a QA compliance audit script, are in [.agents/skills/](.agents/skills/).

---

## Documentation

| Document                                                             | Contents                                                  |
| -------------------------------------------------------------------- | --------------------------------------------------------- |
| [docs/status-codes.md](docs/status-codes.md)                         | Lead, order, cart, website, inventory and booking statuses, plus email/SMS config keys |
| [docs/api/v3-api-specification.md](docs/api/v3-api-specification.md) | V3 REST API developer guide                               |
| [docs/api/v3-openapi.json](docs/api/v3-openapi.json)                 | OpenAPI 3.1 spec (regenerate with `generate_openapi.py`)  |
| [api/v3/README.md](api/v3/README.md)                                 | V3 API module map                                         |
| [AGENTS.md](AGENTS.md)                                               | Canonical instructions for all AI coding agents            |
| [docs/ai/](docs/ai/)                                                 | Architecture, coding, database, API, frontend, security and testing standards |
| [.agents/README.md](.agents/README.md)                               | Antigravity agents, rules and skills (git-ignored, local) |

---

## Credits

Developed by [Blumox Technologies](http://www.blumox.com).
