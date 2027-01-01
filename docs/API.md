# SkyLark Host — API Integration Guide

> Version 1.2.0 · Community Edition · Last maintained 2027-01-01 · Team Xiaobocm
> Repository: <https://github.com/xiaobocm/skylark-host> · 中文版：[API.zh-CN.md](API.zh-CN.md)

SkyLark Host exposes an MNBT V1.79-compatible API so existing billing panels (MoFang Billing, ProKVM, SWAPIDC, etc.) can manage hostings without changing their plugins.

---

## 1. Endpoint & Transport

| Item | Value |
|---|---|
| URL | `https://your-panel-domain/api/api.php` |
| Method | `POST` (form-urlencoded; `application/x-www-form-urlencoded`) |
| Action selector | Query string `?gn=<action>` (or POST field `gn`) |
| Response | `application/json; charset=UTF-8` |
| Encoding | UTF-8; GBK input values for `username`, `password`, `setdate` are auto-converted |
| HTTP status | Always `200` for handled API calls; business status is in JSON `code` |

Enable the API first:

1. Sign in to Admin → **Settings → API**.
2. Turn on **Enable API**.
3. Set or generate a **Global API key** (`mn_key`).
4. Recommended: configure **IP whitelist** with the billing server's egress IP(s).
5. Add a node under **BT Nodes** and copy its **code** (`mn_bh`) and **integration key** (`mn_keye`).

The admin **Integration** page shows all values with copy buttons and live API logs.

---

## 2. Authentication & Common Parameters

Every request (including `cfif`) must include all common parameters. Authentication order:

1. API enabled (`api_enabled = 1`) and caller IP in whitelist (if whitelist non-empty);
2. Global API key `mn_key` equals Settings → API key (`hash_equals`);
3. `mn_vs` must be `>= 15` (plugins normally send `16`);
4. Node code `mn_bh` exists and node status is `active`;
5. Node integration key `mn_keye` equals the node's `call_key`;
6. `username` must be non-empty.

