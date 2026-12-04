---
tipo: adr
id: ADR-095
estado: aceptada
fecha: 2026-12-01
aceptada: 2026-12-02
afecta: ["[[RF28]]", "[[ADR-079 Marca de entrada y salida en clase presencial]]", "[[Flujo Código temporal]]"]
fuentes: ["Observaciones de QA del 01/12/2026"]
---

# ADR-095 · Vigencia del código temporal de asistencia

> [!success] Aceptada el 02/12/2026

## Contexto
- [[RF28]] fija el código temporal en **30 segundos** y de un solo uso.
- En la prueba del 01/12/2026, el docente generó un código para la marca de salida ([[ADR-079 Marca de entrada y salida en clase presencial]]) y el sistema respondió «el código ya venció». Le pasó lo mismo con un segundo estudiante.
- Había dos causas:
  1. **Error de la pantalla:** el contador del modal empezaba en 30 una sola vez. Con el segundo código, Livewire conservaba el 0 del anterior y el modal mostraba «Vencido: genere otro» de inmediato.
  2. **Plazo corto:** 30 s no alcanzan para dictar 6 dígitos y que el estudiante los escriba en el teléfono. Además, el mismo mensaje («inválido o vencido») servía para un código mal escrito, uno vencido y uno de una sesión ya cerrada.

## Opciones
- **A. 2 minutos, configurable en `system_settings`** (`attendance_code_ttl_seconds`, de 30 a 600 s).
- **B. 5 minutos fijos.**
- **C. Que el docente elija la vigencia al generar cada código.**

## Decisión
**A.** *Recomendada en el plan del 01/12/2026; el usuario pidió implementar con las opciones recomendadas.*

- El código dura `attendance_code_ttl_seconds` (120 s por defecto). Sigue siendo de un solo uso y solo para ese estudiante.
- El contador del modal se reinicia con cada código nuevo y cuenta desde que llega, no con el reloj del equipo.
- Tres mensajes distintos: código incorrecto o ya usado; código vencido; sesión de asistencia ya cerrada.

## Consecuencias
- [[RF28]], el [[Flujo Código temporal]] y los manuales dicen «2 minutos» en lugar de «30 segundos».
- CP-RF28-01 comprueba el vencimiento con la nueva vigencia, y CP-RF20-20 el caso de QA: códigos de salida para dos estudiantes.
