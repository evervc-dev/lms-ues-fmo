---
tipo: flujo
nombre: Matrícula y cambio de grupo
modulo: "[[Gestión académica]]"
rf: ["[[RF09]]", "[[RF29]]"]
estado: revisado
---

# Flujo · Matrícula y cambio de grupo

## Auto-matrícula con clave
```mermaid
flowchart TD
  A[Estudiante ingresa la clave] --> B{¿Período en curso y dentro del plazo?}
  B -- No --> X1[«La inscripción está cerrada»]
  B -- Sí --> C{¿Clave válida de una sección<br/>de su carrera y ciclo?}
  C -- No --> F[Intento fallido +1] --> L{¿5 fallos seguidos?}
  L -- Sí --> X2[Bloqueo de 15 min]
  L -- No --> X3[«Clave incorrecta»]
  C -- Sí --> D{¿Ya está matriculado en la asignatura?}
  D -- Sí --> X4[«Ya está inscrito en otra sección»]
  D -- No --> E{¿Hay cupo?}
  E -- No --> X5[«Sección llena»]
  E -- Sí --> M[Matrícula creada en una transacción con bloqueo de cupo]
  M --> N[Notificación + auditoría]
```

## Matrícula manual
El [[Coordinador]] inscribe o retira a un estudiante de su carrera en casos especiales, con motivo; queda en la auditoría.

## Cambio de grupo
```mermaid
sequenceDiagram
  actor E as Estudiante
  participant L as LMS
  actor C as Coordinador
  E->>L: Solicita el cambio a la sección B con justificación
  L->>L: ¿Dentro de las 3 primeras semanas? ¿B tiene cupo y no choca de horario?
  alt No cumple
    L-->>E: Rechazo con motivo
  else Cumple
    L->>C: Solicitud pendiente
    C->>L: Aprueba
    L->>L: Transacción: retira de A, inscribe en B, mueve las entregas
    L->>L: Historial de matrícula + auditoría
    L-->>E: Notificación
  end
```

## Reglas
- El cupo se descuenta con bloqueo de fila, para evitar sobrecupos cuando dos estudiantes se inscriben a la vez.
- El plazo de cambio (**3 semanas**) es configurable por período.
- Las entregas y notas del estudiante se conservan al cambiar de grupo.
