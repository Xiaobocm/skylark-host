# SkyLark Host 1.2.0 — Self-Check & QA Report

- **Version**: 1.2.0 (Community Edition · Permanently Free)
- **Release / last maintained**: 2027-01-01
- **Team**: Xiaobocm · **Repository**: <https://github.com/xiaobocm/skylark-host>
- **Environment**: Windows, PHP 8.2.30 CLI + built-in web server (`php -c .dev/php.ini`), SQLite; demo BT Panel node (`demo.local`); offline network (GitHub unreachable); Chrome headless (CDP) for visual/responsive checks

The 1.2.0 release went through 10 verification/fix passes, including runtime visual checks in both interface styles.

| Pass | Scope | Method | Result |
|---|---|---|---|
| 1 | PHP syntax | `php -l` over all 115 PHP files (excluding `.dev/` & screenshots) | **0 errors** |
| 2 | JS syntax | `node --check` on `public/assets/js/theme.js` and `app.js` | **Pass** |
| 3 | Brand & version scan | Project-wide scan for legacy brand strings; version metadata consistency `1.2.0` in App, `VERSION`, schemas, README, docs, tests | **Pass** |
| 4 | Routes / controllers / CSRF | Reflection check: 93 routes resolved, all 59 POST handlers contain `Csrf::require()` (API/cron use dedicated auth) | **Pass** |
| 5 | Offline unit/integration suite | `php tests/run.php` — schema + new `sky_service_checks`, metadata, migration (incl. new settings), crypto, validator, auth & limits, hosting lifecycle, monitoring, update checker, **ServiceMonitor** (run, latest state, counts, 24h uptime, 24-bucket series, public summary, degradation, incidents, recovery), brand scan | **85 passed / 0 failed** |
| 6 | HTTP end-to-end suite | `php tests/http_smoke.php` on a fresh copy — installer, admin/client auth, CSRF, server/hosting/API flows, cron, all admin & client pages, appearance defaults save + invalid fallback, services page + manual check + rows, `/status` HTML + JSON + SVG badge + disable→404, cron `service_check`, theme assets served, appearance studio markup on login/admin, diagnostics JSON export (no secrets) | **115 passed / 0 failed** |
| 7 | Visual / responsive verification | Chrome headless screenshots (CDP + PNG inspection) for: admin MD3 light, MD3 dark + indigo accent, WinUI dark + ocean accent, WinUI light + emerald accent, WinUI mobile 390px, login MD3/WinUI, public status page; measured `scrollWidth` at 390px | **Pass** — found & fixed mobile horizontal overflow (`.dash-col` intrinsic SVG width → `min-width: 0`) and sidebar user text wrapping; verified 390px `scrollWidth == 390` |
| 8 | Security review of new features | Public status hides raw messages & respects `public_status_enabled`; webhook URL validated (`http/https`); settings validated (UI whitelist, accent hex, lengths); service cron uses existing token auth; status JSON is read-only; no secret leak in JSON; command palette uses existing nav links only; theme uses CSS variables/localStorage | **Pass** |
| 9 | Compatibility / migration review | `App::migrate()` creates `sky_service_checks` for both MySQL & SQLite, seeds new settings (`default_ui`, `default_accent`, `public_status_enabled`, webhook settings, `service_check` job); MySQL/SQLite schema kept in parity; missing settings fall back via `setting()` defaults; localStorage unavailable handled via try/catch in `theme.js` | **Pass** |
| 10 | Final regression | Re-ran lint, unit suite, fresh-copy HTTP suite, docs link check, asset availability after final CSS/JS/docs changes; fixed 10 additional edge bugs found in the bug-hunt pass (see below) | **Lint 0 errors · 85/85 unit · 115/115 HTTP · docs links OK** |

## Additional Bug-Hunt Findings Fixed (post-1.2.0 pass)

