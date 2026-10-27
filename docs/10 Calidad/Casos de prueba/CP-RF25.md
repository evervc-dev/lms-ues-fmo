---
tipo: prueba
rf: "[[RF25]]"
nombre: Reportes y exportación de datos
prioridad: Media
nivel: feature
casos: 3
estado: automatizado
---

# CP-RF25 · Reportes y exportación de datos

Casos derivados de los criterios de aceptación de [[RF25]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF25-01 | **Dado** un docente, **cuando** genera un reporte, **entonces** solo incluye sus secciones. | automatizado |
| CP-RF25-02 | **Dado** un reporte programado, **entonces** se genera en segundo plano y se envía por correo. | automatizado |
| CP-RF25-03 | **Dado** un reporte, **cuando** se exporta, **entonces** sale en Excel, PDF y CSV, respetando el alcance de quien lo pide ([[ADR-049 Exportación a Excel y PDF]]). | pasa |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF25-01 …')`.
