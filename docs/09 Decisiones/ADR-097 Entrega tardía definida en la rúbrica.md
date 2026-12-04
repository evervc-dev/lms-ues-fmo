---
tipo: adr
id: ADR-097
estado: aceptada
fecha: 2026-12-01
aceptada: 2026-12-02
afecta: ["[[RF15]]", "[[ADR-008 Entregas tardías]]", "[[ADR-065 La rúbrica es parte de la tarea]]", "[[Modelo entidad-relación]]"]
fuentes: ["Observaciones de QA del 01/12/2026"]
---

# ADR-097 · Entrega tardía definida en la rúbrica

> [!success] Aceptada el 02/12/2026
> Modifica [[ADR-008 Entregas tardías]].

## Contexto
- Según [[ADR-008 Entregas tardías]], la tarea elige entre cierre estricto, gracia sin penalización y gracia con un descuento de X % en la nota.
- En QA (01/12/2026) se pidió que la tardanza no fuera una opción con un porcentaje, sino algo que se define **en la rúbrica**.

## Opciones
- **A. Criterio de entrega a tiempo en la rúbrica:** un criterio que se asigna solo al calificar, con todos sus puntos si la entrega fue puntual y los «puntos por entrega tardía» si no.
- **B. Porcentaje de descuento guardado en la rúbrica** en lugar de en la tarea.
- **C. Escalones por días de atraso** dentro de la rúbrica.

## Decisión
**A.** *Recomendada en el plan del 01/12/2026; el usuario pidió implementar con las opciones recomendadas.*

- `rubric_criteria.late_points` (NULL = criterio normal). A lo sumo un criterio por rúbrica es de entrega a tiempo, y sus puntos por tardía van de 0 a su máximo.
- Al calificar, el servidor fija ese criterio según `submissions.is_late`: el docente lo ve puesto y no lo puede cambiar.
- La tarea ofrece «Cierre estricto» y «Acepta entregas tardías» (hasta la fecha de gracia). «Gracia con penalización» solo aparece en las tareas que ya la tenían, para no cambiar notas existentes.

## Consecuencias
- Una columna nueva en `rubric_criteria` ([[Modelo entidad-relación]]). Copiar una tarea (RF14) copia también el criterio.
- Una tarea sin rúbrica que acepta tardías ya no descuenta sola: el docente ve la marca «tarde» y califica.
- Caso nuevo: CP-RF15-11.
