---
tipo: prueba
rf: "[[RF29]]"
nombre: Auto-matriculación con clave
prioridad: Media-Alta
nivel: feature
casos: 5
estado: pendiente
---

# CP-RF29 · Auto-matriculación con clave

Casos derivados de los criterios de aceptación de [[RF29]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF29-01 | **Dado** una clave válida de una sección de su carrera y ciclo, **cuando** el estudiante la ingresa, **entonces** queda matriculado y recibe una notificación. | pendiente |
| CP-RF29-02 | **Dado** una sección de otra carrera o ciclo, **entonces** no aparece ni se acepta su clave. | pendiente |
| CP-RF29-03 | **Dado** una sección llena, **entonces** se rechaza aunque la clave sea correcta ([[RF09]]). | pendiente |
| CP-RF29-04 | **Dado** 5 intentos fallidos seguidos, **entonces** se bloquea por 15 minutos. | pendiente |
| CP-RF29-05 | **Dado** el Coordinador, **cuando** cambia o desactiva la clave, **entonces** la anterior deja de funcionar. | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF29-01 …')`.