| Field | Required | Description |
|---|---|---|
| `mn_key` | Yes | Global API key (billing panel's **Password** field) |
| `mn_bh` | Yes | Node code (billing panel's **IP / Server ID** field) |
| `mn_keye` | Yes | Node integration key (billing panel's **Username / Hashed Password** field) |
| `mn_vs` | Recommended | Plugin version; must be `>= 15`, default `16` |
| `username` | Yes | Hosting account name |
| `gn` | Yes | Action name (in query string or POST body) |

### Response format

Success:

```json
{"code": 200, "msg": "Hosting created successfully!", "hosting_id": 12}
```

Failure:

```json
{"code": 100, "msg": "API key mismatch, check the billing panel and SkyLark settings."}
```

> `code = 300` is reserved for an outdated plugin (`mn_vs < 15`). All other business failures return `100`.

Every call (success or failure) is written to `sky_api_logs` with sensitive fields masked (`mn_key`, `mn_keye`, `password`, `setdate`).

---

## 3. Actions (`gn`)

### `cfif` — Connection test

Parameters: common parameters + any `username` (e.g. `test`).

Response: `{"code":200,"msg":"Connection verified!"}`

### `kt` — Create hosting

Creates the BT site (and FTP + database unless `type=1` CDN), creates the client account if it does not exist, records quotas and expiry.

| Field | Required | Description |
|---|---|---|
| `username` | Yes | Hosting account; also used as client panel username. Pattern: `[A-Za-z0-9][A-Za-z0-9._-]{2,127}` |
| `password` | Yes | 6–128 chars; used for FTP, database (unless CDN) and client panel login |
| `webdx` | No | Web space quota in MB (default `1024`, min `1`) |
| `sqldx` | No | Database space quota in MB (default `256`, min `1`) |
| `sizemax` | No | Monthly traffic quota in GB (default `50`, min `1`) |
| `ymbds` | No | Domain limit (default `5`, `0` = unlimited) |
| `type` | No | `1` = CDN hosting (no FTP/database), `2` = standard hosting (default) |
| `dqtime` | No | Expiry date `YYYY-MM-DD`; empty / `0` = never expires |
| `php` | No | PHP version (optional; defaults to node/platform default) |

Response extra: `hosting_id`.

Notes:
- If `primary_domain` is not supplied by the API, the site name is randomly generated and the domain becomes `<site>.<node.domain_suffix>` (or `.skylark.local`).
- Duplicate `username` is rejected.
- If the BT Panel call fails, nothing is written to the database; if the database write fails after BT site creation, the BT site is rolled back.

### `zt` — Suspend hosting

Parameters: `username`.

Stops the BT site and disables the primary FTP account; sets hosting status `suspended` with reason `api`.

### `jc` — Unsuspend hosting

Parameters: `username`.

Fails with `code 100` if the hosting is expired. Otherwise starts the site and re-enables FTP; status becomes `active`.

### `xf` — Renew hosting

| Field | Required | Description |
|---|---|---|
| `username` | Yes | Hosting account |
| `setdate` | Yes | New expiry date `YYYY-MM-DD` (or empty/`0` for permanent) |

Updates expiry in SkyLark and BT Panel; if the hosting was suspended for `expiry` and the new date is in the future, it is automatically resumed.

### `tz` — Terminate hosting

Parameters: `username`.

Deletes the BT site, FTP, database and files, removes domains/usage snapshots and the hosting record.

### `czmm` — Reset password

| Field | Required | Description |
|---|---|---|
| `username` | Yes | Hosting account |
| `password` | Yes | New password, 6–128 chars |

Updates BT FTP password, hosting password (bcrypt + AES-256-GCM) and client panel login password.

### `zjmode` — Modify quotas / PHP version

| Field | Required | Description |
|---|---|---|
| `username` | Yes | Hosting account |
| `websize` | No | New web quota in MB |
| `sqlsize` | No | New database quota in MB |
| `ll` | No | New monthly traffic quota in GB |
| `php` | No | New PHP version, e.g. `8.2` |

### `info` — Query hosting (extension)

Parameters: `username`.

Response adds `data`:

```json
{
  "code": 200,
  "msg": "OK",
  "data": {
    "status": "active",
    "expiry_date": "2027-12-31",
    "web_mb": 1024,
    "web_used": 12.5,
    "db_mb": 256,
    "db_used": 4.2,
    "traffic_gb": 50,
    "traffic_used": 88.1,
    "domain_limit": 5,
    "php_version": "8.2",
    "primary_domain": "example.com"
  }
}
```

---

## 4. Billing Panel Configuration

| Billing field | Value |
|---|---|
| Server module | MNBT BT Panel module (original plugin) |
| IP address / Server ID | Node code (`mn_bh`) from Admin → BT Nodes |
| Hostname / Panel URL | Your SkyLark Host URL (e.g. `https://panel.example.com`) |
| Username / Hashed password | Node integration key (`mn_keye`) |
| Password / API key | Global API key (`mn_key`) |
| Plugin version | `16` |

### curl examples

Connection test:

```bash
curl -s -X POST "https://panel.example.com/api/api.php?gn=cfif" \
  -d "mn_bh=hk-01" \
  -d "mn_key=YOUR_GLOBAL_API_KEY" \
  -d "mn_keye=YOUR_NODE_CALL_KEY" \
  -d "mn_vs=16" \
  -d "username=test"
```

Create hosting:

```bash
curl -s -X POST "https://panel.example.com/api/api.php?gn=kt" \
  -d "mn_bh=hk-01" \
  -d "mn_key=YOUR_GLOBAL_API_KEY" \
  -d "mn_keye=YOUR_NODE_CALL_KEY" \
  -d "mn_vs=16" \
  -d "username=demo001" \
  -d "password=StrongPass123" \
  -d "webdx=1024" -d "sqldx=256" -d "sizemax=50" -d "ymbds=5" \
  -d "type=2" -d "dqtime=2027-12-31"
```

### PHP example

```php
function skylark_api(string $action, array $params): array
{
    $params = array_merge([
        'mn_bh'   => 'hk-01',
        'mn_key'  => 'YOUR_GLOBAL_API_KEY',
        'mn_keye' => 'YOUR_NODE_CALL_KEY',
        'mn_vs'   => 16,
    ], $params);

    $ch = curl_init('https://panel.example.com/api/api.php?gn=' . rawurlencode($action));
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 180,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    return json_decode((string) $raw, true) ?: ['code' => -1, 'msg' => 'invalid response'];
}

$res = skylark_api('info', ['username' => 'demo001']);
if (($res['code'] ?? 0) === 200) {
    // $res['data'] contains hosting usage details
}
```

---

## 5. Monitoring / Cron API

These endpoints are for scheduled tasks (not the billing API).

| Endpoint | Auth | Description |
|---|---|---|
| `GET /cron.php?token=<cron_token>&task=all` | Settings → API → Monitor Token | Run expiry check + usage web/db/traffic + service availability check |
| `task=usage_web` / `usage_db` / `usage_traffic` | same | Individual usage collection |
| `task=traffic_reset` | same | Reset current-month traffic counters |
| `task=expiry_check` | same | Suspend expired hostings |
| `task=service_check` | same | Run service availability check (DB, storage, scheduler, BT nodes) |
| `GET /jk.php?my=<api_key>&gn=web\|sql\|fh\|fhq\|expiry\|status\|all` | Global API key | Legacy MNBT monitoring compatibility |

### Public status endpoint

| Endpoint | Description |
|---|---|
| `GET /status` | Public status page (toggle in Settings → General; returns 404 when disabled) |
| `GET /status?format=json` | JSON summary: overall state, per-service status, 24h uptime and hourly series |
| `GET /status?format=svg` | Embeddable SVG status badge (e.g. `![status](https://panel.example.com/status?format=svg)`) |

Example JSON shape:

```json
{"code":200,"msg":"OK","data":{"overall":"operational","counts":{"up":4,"down":0,"unknown":0,"total":4},"services":[{"service":"panel.database","label":"Database","kind":"internal","status":"up","latency_ms":1,"uptime_24h":100,"series":[{"label":"19:00","state":"up"}],"last_checked":"2027-01-01 19:35:07"}],"checked_at":"2027-01-01 19:35:07","site_name":"SkyLark Host","version":"1.2.0"}}
```

Recommended schedule: every 10 minutes in BT Panel cron:

```bash
curl -s "https://panel.example.com/cron.php?token=YOUR_MONITOR_TOKEN&task=all"
```

Monitor token format: 8–128 characters `[A-Za-z0-9_-]`. It must be configured in Admin → Settings → API (or generated when regenerating the API key).

---

## 6. Error Handling & Troubleshooting

| Symptom | Cause / Fix |
|---|---|
| `API is disabled` | Enable API in Settings → API |
| `IP not in whitelist` | Add billing server egress IP in Settings → API; leave whitelist empty to disable restriction |
| `API key mismatch` | `mn_key` must equal the global API key exactly |
| `Plugin version too old` | Send `mn_vs=16` (minimum 15) |
| `Node not found or disabled` | Check `mn_bh` and node status |
| `Node integration key mismatch` | `mn_keye` must equal node's `call_key`; use node detail "Reset key" to rotate |
| `Hosting already exists` | `username` already exists in SkyLark |
| `Hosting does not belong to current node` | `mn_bh` does not match the hosting's node |
| `BT Panel ... failed` | Check node host/port/API key/whitelist and `storage/logs/bt.log`; use "Test connection" in Admin |

All requests are logged to Admin → **Logs → API logs** (sensitive params masked).

---

## 7. Security Recommendations

- Always serve SkyLark Host over **HTTPS**.
- Configure the **IP whitelist** with billing server IP(s).
- Rotate `mn_key` and node keys periodically (Settings → API → regenerate; BT node detail → reset key).
- Keep `public/install.php` removed after installation.
- Restrict direct access to `storage/` at the web server level (`storage/.htaccess` is bundled for Apache).
- Enable `BT_SSL_VERIFY=true` in `.env` when BT Panel uses a trusted TLS certificate.
