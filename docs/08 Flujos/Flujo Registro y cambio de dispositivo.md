---
tipo: flujo
nombre: Registro y cambio de dispositivo
modulo: "[[Identidad y acceso]]"
rf: ["[[RF27]]"]
estado: revisado
---

# Flujo · Registro y cambio de dispositivo

**Actores:** [[Estudiante]], [[Soporte Técnico]].

## Primer registro
```mermaid
sequenceDiagram
  actor E as Estudiante (en su teléfono)
  participant L as LMS
  participant A as Autenticador del teléfono
  E->>L: Mi perfil → Registrar este teléfono
  L->>L: ¿Tiene dispositivo activo?
  alt Ya tiene uno
    L-->>E: «Ya tiene un teléfono registrado. Solicite el cambio.»
  else No tiene
    L->>A: Desafío WebAuthn (registro)
    A->>E: Huella / rostro / PIN
    A-->>L: Credencial pública
    L->>L: student_devices activo + device_events + auditoría
    L-->>E: Teléfono registrado
  end
```

## Cambio de teléfono
```mermaid
flowchart TD
  S[Estudiante, con su sesión de Google @ues.edu.sv,<br/>solicita el cambio con un motivo] --> C{¿Hubo un cambio<br/>en los últimos 30 días?}
  C -- Sí --> J[Debe adjuntar una justificación extra]
  C -- No --> P
  J --> P[Solicitud pendiente para Soporte]
  P --> V{Soporte revisa}
  V -- Aprueba --> R[Revoca el dispositivo anterior + device_events + auditoría]
  R --> N[Notifica al estudiante: puede registrar el nuevo]
  V -- Rechaza --> X[Notifica al estudiante con el motivo]
```

## Reglas
- La identidad del estudiante la garantiza su sesión de Google `@ues.edu.sv`; Soporte solo da el visto bueno.
- Máximo **un cambio cada 30 días** sin justificación extra.
- Es una solicitud puntual, no una mesa de ayuda general (P08 no se aprobó).
- Mientras no tenga dispositivo, el estudiante se registra con código temporal o de forma manual ([[RF28]], [[RF19]]).
