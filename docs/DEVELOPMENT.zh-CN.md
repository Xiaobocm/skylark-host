# SkyLark Host — 开发文档

> 版本 1.2.0 · 社区版 · 开发团队 Xiaobocm · <https://github.com/xiaobocm/skylark-host>
> English: [DEVELOPMENT.md](DEVELOPMENT.md)

本文档面向希望扩展、对接、审计或部署 SkyLark Host 的开发者。

---

## 1. 技术栈与原则

- **PHP 8.1+**，所有文件启用 `declare(strict_types=1)`。
- **零依赖**：无需 Composer、无前端构建；`app/bootstrap.php` 为 `App\` 命名空间实现自动加载。
- **数据库**：PDO 预处理语句，同时支持 MySQL/MariaDB 与 SQLite；数据表统一 `sky_` 前缀。
- **界面**：PHP 服务端模板 + 手写 Material Design 3 CSS（`public/assets/css/app.css`）与原生 JS（`public/assets/js/app.js`）。
- **安全优先**：所有 POST 表单校验 CSRF；输出使用 `e()` 转义；禁止用用户输入拼接 SQL；所有主机操作必须校验归属。
- **社区版永久免费（MIT）**，新增功能保持免费开源。

---

## 2. 请求生命周期

```
public/index.php               入口与路由表
  └─ app/bootstrap.php         自动加载、.env、时区、异常处理、
                               子目录探测、数据库连接、版本迁移、
                               安全响应头、Session、语言
  └─ new Request()             解析路径与方法
  └─ Router::dispatch()        匹配路由 → 中间件（admin / client）
       └─ Controller 方法
            ├─ Models / Services / Database
            └─ View::render(视图, 数据, 布局)
                 └─ layouts + partials
