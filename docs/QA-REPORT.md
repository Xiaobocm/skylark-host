# SkyLark Host 1.1.0 — Self-Check & QA Report

- **Version**: 1.1.0 (Community Edition · Permanently Free)
- **Release / last maintained**: 2027-01-01
- **Team**: Xiaobocm · **Repository**: <https://github.com/xiaobocm/skylark-host>
- **Environment**: Windows, PHP 8.2.30 CLI + built-in web server (`php -c .dev/php.ini`), SQLite; demo BT Panel node (`demo.local`); offline network (GitHub unreachable)

The 1.1.0 release went through 10 verification/fix passes. Each pass was re-run after relevant fixes where applicable.

| Pass | Scope | Method | Result |
|---|---|---|---|
| 1 | PHP syntax | `php -l` over all 109 PHP files (excluding `.dev/` & screenshots) | **0 errors** |
| 2 | Brand cleanup | Case-insensitive scan of all project files for legacy brand strings; `git grep` for legacy brand & removed edition contacts | **0 matches** (migration code builds legacy token via string concatenation only) |
| 3 | Routes & CSRF | Parsed `public/index.php`: 89 routes resolved via reflection; all 57 POST handlers inspected for `Csrf::require()` | **89 routes OK, 57/57 POST protected** |
| 4 | Static security scan | Search for `eval`, `unserialize`, shell execution, raw superglobal output, dynamic SQL concatenation, disabled TLS verification | **No unsafe patterns** (curl TLS verification is now configurable via `BT_SSL_VERIFY`) |
| 5 | Offline unit/integration suite | `php tests/run.php` — schema, metadata, migration, crypto, validator, auth & rate limits, plan, hosting lifecycle (create/suspend/unsuspend/update/renew/reset/terminate), encryption, monitoring & quota auto-suspend/resume, expiry, traffic reset, update parsing/cache | **67 passed / 0 failed** |
| 6 | HTTP end-to-end smoke test | `php tests/http_smoke.php` against a fresh uninstalled copy on PHP built-in server — installer, CSRF 419, admin login, server create/edit, API key preservation, hosting creation, all admin pages, API settings validation, all MNBT API actions (`cfif/kt/info/zjmode/zt/jc/czmm/xf/tz`), `cron.php`, `jk.php`, client login & all client pages, client/admin isolation, path traversal, FTP cross-account block, PHP version rejection, profile validation, logout, update check endpoint | **80 passed / 0 failed** |
| 7 | Security hardening review | Manual review of installer, session handling, auth, CSRF, file/FTP/database ownership, input validation, response headers, panel client, `.env`/storage protection | **12+ issues fixed** (see below) |
| 8 | Functional bug review | Manual review of forms, controllers, services, usage monitor, views | **10+ bugs fixed** (see below) |
| 9 | Update checker & release metadata | Verified `/admin/update` page, `/admin/update/check`, `VERSION`, `CHANGELOG.md`, version/date/team/repo in login page, installer, footer, settings, README & docs; offline failure path shows friendly message and caches result | **Pass** (offline gracefully handled; GitHub check works once network is available) |
| 10 | Final regression | Re-ran lint + unit suite + fresh-copy HTTP smoke suite after all fixes; checked documentation links/files exist | **Lint 0 errors · 67/67 unit · 80/80 HTTP** |

## Key Security Fixes

- Global security response headers added centrally in `bootstrap.php`.
- Hardened sessions: strict mode, cookies-only, httponly, idle-timeout regeneration, `X-Forwarded-*` only respected when `TRUST_PROXY=true`.
- Per-IP login failure limit added (30 failures / 15 min / guard) in addition to per-username limit (8).
- Installer: admin password minimum 8 chars, max 128; validates DB host/port, admin username/email, PDO drivers, root write permission; strips control characters from `.env` values; writes `.env` with `0600`.
- FTP panel: delete/password/toggle verify account belongs to the current site path; primary account ID mismatch rejected; cross-account attempts blocked (verified by HTTP test).
- Database panel: backup deletion verifies backup ID belongs to the hosting database; CDN/no-database hostings blocked.
- File manager: all names reject `..`, path separators and control characters; upload filename sanitized; save requires a file path and 2 MB limit; path traversal clamped to site root (verified by HTTP test).
- PHP version / default document / run path / rewrite size validated before BT Panel calls.
- Server edit: blank API key no longer wipes the stored key; arbitrary `call_key` POST ignored; host format validated.
- `Database` identifier validation added; `Validator::fail` and hosting error handling no longer store plaintext passwords in session flashes.
- `Crypto` payload tampering returns empty string; `Crypto` uses AES-256-GCM with `APP_KEY`; health check validates key length.
- BT Panel curl client restricts protocols to HTTP/HTTPS and supports TLS verification via `BT_SSL_VERIFY`.
- `storage/.htaccess` and root `.htaccess` block direct access to runtime data / sensitive directories on Apache.

## Key Functional Bugs Fixed

1. Not-installed root redirect loop (`/install/` → `/install.php`).
2. Editing a BT node with blank API key erased the stored API key.
3. Nested `<form>` on API settings page; regenerate-key button now uses `formaction`.
4. Hosting suspend / unsuspend / renew / reset-password silently succeeded when BT Panel failed.
5. Admin hosting update did not sync expiry date to BT Panel.
6. New billing period traffic statistics reused the previous log marker.
7. Installer strict comparison could skip admin creation on drivers returning string counts.
8. Client hosting switch with invalid ID silently fell back to another hosting; now rejected.
9. Client/Plan status checkboxes could not disable records because unchecked fields defaulted to enabled.
10. Client update password length validation added; client rename conflicting with a hosting username rejected.
11. File save lacked path-type validation; trailing content size limit added.
12. Legacy commercial edition/sponsor references removed from UI and copy.

## Environment Limits / Notes

- **MySQL/MariaDB**: runtime MySQL test could not be executed because the local MySQL instance requires credentials not available in this environment. Both schema files were updated in parallel (`sky_settings` defaults `edition=community`, `app_version=1.1.0`, `version=1.1.0`, brand strings), and the SQLite driver was exercised end-to-end. No MySQL-specific SQL was added.
- **Real BT Panel**: tested against the built-in demo node. Real panel calls use the same `BtPanel` wrapper; failures are now surfaced to the admin instead of being swallowed.
- **GitHub update check**: this environment cannot reach GitHub; the checker correctly reports a friendly error, caches it, and never blocks the panel. When online it reads `VERSION`, latest release, tags and latest commit.

## Reproduce

```bash
# 1. Syntax
find . -name '*.php' -not -path './.git/*' -not -path './.dev/*' -exec php -l {} \;

# 2. Offline suite (needs pdo_sqlite, curl, openssl, mbstring)
php tests/run.php

# 3. HTTP smoke test on a fresh copy
php -S 127.0.0.1:8123 -t <fresh-copy>/public <fresh-copy>/public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 <fresh-copy>/storage/data.sqlite
```
