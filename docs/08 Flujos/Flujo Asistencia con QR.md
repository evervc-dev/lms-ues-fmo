---
tipo: flujo
nombre: Asistencia con QR
modulo: "[[Asistencia]]"
rf: ["[[RF20]]", "[[RF26]]", "[[RF27]]", "[[RF19]]"]
adr: ["[[ADR-002 Vigencia del QR]]"]
estado: revisado
---

# Flujo · Asistencia presencial con QR

**Actores:** [[Docente]], [[Estudiante]]. **Precondición:** el estudiante está matriculado y tiene un dispositivo registrado ([[Flujo Registro y cambio de dispositivo]]).

## Apertura
```mermaid
sequenceDiagram
  actor D as Docente
  participant L as LMS
  D->>L: Abrir asistencia (sección, clase de hoy)
  L->>L: Crea SesionAsistencia con token aleatorio, abierta_en=ahora, vence_en=ahora+15 min
  L-->>D: Proyecta el QR (URL firmada con el token)
  Note over D,L: El docente puede cerrar antes de los 15 min
```

## Escaneo y validaciones
```mermaid
flowchart TD
  S[Estudiante escanea el QR con su teléfono] --> G{¿El navegador entrega la ubicación?}
  G -- No --> X0[Rechazo: SIN_UBICACION<br/>«Active el GPS o pida un código temporal al docente»]
  G -- Sí --> V{¿Sesión abierta y menos de 15 min?}
  V -- No --> X1[Rechazo: QR_VENCIDO]
  V -- Sí --> M{¿Matriculado en la sección?}
  M -- No --> X2[Rechazo: NO_MATRICULADO]
  M -- Sí --> R{¿Ya tiene registro en esta sesión?}
  R -- Sí --> X3[Rechazo: YA_REGISTRADO]
  R -- No --> A{¿Ubicación dentro del área autorizada?}
  A -- No --> X4[Rechazo: FUERA_DE_AREA]
  A -- Sí --> W{¿Firma WebAuthn válida del dispositivo activo?}
  W -- No --> X5[Rechazo: DISPOSITIVO_INVALIDO]
  W -- Sí --> OK[RegistroAsistencia: PRESENTE, método=QR, hora exacta, coordenadas]
  X0 & X1 & X2 & X3 & X4 & X5 --> LOG[Intento rechazado guardado con su motivo, visible al docente en la sesión]
```

## Reglas
- Una restricción única (`sesion_id`, `estudiante_id`) impide duplicados, incluso con doble clic o reintentos.
- La hora que vale es la del **servidor**, no la del teléfono.
- Tardanza: si el docente la configura, un registro después de X minutos queda como **tardanza** ([[RF19]]).
- Quien no puede escanear: [[Flujo Código temporal]] o marcado manual (auditado).
- Al cerrar la sesión, los matriculados sin registro quedan **Ausentes**.
