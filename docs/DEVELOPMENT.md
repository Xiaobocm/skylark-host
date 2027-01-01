# SkyLark Host — Developer Guide

> Version 1.2.0 · Community Edition · Maintained by Xiaobocm · <https://github.com/xiaobocm/skylark-host>
> 中文版：[DEVELOPMENT.zh-CN.md](DEVELOPMENT.zh-CN.md)

This guide is for developers who want to extend, integrate, audit or deploy SkyLark Host.

---

## 1. Tech Stack & Principles

- **PHP 8.1+**, `declare(strict_types=1)` in every file.
- **Zero dependencies**: no Composer, no frontend build step. PSR-4-style autoloading is implemented in `app/bootstrap.php` for the `App\` namespace.
- **Database**: PDO with prepared statements; supports MySQL/MariaDB and SQLite. All tables use the `sky_` prefix.
- **UI**: server-rendered PHP views + hand-written Material Design 3 CSS (`public/assets/css/app.css`) and vanilla JS (`public/assets/js/app.js`).
- **Security-first**: every POST form is CSRF-protected; output is escaped with `e()`; never build SQL with user input; all hostings must pass ownership checks.
- **Community Edition is permanently free (MIT)**. Keep new features free and open source.

---

## 2. Request Lifecycle

```
public/index.php               (front controller; routes are declared here)
  └─ app/bootstrap.php         autoload, .env, timezone, error handler,
                               base path detection, DB connect, migration,
                               security headers, session, locale
  └─ new Request()             resolves path & method
  └─ Router::dispatch()        matches route, runs middleware (admin/client)
       └─ Controller::action() 
            ├─ Models / Services / Database
            └─ View::render(view, data, layout)
                 └─ layouts/*.php + partials/*.php
```

Other entry points:

| File | Purpose |
|---|---|
| `public/api/api.php` | MNBT-compatible billing API → `LegacyApiController::handle()` |
| `public/cron.php` | Monitoring/cron tasks → `CronController::run()` |
| `public/jk.php` | Legacy MNBT cron compatibility → `CronController::legacy()` |
| `public/install.php` | One-time installer (redirects once `storage/installed.lock` exists) |
| `index.php` | Root fallback for deployments with document root at project root |

### Base path & subdirectory deployment

`app/bootstrap.php` detects whether `public/` is the document root or a subdirectory and sets `App::basePath()`. Always generate URLs with `url('/path')` and assets with `asset('css/app.css')`; never hardcode absolute paths.

---

## 3. Directory Map

```
app/
├── Core/
│   ├── App.php          version/edition constants, basePath, migrate()
│   ├── Router.php       minimal regex router + admin/client middleware
│   ├── Request.php      query/post/json/file/header helpers
│   ├── Response.php     redirect/back/json/text/download
│   ├── Database.php     PDO singleton, query helpers, transactions
│   ├── Auth.php         admin/client guards, login throttle
│   ├── Session.php      hardened session start, flash, regenerate
│   ├── Csrf.php         token field + verification
│   ├── Crypto.php       AES-256-GCM encrypt/decrypt using APP_KEY
│   ├── Settings.php     sky_settings key-value store with per-request cache
│   ├── Env.php          .env loader (file first, then getenv)
│   ├── Lang.php         locale negotiation (en default, zh-CN supported)
│   ├── Validator.php    rule-based validation + error flash
│   ├── View.php         view/layout rendering, error page
│   ├── Audit.php        sky_audit_logs writer
│   └── Icons.php        inline SVG icon set
├── Controllers/
│   ├── AuthController.php
│   ├── Admin/           Dashboard, Server, Hosting, Client, Plan,
│   │                    Setting, Log, Monitor, Integration, Update
│   ├── User/            BaseController, Dashboard, Site, Domain, File,
│   │                    Database, Ftp, Ssl, Log, Account
│   └── Api/             LegacyApiController, CronController
├── Models/              Server, Hosting, Client, Plan, Domain
├── Services/
│   ├── BtPanel.php      BT Panel HTTP client + built-in demo node
│   ├── Panel.php        factory: Panel::make($server) / Panel::forHosting($hosting)
│   ├── HostingService.php  create/suspend/unsuspend/renew/terminate/reset/updateQuotas
│   ├── UsageMonitor.php    usage collection, quota suspension, expiry, reset
│   ├── UpdateChecker.php   GitHub VERSION/release/tag/commit checker + cache
│   ├── ServiceMonitor.php  Service availability checks, history, uptime, webhook alerts
│   └── ServiceException.php
├── Lang/en.php, zh-CN.php
└── Views/
    ├── layouts/         admin.php, user.php, blank.php
    ├── partials/        sidebar-*, topbar, flash, confirm, edition-footer, lang-switch
    ├── admin/           dashboard, servers, hostings, clients, plans,
    │                    settings, logs, monitor, integration, update
    ├── user/            dashboard, site, domains, files, database, ftp, ssl, logs, account
    ├── auth/login.php
    └── errors/
database/schema.mysql.sql, schema.sqlite.sql
public/assets/{css,js,img}   app.css + theme.css (MD3/WinUI layer), app.js + theme.js
docs/      API / development / QA docs
tests/     run.php (offline), http_smoke.php (end-to-end)
storage/   .env-driven runtime data (SQLite, logs, cache, sessions)
```

---

## 4. Core Conventions

### Adding a page (admin example)

1. Add a controller method in `app/Controllers/Admin/YourController.php`.
2. Register a route in `public/index.php`:
   ```php
   $router->get('/admin/your-feature', [YourController::class, 'index'], 'admin');
   $router->post('/admin/your-feature/save', [YourController::class, 'save'], 'admin');
   ```
   The third argument is the middleware: `'admin'`, `'client'` or `null`.
3. In every POST handler call `Csrf::require();` first.
4. Validate input with `Validator::validate()` or explicit checks; on error use `Validator::fail($errors, '/back')`.
5. Write data via `Database::insert/update/delete` or a Model; wrap multi-step writes in `Database::transaction()`.
6. Record important operations with `Audit::log('action', 'summary', $detail)`.
7. Render with `View::render('admin/your-feature/index', [...], 'layouts/admin')` and escape all output with `e()`.

### Views & escaping

- `<?= e($value) ?>` for all text/attributes.
- `<?= t('key') ?>` for translatable strings; add keys to both `app/Lang/en.php` and `app/Lang/zh-CN.php`.
- `csrf_field()` inside every `<form method="post">`.
- `url('/path')` and `asset('...')` for links/assets.
- Do not output raw user input; `json_data()` / `e(json_encode(...))` for JSON attributes.

### Database rules

- Use `Database::run/first/all/value/execute` with `?` placeholders.
- `Database::insert/update/delete` validate table/column identifiers (`[A-Za-z_][A-Za-z0-9_]*`); dynamic identifiers must never come from user input.
- MySQL and SQLite must both work: avoid MySQL-only functions in new queries (use `substr()` not `DATE_FORMAT()`, etc.) or branch on `Database::driver()`.
- Schema changes: update **both** `database/schema.mysql.sql` and `database/schema.sqlite.sql`, and add an idempotent migration in `App::migrate()` for existing installations.

### Authentication & authorization

- Admin routes use `'admin'` middleware → `Auth::requireAdmin()`.
- Client routes use `'client'` middleware → `Auth::requireClient()`.
- Client controllers extend `User\BaseController`; `boot($request)` sets `$this->hosting` **only if it belongs to the logged-in client**. Never trust `hosting` query/POST parameters directly.
- Any panel operation that takes an external resource ID (FTP account, DB backup, domain, file path) must verify ownership first:
  - File paths are clamped with `normalizePath()` and names pass `assertSafeName()`.
  - FTP operations call `requireOwnedFtp()`.
  - Backup deletion verifies the backup ID exists in the hosting's own DB backup list.
  - All node-level BT Panel calls must only be made with IDs derived from owned records.

### Password & secrets

- Passwords: `password_hash(..., PASSWORD_DEFAULT)`; min 6 / max 128 (installer admin password requires 8+).
- Reversible secrets (FTP/DB passwords): `Crypto::encrypt()` (AES-256-GCM, key from `APP_KEY`). Never log plaintext secrets.
- API/cron tokens compared with `hash_equals()`.
- Never store password/token fields in session flash data (`Validator::fail` strips them).

### BT Panel client (`Services/BtPanel.php`)

- Wrap every BT Panel endpoint in a method returning `['ok' => bool, 'msg' => string, 'data' => mixed]`.
- Demo mode activates when `host` is `demo.local`/`demo` or `code` starts with `demo`; extend `demoResponse()` for new demo endpoints.
- Requests use curl with HTTP/HTTPS protocol restriction, cookie jar in `storage/cache`, 2 attempts, configurable TLS verification via `BT_SSL_VERIFY`.
- Check `$result['ok']` and throw `ServiceException` on failure; do not silently ignore panel failures.

### Hosting lifecycle (`Services/HostingService.php`)

- `create()` validates input, calls BT Panel `addSite`, records hosting/client/domain inside a DB transaction, and calls `deleteSite` rollback on DB failure.
- `suspend/unsuspend/renew/resetPassword/updateQuotas` call BT Panel then update the local record; failures throw `ServiceException` and leave local state unchanged.
- `terminate()` deletes BT site and local records.

### Usage monitoring (`Services/UsageMonitor.php`)

- Tasks: `usage_web`, `usage_db`, `usage_traffic`, `traffic_reset`, `expiry_check`; `all` runs expiry + three usage tasks.
- Quota overflow calls `quotaSuspend()`; recovery calls `maybeResume()`; expired hostings get reason `expiry`.
- Daily snapshots upsert `sky_usage_snapshots` (unique per hosting + day).

### Update checker (`Services/UpdateChecker.php`)

- Reads remote `VERSION`, then GitHub latest release / tags / commits.
- Result cached in `sky_settings.update_last_check` JSON for 6 hours; `check(true)` bypasses cache.
- Network failure is non-fatal and surfaces a friendly error on `/admin/update`.
- `UpdateController::healthChecks()` powers the in-panel health checklist.

### Appearance system (`public/assets/js/theme.js`, `css/theme.css`)

- Root attributes drive the theme: `data-ui="md3|winui"`, `data-theme="light|dark"` and `data-accent`.
- `theme.js` loads early in `<head>`, reads `window.SKYLARK_DEFAULTS` (server settings `default_ui`, `default_accent`, `default_theme`) and per-device `localStorage` values (`skylark-ui`, `skylark-accent`, `skylark-theme`), then computes all CSS color-role variables from the accent color.
- URL preview parameters are supported: `?ui=winui&theme=dark&accent=%230061A4`.
- Exposed API: `window.SkyTheme.setUi(ui)`, `setAccent(hex)`, `setMode('light'|'dark'|'auto')`, `reset()`, `getState()`. It emits `skylark:themechange`; `app.js` re-renders charts and syncs the appearance studio UI on that event.
- CSS vars are consumed by `app.css`; `theme.css` adds motion, responsive fixes, the appearance studio modal, command palette, service availability widgets and the WinUI/Fluent overrides (`html[data-ui="winui"]`).
- Adding a new preset: add it to `PRESETS` in `theme.js` and `$presets` in `views/partials/appearance.php`.

### Service availability (`Services/ServiceMonitor.php`)

- `definitions()` returns internal services (`panel.database`, `panel.storage`, `panel.cron`) plus active BT nodes (`node.<id>`).
- `run()` executes all checks (DB ping, writable storage dirs, scheduler heartbeat within 45 minutes, `Panel::make($server)->ping()`), writes `sky_service_checks`, prunes >14 days of history, updates `sky_jobs.service_check`, writes an audit log and fires webhook alerts when the failed set changes.
- `latestState()` joins the latest row per service and adds `uptime($service, 24)` and `series($service, 24)` hourly buckets.
- `publicSummary()` strips raw messages and powers `StatusController` (`/status` + `?format=json`); disable via setting `public_status_enabled`.
- Cron task `service_check` is supported standalone and is included in `task=all` (`CronController`, `MonitorController`).

---

## 5. Extension Recipes

### Add a new MNBT API action

1. Add a case in `LegacyApiController::handle()` `match ($this->action)` and implement a private method.
2. Validate parameters; call a service/model; never bypass node ownership checks.
3. Respond with `$this->finish(200, 'message', ['extra' => ...])` or `$this->finish(100, 'error')`.
4. Document it in `docs/API.md` and `docs/API.zh-CN.md` and the admin Integration page (`app/Views/admin/integration/index.php`).
5. Add smoke tests in `tests/http_smoke.php`.

### Add a new language

1. Create `app/Lang/<locale>.php` returning the same keys as `en.php`.
2. Add the locale to `Lang::SUPPORTED`; extend browser negotiation in `Lang::locale()` if needed.
3. Add label in `app/Views/partials/lang-switch.php` and `lang.*` keys.
4. Note: many legacy admin/client views still contain Chinese copy; migrate strings to `t()` incrementally.
5. Add a `README.<locale>.md` and link it from all README files.

### Add a database setting

1. Add default row in both schema files.
2. Read via `setting('key', default)` / `Settings::get()` / `Settings::bool()`.
3. Save via `Settings::set()` / `Settings::setMany()`.
4. If migrating existing installs, add it in `App::migrate()`.

### Add a monitoring task

1. Add task name to the whitelists in `CronController` and `MonitorController`.
2. Add a method in `UsageMonitor` and a case in `runTask()`.
3. Add `sky_jobs` seed row if needed and document the cron URL.

---

## 6. Testing & QA

```bash
# PHP syntax check all files
find . -name '*.php' -not -path './.git/*' -not -path './.dev/*' -exec php -l {} \;

# Offline unit/integration suite (temporary SQLite DB + demo BT node)
php tests/run.php

# HTTP smoke test (fresh copy served by built-in server)
php -S 127.0.0.1:8123 -t <copy>/public <copy>/public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 <copy>/storage/data.sqlite
```

The 1.2.0 QA report is in [QA-REPORT.md](QA-REPORT.md). Notes:
- On Windows with a custom extension directory, run PHP with `-c .dev/php.ini` (local dev only).
- HTTP tests need a **fresh** copy without `.env`, `storage/installed.lock` or `storage/data.sqlite` to exercise the installer.
- Never run destructive tests against production data.

---

## 7. Security Checklist for Contributors

Before submitting changes:

- [ ] Every new POST route calls `Csrf::require()` (API/cron use their own auth).
- [ ] All output escaped (`e()`), no raw `$_GET`/`$_POST` in HTML.
- [ ] SQL uses placeholders; identifiers validated by `Database`.
- [ ] File paths stay inside the hosting site root; names reject `..`, separators, control chars.
- [ ] Client operations verify resource ownership (hosting/FTP/DB/domain/backup).
- [ ] Panel call results checked; errors surfaced with `ServiceException`.
- [ ] New settings/fields validated for type/length/range; passwords 6-128 (installer 8+).
- [ ] Audit log added for sensitive admin actions.
- [ ] No secrets logged or stored in session flashes.
- [ ] `php -l` clean; existing tests pass; new behavior covered by tests.

---

## 8. Deployment Notes

- Web root: `public/` preferred. If the whole project is exposed, keep `.htaccess` (Apache) and deny `/storage`, `/app`, `/database`, `/integrations`; on Nginx add equivalent `location` denies.
- Writable paths: `storage/` (and project root during installation for `.env`).
- Required `.env`: `APP_KEY` (32-byte base64), `DB_DRIVER`, DB credentials, `SESSION_NAME`, session lifetime; optional `TRUST_PROXY`, `BT_SSL_VERIFY`.
- After installing: remove `public/install.php`, enable HTTPS, set API IP whitelist, configure cron every 10 minutes.
- Backup: `.env` (contains `APP_KEY`; losing it makes encrypted hosting passwords unrecoverable), database, and `storage/`.
- Upgrading: replace code while preserving `.env` and `storage/`; open any page to trigger `App::migrate()`; check `/admin/update`.
