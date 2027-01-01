# Changelog

All notable changes to **SkyLark Host** are documented in this file.

## [1.2.0] - 2027-01-01

**Community Edition · Permanently Free** · Developed by **Xiaobocm** · Repository: <https://github.com/xiaobocm/skylark-host>

### Added
- **Dual interface styles — Material Design 3 & WinUI / Fluent**: switchable from the topbar appearance studio or by admin default; WinUI adds Segoe UI typography, acrylic sidebar/topbar/panels, Fluent inputs, buttons and navigation indicators; MD3 adds expressive gradients, glow, depth and richer motion.
- **Appearance studio** (palette button in topbar / login page): choose interface style (MD3 / WinUI), light / dark / system mode, 9 curated accent presets or any custom color; stored per device with server-side defaults in Settings → General. Supports URL preview params (`?ui=winui&theme=dark&accent=%230061A4`).
- **Service availability monitor** (`/admin/services`): checks database, writable storage, scheduler heartbeat and every active BT node on demand or via cron (`service_check` task, included in `task=all`); records latency, 24h uptime, hourly availability bars and incident history (`sky_service_checks`).
- **Public status page** (`/status`, `/status?format=json`): animated status page with overall state, per-service availability, 24h uptime and auto-refresh every 30s; can be disabled in settings.
- **Webhook alerting**: POST JSON alerts when the failed service set changes (generic webhook suitable for chat bots / gateways).
- **Command palette** (`Ctrl/⌘ + K`): quick navigation across admin and client pages.
- **Responsive & motion pass**: mobile topbar compaction, flexible grid fixes, staggered page animations, ripple, hover/tap motion and reduced-motion support; verified with headless browser at desktop and 390px mobile.
- **Settings defaults**: default UI style, default accent color, public status toggle, webhook settings and `service_check` job.
- **SVG status badge** (`/status?format=svg`): embeddable live availability badge for README / status pages, copy link from Services page.
- **One-click diagnostics export** (`/admin/update/diagnostics`): downloads a JSON report with version, environment, extension status, non-secret settings summary, table counts, health checks, service status and recent incidents.
- **Webhook recovery notice**: sends a `service.recovered` event when all monitored services return to normal.

### Changed
- Version bumped to **1.2.0**; `VERSION`, schema defaults, installer, metadata and translations updated.
- `App::migrate()` now also creates `sky_service_checks`, seeds new settings and the `service_check` job for existing installations.
- Chart colors now follow the active accent color.
- Login page exposes the appearance studio and links to the public status page.

### Fixed
- Sidebar user card text wrapping/truncation in narrow sidebars.
- Mobile horizontal overflow caused by grid/flex items with intrinsic SVG chart width.
- Topbar crowding on small screens (primary CTA, language switcher and user label compacted).
- `Lang::trans()` now loads the English fallback pack when a key is missing in the active locale.
- Status links in footer / login are hidden when the public status page is disabled.
- Service availability "unknown" state no longer shows a green operational indicator; monitor page now renders `warning` job state.
- URL preview parameters (`ui/theme/accent`) are cleared from the address bar after a user changes appearance, so saved choices are not overridden on reload.
- Accent color picker input is debounced to avoid excessive chart re-renders while dragging.
- Accent color input preview value normalized to lowercase hex for native color inputs.

## [1.1.0] - 2027-01-01

**Community Edition · Permanently Free** · Developed by **Xiaobocm** · Repository: <https://github.com/xiaobocm/skylark-host>

### Added
- **Update checker & About page** (`/admin/update`): checks GitHub `VERSION` / latest release / tags / latest commit, compares semantic versions, caches result for 6 hours, and supports manual re-check.
- **System health & security checklist** on the About page: PHP version, PDO driver, required extensions, storage permission, `APP_KEY`, `APP_DEBUG`, HTTPS, `install.php` presence, API access control, cron token, `storage/.htaccess`.
- **Release notes viewer** showing `CHANGELOG.md` directly inside the admin panel.
- **Automatic upgrade migration** for existing installations (updates version metadata and normalizes legacy brand strings in settings).
- **Multilingual documentation**: English (default) plus 简体中文 / 日本語 / 한국어 / Español README files; dedicated API and development guides in English and Chinese.
- **QA test suites**: offline unit/integration suite (`tests/run.php`) and HTTP end-to-end smoke test (`tests/http_smoke.php`).
- `VERSION` file (used by the update checker) and `storage/.htaccess` / root `.htaccess` hardening.

### Changed
- Completed the full rebrand to **SkyLark Host** across UI, schema defaults, installer, language packs and settings.
- Upgraded version to **1.1.0** (`2027-01-01`, team **Xiaobocm**, repository `github.com/xiaobocm/skylark-host`).
- Login page, installer, footer and settings now display: Community Edition, permanently free, version, last maintenance date, team and repository link.
- Default UI locale is now **English** (browser language is still respected; Chinese pack remains available).
- README rewritten from scratch; **English is the default**, with language selector links to translations.
- Documentation now covers self-service API integration in detail (authentication, parameters, response format, examples, error codes).
- Installer messages and version metadata updated; removed legacy commercial edition references.

### Security
- Added global security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies`).
- Hardened session handling: strict mode, cookies only, idle timeout regeneration, and trusted-proxy-only `X-Forwarded-*` handling (`TRUST_PROXY`).
- Added per-IP login failure limit in addition to per-username limit.
- Installer: validates database host/port, admin username/email, requires 8+ char admin password, strips control characters from `.env`, writes `.env` with `0600`, checks PDO drivers and root write permission.
- FTP panel: every delete / password / status operation now verifies the account belongs to the current hosting site; primary account protected from ID mismatch.
- Database panel: backup deletion verifies ownership of the backup ID; CDN / no-database hostings rejected.
- File manager: rejects `..`, separators and control characters in all file names; save requires a file path; upload filename is sanitized; path traversal remains clamped to the site root.
- PHP version and site settings (`index`, `run_path`, rewrite size) validated; invalid values rejected before calling BT Panel.
- Server edit no longer accepts arbitrary call key changes; blank API key preserves the existing key.
- Database helper validates table/column identifiers; `Validator::fail` no longer stores password/token fields in session.
- Client password updates now enforce 6-64 characters; passwords globally limited to 128 characters.
- API whitelist validates every entry as a real IP; cron token format validated; settings length limits applied.
- BT Panel HTTP client supports `BT_SSL_VERIFY=true` for TLS verification and restricts curl protocols to HTTP/HTTPS.

### Fixed
- Fixed default installer redirect loop (`/install/` → `/install.php`).
- Fixed editing a BT node with a blank API key wiping the stored key.
- Fixed nested `<form>` on the API settings page (regenerate key button now uses `formaction`).
- Fixed hosting suspend / unsuspend / renew / reset-password silently succeeding when the BT Panel request failed.
- Fixed admin hosting expiry update not syncing to BT Panel.
- Fixed traffic statistics not resetting the log marker when a new billing period starts.
- Fixed SQLite/MySQL strict comparison when checking for an existing admin during installation.
- Fixed client hosting-switch parameter allowing silent fallback to another owned hosting; invalid IDs are now rejected.
- Removed production dependency on legacy sponsor/edition contacts from UI copy.

## [1.0.0] - 2026-12-01

- Initial public release: multi-node BT Panel management, hosting lifecycle, resource monitoring, MNBT-compatible billing API, Material Design 3 admin/client panels, MySQL/SQLite dual driver, `zh-CN` / `en` language packs.
