---
tipo: prueba
rf: "[[RF09]]"
nombre: Gestión de matrícula en grupos
prioridad: Media-Alta
nivel: feature
casos: 5
estado: pendiente
---

# CP-RF09 · Gestión de matrícula en grupos

Casos derivados de los criterios de aceptación de [[RF09]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF09-01 | **Dado** un grupo lleno, **cuando** se intenta matricular, **entonces** se rechaza. | pendiente |
| CP-RF09-02 | **Dado** un estudiante, **cuando** solicita un cambio de grupo con justificación dentro de las **3 primeras semanas**, **entonces** la solicitud va al Coordinador; fuera de plazo se rechaza. | pendiente |
| CP-RF09-03 | **Dado** el Coordinador, **cuando** aprueba el cambio, **entonces** el estudiante pasa a la nueva sección conservando entregas y notas, y queda en el historial y en la auditoría. | pendiente |
| CP-RF09-04 | **Dado** dos inscripciones simultáneas al último cupo, **entonces** solo una se acepta. | pendiente |
| CP-RF09-05 | **Dado** una matrícula o un cambio, **entonces** el estudiante recibe una notificación ([[RF23]]). | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF09-01 …')`.
