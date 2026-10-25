---
tipo: prueba
rf: "[[RF26]]"
nombre: Configuración de áreas de asistencia
prioridad: Alta
nivel: feature
casos: 2
estado: pendiente
---

# CP-RF26 · Configuración de áreas de asistencia

Casos derivados de los criterios de aceptación de [[RF26]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF26-01 | **Dado** el Administrador, **cuando** define un área por centro y radio o por polígono, **entonces** queda disponible para las sesiones de asistencia. | pendiente |
| CP-RF26-02 | **Dado** una ubicación fuera del área, **entonces** el registro se rechaza ([[RF20]]). | automatizado |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF26-01 …')`.
