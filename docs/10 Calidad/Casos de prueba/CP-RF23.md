---
tipo: prueba
rf: "[[RF23]]"
nombre: Notificaciones y comunicación centralizada
prioridad: Media
nivel: feature
casos: 3
estado: pendiente
---

# CP-RF23 · Notificaciones y comunicación centralizada

Casos derivados de los criterios de aceptación de [[RF23]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF23-01 | **Dado** un evento, **entonces** la notificación en la plataforma llega en menos de 30 s y el correo en menos de 5 min ([[RNF12]]). | pendiente |
| CP-RF23-02 | **Dado** que un usuario desactivó el correo para un tipo de evento, **entonces** solo lo recibe en la plataforma. | pendiente |
| CP-RF23-03 | **Dado** varios avisos del mismo tipo en poco tiempo, **entonces** se agrupan en uno. | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF23-01 …')`.
