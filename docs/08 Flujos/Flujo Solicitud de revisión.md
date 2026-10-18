---
tipo: flujo
nombre: Solicitud de revisión
modulo: "[[Calificaciones y progreso]]"
rf: ["[[RF35]]"]
adr: ["[[ADR-040 Solicitud de revisión de calificaciones]]"]
estado: revisado
---

# Flujo · Solicitud de revisión

```mermaid
flowchart TD
  P[Nota publicada] --> S[Estudiante: «Solicitar revisión»]
  S --> V{¿En plazo, sin otra solicitud, acta sin publicar y período abierto?}
  V -- No --> X[Mensaje con el motivo]
  V -- Sí --> M[Marca preguntas, criterios o nota general y explica cada uno]
  M --> N[Solicitud pendiente + aviso al docente]
  N --> R[Docente: revisa ítem por ítem]
  R --> D{¿Ajusta algún ítem?}
  D -- Sí --> C[Puntos nuevos → se recalcula el intento o la rúbrica → nota]
  D -- No --> K[La nota se mantiene]
  C & K --> F[Respuesta por ítem + aviso al estudiante]
  N -.-> W[El estudiante puede retirarla mientras está pendiente]
```

## Reglas
- Una solicitud por actividad; el Coordinador solo consulta.
- Si el acta ya se publicó, la nota solo la corrige el Coordinador ([[RF17]]).
