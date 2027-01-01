# SkyLark Host v1.2.0 - Release Notes

**Happy New Year 2027!**
To every user, contributor and friend of SkyLark Host: thank you for your trust and support. Wishing you a joyful, peaceful and prosperous New Year - may your servers stay online, your backups always restore, and every new day bring good health and great success!

- **Version**: 1.2.0
- **Edition**: Community Edition - Permanently Free (MIT)
- **Release / last maintained**: 2027-01-01
- **Team**: Xiaobocm
- **Repository**: <https://github.com/xiaobocm/skylark-host>
- **Package**: `skylark-host-v1.2.0.zip`

---

## What's New in 1.2.0

### Dual interface - Material Design 3 & WinUI / Fluent
- Switch between **Material Design 3** and **WinUI / Fluent (Windows 11 style)** at any time from the appearance studio.
- Choose **Light / Dark / System** mode, 9 curated accent colors, or any custom color.
- WinUI theme adds Segoe UI typography, acrylic sidebar / topbar / panels, Fluent inputs, buttons and navigation indicators.
- MD3 adds expressive gradients, glow, depth and richer motion.
- Per-device preferences via `localStorage`; server defaults available in **Settings > General** (`default_ui`, `default_accent`).
- URL preview support: `?ui=winui&theme=dark&accent=%230061A4`.
- Charts automatically follow the active accent color.

### Motion & responsive pass
- Staggered page entrance, card hover lift, button press feedback, animated navigation icons, spring modals/dropdowns, gradient hero motion and status pulse animations.
- `prefers-reduced-motion` fully respected.
- Mobile topbar compaction, sidebar truncation fixes and grid/flex min-width fixes (verified at 390px mobile width).
- **Command palette** (`Ctrl / Cmd + K`) for instant navigation across admin and client pages.

### Service availability detection
- New admin page **Service Status** (`/admin/services`) checks:
  - Database connectivity
  - Writable storage directories
  - Scheduler heartbeat
  - Every active BT Panel node (latency and connection result)
- Stores history in `sky_service_checks` with latency, 24h uptime, 24-hour availability bars and a 7-day incident timeline.
- New cron task `service_check`, automatically included in `cron.php?task=all`; legacy compatibility `jk.php?gn=status`.
- **Public status page** (`/status` and `/status?format=json`) with auto-refresh every 30s; can be disabled in settings.
- **SVG status badge** (`/status?format=svg`) - embeddable in README or dashboard:
  ```markdown
  ![status](https://your-panel.example.com/status?format=svg)
  ```
- **Webhook alerts** (`service.alert`) when the failed-service set changes, plus **`service.recovered`** notification when all services return to normal.
- **One-click diagnostics export** in **About & Updates** (`/admin/update/diagnostics`): downloads a secret-free JSON report with version, environment, extension status, health checks, service status, table counts and recent incidents.

### Bug fixes & hardening from the post-release bug-hunt pass
- Fixed language fallback when a translation key is missing in the active locale.
- Status links are hidden when the public status page is disabled (and return 404).
- Fixed unknown service state rendering and monitor `warning` job badge.
- URL preview overrides are cleared after the user changes appearance settings.
- Debounced accent picker updates and normalized native color-input values.
- Added `service.recovered` webhook notification and hardened SVG badge escaping.
- Existing 1.1.0 security baseline retained: CSRF coverage, hardened sessions, login rate limits, installer validation, FTP/database/file ownership checks, global security headers.

---

## Package Contents

- Complete application source (`app/`, `public/`, `database/`, `integrations/`, `index.php`, `.htaccess`)
- Ready-to-write runtime skeleton (`storage/` with `.htaccess` protection and `.gitkeep` files)
- `.env.example` / `.env.mysql.example` configuration templates
- `VERSION`, `README.md` (English default) plus localized README files in Simplified Chinese, Japanese, Korean and Spanish, `CHANGELOG.md`, `RELEASE_NOTES.md`
- `docs/` - API guide (English and Simplified Chinese), developer guide (English and Simplified Chinese), QA report
- `tests/` - offline unit/integration suite and HTTP smoke test
- **Not included**: `.env`, `storage/data.sqlite`, installed lock, runtime logs/cache/sessions, screenshots, local dev tools, `.git` history

---

## Installation

1. Upload and extract the package to your server.
2. Make `storage/` writable (and project root writable during installation for `.env`).
3. Point the site document root to `public/` (recommended), or place the project under the document root.
4. Visit `/install.php` and complete the wizard:
   - environment check, choose MySQL or SQLite, create administrator
5. After installation, **delete `public/install.php`**.
6. Sign in at `/login?role=admin`, add your first BT Panel node and click **Test connection**.
7. Configure the scheduled task (every 10 minutes):
   ```bash
   curl -s "https://your-domain/cron.php?token=YOUR_MONITOR_TOKEN&task=all"
   ```

### Requirements
- PHP **8.1+** with `pdo_mysql` or `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`
- MySQL **5.5+** / MariaDB **10.4+**, or SQLite
- BT Panel 7.x / 8.x / 9.x with API enabled

---

## Upgrading from v1.1.0

1. Back up `.env` and `storage/`.
2. Replace application files with the v1.2.0 package, keeping your existing `.env` and `storage/` (do not overwrite `storage/data.sqlite`).
3. Open any page - `App::migrate()` automatically creates `sky_service_checks` and seeds the new settings.
4. Visit **Admin > About & Updates** (`/admin/update`) to confirm version `1.2.0`.
5. Cron `task=all` now also runs `service_check`; no cron change is required.
6. Optional: open **System Settings > Site Settings** to set default UI style / accent color and enable or disable the public status page and webhook alerts.

---

## Verification

- PHP lint: 115 files, 0 errors
- JS syntax: `theme.js`, `app.js` pass
- Routes / CSRF: 93 routes, 59 POST handlers protected
- Offline suite: 85 / 85 passed
- HTTP end-to-end suite: 115 / 115 passed
- Visual/responsive check: MD3/WinUI, light/dark, custom accents, login, mobile 390px, public status page (Chrome headless)

---

## License & Community

MIT License - **Community Edition, permanently free**
Developed and maintained by **Xiaobocm** - <https://github.com/xiaobocm/skylark-host>

Thank you for using SkyLark Host. **Happy New Year 2027!**
