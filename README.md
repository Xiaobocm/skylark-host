# 霄云 SkyLark Host

> 一套「把宝塔面板变成可售卖云」的虚拟主机管理系统。
> 兼容 MNBT 的魔方财务 / ProKVM 对接接口，全面重构：PHP 8.1+ · Material Design 3 · 零依赖。

**名字释义**：霄，云霄九天；鸾（鸾鸟）是传说中运转于云间的神鸟 —— 「云霄上的鸾鸟」，寓意每台服务器都如神鸟般轻盈可靠地托起客户的业务。英文名 SkyLark 同样是「云雀」，凌云而歌。

## 特性

- 🎛️ **多宝塔节点纳管** — Linux / Windows 面板，API 密钥独立、连接测试、独立调用密钥
- 🚀 **主机全生命周期** — 开通（自动建站 + FTP + 数据库）、暂停 / 恢复 / 续费 / 删除，一键完成
- 📊 **资源监控** — 网页 / 数据库 / 流量实时统计，超限自动暂停、恢复自动解停、到期检查、月度清零
- 🔗 **MNBT 接口 1:1 兼容** — 魔方财务、ProKVM 现有插件零改动直连
- 🎨 **Material Design 3** — 色彩角色体系、浮动标签输入框、深浅色主题、ripple 动效
- 🔐 **安全内置** — CSRF 全覆盖、bcrypt + AES-256-GCM、登录限流、API 三级鉴权 + IP 白名单、全量操作审计

## 技术栈

PHP 8.1+（严格类型）· 零 Composer 依赖 · MySQL / SQLite 双驱动 · 自研微内核（Router / DB / View / Auth / CSRF / Crypto）

## 快速开始

```bash
# 1. 上传代码到服务器（站点根指向 public/ 或放根目录均可）
# 2. 确保 storage/ 可写
# 3. 浏览器访问 /install.php 完成安装向导
# 4. 删除 public/install.php
```

详细部署说明、计划任务配置与财务系统对接文档见 [README.md](README.md)。

## 目录结构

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

## 许可

MIT
