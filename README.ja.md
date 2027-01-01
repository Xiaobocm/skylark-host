# SkyLark Host

<p align="center">
  <img src="public/assets/img/favicon.svg" width="72" alt="SkyLark Host">
</p>

<p align="center">
  <a href="https://github.com/xiaobocm/skylark-host"><img src="https://img.shields.io/badge/repository-GitHub-181717?style=flat-square&logo=github" alt="GitHub"></a>
  <img src="https://img.shields.io/badge/version-1.1.0-6d7cff?style=flat-square" alt="Version 1.1.0">
  <img src="https://img.shields.io/badge/edition-Community%20%C2%B7%20Permanently%20Free-16a34a?style=flat-square" alt="Community Edition">
  <img src="https://img.shields.io/badge/license-MIT-0ea5e9?style=flat-square" alt="MIT License">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/last%20maintained-2027--01--01-64748b?style=flat-square" alt="Last maintained 2027-01-01">
</p>

<p align="center">
  <a href="README.md">English</a> ·
  <a href="README.zh-CN.md">简体中文</a> ·
  <b>日本語</b> ·
  <a href="README.ko.md">한국어</a> ·
  <a href="README.es.md">Español</a>
</p>

> **あらゆる BT Panel を、販売可能なクラウドホスティングへ。**
> MNBT 課金 API（MoFang Billing / ProKVM / SWAPIDC）とドロップイン互換。PHP 8.1+ · Material Design 3 · MySQL / SQLite · 依存パッケージ不要。

**Community Edition — 永久無料・オープンソース（MIT）** · 開発チーム **Xiaobocm** · リポジトリ: <https://github.com/xiaobocm/skylark-host>

---

## ✨ 主な機能

| | |
|---|---|
| 🎛️ **複数 BT Panel ノード管理** | Linux / Windows 対応、ノードごとの API キーと連携キー、接続テスト |
| 🚀 **ホスティングのライフサイクル管理** | 作成（サイト + FTP + DB）、停止 / 再開 / 更新 / 削除 / パスワード再設定 |
| 📊 **リソース監視** | Web / DB / トラフィックの定期計測、上限超過で自動停止、復旧で自動再開、期限切れ検査、月次リセット |
| 🔗 **MNBT API 1:1 互換** | 既存の MoFang Billing / ProKVM / SWAPIDC プラグインをそのまま利用可能 |
| 🎨 **Material Design 3** | ライト / ダークテーマ、モダンな管理画面とクライアントエリア |
| 🗄️ **デュアルデータベース** | MySQL 5.5+ / MariaDB 10.4+ または SQLite。インストーラーが自動作成・接続確認 |
| 🔐 **セキュリティ標準搭載** | 全フォーム CSRF、bcrypt + AES-256-GCM、ログイン制限、API 認証 + IP ホワイトリスト、監査ログ |
| 🛠️ **更新チェッカー** | GitHub の最新バージョン確認、変更履歴表示、ヘルス＆セキュリティチェック |
| 🧩 **ゼロ依存** | 独自マイクロカーネル。Composer 不要 |

### v1.1.0（2027-01-01）の変更点

- 全画面を **SkyLark** ブランドに統一し、**Community Edition・永久無料** を明記。
- 「About & Updates」ページ（`/admin/update`）を追加：GitHub 更新確認、チェンジログ、ヘルスチェック。
- 既存環境向けの自動マイグレーションを追加。デフォルト言語を英語に変更（中国語パックは維持）。
- セキュリティ強化：インストーラー、セッション、FTP / DB / ファイルの権限検証、入力バリデーション。
- README を多言語で刷新し、API 連携ガイドと開発者ガイドを追加。
- 不具合修正：インストーラーリダイレクト、ノード編集時の API キー消失、パネル操作失敗の無視など。

詳しくは [CHANGELOG.md](CHANGELOG.md) をご覧ください。

---

## 🚀 クイックスタート

```bash
# 1. サーバーへアップロード（推奨: ドキュメントルートを public/ に設定）
# 2. storage/（インストール時はプロジェクトルートも）書き込み可能にする
# 3. /install.php を開き、環境チェック → MySQL または SQLite → 管理者作成
# 4. インストール後は public/install.php を削除
# 5. /login?role=admin でログインし、BT ノードを追加して接続テスト
```

**デモモード**：ノード追加時にホストを `demo.local` にする（またはノードコードを `demo` で始める）と、内蔵デモパネルで全機能を試せます。

### 定期タスク（必須）

```bash
curl -s "https://your-domain/cron.php?token=MONITOR_TOKEN&task=all"
```

旧 MNBT 監視 URL も利用可能：`/jk.php?my=API_KEY&gn=web|sql|fh|fhq`。

### 動作環境

- PHP **8.1+**（`pdo_mysql` または `pdo_sqlite`、`mbstring`、`openssl`、`curl`、`fileinfo`、`zip`）
- MySQL **5.5+** / MariaDB **10.4+** または SQLite
- BT Panel 7.x / 8.x / 9.x（API 有効）

---

## 🔗 課金システム連携

MNBT V1.79 と完全互換（レスポンス形式 `{"code":200,"msg":"..."}`）：

| 課金システム設定 | 値 |
|---|---|
| サーバーモジュール | 既存の MNBT / BT Panel モジュール |
| IP / サーバーID | ノードコード（`mn_bh`） |
| ユーザー名 / ハッシュパスワード | ノード連携キー（`mn_keye`） |
| パスワード | グローバル API キー（`mn_key`） |
| プラグインバージョン | `mn_vs = 16` |

エンドポイント一覧：`cfif`（接続テスト）、`kt`（作成）、`zt` / `jc`（停止 / 再開）、`xf`（更新）、`tz`（削除）、`czmm`（パスワード再設定）、`zjmode`（容量 / PHP 変更）、`info`（照会）。

詳細は [docs/API.md](docs/API.md) を参照してください。

---

## 🗄️ データベース設定

```dotenv
# MySQL（本番推奨）
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skylark_host
DB_USERNAME=root
DB_PASSWORD=***

# SQLite
DB_DRIVER=sqlite
DB_DATABASE=/path/to/storage/data.sqlite
```

---

## 🔄 更新チェック

管理画面「About & Updates」（`/admin/update`）でバージョン情報、GitHub 更新確認（6 時間キャッシュ）、チェンジログ、ヘルス＆セキュリティチェックを確認できます。

---

## 🧪 テスト

```bash
php tests/run.php
php -S 127.0.0.1:8123 -t public public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 storage/data.sqlite
```

---

## 📄 ライセンス

MIT License · Community Edition（永久無料） · 開発チーム **Xiaobocm** · 最終メンテナンス **2027-01-01**
