# SkyLark Host — API 对接文档

> 版本 1.2.0 · 社区版 · 最后维护 2027-01-01 · 开发团队 Xiaobocm
> 仓库：<https://github.com/xiaobocm/skylark-host> · English: [API.md](API.md)

SkyLark Host 提供与 MNBT V1.79 完全兼容的接口，魔方财务、ProKVM、SWAPIDC 等现有对接插件可零改动直连。

---

## 1. 接口地址与传输方式

| 项目 | 值 |
|---|---|
| 地址 | `https://你的面板域名/api/api.php` |
| 方法 | `POST`（表单 `application/x-www-form-urlencoded`） |
| 功能选择 | 查询参数 `?gn=<action>`（或 POST 字段 `gn`） |
| 返回 | `application/json; charset=UTF-8` |
| 编码 | UTF-8；`username`、`password`、`setdate` 若为 GBK 会自动转码 |
| HTTP 状态 | 业务接口统一返回 HTTP `200`，业务状态见 JSON `code` |

开启步骤：

1. 登录后台 → **系统设置 → API 与对接**；
2. 打开「启用 API 接口」；
3. 设置/生成 **全局 API 密钥**（`mn_key`）；
4. 建议配置 **IP 白名单**（填写财务服务器出口 IP）；
5. 在 **宝塔节点** 中添加节点，获取节点代号（`mn_bh`）与节点调用密钥（`mn_keye`）。

后台「对接文档」页可一键复制全部参数，并查看实时 API 调用日志。

---

## 2. 鉴权与公共参数

所有请求（包括 `cfif`）都必须携带以下公共参数。校验顺序：

1. API 已开启且来源 IP 在白名单内（白名单为空表示不限制）；
2. 全局 API 密钥 `mn_key` 与系统设置一致（`hash_equals`）；
3. `mn_vs` 必须 `>= 15`（插件一般传 `16`）；
4. 节点代号 `mn_bh` 存在且节点状态为启用；
5. 节点调用密钥 `mn_keye` 与节点 `call_key` 一致；
6. `username` 不能为空。

| 字段 | 必填 | 说明 |
|---|---|---|
| `mn_key` | 是 | 全局 API 密钥（财务系统填「密码」） |
| `mn_bh` | 是 | 节点代号（财务系统填「IP 地址 / 服务器编号」） |
| `mn_keye` | 是 | 节点调用密钥（财务系统填「用户名 / 哈希密码」） |
| `mn_vs` | 建议 | 插件版本，最低 `15`，默认 `16` |
| `username` | 是 | 主机账号 |
| `gn` | 是 | 功能名（可放在查询参数或 POST 中） |

### 返回结构

成功：

```json
{"code": 200, "msg": "主机开通成功！", "hosting_id": 12}
```

失败：

```json
{"code": 100, "msg": "API 密钥不匹配，请核对财务系统与面板中的密钥配置"}
```

> `code = 300` 表示财务模块版本过低（`mn_vs < 15`）；其余业务失败统一返回 `100`。

每次调用（成功或失败）都会写入 `sky_api_logs`，敏感字段（`mn_key`、`mn_keye`、`password`、`setdate`）自动打码。

---

## 3. 功能列表（`gn`）

### `cfif` — 连接测试

参数：公共参数 + 任意 `username`（如 `test`）。

返回：`{"code":200,"msg":"连接验证成功！"}`

### `kt` — 开通主机

在宝塔创建站点（默认同时创建 FTP 与数据库；`type=1` 为 CDN 主机，不创建 FTP/数据库）；若客户账号不存在会自动创建；写入配额与到期时间。

