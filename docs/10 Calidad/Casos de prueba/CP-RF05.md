---
tipo: prueba
rf: "[[RF05]]"
nombre: Auditoría y trazabilidad de acciones
prioridad: Alta
nivel: feature
casos: 4
estado: pendiente
---

# CP-RF05 · Auditoría y trazabilidad de acciones

Casos derivados de los criterios de aceptación de [[RF05]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF05-01 | **Dado** un cambio de nota, corrección de asistencia, modificación de período, asignación docente o gestión de usuarios, **entonces** se crea un registro con usuario, fecha, hora, IP, acción, entidad, valor anterior y valor nuevo. | pendiente |
| CP-RF05-02 | **Dado** el Administrador o el Jefe, **cuando** consulta la auditoría, **entonces** puede filtrar por usuario, fecha, tipo de acción y entidad, y exportar el resultado. | pendiente |
| CP-RF05-03 | **Dado** cualquier otro rol, **cuando** intenta abrir la auditoría, **entonces** se rechaza. | pendiente |
| CP-RF05-04 | **Dado** un registro de auditoría, **entonces** nadie puede editarlo ni eliminarlo, tampoco el Administrador ([[RNF02]]). | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF05-01 …')`.
