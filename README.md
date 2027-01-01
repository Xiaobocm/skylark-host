# 霄鸾 SkyLark Host

<p align="center">
  <img src="public/assets/img/favicon.svg" width="72" alt="SkyLark Host">
</p>

<p align="center">
  <a href="https://github.com/xiaobocm/skylark-host"><img src="https://img.shields.io/badge/repository-GitHub-181717?style=flat-square&logo=github" alt="GitHub"></a>
  <img src="https://img.shields.io/badge/version-1.2.0-6d7cff?style=flat-square" alt="Version 1.2.0">
  <img src="https://img.shields.io/badge/edition-Community%20%C2%B7%20Permanently%20Free-16a34a?style=flat-square" alt="Community Edition, permanently free">
  <img src="https://img.shields.io/badge/license-MIT-0ea5e9?style=flat-square" alt="MIT License">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/last%20maintained-2027--01--01-64748b?style=flat-square" alt="Last maintained 2027-01-01">
</p>

<p align="center">
  <b>English</b> ·
  <a href="README.zh-CN.md">简体中文</a> ·
  <a href="README.ja.md">日本語</a> ·
  <a href="README.ko.md">한국어</a> ·
  <a href="README.es.md">Español</a>
</p>

> **Turn every BT Panel into sellable cloud hosting.**
> Drop-in compatible with the MNBT billing API (MoFang Billing / ProKVM / SWAPIDC), rebuilt from the ground up: PHP 8.1+ · Material Design 3 · MySQL / SQLite · zero dependencies.

**Community Edition — permanently free and open source (MIT)** · Maintained by **Xiaobocm** · Repository: <https://github.com/xiaobocm/skylark-host>

---

## ✨ Highlights

| | |
|---|---|
| 🎛️ **Multi-node BT Panel management** | Linux / Windows panels, per-node API key, per-node integration key, one-click connection test |
| 🚀 **Full hosting lifecycle** | Provision (site + FTP + database), suspend / resume / renew / terminate / reset password |
| 📊 **Resource monitoring** | Web / database / traffic collection, auto-suspend on quota overflow, auto-resume, expiry check, monthly traffic reset |
| 🔗 **MNBT API 1:1 compatible** | Existing MoFang Billing / ProKVM / SWAPIDC modules work without modification |
| 🎨 **Dual UI — MD3 & WinUI / Fluent** | Switch between Material Design 3 and Windows 11 style WinUI at runtime; light / dark / system mode, 9 accent presets or any custom color, rich motion and responsive layouts |
| 📈 **Service availability monitor** | Database / storage / scheduler + every BT node with latency, 24h uptime bars, incident history, webhook alerts and a public status page (`/status`) |
| ⌨️ **Command palette** | Jump anywhere with `Ctrl / ⌘ + K`; quick access to appearance studio and key actions |
| 🗄️ **Dual database drivers** | MySQL 5.5+ / MariaDB 10.4+ or SQLite; installer creates the database and verifies connectivity |
| 🔐 **Security built in** | Full CSRF coverage, bcrypt + AES-256-GCM, login rate limiting, API auth + IP whitelist, complete audit log |
| 🛠️ **Self-service updates** | Built-in update checker against GitHub, health & security checklist, in-panel release notes |
| 🌍 **Global ready** | English (default) + 简体中文 UI, multilingual README and bilingual developer/API documentation |
| 🧩 **Zero dependencies** | Self-contained micro-kernel (Router / DB / View / Auth / CSRF / Crypto); no Composer required |

### What's new in 1.2.0 (2027-01-01)

- **Appearance studio**: switch between **Material Design 3** and **WinUI / Fluent** styles, light / dark / system mode, preset or custom accent colors — per device, with admin default settings.
- **Service availability monitor** (`/admin/services`): database, storage, scheduler and BT node health with latency, 24h uptime, hourly bars, incident timeline and webhook alerts.
- **Public status page** (`/status` + JSON API): animated, auto-refreshing status page that can be toggled in settings.
- **Command palette** (`Ctrl/⌘ + K`) and responsive/motion improvements across desktop and mobile; motion respects `prefers-reduced-motion`.
- New `service_check` cron task (included in `task=all`), schema migration for `sky_service_checks`, and new settings defaults.
- Fixes: sidebar user text truncation and mobile horizontal overflow from chart/grid intrinsic widths.

Highlights from 1.1.0: full SkyLark rebrand, Community Edition permanently free, About & Updates page with GitHub update checker and health checklist, security hardening, multilingual README/docs and test suites.

See [CHANGELOG.md](CHANGELOG.md) for full release notes.

---

## 🚀 Quick Start

```bash
# 1. Upload the code to your server
#    - Recommended: point the site document root to public/
#    - Alternative: place the whole project under the document root
# 2. Make sure storage/ (and project root when installing) is writable
# 3. Open /install.php in your browser:
#      environment checks → choose MySQL or SQLite → create administrator
# 4. For production, delete public/install.php after installation
# 5. Sign in at /login?role=admin, add your first BT node and click "Test connection"
```

**Demo mode** — enter `demo.local` as the host when adding a node (or start the node code with `demo`) to activate the built-in demo BT Panel. No real panel is required to explore every feature.

### Scheduled tasks (required)

Monitoring drives quota auto-suspension and expiry auto-suspension. Run every 10 minutes from BT Panel cron:

```bash
curl -s "https://your-domain/cron.php?token=YOUR_MONITOR_TOKEN&task=all"
```

Legacy MNBT monitoring URLs are also supported: `/jk.php?my=API_KEY&gn=web|sql|fh|fhq`.

### Requirements

