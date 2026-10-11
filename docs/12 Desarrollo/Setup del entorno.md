---
tipo: desarrollo
estado: revisado
adr: ["[[ADR-023 Entorno de desarrollo estandarizado]]"]
---

# Setup del entorno de desarrollo

Objetivo: que **todos los entornos sean lo más parecidos posible** ([[ADR-023 Entorno de desarrollo estandarizado]]).
- **Igual para todos:** PostgreSQL, Redis, Mailpit y MinIO en Docker, con la misma imagen y versión.
- **Nativo con versión fija:** PHP 8.4, Composer 2 y Bun.
- **Mismos comandos** gracias a los scripts de Composer.

Los archivos están en la raíz del repositorio `lms-ues` ([[Plantilla del repositorio]]).

## Versiones estándar
| Herramienta | Versión | Dónde |
|---|---|---|
| PHP | **8.4.x** | Nativo (`php.new`) |
| Composer | **2.x** | Nativo (viene con `php.new`) |
| Bun | **1.2.x** o superior | Nativo |
| PostgreSQL | **17** | Docker (`postgres:17-alpine`) |
| Redis | **7** | Docker (`redis:7-alpine`), cliente **predis** en PHP |
| Mailpit / MinIO | latest | Docker |
| Git | 2.40+ con `core.autocrlf=input` | Nativo |

Extensiones de PHP requeridas: `pdo_pgsql`, `mbstring`, `intl`, `bcmath`, `zip`, `gd`, `xml`, `curl`, y además **`pcntl` en Linux** (para Horizon y Pail).

---

## Linux (Ubuntu, Debian, Fedora…) y WSL2
### 1. Herramientas
```bash
# PHP 8.4 + Composer + instalador de Laravel (instalador oficial de Laravel)
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.4)"

# Bun
curl -fsSL https://bun.sh/install | bash

# Git: finales de línea LF
git config --global core.autocrlf input
```
Docker: instale **Docker Engine** con el plugin `compose` (Linux) o **Docker Desktop** con la integración WSL activada (WSL2). Cierre y abra la terminal para cargar el `PATH`.

### 2. Proyecto
```bash
git clone git@github.com:<org>/lms-ues.git && cd lms-ues
git checkout test
docker compose -f docker-compose.dev.yml up -d      # PostgreSQL, Redis, Mailpit, MinIO
./scripts/doctor.sh                                  # verifica el entorno
composer setup                                       # dependencias, .env, key, migraciones+seed, bun, Boost
composer dev                                         # web + Horizon + Reverb + scheduler + logs + Vite
```

---

## Windows nativo
> [!warning] En Windows nativo no se usa Horizon
> Horizon y Pail necesitan la extensión `pcntl`, que no existe en PHP para Windows. Quien usa Windows **no toca Horizon**: `composer dev:win` levanta `queue:listen` con las mismas colas. Si necesita Horizon, use WSL2 y la guía de Linux.

### 1. Herramientas (PowerShell como administrador)
```powershell
# PHP 8.4 + Composer + instalador de Laravel (instalador oficial de Laravel)
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.4'))

# Bun
powershell -c "irm bun.sh/install.ps1 | iex"

# Git: finales de línea LF
git config --global core.autocrlf input
```
Instale **Docker Desktop**. Cierre y abra la terminal.

### 2. Proyecto
```powershell
git clone git@github.com:<org>/lms-ues.git; cd lms-ues
git checkout test
docker compose -f docker-compose.dev.yml up -d
.\scripts\doctor.ps1
composer setup
composer dev:win                                     # web + queue:listen + Reverb + scheduler + Vite
```

---

