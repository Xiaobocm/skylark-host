# 霄鸾 SkyLark Host

<p align="center">
  <img src="public/assets/img/favicon.svg" width="72" alt="SkyLark Host">
</p>

<p align="center">
  <a href="https://github.com/xiaobocm/skylark-host"><img src="https://img.shields.io/badge/repository-GitHub-181717?style=flat-square&logo=github" alt="GitHub"></a>
  <img src="https://img.shields.io/badge/version-1.1.0-6d7cff?style=flat-square" alt="Version 1.1.0">
  <img src="https://img.shields.io/badge/edition-Community%20%C2%B7%20Permanently%20Free-16a34a?style=flat-square" alt="社区版 · 永久免费">
  <img src="https://img.shields.io/badge/license-MIT-0ea5e9?style=flat-square" alt="MIT License">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/last%20maintained-2027--01--01-64748b?style=flat-square" alt="最后维护 2027-01-01">
</p>

<p align="center">
  <a href="README.md">English</a> ·
  <b>简体中文</b> ·
  <a href="README.ja.md">日本語</a> ·
  <a href="README.ko.md">한국어</a> ·
  <a href="README.es.md">Español</a>
</p>

> **把每一台宝塔面板，变成可售卖的云。**
> 兼容 MNBT 的魔方财务 / ProKVM 对接接口，全新重构：PHP 8.1+ · Material Design 3 · MySQL / SQLite 双驱动 · 零依赖。

**社区版 —— 永久免费，开源（MIT）** · 开发团队 **Xiaobocm** · 仓库：<https://github.com/xiaobocm/skylark-host>

---

## ✨ 核心特性

| | |
|---|---|
| 🎛️ **多宝塔节点纳管** | Linux / Windows 面板统一接入，每节点独立 API 密钥、独立对接密钥、一键连接测试 |
| 🚀 **主机全生命周期** | 开通（站点 + FTP + 数据库）、暂停 / 恢复 / 续费 / 删除 / 重置密码 |
| 📊 **资源监控** | 网页 / 数据库 / 流量定时统计，超限自动暂停、恢复自动解停、到期检查、月度流量清零 |
| 🔗 **MNBT 接口 1:1 兼容** | 魔方财务、ProKVM、SWAPIDC 现有插件零改动直连 |
| 🎨 **Material Design 3** | 色彩角色体系、浮动标签输入框、浅色 / 深色主题、ripple 动效 |
| 🗄️ **双数据库驱动** | MySQL 5.5+ / MariaDB 10.4+ 与 SQLite 二选一，安装向导自动建库与预检 |
| 🔐 **安全内置** | CSRF 全覆盖 · bcrypt + AES-256-GCM · 登录限流 · API 鉴权 + IP 白名单 · 全量审计 |
| 🛠️ **自助检查更新** | 后台一键检查 GitHub 版本、系统健康与安全检查、面板内查看更新日志 |
| 🌍 **全球语言支持** | 默认英文 + 简体中文界面，多语言 README，中英文 API / 开发文档 |
| 🧩 **零依赖** | 自研微内核（Router / DB / View / Auth / CSRF / Crypto），无需 Composer |

### v1.1.0（2027-01-01）更新内容

- 全站品牌统一为 **SkyLark**，明确 **社区版 · 永久免费** 定位。
- 新增「关于与更新」页面（`/admin/update`）：GitHub 检查更新、更新日志、系统健康与安全检查。
- 老版本自动升级迁移；默认语言改为英文（仍保留中文语言包）。
- 全面安全加固：安装向导、会话、FTP / 数据库 / 文件越权防护、输入校验、宝塔 HTTPS 校验选项。
- 重写多语言 README，新增完整 API 对接文档与开发文档。
- 修复：未安装跳转、编辑节点丢失 API 密钥、宝塔操作失败被忽略、流量周期标记、设置页嵌套表单等问题。

完整内容见 [CHANGELOG.md](CHANGELOG.md)。

---

## 🚀 快速开始

```bash
# 1. 上传代码到服务器（推荐将站点根目录指向 public/，或整个项目放根目录）
# 2. 确保 storage/（以及项目根目录在安装时）可写
# 3. 浏览器访问 /install.php 完成安装：
#      环境检测 → 选择 MySQL 或 SQLite（可自动建库）→ 创建管理员
# 4. 安装完成后请删除 public/install.php
# 5. 登录 /login?role=admin，添加第一台宝塔节点并「测试连接」
```

**演示模式**：添加节点时主机地址填 `demo.local`（或节点代号以 `demo` 开头），即可使用内置演示宝塔体验全部功能。

### 计划任务（必须配置）

监控任务是「空间 / 流量超限自动暂停、到期自动暂停」生效的前提。宝塔计划任务每 10 分钟执行：

```bash
curl -s "https://你的域名/cron.php?token=监控Token&task=all"
```

兼容旧 MNBT 监控链接：`/jk.php?my=API密钥&gn=web|sql|fh|fhq`。

