# SkyLark Host

<p align="center">
  <img src="public/assets/img/favicon.svg" width="72" alt="SkyLark Host">
</p>

<p align="center">
  <a href="https://github.com/xiaobocm/skylark-host"><img src="https://img.shields.io/badge/repository-GitHub-181717?style=flat-square&logo=github" alt="GitHub"></a>
  <img src="https://img.shields.io/badge/version-1.2.0-6d7cff?style=flat-square" alt="Version 1.2.0">
  <img src="https://img.shields.io/badge/edition-Community%20%C2%B7%20Permanently%20Free-16a34a?style=flat-square" alt="Community Edition">
  <img src="https://img.shields.io/badge/license-MIT-0ea5e9?style=flat-square" alt="MIT License">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/last%20maintained-2027--01--01-64748b?style=flat-square" alt="Last maintained 2027-01-01">
</p>

<p align="center">
  <a href="README.md">English</a> ·
  <a href="README.zh-CN.md">简体中文</a> ·
  <a href="README.ja.md">日本語</a> ·
  <b>한국어</b> ·
  <a href="README.es.md">Español</a>
</p>

> **모든 BT Panel을 판매 가능한 클라우드 호스팅으로.**
> MNBT 과금 API(MoFang Billing / ProKVM / SWAPIDC)와 완전 호환. PHP 8.1+ · Material Design 3 · MySQL / SQLite · 의존성 없음.

**Community Edition — 영구 무료 · 오픈 소스(MIT)** · 개발팀 **Xiaobocm** · 저장소: <https://github.com/xiaobocm/skylark-host>

---

## ✨ 주요 기능

| | |
|---|---|
| 🎛️ **멀티 BT Panel 노드 관리** | Linux / Windows 지원, 노드별 API 키·연동 키, 연결 테스트 |
| 🚀 **호스팅 전체 수명주기** | 생성(사이트 + FTP + DB), 정지 / 재개 / 갱신 / 삭제 / 비밀번호 재설정 |
| 📊 **리소스 모니터링** | 웹 / DB / 트래픽 정기 측정, 한도 초과 시 자동 정지, 복구 시 자동 재개, 만료 검사, 월별 트래픽 초기화 |
| 🔗 **MNBT API 1:1 호환** | 기존 MoFang Billing / ProKVM / SWAPIDC 플러그인 그대로 사용 |
| 🎨 **MD3 / WinUI 듀얼 UI** | Material Design 3와 WinUI / Fluent 실시간 전환, 라이트 / 다크 / 시스템, 9가지 프리셋 + 사용자 지정 강조색, 풍부한 애니메이션과 반응형 |
| 📈 **서비스 가용성 모니터링** | DB / 스토리지 / 스케줄러 + 모든 BT 노드 점검, 지연 시간, 24h 가동률, 장애 기록, Webhook 알림, 공개 상태 페이지(`/status`) |
| 🗄️ **듀얼 데이터베이스** | MySQL 5.5+ / MariaDB 10.4+ 또는 SQLite, 설치 마법사가 자동 생성·연결 확인 |
| 🔐 **보안 기본 내장** | 전체 CSRF, bcrypt + AES-256-GCM, 로그인 제한, API 인증 + IP 화이트리스트, 감사 로그 |
| 🛠️ **업데이트 확인** | GitHub 최신 버전 확인, 변경 로그 표시, 시스템 상태·보안 점검 |
| 🧩 **의존성 제로** | 자체 마이크로 커널, Composer 불필요 |

### v1.2.0 (2027-01-01) 변경 사항

- **외관 스튜디오**: **Material Design 3**와 **WinUI / Fluent** 전환, 라이트 / 다크 / 시스템, 9가지 프리셋 + 사용자 지정 색상, 관리자 기본값 설정.
- **서비스 가용성 모니터링**(`/admin/services`): DB, 스토리지, 스케줄러, 모든 BT 노드 점검, 지연 시간, 24h 가동률, 장애 타임라인, Webhook 알림.
- **공개 상태 페이지**(`/status` + JSON)와 **명령 팔레트**(`Ctrl/⌘ + K`).
- 반응형/모션 개선, `service_check` 크론 작업 추가(`task=all` 포함).
- 수정: 사이드바 사용자 이름 줄바꿈, 모바일 가로 넘침.

자세한 내용은 [CHANGELOG.md](CHANGELOG.md)를 참고하세요.

---

## 🚀 빠른 시작

```bash
# 1. 서버에 코드 업로드 (권장: 문서 루트를 public/ 로 설정)
# 2. storage/ 쓰기 권한 부여 (설치 시 프로젝트 루트도 필요)
# 3. /install.php 접속 → 환경 확인 → MySQL 또는 SQLite → 관리자 생성
# 4. 설치 후 public/install.php 삭제
# 5. /login?role=admin 로그인 후 BT 노드 추가 및 연결 테스트
```

**데모 모드**: 노드 추가 시 호스트를 `demo.local`로 입력하거나 노드 코드를 `demo`로 시작하면 내장 데모 패널을 사용할 수 있습니다.

### 예약 작업(필수)

```bash
curl -s "https://your-domain/cron.php?token=MONITOR_TOKEN&task=all"
```

기존 MNBT 모니터링 URL도 지원: `/jk.php?my=API_KEY&gn=web|sql|fh|fhq`.

### 요구 사항

- PHP **8.1+** (`pdo_mysql` 또는 `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`)
- MySQL **5.5+** / MariaDB **10.4+** 또는 SQLite
- BT Panel 7.x / 8.x / 9.x (API 활성화)

---

## 🔗 과금 시스템 연동

MNBT V1.79와 완전 호환 (`{"code":200,"msg":"..."}`):

| 과금 시스템 설정 | 값 |
|---|---|
| 서버 모듈 | 기존 MNBT / BT Panel 모듈 |
| IP / 서버 ID | 노드 코드 (`mn_bh`) |
| 사용자명 / 해시 비밀번호 | 노드 연동 키 (`mn_keye`) |
| 비밀번호 | 전역 API 키 (`mn_key`) |
| 플러그인 버전 | `mn_vs = 16` |

엔드포인트: `cfif`(연결 테스트), `kt`(생성), `zt` / `jc`(정지 / 재개), `xf`(갱신), `tz`(삭제), `czmm`(비밀번호 재설정), `zjmode`(용량 / PHP 변경), `info`(조회).

자세한 내용은 [docs/API.md](docs/API.md)를 참고하세요.

---

## 🗄️ 데이터베이스 설정

```dotenv
# MySQL (운영 환경 권장)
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

## 🔄 업데이트 확인

관리자 → **About & Updates**(`/admin/update`)에서 현재 버전, GitHub 업데이트 확인(6시간 캐시), 변경 로그, 상태·보안 점검을 확인할 수 있습니다.

---

## 🧪 테스트

```bash
php tests/run.php
php -S 127.0.0.1:8123 -t public public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 storage/data.sqlite
```

---

## 📄 라이선스

MIT License · Community Edition(영구 무료) · 개발팀 **Xiaobocm** · 최종 유지보수 **2027-01-01**
