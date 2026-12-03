---
tipo: prueba
rf: "[[RF16]]"
nombre: Evaluaciones y cuestionarios en línea
prioridad: Media
nivel: browser + feature
casos: 13
estado: automatizado
---

# CP-RF16 · Evaluaciones y cuestionarios en línea

Casos derivados de los criterios de aceptación de [[RF16]]. Nivel: **browser + feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF16-01 | **Dado** un banco de 50 preguntas y un cuestionario de 10, **cuando** cada estudiante lo inicia, **entonces** recibe 10 preguntas al azar. | automatizado |
| CP-RF16-02 | **Dado** el tiempo límite, **cuando** se agota, **entonces** el intento se envía automáticamente con lo guardado y se rechazan respuestas posteriores. | pasa |
| CP-RF16-03 | **Dado** una pérdida de conexión, **cuando** el estudiante vuelve, **entonces** recupera sus respuestas, que se guardan al cambiarlas y cada 30 s ([[RNF10]]). | pasa |
| CP-RF16-04 | **Dado** una pregunta de opción múltiple incorrecta, **cuando** se publica la revisión, **entonces** se muestra la justificación de la respuesta correcta. La revisión se publica sola 10 minutos después del cierre ([[ADR-040 Solicitud de revisión de calificaciones]]). | pasa |
| CP-RF16-05 | **Dado** un cuestionario cerrado, **entonces** el docente ve el porcentaje de aciertos por pregunta. | pasa |
| CP-RF16-06 | **Dado** un intento cuyo tiempo venció sin envío, **entonces** se cierra y se corrige solo una vez ([[ADR-042 Flujo del examen sin depender de Reverb]]). | pasa |
| CP-RF16-07 | **Dado** un cuestionario en curso, **entonces** el docente ve el estado de cada estudiante, cierra intentos y da minutos extra a uno, varios o todos, hasta 30 min después del cierre; la corrección espera al último intento; otro docente, el estudiante o el coordinador reciben 403. | pasa |
| CP-RF16-06 | **Dado** un banco de 4 preguntas, **cuando** el cuestionario pide 0, **entonces** el intento recibe las 4; si pide 5, se rechaza. El tema se elige de los del banco. | automatizado |
| CP-RF16-08 | **Dado** un cuestionario una a una, **cuando** se intenta cambiar una pregunta anterior a la última guardada (también manipulando la petición), **entonces** el servidor lo rechaza. | automatizado |
| CP-RF16-09 | **Dado** una respuesta que no es ensayo o un intento en curso, **cuando** el docente intenta calificarla a mano, **entonces** se rechaza. | automatizado |
| CP-RF16-10 | **Dado** un docente con un banco, **cuando** descarga el formato, **entonces** recibe un .xlsx con la hoja «Preguntas» (encabezados) y la hoja «Instrucciones» con un ejemplo de cada tipo. | automatizado |
| CP-RF16-11 | **Dado** un archivo con preguntas de los 4 tipos, **cuando** lo sube, **entonces** ve cuántas se importarán y por tipo; al confirmar se crean todas con sus opciones, la correcta y las respuestas aceptadas. | automatizado |
| CP-RF16-12 | **Dado** un archivo con alguna fila inválida (sin tipo, sin opción correcta, sin respuestas aceptadas…), **cuando** lo sube, **entonces** ve cada error con su número de fila y no se importa ninguna pregunta. Otro docente sin acceso al banco no puede importar a él. | automatizado |
| CP-RF16-13 | **Dado** un intento terminado con la revisión visible, **cuando** el estudiante lo abre, **entonces** ve cuántas preguntas acertó, cuántas falló, cuántas fueron parciales y cuántas faltan por calificar; antes de que la revisión sea visible no ve el resumen. | automatizado |
| CP-RF16-14 | **Dado** un examen con espera 0, **entonces** la nota y la solicitud de revisión están disponibles en cuanto cierra; con espera N, N minutos después; sin espera propia, la global de 10 min ([[ADR-096 Espera de revisión y clave por examen]]). | automatizado |
| CP-RF16-15 | **Dado** un examen con clave, **entonces** solo empieza con la clave correcta, el docente la ve para dictarla, el estudiante no la ve, retomar el intento no la pide y cinco claves erradas bloquean un minuto ([[ADR-096 Espera de revisión y clave por examen]]). | automatizado |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF16-01 …')`.
