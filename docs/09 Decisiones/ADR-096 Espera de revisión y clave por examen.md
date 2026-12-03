---
tipo: adr
id: ADR-096
estado: aceptada
fecha: 2026-12-01
aceptada: 2026-12-02
afecta: ["[[RF16]]", "[[RF35]]", "[[ADR-040 Solicitud de revisión de calificaciones]]", "[[ADR-042 Flujo del examen sin depender de Reverb]]", "[[Modelo entidad-relación]]"]
fuentes: ["Observaciones de QA del 01/12/2026"]
---

# ADR-096 · Espera de revisión y clave por examen

> [!success] Aceptada el 02/12/2026

## Contexto
- [[ADR-040 Solicitud de revisión de calificaciones]] muestra la corrección y abre la solicitud de revisión **10 minutos después** del fin efectivo de un cuestionario (`quiz_review_delay_minutes`, global).
- En QA (01/12/2026), un examen que cerraba a las 2:27 aparecía «terminando» a las 2:37. Eran esos 10 minutos: el monitor decía «La corrección se mostrará el … 14:37» y nada aclaraba que el examen sí había cerrado a las 2:27.
- QA también pidió que un examen pueda exigir una **clave para empezar**.

## Opciones
- **Espera:** A. que el docente la elija en cada examen (0 por defecto en el formulario); B. quitarla para todos; C. mantener los 10 min y solo aclarar el texto.
- **Clave:** A. guardarla cifrada (como la clave de matrícula, [[ADR-080 El grupo teórico es de la asignatura y lo comparten las carreras]]), para que el docente pueda volver a verla; B. guardar solo su hash.

## Decisión
**Espera A y clave A.** *Recomendadas en el plan del 01/12/2026; el usuario pidió implementar con las opciones recomendadas.*

- `quiz_settings.review_delay_minutes` (0 a 1440, NULL = la global de ADR-040). El formulario del cuestionario propone 0: la nota y la revisión están disponibles en cuanto cierra.
- La página del cuestionario dice por separado cuándo cierra y desde cuándo se ven la nota y la revisión.
- El job `AvisarRevisionesDisponibles` revisa todos los cuestionarios cerrados y usa la espera de cada uno.
- `quiz_settings.access_code_encrypted` (opcional, de 4 a 30 caracteres, cifrada con la APP_KEY):
  - el docente la ve en la página del cuestionario para dictarla;
  - el estudiante la escribe en el modal «Comenzar intento»; retomar un intento en curso no la pide;
  - cinco claves incorrectas seguidas bloquean un minuto.

## Consecuencias
- Dos columnas nuevas en `quiz_settings` ([[Modelo entidad-relación]]).
- Casos nuevos: CP-RF16-14 (espera) y CP-RF16-15 (clave).
