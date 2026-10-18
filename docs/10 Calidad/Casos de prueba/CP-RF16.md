---
tipo: prueba
rf: "[[RF16]]"
nombre: Evaluaciones y cuestionarios en línea
prioridad: Media
nivel: browser + feature
casos: 5
estado: pendiente
---

# CP-RF16 · Evaluaciones y cuestionarios en línea

Casos derivados de los criterios de aceptación de [[RF16]]. Nivel: **browser + feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF16-01 | **Dado** un banco de 50 preguntas y un cuestionario de 10, **cuando** cada estudiante lo inicia, **entonces** recibe 10 preguntas al azar. | pendiente |
| CP-RF16-02 | **Dado** el tiempo límite, **cuando** se agota, **entonces** el intento se envía automáticamente con lo guardado. | pendiente |
| CP-RF16-03 | **Dado** una pérdida de conexión, **cuando** el estudiante vuelve, **entonces** recupera sus respuestas, que se guardan cada 30 s ([[RNF10]]). | pendiente |
| CP-RF16-04 | **Dado** una pregunta de opción múltiple incorrecta, **cuando** se publica la revisión, **entonces** se muestra la justificación de la respuesta correcta. La revisión se publica sola 10 minutos después del cierre ([[ADR-040 Solicitud de revisión de calificaciones]]). | pasa |
| CP-RF16-05 | **Dado** un cuestionario cerrado, **entonces** el docente ve el porcentaje de aciertos por pregunta. | pasa |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF16-01 …')`.