```

其他入口：

| 文件 | 用途 |
|---|---|
| `public/api/api.php` | MNBT 兼容财务接口 → `LegacyApiController::handle()` |
| `public/cron.php` | 监控/计划任务 → `CronController::run()` |
| `public/jk.php` | 旧版 MNBT 监控链接兼容 |
| `public/install.php` | 安装向导（存在 `storage/installed.lock` 后跳转） |
| `index.php` | 站点根目录指向项目根时的入口 |

部署在子目录时，`bootstrap.php` 会自动计算 `App::basePath()`，请始终使用 `url('/path')` 与 `asset('...')` 生成地址。

---

## 3. 目录结构

```
app/
├── Core/           微内核：App Router Request Response Database Auth
│                   Session Csrf Crypto Settings Env Lang Validator
│                   View Audit Icons
├── Controllers/
│   ├── AuthController.php
│   ├── Admin/      Dashboard Server Hosting Client Plan Setting
│   │               Log Monitor Integration Update
│   ├── User/       BaseController Dashboard Site Domain File Database
│   │               Ftp Ssl Log Account
│   └── Api/        LegacyApiController CronController
├── Models/         Server Hosting Client Plan Domain
├── Services/
│   ├── BtPanel.php         宝塔 API 客户端（含内置演示节点）
│   ├── Panel.php           工厂：Panel::make($server) / forHosting($hosting)
│   ├── HostingService.php  开通/暂停/恢复/续费/删除/改密/配额
│   ├── UsageMonitor.php    用量采集、超限暂停、到期检查、流量清零
│   ├── UpdateChecker.php   GitHub 版本检查 + 6 小时缓存
│   ├── ServiceMonitor.php  服务可用检测、历史记录、可用率与 Webhook 告警
│   └── ServiceException.php
├── Lang/en.php zh-CN.php   语言包（默认 en）
└── Views/          layouts / partials / admin / user / auth / errors
database/           schema.mysql.sql / schema.sqlite.sql
public/assets/      css / js / img
docs/               API 与开发文档
tests/              run.php（离线测试）http_smoke.php（HTTP 冒烟测试）
storage/            运行时数据（.env 驱动，需可写）
```

---

## 4. 核心约定

### 新增页面（以后台为例）

1. 在 `app/Controllers/Admin/` 新增控制器方法；
2. 在 `public/index.php` 注册路由，第三个参数为中间件 `'admin'` / `'client'` / `null`；
3. 所有 POST 方法第一行调用 `Csrf::require()`；
4. 使用 `Validator::validate()` 或显式校验输入，错误用 `Validator::fail($errors, '/back')`；
5. 使用 `Database::insert/update/delete` 或 Model 写库，多步写入使用 `Database::transaction()`；
6. 重要操作调用 `Audit::log(...)`；
7. 使用 `View::render('admin/xxx/index', [...], 'layouts/admin')` 渲染，输出统一 `e()` 转义。

### 视图与转义

- 文本/属性一律 `<?= e($value) ?>`；
- 文案使用 `<?= t('key') ?>`，并同时补充 `en.php` 与 `zh-CN.php`；
- 每个 POST 表单内加 `csrf_field()`；
- 链接与静态资源使用 `url()` / `asset()`；
- 禁止直接输出原始用户输入；JSON 使用 `json_data()` 或 `e(json_encode(...))`。

### 数据库

- 查询使用 `?` 占位符，通过 `Database::run/first/all/value/execute` 执行；
- `Database::insert/update/delete` 会校验表名/列名标识符，动态标识符不得来自用户输入；
- 新增 SQL 需同时兼容 MySQL 与 SQLite（避免 `DATE_FORMAT` 等 MySQL 专有函数，或按 `Database::driver()` 分支）；
- 表结构变更需同时更新两份 schema，并在 `App::migrate()` 中为老版本添加幂等迁移。

### 认证与越权防护

- 后台路由中间件 `'admin'`；用户面板路由中间件 `'client'`；
- 用户控制器继承 `User\BaseController`，`boot($request)` 只会设置属于当前客户的主机，**禁止**直接信任 `hosting` 参数；
- 任何接收外部资源 ID 的操作都要校验归属：
  - 文件路径经 `normalizePath()` 限制在站点目录，名称经 `assertSafeName()` 校验；
  - FTP 操作调用 `requireOwnedFtp()`；
  - 删除数据库备份前校验备份 ID 属于当前主机的数据库；
  - 宝塔节点级调用只能使用已校验归属的记录中的 ID。

### 密码与敏感信息

- 密码使用 `password_hash(..., PASSWORD_DEFAULT)`；长度 6-128（安装向导管理员密码要求 8 位以上）；
- 可逆敏感信息（FTP/数据库密码）使用 `Crypto::encrypt()`（AES-256-GCM，`APP_KEY`）；
- API/监控 Token 使用 `hash_equals()` 比较；
- `Validator::fail()` 已剔除密码与令牌字段，不会写入 Session。

### 宝塔客户端与业务服务

- `BtPanel` 所有方法返回 `['ok' => bool, 'msg' => string, 'data' => mixed]`；
- 主机为 `demo.local` / `demo` 或节点代号以 `demo` 开头时启用内置演示节点，新接口需在 `demoResponse()` 中补充演示返回；
- 调用结果必须检查 `ok`，失败抛出 `ServiceException`，不要静默忽略；
- `HostingService::create()` 在数据库事务失败时会回滚删除宝塔站点；
- `UsageMonitor` 负责 `usage_web` / `usage_db` / `usage_traffic` / `traffic_reset` / `expiry_check`，`all` 包含到期检查与三项用量统计。

### 更新检查

- `UpdateChecker` 依次读取远端 `VERSION`、GitHub 最新 Release / Tag / Commit；
- 结果 JSON 缓存到 `sky_settings.update_last_check` 6 小时，`check(true)` 强制刷新；
- 网络失败不影响面板使用；
- `UpdateController::healthChecks()` 提供系统健康与安全检查。

### 外观系统（`public/assets/js/theme.js`、`css/theme.css`）

- 根元素属性驱动主题：`data-ui="md3|winui"`、`data-theme="light|dark"`、`data-accent`。
- `theme.js` 在 `<head>` 提前加载，读取 `window.SKYLARK_DEFAULTS`（服务端设置 `default_ui`、`default_accent`、`default_theme`）与本地 `localStorage`（`skylark-ui`、`skylark-accent`、`skylark-theme`），并根据强调色计算全部 CSS 色彩角色变量。
- 支持 URL 预览参数：`?ui=winui&theme=dark&accent=%230061A4`。
- 暴露接口：`window.SkyTheme.setUi(ui)`、`setAccent(hex)`、`setMode('light'|'dark'|'auto')`、`reset()`、`getState()`，触发 `skylark:themechange` 事件；`app.js` 监听该事件重绘图表并同步外观设置面板。
- `app.css` 定义 MD3 基础样式，`theme.css` 负责动效、响应式修复、外观工作室弹窗、命令面板、服务监测组件以及 WinUI/Fluent 覆盖样式（`html[data-ui="winui"]`）。
- 新增预设色：在 `theme.js` 的 `PRESETS` 与 `views/partials/appearance.php` 的 `$presets` 同步添加。

### 服务可用检测（`Services/ServiceMonitor.php`）

- `definitions()` 返回面板内部服务（`panel.database`、`panel.storage`、`panel.cron`）及全部启用的宝塔节点（`node.<id>`）。
- `run()` 执行数据库探测、存储目录可写检查、计划任务心跳检查（45 分钟内）、节点 `ping()`，写入 `sky_service_checks`，清理 14 天前历史，更新 `sky_jobs.service_check`，写审计日志，并在异常集合变化时推送 Webhook 告警。
- `latestState()` 汇总每个服务最新记录，附带 24h 可用率与按小时聚合状态条。
- `publicSummary()` 隐藏原始错误信息，供 `StatusController`（`/status` 与 `?format=json`）使用；可通过设置 `public_status_enabled` 关闭。
- 计划任务支持 `service_check`，并已包含在 `task=all` 中。

---

## 5. 扩展指南

### 新增 MNBT API 功能

1. 在 `LegacyApiController::handle()` 的 `match` 中增加分支并实现私有方法；
2. 校验参数，调用 Service/Model，不得绕过节点与主机归属校验；
3. 通过 `$this->finish(200, '消息', ['extra' => ...])` 或 `$this->finish(100, '错误')` 返回；
4. 同步更新 `docs/API.md`、`docs/API.zh-CN.md` 与后台对接文档页；
5. 在 `tests/http_smoke.php` 添加冒烟测试。

### 新增语言

1. 新建 `app/Lang/<locale>.php`（键名与 `en.php` 保持一致）；
2. 在 `Lang::SUPPORTED` 注册，并在 `Lang::locale()` 补充浏览器语言判断；
3. 更新 `lang-switch.php` 显示名称与 `lang.*` 文案；
4. 新增 `README.<locale>.md` 并在各 README 中添加链接；
5. 后台/客户面板历史中文文案可逐步迁移到 `t()`。

### 新增系统设置项

1. 在两份 schema 的 `sky_settings` 中加入默认值；
2. 通过 `setting()` / `Settings::get()` / `Settings::bool()` 读取；
3. 通过 `Settings::set()` / `Settings::setMany()` 保存；
4. 老版本升级迁移写入 `App::migrate()`。

### 新增监控任务

1. 在 `CronController` 与 `MonitorController` 的任务白名单中加入任务名；
2. 在 `UsageMonitor` 中实现方法并加入 `runTask()`；
3. 如有需要向 `sky_jobs` 插入初始行，并更新文档。

---

## 6. 测试

```bash
# 全量语法检查
find . -name '*.php' -not -path './.git/*' -not -path './.dev/*' -exec php -l {} \;

