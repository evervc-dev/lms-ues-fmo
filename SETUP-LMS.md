# LMS UES FMO: cómo levantar el entorno de pruebas (Docker)

Repositorio: https://github.com/evervc-dev/lms-ues-fmo (rama `main`)  
Laravel 12 · Livewire 4 · PHP 8.4 · PostgreSQL 17 · Redis 7 · Horizon · Reverb

Toda la aplicación corre dentro de contenedores Docker (**app** con PHP 8.4 + Nginx + Vite compilado, **Horizon**, **Scheduler**, **Reverb**, **PostgreSQL 17**, **Redis 7** y **Mailpit**). **No necesita instalar PHP, Composer ni Bun en su equipo.**

---

## 1. Requisitos

- **Git** (2.40 o superior)
- **Docker Desktop** (Windows / macOS) o **Docker Engine** con el plugin `compose` (Linux)

---

## 2. Levantar el proyecto

**Windows (PowerShell):**
```powershell
git clone https://github.com/evervc-dev/lms-ues-fmo.git
cd lms-ues-fmo
Copy-Item docker\.env.example docker\.env
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env up -d --build
```

**Linux / macOS:**
```bash
git clone https://github.com/evervc-dev/lms-ues-fmo.git
cd lms-ues-fmo
cp docker/.env.example docker/.env
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env up -d --build
```

- `docker/.env.example` ya incluye claves de prueba listas para uso local (`APP_KEY`, `DB_PASSWORD`, `REVERB_APP_SECRET`). Si despliega en un servidor, reemplácelas por claves propias.
- La primera vez tarda unos minutos mientras construye la imagen, ejecuta las migraciones en PostgreSQL 17 y siembra los datos de demostración.
- Compruebe que todos los servicios arrancaron correctamente:
  ```powershell
  docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env ps
  ```
  Cuando el servicio `app` aparezca como `healthy`, abra **http://localhost:8088**.

### Detener o reiniciar el entorno

```powershell
# Detiene los contenedores conservando la base de datos
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env down

# Borra también los volúmenes para resembrar desde cero al volver a levantar
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env down -v
```

---

## 3. Entrar al sistema

El inicio de sesión de producción usa Google `@ues.edu.sv`. Para pruebas locales no hace falta configurar OAuth: en `/login` haga clic en **«Entrar como…»** (o abra **http://localhost:8088/dev/entrar-como**) y elija una de las cuentas de demostración, una por rol:

| Cuenta | Rol |
|---|---|
| `admin.dev@ues.edu.sv` | Administrador |
| `jefe.dev@ues.edu.sv` | Jefe de departamento |
| `coordinador.dev@ues.edu.sv` | Coordinador |
| `docente.dev@ues.edu.sv` | Docente |
| `estudiante.dev@ues.edu.sv` | Estudiante |
| `soporte.dev@ues.edu.sv` | Soporte técnico |

El buscador de esa pantalla permite entrar como cualquier otro usuario sembrado (~244 estudiantes y 30 docentes de prueba). «Entrar como…» solo funciona en desarrollo/staging (`LMS_DEV_LOGIN=true` en `docker/.env`) y se desactiva en producción.

**Datos de demostración incluidos:** el período 2026-II está activo con 50 grupos, matrículas, notas y asistencia. Hay una sesión de asistencia abierta en **PRN115-01** (de `docente.dev`), la Tarea 2 está abierta con entregas por calificar y el período 2026-I está cerrado con sus actas.

---

## 4. Direcciones útiles

| Qué | Dirección |
|---|---|
| Aplicación | http://localhost:8088 |
| Entrar como… | http://localhost:8088/dev/entrar-como |
| Equipo de desarrollo | http://localhost:8088/equipo |
| Panel de colas (Horizon) | http://localhost:8088/horizon |
| Correos capturados (Mailpit) | http://localhost:8025 |

---

## 5. Comandos útiles

Ejecútelos desde la raíz del repositorio:

```powershell
# Ver estado de los contenedores
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env ps

# Ver logs de la aplicación en vivo
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env logs -f app

# Limpiar y resembrar la base de datos con datos de demostración
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env exec app php artisan migrate:fresh --seed --force
```

---

## 6. Problemas comunes

| Síntoma | Causa | Solución |
|---|---|---|
| Error al conectar con el daemon de Docker | Docker Desktop no está iniciado | Abra Docker Desktop, espere a que aparezca listo y vuelva a ejecutar `up -d --build` |
| Puerto `8088` o `8025` ocupado | Otro contenedor o servicio local usa ese puerto | Cambie `APP_LOCAL_PORT` (y `APP_URL`) o `MAILPIT_LOCAL_PORT` en `docker/.env` y vuelva a levantar |
| La página tarda en responder la primera vez | `app` aún está migrando y sembrando PostgreSQL | Espere a que `... ps` muestre `app` como `healthy` o revise el progreso con `... logs -f app` |
| Datos inconsistentes tras pruebas manuales | Base de datos modificada durante las pruebas | Resiembre con `... exec app php artisan migrate:fresh --seed --force` o reinicie volúmenes con `... down -v` y `... up -d` |

---

## 7. Documentación

La documentación completa del proyecto está en `docs/` (pensada para abrirse como vault de Obsidian):
- Requisitos y criterios de aceptación: `docs/03 Requisitos/`
- Decisiones de arquitectura (ADR): `docs/09 Decisiones/`
- Manuales por rol: `docs/11 Manuales/` (también disponibles en la Ayuda dentro del sistema)
- Referencia técnica de entornos (desarrollo nativo, Google Calendar y despliegue): `docs/12 Desarrollo/Setup del entorno.md`