## Comandos estándar
| Comando | Qué hace | Linux | Windows |
|---|---|---|---|
| `composer setup` | `composer install`, crea `.env`, `key:generate`, `migrate:fresh --seed`, `bun install`, `bun run build`, `boost:update` | ✅ | ✅ |
| `composer dev` | Web (8000), **Horizon**, **Reverb** (8080), scheduler, **Pail** (logs) y **Vite** | ✅ | ❌ |
| `composer dev:win` | Web, **queue:listen** (5 colas), Reverb, scheduler y Vite | — | ✅ |
| `composer fresh` | `migrate:fresh --seed`: base de datos limpia con datos de prueba | ✅ | ✅ |
| `composer test` | Pest en paralelo; las suites con BD usan PostgreSQL `lms_test` ([[ADR-027 Base de datos híbrida]]) | ✅ | ✅ |
| `composer check` | Pint + Larastan 5 + Pest con cobertura ≥ 70 %: lo mismo que la CI | ✅ | ✅ |
| `php artisan migrate` | Aplica las migraciones nuevas | ✅ | ✅ |
| `bun install` / `bun run dev` / `bun run build` | Dependencias de frontend, Vite en modo desarrollo, build | ✅ | ✅ |
| `php artisan boost:update` | Regenera las directrices de IA después de cambiar `.ai/guidelines` | ✅ | ✅ |
| `docker compose -f docker-compose.dev.yml up -d` / `down` | Levanta o detiene los servicios | ✅ | ✅ |

## Workers (colas)
| | Linux (Horizon) | Windows (`queue:listen`) |
|---|---|---|
| Arranque | Incluido en `composer dev`, o `php artisan horizon` | Incluido en `composer dev:win`, o `php artisan queue:listen redis --queue=notificaciones,default,google,importaciones,reportes --tries=3` |
| Después de cambiar un job | `php artisan horizon:terminate` (`composer dev` lo relanza) | No hace falta: `queue:listen` recarga el código |
| Panel | `http://localhost:8000/horizon` | — |
| Jobs fallidos | Panel de Horizon | `php artisan queue:failed` / `queue:retry all` |

Las 5 colas y su prioridad son las de [[Colas, programador y tiempo real]].

## Reverb (tiempo real)
```bash
php artisan reverb:start --debug      # ya incluido en composer dev / dev:win
```
- Escucha en `ws://localhost:8080`. Las claves `REVERB_*` y `VITE_REVERB_*` vienen en `.env.example`.
- Si cambia la configuración de Reverb: detenga y vuelva a lanzar `composer dev`.
- Para probarlo: abra dos sesiones, publique una nota y verifique que la notificación llegue en menos de 30 s ([[RNF12]]).

## Programador
`php artisan schedule:work` (incluido en `dev` y `dev:win`) ejecuta las tareas de [[Colas, programador y tiempo real]] cada minuto.

## Direcciones locales
| Servicio | URL |
|---|---|
| App | http://localhost:8000 |
| Horizon (solo Linux) | http://localhost:8000/horizon |
| Mailpit (correos) | http://localhost:8025 |
| Consola de MinIO | http://localhost:9001 (usuario `lms` / `lms-secret-dev`) |
| PostgreSQL | `127.0.0.1:5432`, usuario y contraseña `lms`. Bases: `lms` (desarrollo) y `lms_test` (pruebas, la crea `scripts/postgres-init.sql`) |

## Inicio de sesión en desarrollo
Con `LMS_DEV_LOGIN=true` aparece **«Entrar como…»** para elegir un usuario sembrado por rol, sin Google. Esto existe en local y staging; **nunca en producción** ([[Entornos]]).

## Problemas comunes
| Síntoma | Causa | Solución |
|---|---|---|
| `could not find driver (pgsql)` | Falta `pdo_pgsql` | Reinstale con `php.new` o habilite la extensión en `php.ini` |
| `Connection refused 5432/6379` | Los servicios no corren | `docker compose -f docker-compose.dev.yml up -d` |
| Las notificaciones no llegan | Falta un worker o Reverb | Revise que `composer dev` muestre `horizon`/`queue` y `reverb` |
| Los cambios en un job no se aplican (Linux) | Horizon tiene el código viejo | `php artisan horizon:terminate` |
| Diffs enormes por finales de línea | CRLF de Windows | `git config --global core.autocrlf input` y volver a clonar |
| Puerto 8080 ocupado | Otro servicio | Cambie `REVERB_PORT` y `VITE_REVERB_PORT` en `.env` |
