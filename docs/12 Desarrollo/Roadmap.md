---
tipo: desarrollo
estado: en-curso
corte: 2026-10-10
commit: af5811b
---

# Roadmap

Qué se entrega en cada hito y cuánto avance lleva cada módulo **en documentación y en código**. La tabla [[#Doc vs. código]] es la fuente del tablero **[Avance LMS UES](https://claude.ai/artifact/1QNY5M8X5WMjDYvNDDno98)**. El plan completo, con equipos, dependencias y riesgos, está en [[00 Plan de desarrollo]]; el trabajo diario se registra en [[OpenProject]].

## Hitos
| Hito | Fechas | Estado al 10/10 | Entrega |
|---|---|---|---|
| **H0 Base** | 12–16/10 | Próximo (empieza en 2 días) | Base técnica completa, migraciones núcleo, roles sembrados, CI; RF01, RF03 |
| **H1 Núcleo** | 19–30/10 | Pendiente | RF04, RF05, RF06, RF07, RF08, RF11, RF15, RF16, RF19, RF23, RF26, RF27, RF28 |
| **H2 Flujos** | 3–11/11 | Pendiente | RF09, RF12, RF13, RF14, RF17, RF20, RF24, RF29, RF30, RF32 |
| **H3 Integración** | 12–17/11 | Pendiente | RF10, RF18, RF21, RF22, RF25, RF31, RF33, RF34 |
| **Congelado** | 18/11 | — | Solo correcciones desde aquí |
| **H4 Estabilización** | 18–24/11 | Pendiente | Regresión, k6, pruebas con docentes, capturas de los manuales |
| **Entrega** | **25/11** | — | `test` → `main` |

```mermaid
timeline
  title LMS UES · 2026
  Octubre : 10/10 Documentación y repositorio : 12–16 H0 Base : 19–30 H1 Núcleo
  Noviembre : 3–11 H2 Flujos : 12–17 H3 Integración : 18 Congelado : 18–24 H4 Estabilización : 25 Entrega
```

## Doc vs. código
**Corte: 10/10/2026 · commit `af5811b` (rama `test`).**

| N.º | Módulo | Equipo | RF | CP | Peso | Doc. | Código | Hecho | Falta |
|---|---|---|---|---|---|---|---|---|---|
| M0 | Base técnica | E1 + E2 | — | — | 3 | 83 % | 63 % | Laravel 12, Livewire 4 (clase + vista), Horizon, Reverb, predis, Pest, spatie/permission y Boost para 5 IA (MCP verificado); 9 módulos con su estructura; prueba arch (sin Policies); entorno estándar; GitHub y OpenProject cargados; **migraciones del modelo v2 completas y adaptativas** (SQLite/PostgreSQL), `DbContext`, `DbError`, `User` + factory; **seeders completos** (roles y permisos de la Matriz RBAC, estructura institucional y demo realista); **layouts, menú unificado y componentes UI** (ADR-034) e **inicio de sesión de desarrollo** | Factories del resto de modelos, `Support/Alcance`, CI en GitHub Actions (matriz SQLite/PostgreSQL). Doc.: hosting y archivos (ADR-020) |
| M1 | [[Identidad y acceso]] | E1 | RF01, RF03, RF04, RF27 | 22 | 4,5 | 83 % | 0 % | Carpetas del módulo, ramas y Features en OpenProject | Todo el código. Doc.: 2 puntos abiertos de la Matriz RBAC; cliente OAuth con TI |
| M2 | [[Gestión académica]] | E2 | RF06–RF10, RF29 | 30 | 6 | 83 % | 0 % | Carpetas, ramas y Features | Todo el código. Doc.: fórmula de proyección (RF10), calendario de evaluaciones, prioridad de RF29 |
| M3 | [[Contenidos]] | E3 | RF11–RF14 | 15 | 3 | 83 % | 0 % | Carpetas, ramas y Features | Todo el código. Doc.: falta un flujo propio (subida, papelera, .zip) |
| M4 | [[Actividades y evaluaciones]] | E4 | RF15, RF16 | 12 | 2,5 | 100 % | 0 % | Carpetas, ramas y Features | Todo el código |
| M5 | [[Calificaciones y progreso]] | E4 | RF17, RF18, RF34 | 23 | 4,5 | 83 % | 0 % | Carpetas, ramas y Features | Todo el código. Doc.: reglamento académico (nota mínima, redondeo, cómputos) |
| M6 | [[Asistencia]] | E5 | RF19–RF22, RF26, RF28, RF32 | 39 | 8 | 83 % | 0 % | Carpetas, ramas y Features | Todo el código. Doc.: confirmar el reporte de Meet en el Workspace de la UES y sus columnas |
| M7 | [[Comunicación y notificaciones]] | E3 | RF23, RF30, RF31 | 11 | 2 | 67 % | 0 % | Carpetas, ramas y Features | Todo el código. Doc.: falta un flujo de notificaciones y foros; prioridades de RF30 y RF31 |
| M8 | [[Dashboards y reportes]] | E1 + E2 | RF24, RF25, RF33 | 9 | 2 | 58 % | 0 % | Carpetas, ramas y Features | Todo el código. Doc.: falta un flujo, el manual está parcial, la fórmula de los KPIs y la prioridad de RF33 |
| M9 | [[Auditoría]] | E1 | RF05 | 5 | 1 | 67 % | 0 % | Carpetas, ramas y Features | Todo el código. Doc.: falta un flujo; retención por definir |

**Ponderados al corte:** documentación **81,5 %** · código **5,1 %** (Σ pesos = 36,5; 166 casos de prueba).

## Cómo se calcula
- **Peso:** los casos de prueba del módulo ÷ 5, redondeado a 0,5. Mide cuánto hay que construir. La base técnica pesa 3 por sus 8 tareas habilitantes.
- **Documentación:** 6 criterios por módulo, cada uno vale 1/6:
  1. RF con criterios de aceptación;
  2. casos de prueba (CP);
  3. al menos un flujo en `08 Flujos/`;
  4. su sección en el diagrama ER;
  5. tareas en el manual de usuario;
  6. **sin decisiones ni insumos pendientes**.
- **Código:** el porcentaje de casos CP del módulo que están **automatizados y pasan** en `test` (estado `pasa` en `10 Calidad/Casos de prueba`). En la base técnica, el porcentaje de sus 8 tareas cerradas en OpenProject.
- **Ponderado** = Σ (avance × peso) ÷ Σ pesos.

## Cómo se actualiza
1. Cada **viernes**, y al cerrar cada hito, el líder técnico (o la IA a pedido) actualiza la tabla con un nuevo corte: fecha y commit de `test`.
2. El avance de código se cuenta con los CP en `pasa`, que se marcan al automatizar ([[Directrices de IA]]).
3. Se agrega una fila al historial y se republica el [tablero](https://claude.ai/artifact/1QNY5M8X5WMjDYvNDDno98) con los mismos datos.

## Historial de cortes
| Fecha | Commit | Doc. | Código | Nota |
|---|---|---|---|---|
| 10/10/2026 | `af5811b` | 80,9 % | 2,5 % | Línea base: documentación completa en primera versión, repositorio creado, plan en OpenProject |
| 10/10/2026 | (sin commit) | 81,0 % | 2,3 % | Modelo de datos v2 (diseño de @Alex), ADR-027 a ADR-031; 148 CP; los pesos se recalcularon |
| 10/10/2026 | (sin commit) | 81,5 % | 2,1 % | Revisión del documento de roles (ADR-032): nuevo RF34 (actas), 166 CP |
| 11/10/2026 | (sin commit) | 81,5 % | 3,3 % | Migraciones adaptativas del modelo v2 (ADR-033), probadas en SQLite y PostgreSQL |
| 11/10/2026 | `390f7bf` | 81,5 % | 4,1 % | Seeders: roles y permisos, estructura institucional y demo realista |
| 11/10/2026 | (sin commit) | 81,5 % | 5,1 % | Layouts, menú unificado, componentes UI e inicio de sesión de desarrollo (OP#370, OP#374) |