1. `Lang::trans()` did not lazy-load the English fallback pack when the active locale lacked a key.
2. Public status links remained visible in footer/login after disabling the status page (now return 404).
3. Unknown service state (`svc-orbit` without `is-ok/is-bad`) incorrectly rendered in green.
4. Monitor job status `warning` (from service checks with some failures) displayed as "pending".
5. URL preview overrides (`?ui/theme/accent`) kept overriding saved user choices on reload; now cleared on user change.
6. Accent color picker wrote localStorage/re-rendered charts on every drag event (now debounced 70ms + immediate `change`).
7. Native `<input type="color">` value normalized to lowercase hex.
8. Webhook now also emits `service.recovered` when all services return to normal.
9. `UpdateController` diagnostics export makes troubleshooting repeatable without exposing secrets.
10. SVG status badge label escaping hardened with XML entities (`ENT_XML1`).

## New in 1.2.0 — Feature Verification Summary

### Appearance studio (MD3 / WinUI + custom accents)
- Runtime switch between `data-ui="md3"` and `data-ui="winui"`; distinct typography, shapes, acrylic/backdrop blur surfaces, Fluent inputs/buttons/nav indicators and MD3 expressive gradients/motion.
- Light / dark / system mode; 9 accent presets + custom color picker; color roles computed dynamically and applied immediately; charts re-render on theme change.
- Server defaults from Settings → General (`default_ui`, `default_accent`) with per-device `localStorage` override and URL preview support (`?ui=winui&theme=dark&accent=%230061A4`).
- Appears on admin, client area and login page; responsive at 390px (no horizontal overflow) and motion respects `prefers-reduced-motion`.

### Service availability detection
- New table `sky_service_checks` (both schema files + migration).
- `ServiceMonitor::run()` checks: database connectivity, writable storage directories, scheduler heartbeat (45 min threshold), and ping of every active BT node; records latency, message, timestamp; updates node last-check fields and `sky_jobs.service_check`; writes audit log; prunes history >14 days.
- Admin page `/admin/services`: overall state hero, panel services + node rows, 24h uptime %, 24 hourly bars, latency, last checked, 7-day incident timeline, public status page link, webhook status, cron hint.
- Cron task `service_check` (`cron.php?token=...&task=service_check`, legacy `gn=status`), included in `task=all` and Monitor admin execution.
- Public `/status` page + `/status?format=json` with auto-refresh every 30 seconds; hides sensitive error messages; toggle via `public_status_enabled` (disabled → HTTP 404, verified).
- Webhook alerts (`alert_webhook_enabled` + `alert_webhook_url`): POST JSON only when the failed-service set changes; validated URL; verified code path & settings validation (external network not reachable in this environment).

### Additional new features / polish
- Command palette (`Ctrl/⌘ + K`) built from sidebar navigation + quick actions, keyboard navigation (arrows/Enter/Esc), animated overlay.
- Responsive topbar compaction, sidebar text truncation, grid/flex min-width fixes, staggered motion and ripple.
- Settings page exposes UI style, accent color picker (with hex preview sync), public status toggle, webhook settings.

## Environment Limits / Notes

- **MySQL/MariaDB**: runtime MySQL test could not be executed because the local MySQL instance requires credentials not available here. MySQL and SQLite schema files were updated in parallel; the SQLite driver was exercised end-to-end. No MySQL-specific SQL was added beyond the standard `CREATE TABLE` definition.
- **Real BT Panel**: tested against the built-in demo node. Service checks and existing hosting operations use the same `BtPanel` wrapper; failures surface as expected.
- **GitHub update check**: environment cannot reach GitHub; checker reports a friendly cached error and never blocks the panel.
- **External webhook / CDN / fonts**: no external requests are required by the UI; system font stack is used.

## Reproduce

```bash
# 1. Syntax
find . -name '*.php' -not -path './.git/*' -not -path './.dev/*' -exec php -l {} \;
node --check public/assets/js/theme.js && node --check public/assets/js/app.js

# 2. Offline suite (needs pdo_sqlite, curl, openssl, mbstring)
php tests/run.php

# 3. HTTP smoke test on a fresh copy
php -S 127.0.0.1:8124 -t <fresh-copy>/public <fresh-copy>/public/router.php
php tests/http_smoke.php http://127.0.0.1:8124 <fresh-copy>/storage/data.sqlite
```
