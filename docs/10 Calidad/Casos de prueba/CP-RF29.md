---
tipo: prueba
rf: "[[RF29]]"
nombre: Auto-matriculación con clave
prioridad: Media-Alta
nivel: feature
casos: 7
estado: pendiente
---

# CP-RF29 · Auto-matriculación con clave

Casos derivados de los criterios de aceptación de [[RF29]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF29-01 | **Dado** una clave válida de una asignatura de su carrera y ciclo, **cuando** el estudiante la ingresa, **entonces** ve las secciones abiertas con cupo y sin choque de horario, elige una y queda matriculado con notificación. | automatizado |
| CP-RF29-02 | **Dado** que ninguna sección tiene cupo o todas chocan con su horario, **entonces** se le informa y no se matricula. | automatizado |
| CP-RF29-03 | **Dado** una asignatura de otra carrera o ciclo, **entonces** no se acepta su clave. | pendiente |
| CP-RF29-04 | **Dado** una sección llena, **entonces** se rechaza aunque la clave sea correcta ([[RF09]]). | automatizado |
| CP-RF29-05 | **Dado** 5 intentos fallidos seguidos, **entonces** se bloquea por 15 minutos. | pasa |
| CP-RF29-06 | **Dado** el Coordinador, **cuando** cambia o desactiva la clave, **entonces** la anterior deja de funcionar. | automatizado |
| CP-RF29-07 | **Dado** las claves por asignatura, **cuando** se busca por código o nombre, **entonces** quedan solo las que coinciden, con aviso si no hay ninguna, y «Limpiar filtros» devuelve la lista. | pasa |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF29-01 …')`.