| 字段 | 必填 | 说明 |
|---|---|---|
| `username` | 是 | 主机账号，同时作为客户面板登录账号；格式 `[A-Za-z0-9][A-Za-z0-9._-]{2,127}` |
| `password` | 是 | 6-128 位；同时作为 FTP、数据库（非 CDN）与客户面板登录密码 |
| `webdx` | 否 | 网页空间配额 MB（默认 `1024`，最小 `1`） |
| `sqldx` | 否 | 数据库空间配额 MB（默认 `256`，最小 `1`） |
| `sizemax` | 否 | 月流量配额 GB（默认 `50`，最小 `1`） |
| `ymbds` | 否 | 域名绑定数量（默认 `5`，`0` 表示不限制） |
| `type` | 否 | `1` = CDN 主机（不含 FTP/数据库），`2` = 普通主机（默认） |
| `dqtime` | 否 | 到期日期 `YYYY-MM-DD`；留空或 `0` 表示永久 |
| `php` | 否 | PHP 版本（可选，默认使用节点/平台默认版本） |

返回额外字段：`hosting_id`。

说明：
- API 开通未传主域名时，系统随机生成站点名并绑定 `<站点名>.<节点域名后缀>`（未配置后缀时为 `.skylark.local`）；
- 重复 `username` 会被拒绝；
- 宝塔建站失败不会写入数据库；写库失败会自动回滚删除刚创建的宝塔站点。

### `zt` — 暂停主机

参数：`username`。

停止宝塔站点并停用主 FTP 账户，状态变为 `suspended`，原因 `api`。

### `jc` — 解除暂停

参数：`username`。

若主机已过期会返回失败；否则启动站点并恢复主 FTP，状态变为 `active`。

### `xf` — 续费

| 字段 | 必填 | 说明 |
|---|---|---|
| `username` | 是 | 主机账号 |
| `setdate` | 是 | 新到期日期 `YYYY-MM-DD`（留空或 `0` 表示永久） |

同步更新宝塔到期时间；若主机因 `expiry` 被暂停且新日期在未来，自动恢复运行。

### `tz` — 删除主机

参数：`username`。

删除宝塔站点、FTP、数据库与目录，并清理域名、监控快照与主机记录。

### `czmm` — 重置密码

| 字段 | 必填 | 说明 |
|---|---|---|
| `username` | 是 | 主机账号 |
| `password` | 是 | 新密码，6-128 位 |

同步更新宝塔 FTP 密码、主机密码（bcrypt + AES-256-GCM）与客户面板登录密码。

### `zjmode` — 修改配额 / PHP 版本

| 字段 | 必填 | 说明 |
|---|---|---|
| `username` | 是 | 主机账号 |
| `websize` | 否 | 新的网页空间配额 MB |
| `sqlsize` | 否 | 新的数据库配额 MB |
| `ll` | 否 | 新的月流量配额 GB |
| `php` | 否 | 新的 PHP 版本，如 `8.2` |

### `info` — 查询主机（扩展接口）

参数：`username`。

返回额外 `data`：

```json
{
  "code": 200,
  "msg": "获取成功",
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

## 4. 财务系统配置

| 财务系统配置项 | 填写值 |
|---|---|
| 服务器模块 | MNBT 宝塔对接模块（原插件直接使用） |
| IP 地址 / 服务器编号 | 节点代号（`mn_bh`，后台「宝塔节点」查看） |
| 主机名 / 面板地址 | SkyLark Host 访问地址（如 `https://panel.example.com`） |
| 用户名 / 哈希密码 | 节点调用密钥（`mn_keye`） |
| 密码 | 全局 API 密钥（`mn_key`） |
| 插件版本 | `16` |

### curl 示例

连接测试：

```bash
curl -s -X POST "https://panel.example.com/api/api.php?gn=cfif" \
  -d "mn_bh=hk-01" \
  -d "mn_key=你的全局API密钥" \
  -d "mn_keye=你的节点调用密钥" \
  -d "mn_vs=16" \
  -d "username=test"
```

开通主机：

```bash
curl -s -X POST "https://panel.example.com/api/api.php?gn=kt" \
  -d "mn_bh=hk-01" \
  -d "mn_key=你的全局API密钥" \
  -d "mn_keye=你的节点调用密钥" \
  -d "mn_vs=16" \
  -d "username=demo001" \
  -d "password=StrongPass123" \
  -d "webdx=1024" -d "sqldx=256" -d "sizemax=50" -d "ymbds=5" \
  -d "type=2" -d "dqtime=2027-12-31"
```

