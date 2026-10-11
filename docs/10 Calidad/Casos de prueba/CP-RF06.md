---
tipo: prueba
rf: "[[RF06]]"
nombre: Gestión de períodos académicos
prioridad: Alta
nivel: feature
casos: 4
estado: pendiente
---

# CP-RF06 · Gestión de períodos académicos

Casos derivados de los criterios de aceptación de [[RF06]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF06-01 | **Dado** un período activo, **cuando** se intenta activar otro, **entonces** se rechaza: solo puede haber un período activo. | pendiente |
| CP-RF06-02 | **Dado** un período, **cuando** se cierra o se reabre, **entonces** solo lo puede hacer un rol con permiso y el cambio queda en la auditoría. | pendiente |
| CP-RF06-03 | **Dado** el calendario de evaluaciones, **cuando** se sincroniza, **entonces** los usuarios involucrados reciben el evento en Google Calendar. | pendiente |
| CP-RF06-04 | **Dado** un período cerrado, **entonces** se puede consultar y exportar a Excel o PDF. | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF06-01 …')`.
