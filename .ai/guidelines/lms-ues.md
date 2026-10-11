# LMS UES FMO: contexto del proyecto

## Qué es
Plataforma LMS para Ingeniería de Sistemas Informáticos de la UES FMO. Es un monolito **Laravel 12 + Livewire 4 + PHP 8.4**, **sin API pública**, con PostgreSQL 17, Redis 7 + Horizon y Reverb. La interfaz está en español y trata al usuario de **usted**.

## Fuente de verdad: el vault de documentación
La documentación vive en el vault de Obsidian en `docs/`. Antes de implementar o cambiar algo, **léelo**:
- Requisitos: `docs/03 Requisitos/Funcionales/RFxx.md`, con sus criterios de aceptación Dado/Cuando/Entonces.
- Decisiones: `docs/09 Decisiones/ADR-*.md`. **No contradigas una ADR aceptada**; si hace falta, propón una ADR nueva.
- Permisos: `docs/04 Roles/Matriz RBAC.md`.
- Datos: `docs/07 Datos/Modelo entidad-relación.md`.
- Flujos: `docs/08 Flujos/`.
- Calidad: `docs/10 Calidad/Definition of Done.md` y `docs/10 Calidad/Casos de prueba/CP-RFxx.md`.

## Decisiones clave (resumen; el detalle está en las ADR)
- Inicio de sesión **solo con Google `@ues.edu.sv`**, validando `hd` en el servidor; sin autorregistro. Hay una cuenta de emergencia con 2FA (ADR-007).
- QR de asistencia vigente **15 min** + GPS dentro del área + dispositivo WebAuthn (ADR-002).
- Asistencia virtual: el **docente sube el reporte de Meet**; Presente si es ≥ 70 % de la duración programada (ADR-003).
- La auditoría la ven el Administrador y el Jefe; es **inmutable** (ADR-004).
- Entregas tardías configurables por tarea (ADR-008); 4 tipos de pregunta, con ensayo (ADR-009).
- Notificaciones con Reverb, más polling de respaldo (ADR-010).
- Nota final: 6.0 mínima, 1 decimal, mitad hacia arriba (provisional y configurable).

## Convenciones de código
- Módulos de dominio en `app/Modules/<Modulo>/{Models,Services,Livewire,Jobs,Events,Listeners,Notifications}` (ADR-017). Módulos: Identidad, Academica, Contenidos, Evaluaciones, Calificaciones, Asistencia, Comunicacion, Reportes, Auditoria.
- Eventos de dominio en `Events/` del módulo que los emite; otros módulos los escuchan desde sus `Listeners/`. Las notificaciones (`Notifications/`) se envían por los canales database, broadcast y mail, en la cola `notificaciones`.
- La lógica de negocio va en **Services**. Livewire solo orquesta.
- **Componentes Livewire de clase + vista**, nunca de un solo archivo (SFC/MFC) ni con prefijo ⚡. La clase va en `app/Modules/<Modulo>/Livewire/` y la vista en `resources/views/modules/<modulo>/`; se registran en el ServiceProvider del módulo.
- **Validación:** el formato se valida **dentro de la clase del componente** (`#[Validate]` / `$this->validate()`); las reglas de negocio, en el Service. **No crees Form Requests ni controladores de API**: no hay API (RNF09).
- **Autorización sin Policies** (ADR-026): **no crees Policies ni Gates**. Única excepción existente: el Gate `viewHorizon` en `App\Providers\HorizonServiceProvider`, para el panel de Horizon; no agregues otros.
  - La ruta o el componente se protege con el middleware `permission:<permiso>` de spatie.
  - El Service exige el permiso y filtra por alcance con `App\Support\Alcance`: G global, D departamento, C carrera, S sus secciones, M sus matrículas, P lo propio.
  - Sin permiso, el Service lanza `AuthorizationException` (403).
- Base de datos (ADR-022):
  - Tablas y columnas en **español snake_case**. PK `bigint`, más `ulid` en las entidades expuestas en URL.
  - Fechas `timestamptz` en UTC.
  - Soft delete **solo** en `unidades` y `recursos`.
- Permisos con `spatie/laravel-permission`, con los nombres exactos de la Matriz RBAC (p. ej. `asistencia.sesion.abrir`).
- Todo cambio en una entidad crítica se audita (`owen-it/laravel-auditing`).
- Llamadas a Google y trabajo pesado **en cola**, en la cola correcta: `notificaciones`, `default`, `google`, `importaciones` o `reportes`. Los jobs deben ser idempotentes.
- Textos de la interfaz en español con `__()`. Sin `env()` fuera de `config/`.

## Pruebas y calidad
- **Pest**. Cada criterio de aceptación tiene una prueba con su ID: `it('CP-RF20-03 rechaza fuera del área', ...)`.
- `composer check` debe pasar: Pint, Larastan nivel 5 y cobertura ≥ 70 %.
- Las pruebas usan SQLite en memoria: no dependas de SQL propio de PostgreSQL sin una prueba alternativa.
- Ramas: `<modulo>-rfxx-<corto>` (propiedad `rama` del RF; p. ej. `asistencia-rf20-qr`), creada desde `test` → PR a `test` → PR a `main`. Nunca hagas push a `main` ni a `test`.

## Gestión del trabajo: OpenProject
- **OpenProject** registra tareas, estados, defectos y avance. **No uses GitHub Issues.**
- Cada RF es un Feature con tareas Back, Front y Test. Ubica el `OP#<ID>` correspondiente antes de empezar; si no lo encuentras, pregúntalo.
- Commits y título del PR incluyen `OP#<ID>`.
- Herramienta: `python scripts/openproject.py estado|comentar|bug …` (variables `OP_URL`, `OP_TOKEN` y `OP_PROYECTO` en el entorno; **nunca** escribas el token en archivos).

## Entorno
- Linux o WSL: `composer dev` (Horizon). Windows nativo: `composer dev:win` (`queue:listen`, sin Horizon ni Pail).
- Después de cambiar jobs en Linux: `php artisan horizon:terminate`.