### 环境要求

- PHP **8.1+**，扩展：`pdo_mysql` 或 `pdo_sqlite`、`mbstring`、`openssl`、`curl`、`fileinfo`、`zip`
- MySQL **5.5+** / MariaDB **10.4+**（推荐 5.7+/8.0），或 SQLite
- 宝塔面板 7.x / 8.x / 9.x（已开启 API 接口）

---

## 🔗 财务系统对接

接口与 MNBT V1.79 完全兼容，鉴权方式与返回结构一致（`{"code":200,"msg":"..."}`）：

| 财务系统配置项 | 填写值 |
|---|---|
| 服务器模块 | 宝塔对接模块（原插件直接使用） |
| IP 地址 / 服务器编号 | 节点代号（后台「宝塔节点」中查看，`mn_bh`） |
| 用户名 / 哈希密码 | 节点调用密钥（`mn_keye`） |
| 密码 | 全局 API 密钥（`mn_key`） |
| 插件版本 | `mn_vs = 16` |

后台「对接文档」页提供所有参数一键复制、接口列表、curl 示例与实时 API 调用日志。

<details>
<summary><b>接口清单（POST /api/api.php?gn=...）</b></summary>

| gn | 功能 |
|---|---|
| `cfif` | 连接测试 |
| `kt` | 开通主机（站点 + FTP + 数据库 + 配额） |
| `zt` / `jc` | 暂停 / 解除暂停 |
| `xf` | 续费（到期自动恢复） |
| `tz` | 删除主机（清理宝塔站点） |
| `czmm` | 重置密码（同步 FTP 与客户面板） |
| `zjmode` | 修改配额 / PHP 版本 |
| `info` | 查询主机状态与用量（扩展接口） |

</details>

完整参数、返回示例、错误码与对接示例见 **[docs/API.zh-CN.md](docs/API.zh-CN.md)**（英文版：[docs/API.md](docs/API.md)）。

---

## 🗄️ 数据库二选一

```dotenv
# MySQL（生产推荐）：安装向导自动建库、校验版本
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skylark_host
DB_USERNAME=root
DB_PASSWORD=***

# SQLite（小型部署 / 体验）
DB_DRIVER=sqlite
DB_DATABASE=/path/to/storage/data.sqlite
```

可选配置（见 `.env.example`）：

```dotenv
TRUST_PROXY=false      # 仅在可信反向代理后部署时设为 true
BT_SSL_VERIFY=false    # 是否校验宝塔面板 HTTPS 证书
```

---

## 🔄 检查更新

后台「关于与更新」（`/admin/update`）可以：

- 查看当前版本、版本类型、最后维护日期、开发团队与仓库；
- 检查 GitHub 上的最新 `VERSION` / Release / Tag / Commit（缓存 6 小时，可手动刷新）；
- 直接查看面板内的 `CHANGELOG.md`；
- 运行系统健康与安全检查清单。

手动升级：备份 `.env` 与 `storage/`，替换新版本程序文件（保留 `.env` 与 `storage/`），刷新页面即可自动执行迁移。

---

## 📁 目录结构

```
├── app/
│   ├── Core/          # 微内核（Router / DB / View / Auth / CSRF / Crypto / Settings …）
│   ├── Controllers/   # Admin / User / Api 控制器
│   ├── Models/        # 数据模型
│   ├── Services/      # 宝塔客户端、主机开通、资源监控、更新检查
│   ├── Views/         # Material Design 3 模板
│   └── Lang/          # en（默认）/ zh-CN 语言包
├── public/            # 入口与静态资源（api/api.php 兼容 MNBT）
├── database/          # schema.mysql.sql / schema.sqlite.sql
├── docs/              # API 与开发文档
├── integrations/      # 财务对接参考模块
├── tests/             # 离线与 HTTP 冒烟测试
├── storage/           # 运行时数据（需可写，已加 .htaccess 保护）
├── CHANGELOG.md       # 版本更新日志
└── VERSION            # 当前版本号（检查更新使用）
```

---

## 📚 文档

- [CHANGELOG.md](CHANGELOG.md) — 版本更新日志
- [docs/API.zh-CN.md](docs/API.zh-CN.md) — API 对接文档
- [docs/DEVELOPMENT.zh-CN.md](docs/DEVELOPMENT.zh-CN.md) — 开发文档
- [docs/QA-REPORT.md](docs/QA-REPORT.md) — 1.1.0 自检与测试报告

---

## 🧪 测试

```bash
# 离线单元 / 集成测试（SQLite + 演示宝塔节点）
php tests/run.php

# HTTP 冒烟测试（针对全新副本 + PHP 内置服务器）
php -S 127.0.0.1:8123 -t public public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 storage/data.sqlite
```

---

## 📄 许可

MIT License · 社区版永久免费 · 开发团队 Xiaobocm · 最后维护日期 2027-01-01