### PHP 示例

```php
function skylark_api(string $action, array $params): array
{
    $params = array_merge([
        'mn_bh'   => 'hk-01',
        'mn_key'  => '你的全局API密钥',
        'mn_keye' => '你的节点调用密钥',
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
    // $res['data'] 为用量信息
}
```

---

## 5. 监控 / 计划任务接口

| 地址 | 鉴权 | 说明 |
|---|---|---|
| `GET /cron.php?token=<监控Token>&task=all` | 设置 → API → 监控 Token | 执行到期检查 + 网页/数据库/流量统计 + 服务可用检测 |
| `task=usage_web` / `usage_db` / `usage_traffic` | 同上 | 单独执行某项统计 |
| `task=traffic_reset` | 同上 | 清零当前周期流量统计 |
| `task=expiry_check` | 同上 | 暂停已到期主机 |
| `task=service_check` | 同上 | 执行服务可用检测（数据库、存储、计划任务、宝塔节点） |
| `GET /jk.php?my=<全局API密钥>&gn=web\|sql\|fh\|fhq\|expiry\|status\|all` | 全局 API 密钥 | 兼容旧 MNBT 监控链接 |

### 公开状态接口

| 地址 | 说明 |
|---|---|
| `GET /status` | 公开服务状态页（可在 系统设置 → 站点设置 中关闭，关闭后返回 404） |
| `GET /status?format=json` | JSON 摘要：整体状态、各服务状态、24h 可用率与小时状态条 |
| `GET /status?format=svg` | 可嵌入 README / 状态页的 SVG 状态徽章（如 `![status](https://panel.example.com/status?format=svg)`） |

返回示例：

```json
{"code":200,"msg":"OK","data":{"overall":"operational","counts":{"up":4,"down":0,"unknown":0,"total":4},"services":[{"service":"panel.database","label":"Database","kind":"internal","status":"up","latency_ms":1,"uptime_24h":100,"series":[{"label":"19:00","state":"up"}],"last_checked":"2027-01-01 19:35:07"}],"checked_at":"2027-01-01 19:35:07","site_name":"SkyLark Host","version":"1.2.0"}}
```

建议在宝塔计划任务中每 10 分钟执行：

```bash
curl -s "https://panel.example.com/cron.php?token=你的监控Token&task=all"
```

监控 Token 格式：8-128 位字母、数字、下划线或短横线；在「系统设置 → API」中配置（重新生成 API 密钥时会自动补全）。

---

## 6. 常见错误排查

| 现象 | 原因 / 处理 |
|---|---|
| `API 接口已关闭` | 在「系统设置 → API」开启 API |
| `当前服务器 IP 不在 API 白名单` | 在设置中添加财务服务器出口 IP，或留空白名单 |
| `API 密钥不匹配` | `mn_key` 必须与全局 API 密钥完全一致 |
| `财务模块版本过低` | 传 `mn_vs=16`（最低 15） |
| `宝塔节点不存在或已被停用` | 检查 `mn_bh` 与节点状态 |
| `节点对接密钥不匹配` | 检查 `mn_keye`，必要时在节点详情重置密钥 |
| `该主机已经存在` | `username` 已存在 |
| `该主机不属于当前节点` | `mn_bh` 与主机所属节点不一致 |
| `宝塔创建网站失败` | 检查节点地址/端口/API 密钥/白名单，查看 `storage/logs/bt.log`，并在后台执行「测试连接」 |

全部调用记录可在后台「操作日志 → API 日志」查看（敏感参数已打码）。

---

## 7. 安全建议

- 始终通过 **HTTPS** 访问面板；
- 配置 **IP 白名单**，仅允许财务服务器调用；
- 定期轮换全局 API 密钥与节点调用密钥；
- 安装完成后删除 `public/install.php`；
- 在 Web 服务器层面限制访问 `storage/`（Apache 已内置 `storage/.htaccess`，Nginx 需手动配置禁止规则）；
- 宝塔面板使用受信任证书时，在 `.env` 中开启 `BT_SSL_VERIFY=true`。
