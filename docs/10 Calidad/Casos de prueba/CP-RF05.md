---
tipo: prueba
rf: "[[RF05]]"
nombre: Auditoría y trazabilidad de acciones
prioridad: Alta
nivel: feature
casos: 5
estado: automatizado
---

# CP-RF05 · Auditoría y trazabilidad de acciones

Casos derivados de los criterios de aceptación de [[RF05]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF05-01 | **Dado** un cambio de nota, corrección de asistencia, modificación de período, asignación docente o gestión de usuarios, **entonces** se crea un registro con usuario, fecha, hora, IP, acción, entidad, valor anterior y valor nuevo. | automatizado |
| CP-RF05-02 | **Dado** el Administrador, **cuando** consulta la auditoría, **entonces** ve todos los eventos y puede filtrar por usuario, fecha, tipo de acción y entidad, y exportar. | pasa |
| CP-RF05-03 | **Dado** el Jefe de Departamento, **cuando** consulta la auditoría, **entonces** solo ve los eventos de su departamento, aunque intente filtrar por otro (RLS). | automatizado |
| CP-RF05-04 | **Dado** cualquier otro rol, **cuando** intenta abrir la auditoría, **entonces** se rechaza. | automatizado |
| CP-RF05-05 | **Dado** un registro de auditoría, **entonces** nadie puede editarlo ni eliminarlo, tampoco el Administrador ([[RNF02]]). | automatizado |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF05-01 …')`.
