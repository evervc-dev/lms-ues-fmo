---
tipo: prueba
rf: "[[RF20]]"
nombre: Generación y validación de código QR para asistencia
prioridad: Alta
nivel: browser + feature
casos: 8
estado: pendiente
---

# CP-RF20 · Generación y validación de código QR para asistencia

Casos derivados de los criterios de aceptación de [[RF20]]. Nivel: **browser + feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF20-01 | **Dado** un QR con más de 15 minutos, **cuando** se escanea, **entonces** se rechaza con «Código vencido». | pendiente |
| CP-RF20-02 | **Dado** un estudiante que ya registró asistencia en la sesión, **cuando** escanea de nuevo, **entonces** se rechaza. | pendiente |
| CP-RF20-03 | **Dado** que el navegador no entrega la ubicación (permiso negado), **entonces** se rechaza e indica activar el GPS o pedir un código temporal ([[RF28]]). | pendiente |
| CP-RF20-04 | **Dado** una ubicación fuera del área autorizada, **entonces** se rechaza con «Fuera del área de asistencia». | pendiente |
| CP-RF20-05 | **Dado** un dispositivo que no es el autorizado o una firma WebAuthn inválida, **entonces** se rechaza. | pendiente |
| CP-RF20-06 | **Dado** un estudiante no matriculado en la sección, **entonces** se rechaza. | pendiente |
| CP-RF20-07 | **Dado** cada rechazo, **entonces** se guarda el motivo exacto y el docente lo ve en la sesión de asistencia. | pendiente |
| CP-RF20-08 | **Dado** un estudiante sin teléfono, **entonces** el docente lo registra con código temporal ([[RF28]]) o de forma manual ([[RF19]]). | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF20-01 …')`.
