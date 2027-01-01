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
  <a href="README.ko.md">한국어</a> ·
  <b>Español</b>
</p>

> **Convierte cada BT Panel en hospedaje en la nube vendible.**
> Compatible sin cambios con la API de facturación MNBT (MoFang Billing / ProKVM / SWAPIDC). PHP 8.1+ · Material Design 3 · MySQL / SQLite · sin dependencias.

**Community Edition — gratis para siempre y código abierto (MIT)** · Mantenido por **Xiaobocm** · Repositorio: <https://github.com/xiaobocm/skylark-host>

---

## ✨ Características

| | |
|---|---|
| 🎛️ **Gestión de varios nodos BT Panel** | Linux / Windows, clave API e clave de integración por nodo, prueba de conexión |
| 🚀 **Ciclo de vida completo del hosting** | Alta (sitio + FTP + base de datos), suspender / reanudar / renovar / eliminar / restablecer contraseña |
| 📊 **Monitorización de recursos** | Web / base de datos / tráfico, suspensión automática al exceder cuota, reanudación automática, control de vencimiento y reinicio mensual |
| 🔗 **API MNBT 1:1 compatible** | Los módulos existentes de MoFang Billing / ProKVM / SWAPIDC funcionan sin cambios |
| 🎨 **Doble UI — MD3 y WinUI** | Cambia entre Material Design 3 y WinUI / Fluent; claro / oscuro / sistema, 9 acentos predefinidos o color personalizado, animaciones y diseño responsive |
| 📈 **Monitor de disponibilidad** | Base de datos / almacenamiento / planificador + todos los nodos BT con latencia, disponibilidad 24h, historial de incidentes, alertas webhook y página pública (`/status`) |
| 🗄️ **Doble motor de base de datos** | MySQL 5.5+ / MariaDB 10.4+ o SQLite; el instalador crea la base y verifica la conexión |
| 🔐 **Seguridad integrada** | CSRF en todos los formularios, bcrypt + AES-256-GCM, límite de intentos, autenticación API + lista blanca IP, auditoría |
| 🛠️ **Comprobador de actualizaciones** | Consulta GitHub, muestra el changelog y un chequeo de salud y seguridad |
| 🧩 **Cero dependencias** | Micro-kernel propio; no requiere Composer |

### Novedades de v1.2.0 (2027-01-01)

- **Estudio de apariencia**: cambia entre **Material Design 3** y **WinUI / Fluent**, modo claro / oscuro / sistema, 9 acentos predefinidos o cualquier color; valores por defecto en Ajustes.
- **Monitor de disponibilidad** (`/admin/services`): base de datos, almacenamiento, planificador y nodos BT con latencia, disponibilidad 24h, historial de incidentes y alertas webhook.
- **Página pública de estado** (`/status` + JSON) y **paleta de comandos** (`Ctrl/⌘ + K`).
- Mejoras responsive y de animaciones; tarea cron `service_check` incluida en `task=all`.
- Correcciones: desbordamiento móvil y truncado del usuario en la barra lateral.

Consulta [CHANGELOG.md](CHANGELOG.md) para el detalle completo.

---

## 🚀 Inicio rápido

```bash
# 1. Sube el código al servidor (recomendado: raíz del sitio -> public/)
# 2. Haz escribible storage/ (y la raíz del proyecto durante la instalación)
# 3. Abre /install.php: comprobación del entorno → MySQL o SQLite → crear administrador
# 4. Elimina public/install.php después de instalar
# 5. Inicia sesión en /login?role=admin, añade un nodo BT y prueba la conexión
```

**Modo demo**: usa `demo.local` como host (o un código de nodo que empiece por `demo`) para activar el panel BT demo integrado.

### Tareas programadas (obligatorio)

```bash
curl -s "https://tu-dominio/cron.php?token=TOKEN_MONITOR&task=all"
```

También se admite la URL heredada de MNBT: `/jk.php?my=API_KEY&gn=web|sql|fh|fhq`.

### Requisitos

- PHP **8.1+** con `pdo_mysql` o `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`
- MySQL **5.5+** / MariaDB **10.4+** o SQLite
- BT Panel 7.x / 8.x / 9.x con la API habilitada

---

## 🔗 Integración con sistemas de facturación

Totalmente compatible con MNBT V1.79 (`{"code":200,"msg":"..."}`):

| Campo del sistema | Valor |
|---|---|
| Módulo de servidor | Módulo MNBT / BT Panel existente |
| IP / ID de servidor | Código del nodo (`mn_bh`) |
| Usuario / contraseña hash | Clave de integración del nodo (`mn_keye`) |
| Contraseña | Clave API global (`mn_key`) |
| Versión del complemento | `mn_vs = 16` |

Endpoints: `cfif` (prueba), `kt` (crear), `zt` / `jc` (suspender / reanudar), `xf` (renovar), `tz` (eliminar), `czmm` (contraseña), `zjmode` (cuota / PHP), `info` (consulta).

Documentación completa en [docs/API.md](docs/API.md).

---

## 🗄️ Base de datos

```dotenv
# MySQL (recomendado en producción)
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

## 🔄 Comprobador de actualizaciones

En **Admin → About & Updates** (`/admin/update`) puedes ver la versión, comprobar GitHub (caché de 6 h), leer el changelog y ejecutar el diagnóstico de salud y seguridad.

---

## 🧪 Pruebas

```bash
php tests/run.php
php -S 127.0.0.1:8123 -t public public/router.php
php tests/http_smoke.php http://127.0.0.1:8123 storage/data.sqlite
```

---

## 📄 Licencia

MIT License · Community Edition (gratis para siempre) · Equipo **Xiaobocm** · Último mantenimiento **2027-01-01**