# 离线单元/集成测试（临时 SQLite + 演示节点）
php tests/run.php

# HTTP 冒烟测试（全新副本 + PHP 内置服务器）
php -S 127.0.0.1:8123 -t <copy>/public <copy>/public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 <copy>/storage/data.sqlite
```

- 1.2.0 自检报告见 [QA-REPORT.md](QA-REPORT.md)；
- Windows 下若使用自定义扩展目录，请加 `-c .dev/php.ini`（仅本地开发）；
- HTTP 测试必须使用**全新副本**（无 `.env`、`storage/installed.lock`、`storage/data.sqlite`）以覆盖安装流程；
- 禁止对生产数据运行破坏性测试。

---

## 7. 提交前安全清单

- [ ] 所有新增 POST 路由均调用 `Csrf::require()`（API/定时任务使用独立鉴权）；
- [ ] 所有输出已转义，禁止把 `$_GET`/`$_POST` 直接输出到 HTML；
- [ ] SQL 全部使用占位符，标识符经过 `Database` 校验；
- [ ] 文件路径不越出站点根目录，名称拒绝 `..`、路径分隔符与控制字符；
- [ ] 用户侧操作校验主机/FTP/数据库/域名/备份归属；
- [ ] 宝塔调用结果已检查，失败以 `ServiceException` 抛出；
- [ ] 新字段完成类型/长度/范围校验；密码限制 6-128 位（安装 8 位以上）；
- [ ] 敏感后台操作已写审计日志；
- [ ] 敏感信息不写日志、不进 Session flash；
- [ ] `php -l` 全部通过，现有测试通过，新功能有测试覆盖。

---

## 8. 部署建议

- Web 根目录优先指向 `public/`；若整个项目暴露在站点根，请保留 `.htaccess`（Apache）并禁止访问 `storage/`、`app/`、`database/`、`integrations/`（Nginx 需手动配置禁止规则）；
- 需可写目录：`storage/`（安装时项目根目录还需可写以生成 `.env`）；
- `.env` 必须配置 `APP_KEY`（32 字节 base64）、`DB_DRIVER`、数据库连接、Session 配置；可选 `TRUST_PROXY`、`BT_SSL_VERIFY`；
- 安装后请删除 `public/install.php`，启用 HTTPS，配置 API IP 白名单，并设置每 10 分钟执行的监控计划任务；
- 备份：`.env`（含 `APP_KEY`，丢失后主机密码密文无法解密）、数据库与 `storage/`；
- 升级：替换程序文件但保留 `.env` 与 `storage/`，访问任意页面触发 `App::migrate()`，并在 `/admin/update` 检查更新与健康状态。
