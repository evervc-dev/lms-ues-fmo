---
tipo: layout
nombre: Layout Soporte Técnico
rol: "[[Soporte Técnico]]"
manual: "[[Manual Soporte Técnico]]"
estado: borrador
adr: ["[[ADR-034 Navegación y layouts]]"]
---

# Layout · Soporte Técnico

Usa el [[Layout base#Layout Aplicación|Layout Aplicación]]. Permisos con alcance **G**, pero **sin privilegios académicos**: no matricula ni cambia asistencia ([[ADR-032 Ajustes por el documento de roles]], [[Matriz RBAC]]).

## Menú
```
Inicio
── Soporte ──
Solicitudes de dispositivo (2)
Diagnóstico de asistencia
Usuarios (consulta)
── Cuenta ──
Mi perfil
Ayuda
Cerrar sesión
```

## Árbol de vistas
```
Layout Aplicación · Soporte Técnico
├── Inicio ................................ /inicio ............................ RF24
│   ├── Solicitudes de cambio de teléfono pendientes, la más antigua primero
│   ├── Rechazos de asistencia de hoy por motivo
│   └── Estudiantes sin teléfono registrado
├── Solicitudes de dispositivo ............ /dispositivos ..................... RF27
│   ├── Pendientes · Resueltas (filtros: estado, fecha)
│   ├── Solicitud ........................ /dispositivos/solicitudes/{solicitud}
│   │   ├── Estudiante, motivo, justificación si cambió hace < 30 días
│   │   ├── Historial de teléfonos del estudiante
│   │   └── Aprobar (revoca el anterior) · Rechazar con motivo
│   └── Dispositivos de un estudiante → Revocar con motivo
├── Diagnóstico de asistencia ............. /asistencia/diagnostico .......... RF20
│   ├── Buscar por estudiante o por sesión
│   └── Intentos: fecha, resultado, motivo exacto y distancia al área
│       └── Solo lectura: sin coordenadas y sin editar asistencia
├── Usuarios (consulta) ................... /usuarios ......................... RF04
│   └── Buscar usuario → datos, roles y estado (solo lectura)
├── Notificaciones ........................ /notificaciones
└── Mi perfil ............................. /perfil
    ├── Datos personales · Notificaciones · Sesiones
```

## Flujos de navegación
**Atender un cambio de teléfono** ([[Flujo Registro y cambio de dispositivo]])
```mermaid
flowchart LR
  A["Aviso o contador del menú"] --> B["Solicitudes de dispositivo"] --> C["Solicitud"]
  C --> D{"¿Cambió hace menos de 30 días?"}
  D -->|Sí| E["Revisar justificación"] --> F{"Decisión"}
  D -->|No| F
  F -->|Aprobar| G["Teléfono anterior revocado · aviso al estudiante"]
  F -->|Rechazar| H["Motivo · aviso al estudiante"]
```

**Explicar por qué no marcó un estudiante** ([[Flujo Asistencia con QR]])
```mermaid
flowchart LR
  A["Diagnóstico de asistencia"] --> B["Buscar estudiante"] --> C["Intentos de la sesión"]
  C --> D{"Motivo"}
  D -->|Código vencido| E["Explicar: escanear el QR proyectado, no una foto"]
  D -->|Fuera del área| F["Revisar la distancia; avisar al docente"]
  D -->|Dispositivo inválido| G["Revisar su teléfono registrado"] --> B2["Solicitudes de dispositivo"]
  D -->|Sin intentos| H["El docente puede dar un código temporal"]
```
