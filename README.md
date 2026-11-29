# 霄鸾 SkyLark Host

<p align="center">
  <img src="public/assets/img/favicon.svg" width="72" alt="霄鸾 SkyLark Host">
</p>

> **把每一台宝塔面板，变成可售卖的云。**
> 兼容 MNBT 的魔方财务 / ProKVM 对接接口，全面重构：PHP 8.1+ · Material Design 3 · MySQL / SQLite 双驱动 · 零依赖。

**名字释义**：霄，云霄九天；鸾，传说中翱翔云间的神鸟 ——「云霄上的鸾鸟」，寓意每台服务器都如神鸟般轻盈可靠地托起客户的业务。英文名 SkyLark 同为「云雀」，凌云而歌。

---

## ✨ 特性

| | |
|---|---|
| 🎛️ **多宝塔节点纳管** | Linux / Windows 面板统一接入，每节点独立 API 密钥、独立调用密钥、连接测试 |
| 🚀 **主机全生命周期** | 开通（自动建站 + FTP + 数据库）、暂停 / 恢复 / 续费 / 删除，一键完成 |
| 📊 **资源监控** | 网页 / 数据库 / 流量定时统计，超限自动暂停、恢复自动解停、到期检查、月度清零 |
| 🔗 **MNBT 接口 1:1 兼容** | 魔方财务、ProKVM、SWAPIDC 现有插件**零改动**直连 |
| 🎨 **Material Design 3** | 色彩角色体系、浮动标签输入框、浅色 / 深色主题、ripple 动效 |
| 🗄️ **双数据库驱动** | MySQL 5.5+ / MariaDB 10.4+ 与 SQLite 二选一，安装向导自动建库、连接预检 |
| 🔐 **安全内置** | CSRF 全覆盖 · bcrypt + AES-256-GCM · 登录限流 · API 三级鉴权 + IP 白名单 · 全量操作审计 |
| 🧩 **零依赖** | 自研微内核（Router / DB / View / Auth / CSRF / Crypto），无需 Composer |

## 🚀 快速开始

```bash
# 1. 上传代码到服务器（站点根指向 public/，或整个项目放根目录均可）
# 2. 确保 storage/ 目录可写
# 3. 浏览器访问 /install.php 完成安装向导：
#      - 环境检测 → 选择 MySQL 或 SQLite（可自动建库）→ 创建管理员
# 4. 安装完成后删除 public/install.php
# 5. 登录 /login?role=admin，添加第一台宝塔节点并「测试连接」
```

**体验模式**：添加节点时主机地址填 `demo.local`（或节点代号以 `demo` 开头），系统启用内置演示宝塔，无需真实面板即可体验全部功能。

### 计划任务（必须配置）

监控任务是「空间 / 流量超限自动暂停、到期自动暂停」生效的前提。宝塔计划任务每 10 分钟执行：

```bash
curl -s "https://你的域名/cron.php?token=监控Token&task=all"
```

兼容旧 MNBT 监控链接，原计划任务可无缝替换（`jk.php?my=API密钥&gn=web|sql|fh|fhq`）。

### 环境要求

- PHP **8.1+**，扩展：`pdo_mysql` 或 `pdo_sqlite`、`mbstring`、`openssl`、`curl`、`fileinfo`、`zip`
- MySQL **5.5+** / MariaDB **10.4+**（推荐 5.7+/8.0），或直接使用 SQLite
- 宝塔面板 7.x / 8.x / 9.x（已开启 API 接口）

## 🔗 财务系统对接

接口与 MNBT V1.79 完全兼容，鉴权方式与返回结构一致（`{"code":200,"msg":"..."}`）：

| 财务系统配置项 | 填写值 |
|---|---|
| 服务器模块 | 梦奈宝塔对接模块（原插件直接使用） |
| IP 地址 / 服务器编号 | 节点代号（后台「宝塔节点」中查看） |
| 用户名 / 哈希密码 | 节点调用密钥 |
| 密码 | 全局 API 密钥（系统设置 → API） |

后台「对接文档」页提供所有参数一键复制、接口列表、curl 示例与实时 API 调用日志。

<details>
<summary><b>接口清单（POST /api/api.php?gn=...）</b></summary>

| gn | 功能 | 
|---|---|
| `cfif` | 连接测试 |
| `kt` | 开通主机（自动建站 + FTP + 数据库 + 配额） |
| `zt` / `jc` | 暂停 / 解除暂停 |
| `xf` | 续费（到期自动恢复） |
| `tz` | 删除主机（清理宝塔站点） |
| `czmm` | 重置密码（同步 FTP 与面板） |
| `zjmode` | 修改配额 / PHP 版本 |
| `info` | 查询主机状态与用量（扩展接口） |

</details>

## 🗄️ 数据库二选一

```dotenv
# MySQL（生产推荐）：安装向导会自动建库、校验版本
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

完整配置示例见 [.env.mysql.example](.env.mysql.example)。

## 📁 目录结构

```
├── app/
│   ├── Core/          # 微内核（Router/DB/View/Auth/CSRF/Crypto/Settings…）
│   ├── Controllers/   # Admin / User / Api 三端控制器
│   ├── Models/        # 数据模型
│   ├── Services/      # 宝塔 API 客户端、主机开通、资源监控
│   └── Views/         # M3 模板（layouts / admin / user / errors）
├── public/            # 入口与静态资源（api/api.php 兼容 MNBT）
├── database/          # schema.mysql.sql / schema.sqlite.sql
├── integrations/      # 魔方财务对接插件存档
└── storage/           # 运行时数据（需可写）
```

## 🛡️ 与 MNBT 的差异

| | MNBT | 霄鸾 SkyLark |
|---|---|---|
| PHP 要求 | 5.x 时代混合写法 | 严格类型 PHP 8.1+ |
| SQL | 字符串拼接（注入风险） | 全量 PDO 预处理 |
| 密码 | 明文存储 | bcrypt + AES-256-GCM |
| 界面 | Bootstrap 3 旧后台 | Material Design 3，深浅色主题 |
| 数据库 | 仅 MySQL | MySQL / SQLite 二选一 |
| 对接插件 | 随系统分发 | 接口兼容，插件原样可用 |

## ☕ 赞助

如果这个项目对你有帮助，欢迎请作者喝杯咖啡：

<p align="center">
  <a href="https://ifdian.net/a/singapore"><img src="https://img.shields.io/badge/💰-爱发电赞助-FF4E9B?style=for-the-badge&logo=github-sponsors" alt="爱发电赞助"></a>
</p>

👉 **[ifdian.net/a/singapore](https://ifdian.net/a/singapore)**

## 📄 许可

MIT
