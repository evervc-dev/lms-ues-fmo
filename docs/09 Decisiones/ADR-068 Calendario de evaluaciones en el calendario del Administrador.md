---
tipo: adr
id: ADR-068
estado: pendiente
fecha: 2026-11-01
afecta: ["[[RF06]]", "[[Integraciones con Google]]", "[[ADR-018 Calendar con OAuth del docente]]", "[[Modelo entidad-relación]]"]
fuentes: ["Decisión del usuario del 01/11/2026", "[[ADR-018 Calendar con OAuth del docente]] (pendiente menor)"]
---

# ADR-068 · ¿En qué calendario va el calendario de evaluaciones del período?

> [!info] Pendiente de aceptar por el equipo. **Implementada** el 01/11/2026 por decisión del usuario, en la rama `academica-rf06-calendario`.

## Contexto
[[RF06]] pide que, al sincronizar el calendario de evaluaciones, «los usuarios involucrados reciben el evento en Google Calendar». [[ADR-018 Calendar con OAuth del docente]] dejó abierto en qué calendario. El ER ya tenía `google_sync_refs` con UNIQUE `(entity_type, entity_id, provider)`: **un** evento de Google por fecha del período.

## Opciones
- **A. En el calendario del Administrador que sincroniza**, con su OAuth (el mismo mecanismo de ADR-018), invitando a los involucrados.
- **B. Un enlace `.ics` de suscripción** del período, que cada usuario agrega a su Google Calendar.
- **C. En el calendario de cada docente**, con sus estudiantes. Contradice el UNIQUE de `google_sync_refs`.
- **D. Fuera del 1.0.**

## Decisión
**A.**
- El Administrador define las fechas en el Detalle del período (`period_calendar_events`) y pulsa «Sincronizar con Google Calendar».
- Cada fecha es un evento en su calendario principal: con hora de fin, un evento con horario; sin ella, de todo el día.
- **Involucrados:** los docentes con una asignación vigente en las secciones del período y los estudiantes con matrícula activa, solo cuentas activas @ues.edu.sv.
- La lista de invitados va **oculta** (`guestsCanSeeOtherGuests = false`): son cientos de correos de estudiantes.
- Sincronizar de nuevo actualiza (`events.patch`); si el evento ya no existe en Google, se crea otro. Eliminar la fecha borra el evento (`events.delete`). Google avisa a los invitados (`sendUpdates=all`).
- Para conectar su calendario, el Administrador usa la misma página que el docente (Mi perfil › Google Calendar), que ahora también abre `periodos.gestionar`.

## Consecuencias
- No hace falta otra autorización de TI: es la misma que la de [[RF21]].
- `google_sync_refs` no guarda quién creó el evento. Para borrarlo se prueba primero con quien elimina la fecha y después con los demás Administradores conectados.
- **Riesgo:** Google limita la cantidad de invitados por evento. En un período con muchos estudiantes, el evento puede fallar; queda como «Falló» con el motivo, y habría que pasar a la opción B.
- Cada sincronización envía correo a todos los invitados.
