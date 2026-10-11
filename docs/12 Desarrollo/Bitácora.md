---
tipo: desarrollo
estado: en-curso
---

# Bitácora de desarrollo

El **avance de las tareas** se registra en **OpenProject** ([[OpenProject]]). Esta bitácora recoge solo **decisiones e hitos**: lo que deba quedar junto a la especificación. Las entradas nuevas van **arriba**.

## Formato
```markdown
### AAAA-MM-DD · RFxx · <título corto>
- **Autor:** persona / IA (herramienta)
- **OpenProject:** OP#nn · **PR:** #nn → test
- **Hecho:** …
- **CP cubiertos:** CP-RFxx-01, …
- **Decisiones:** … (ADR nueva si aplica)
- **Pendiente:** …
```

---

### 2026-10-10 · RF34 · Revisión del documento de roles
- **Autor:** IA (Claude Code), a pedido del equipo
- **Hecho:**
  - Contrastado *Roles y permisos.pdf* con el vault.
  - Nuevo [[RF34]] (validación de actas y cierre departamental), OP#513, rama `calificaciones-rf34-actas`.
  - Modelo: `grade_sheets`, `department_closures`, `is_anonymous`, `grade_items.unit_id`, clave por asignatura.
  - Matriz RBAC con 4 permisos nuevos y la tabla de equivalencias con el documento.
  - 166 casos de prueba.
- **Decisiones:** [[ADR-032 Ajustes por el documento de roles]]: Soporte sin matrícula, diagnóstico QR de solo lectura, calificación anónima en el alcance, boleta por unidad, clave por asignatura, roles seguros.
- **Pendiente:** informar al equipo de roles las diferencias que quedan (token de 10 s, Meet por reporte, mesa de ayuda solo para teléfonos, sin coordenadas GPS).

### 2026-10-10 · — · Modelo de datos v2 (revisión del diseño de @Alex)
- **Autor:** IA (Claude Code), a pedido del equipo
- **Hecho:**
  - Revisado el documento «Diseño de Base de Datos – Sistema de Gestión Académica» de @Alex (170 páginas, 84 tablas).
  - Reescrito el [[Modelo entidad-relación]] en inglés.
  - Actualizados RF04, RF05, RF07, RF09, RF17, RF19, RF20, RF22, RF29, RNF02, la Matriz RBAC, los roles, 8 flujos, los manuales, la arquitectura, las pruebas y las directrices de IA.
  - Casos de prueba: de 137 a 148.
  - `phpunit.xml` apunta a PostgreSQL `lms_test` (creada por `scripts/postgres-init.sql`).
- **Decisiones:** ADR-027 a ADR-031; quedan reemplazadas ADR-002, ADR-004 y ADR-022.
- **No adoptado del diseño de @Alex:** contraseñas y recuperación, evidencias virtuales ponderadas, mesa de ayuda y equipos por sección (contradicen ADR vigentes).
- **Pendiente:** confirmar los parámetros de `system_settings` con el reglamento; recrear el volumen de PostgreSQL local para que se cree `lms_test`.

### 2026-10-10 · — · Plan cargado en OpenProject y ramas por RF
- **Autor:** IA (Claude Code), a pedido del equipo
- **Hecho:**
  - Revisado OpenProject: solo tenía las fases académicas 1–3.
  - Cargada la «Fase 4: Desarrollo del sistema» (OP#356): 157 paquetes, versiones H0–H4 y 66 dependencias. La carga es idempotente.
  - 33 ramas desde `test` con el formato `<modulo>-rfxx-<corto>`, más `base-h0-tecnica`.
  - Propiedades `rama` y `op` en cada RF.
- **Decisiones:** convención de ramas `<modulo>-rfxx-<corto>`, que reemplaza a `feature/RFxx-op<ID>`.
- **Pendiente:** crear en OpenProject los campos RF, Módulo y Equipo (opcional); revocar la API key temporal.

### 2026-10-10 · — · Livewire 4, estructura de módulos y primer commit
- **Autor:** IA (Claude Code), a pedido del equipo
- **Hecho:**
  - Livewire **4.4** (ADR-015 actualizada).
  - Estructura de los 9 módulos en `app/Modules`, con `Events`, `Listeners` y `Notifications` en cada uno, más carpetas de vistas, pruebas, soporte y ayuda, todas con `.gitkeep`.
  - Primer commit en `main`.
- **Decisiones:** Livewire 4 en lugar de 3.
- **Pendiente:** `bun install && bun run build`; rama `test`; repositorio remoto.

### 2026-10-10 · — · Repositorio creado y vault en docs/
- **Autor:** IA (Claude Code), a pedido del equipo
- **Hecho:**
  - Repositorio `~/Github/lms-ues` con Laravel 12 y la plataforma fijada a PHP 8.4.
  - Paquetes: Livewire **3.8** (fijado por ADR-015), Horizon, Reverb, predis, Pest 3 y Boost 2.10, con sus configuraciones publicadas.
  - Plantilla aplicada en la raíz y scripts de Composer fusionados.
  - Boost configurado para Claude Code, Codex, Copilot, Cursor y Antigravity. Las directrices van en `AGENTS.md`; `CLAUDE.md` lo importa.
  - Vault movido a `docs/` y `plantilla-repo` eliminada.
  - Pest (2 pruebas) y Pint en verde.
- **Decisiones:** Boost usa `AGENTS.md` para todas las herramientas (`config/boost.php`).
- **Pendiente:**
  - `bun install` y `bun run build`: no se pudieron correr (sin acceso al registro de npm desde la sesión).
  - Confirmar Livewire 3 frente a 4 (Composer propuso la 4.4).
  - Primer commit y repositorio remoto en GitHub.
  - Rama `test`.

### 2026-10-10 · — · Entorno y directrices de IA
- **Autor:** IA (Claude Code), a pedido del equipo
- **Hecho:** setup estándar para Linux y Windows, plantilla del repositorio, directrices de IA en modo orquesta con Laravel Boost.
- **Decisiones:** [[ADR-023 Entorno de desarrollo estandarizado]], [[ADR-024 IA con Laravel Boost y modo orquesta]].
- **Pendiente:** crear el repositorio, copiar la plantilla y el vault en `docs/`; plan de desarrollo hacia el 25/11.