- PHP **8.1+** with extensions: `pdo_mysql` or `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`
- MySQL **5.5+** / MariaDB **10.4+** (5.7+ / 8.0 recommended) or SQLite
- BT Panel 7.x / 8.x / 9.x with the API interface enabled

---

## 🔗 Billing System Integration

The API is fully compatible with MNBT V1.79 — same authentication flow and response format (`{"code":200,"msg":"..."}`):

| Billing field | Value |
|---|---|
| Server module | MNBT / BT Panel module (use the original plugin as-is) |
| IP address / server ID | Node code (`mn_bh`) shown in Admin → BT Nodes |
| Username / hashed password | Node integration key (`mn_keye`) |
| Password | Global API key (`mn_key`) from Settings → API |
| Plugin version | `mn_vs = 16` |

Admin → **Integration** provides one-click copy for all parameters, the endpoint list, curl examples and live API call logs.

<details>
<summary><b>Endpoint list (POST /api/api.php?gn=...)</b></summary>

| gn | Action |
|---|---|
| `cfif` | Connection test |
| `kt` | Create hosting (site + FTP + database + quota) |
| `zt` / `jc` | Suspend / unsuspend |
| `xf` | Renew (auto-resumes expired hosting) |
| `tz` | Terminate (removes BT site) |
| `czmm` | Reset password (FTP + client panel) |
| `zjmode` | Update quota / PHP version |
| `info` | Query hosting status and usage (extension) |

</details>

Full parameter tables, response examples, error codes and signature details: **[docs/API.md](docs/API.md)** (Chinese: [docs/API.zh-CN.md](docs/API.zh-CN.md)).

---

## 🎨 Appearance & Service Status

- Click the **palette** button in the topbar (or on the login page) to open the appearance studio: choose **MD3** or **WinUI / Fluent**, light / dark / system, presets or custom accent color.
- Admin defaults live in **Settings → General** (`default_ui`, `default_accent`); per-device choices override them.
- Open **Service Availability** (`/admin/services`) to run checks or configure the public **/status** page and webhook alerts (`task=service_check` runs via cron, also included in `task=all`).
- Embed the live SVG badge anywhere: `![status](https://your-panel/status?format=svg)`.
- Export a secret-free diagnostics JSON from **About & Updates** (`/admin/update/diagnostics`) for troubleshooting.

---

## 🗄️ Database Options

```dotenv
# MySQL (recommended for production): the installer creates the database and checks the version
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skylark_host
DB_USERNAME=root
DB_PASSWORD=***

# SQLite (small deployments / demos)
DB_DRIVER=sqlite
DB_DATABASE=/path/to/storage/data.sqlite
```

Additional options (see `.env.example`):

```dotenv
TRUST_PROXY=false      # trust X-Forwarded-* headers only behind a trusted reverse proxy
BT_SSL_VERIFY=false    # verify BT Panel HTTPS certificates when true
```

---

## 🔄 Update Checker

Open **Admin → About & Updates** (`/admin/update`) to:

- see current version, edition, last maintenance date, team and repository;
- check GitHub for the latest `VERSION`, release, tag and commit (cached 6 hours, manual re-check available);
- review the in-panel `CHANGELOG.md`;
- run a built-in health & security checklist.

Updating manually: back up `.env` and `storage/`, replace application files with the new release, keep `.env` and `storage/`, then reload. The migration runs automatically on the first request.

---

## 📁 Project Structure

```
├── app/
│   ├── Core/          # Micro-kernel (Router / DB / View / Auth / CSRF / Crypto / Settings …)
│   ├── Controllers/   # Admin / User / Api controllers
│   ├── Models/        # Data models
│   ├── Services/      # BT Panel client, HostingService, UsageMonitor, UpdateChecker
│   ├── Views/         # Material Design 3 templates
│   └── Lang/          # en (default) / zh-CN language packs
├── public/            # Entry point and static assets (api/api.php for MNBT)
├── database/          # schema.mysql.sql / schema.sqlite.sql
├── docs/              # API and development documentation
├── integrations/      # Billing integration reference module
├── tests/             # Offline & HTTP smoke test suites
├── storage/           # Runtime data (must be writable, protected by .htaccess)
├── CHANGELOG.md       # Release notes
└── VERSION            # Current version (used by update checker)
```

---

## 📚 Documentation

- [CHANGELOG.md](CHANGELOG.md) — release notes
- [docs/API.md](docs/API.md) — API integration guide (English)
- [docs/API.zh-CN.md](docs/API.zh-CN.md) — API 对接文档（中文）
- [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) — developer guide (English)
- [docs/DEVELOPMENT.zh-CN.md](docs/DEVELOPMENT.zh-CN.md) — 开发文档（中文）
- [docs/QA-REPORT.md](docs/QA-REPORT.md) — 1.2.0 self-check & test report

---

## 🛡️ Differences from MNBT

| | MNBT | SkyLark Host |
|---|---|---|
| PHP requirement | PHP 5.x mixed style | Strict typed PHP 8.1+ |
| SQL | String concatenation | Parameterized PDO everywhere |
| Passwords | Plain text | bcrypt + AES-256-GCM |
| UI | Bootstrap 3 admin | Material Design 3, light / dark themes |
| Database | MySQL only | MySQL / SQLite |
| Updates | Manual | In-panel update checker + health check |
| Billing plugins | Bundled | API compatible, original plugins work as-is |

---

## 🧪 Testing

```bash
# Offline unit/integration suite (SQLite + demo BT node)
php tests/run.php

# HTTP smoke test against a fresh copy served by PHP built-in server
php -S 127.0.0.1:8123 -t public public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 storage/data.sqlite
```

---

## 📄 License

MIT License · Community Edition, permanently free · Developed by **Xiaobocm** · Last maintained **2027-01-01**.
