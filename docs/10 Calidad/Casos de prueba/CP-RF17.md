---
tipo: prueba
rf: "[[RF17]]"
nombre: Gestión de calificaciones y progreso académico
prioridad: Alta
nivel: feature
casos: 6
estado: pendiente
---

# CP-RF17 · Gestión de calificaciones y progreso académico

Casos derivados de los criterios de aceptación de [[RF17]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF17-01 | **Dado** ponderaciones que no suman 100 %, **cuando** se guardan, **entonces** se rechazan. | pendiente |
| CP-RF17-02 | **Dado** todas las notas de un estudiante, **entonces** la nota final se calcula según la ponderación y el redondeo institucional. | pendiente |
| CP-RF17-03 | **Dado** un estudiante por debajo del mínimo, **entonces** aparece como «en riesgo» en el panel del docente. | pendiente |
| CP-RF17-04 | **Dado** un cambio de nota publicada, **entonces** queda en la auditoría con el valor anterior y el nuevo. | pendiente |
| CP-RF17-05 | **Dado** un período **cerrado**, **cuando** el docente intenta cambiar una nota, **entonces** se rechaza; solo el Coordinador de la carrera puede corregirla, con motivo obligatorio y registro en la auditoría. | pendiente |
| CP-RF17-06 | **Dado** el libro de calificaciones, **entonces** se exporta a Excel o PDF. | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF17-01 …')`.
