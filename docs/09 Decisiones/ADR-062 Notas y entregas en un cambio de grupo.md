---
tipo: adr
id: ADR-062
estado: pendiente
fecha: 2026-10-31
afecta: ["[[RF09]]", "[[RF17]]", "[[RF18]]", "[[RF34]]", "[[Modelo entidad-relación]]", "[[Flujo Cálculo de nota final]]"]
fuentes: ["Decisión del usuario (31/10/2026)", "Revisión del código del 31/10/2026 (CP-RF09-08)"]
---

# ADR-062 · ¿Qué pasa con las notas y las entregas cuando se aprueba un cambio de grupo?

> [!warning] Pendiente de aceptar

## Contexto
CP-RF09-08 de [[RF09]] pide que, al aprobar el cambio de grupo, «el estudiante pase a la nueva sección **conservando entregas y notas**». El código no lo cumple y lo dice: `MatriculaService::aprobarCambio()` lleva escrito *«Pendiente (RF09): las entregas y notas quedan en la matrícula anterior; falta definir cómo se trasladan a la nueva»*.

Hoy `aprobarCambio()` deja la matrícula de origen en `transferred`, crea la nueva con `enrolled_via = 'group_change'` y las enlaza con `enrollments.transferred_to_id`. Todo lo académico cuelga de `enrollment_id`, no del estudiante: `grades`, `submissions`, `attendance_records`, `resource_progress`, `resource_access_logs`, `academic_alerts`, `team_members` y `enrollment_results`.

El dato que decide la cuestión está en las migraciones: `grades`, `submissions` y `attendance_records` tienen una **clave foránea compuesta** `(enrollment_id, section_id)` → `enrollments (id, section_id)` ([[ADR-027 Base de datos híbrida]]). Mover una de esas filas a la matrícula nueva obliga a cambiarle también `section_id`, es decir, a afirmar que la nota o la asistencia ocurrió en una sección donde no ocurrió. En asistencia es directamente falso: `attendance_records` cuelga de `attendance_sessions`, que son sesiones de la sección anterior.

## Decisión
*Decidida por el usuario el 31/10/2026: leer la cadena, sin mover filas.*

1. **No se mueve ni se copia ninguna fila.** El cambio de grupo no reescribe `grades`, `submissions`, `attendance_records` ni el progreso. La matrícula de origen conserva su historia completa.
2. **La cadena `transferred_to_id` es la fuente.** Lo que necesite la historia académica completa del estudiante en una asignatura y período recorre la cadena de matrículas hacia atrás desde la activa. La cadena ya existe y está poblada; no hace falta migración.
3. **Alcance de la lectura por cadena:**
   - **Notas y boleta** ([[RF17]], [[Flujo Cálculo de nota final]]): el libro de la sección nueva y la boleta del estudiante toman las notas de toda la cadena. Si una misma `grade_item` aparece en dos matrículas de la cadena, **manda la de la matrícula más reciente**.
   - **Entregas** ([[RF15]]): el docente de la sección nueva ve las entregas anteriores como solo lectura, identificadas con su sección de origen.
   - **Progreso** ([[RF18]]): el avance por unidad suma la cadena.
   - **Asistencia** ([[RF19]], [[RF22]]): **no** se suma la cadena. El porcentaje se calcula sobre las sesiones de cada sección, porque las de la anterior ya no le corresponden. El cambio de grupo no perjudica ni favorece la asistencia.
4. **`enrollment_results` se escribe en la matrícula activa**, la última de la cadena, que es la que se congela al cerrar el período ([[RF34]]).
5. **El acta** la publica el docente de la sección nueva, con la nota calculada sobre la cadena.

## Consecuencias
- Nada que ya esté auditado se reescribe: se respeta la inmutabilidad de [[ADR-027 Base de datos híbrida]] y no hay que relajar la clave foránea compuesta.
- El costo se traslada a la **lectura**: `CalificacionService` y `ProgresoService` tienen que resolver la cadena, no una sola `enrollment_id`. Es el trabajo que CP-RF09-08 deja pendiente, y es de [[RF17]] y [[RF18]], no de [[RF09]].
- Mientras la lectura por cadena no exista, el estudiante que cambia de grupo **ve su libro de notas vacío** en la sección nueva. Es el comportamiento de hoy y conviene decirlo en la pantalla.
- CP-RF09-08 deja de ser «falta la prueba» y pasa a ser una función pendiente, con esta decisión ya tomada.
- La asistencia partida en dos secciones puede extrañar a quien revise un caso concreto; queda explicado aquí y en [[RF09]].
