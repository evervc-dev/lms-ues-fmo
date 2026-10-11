---
tipo: modulo
nombre: Identidad y acceso
estado: borrador
---

# Módulo · Identidad y acceso

> Quién entra al sistema, con qué rol y desde qué dispositivo.

## Qué hace
- Inicio de sesión **solo con Google `@ues.edu.sv`**, para usuarios dados de alta; más una cuenta de emergencia con 2FA.
- Alta individual y **carga masiva CSV/Excel** al inicio de cada período; activar, desactivar y reactivar sin perder historial.
- **RBAC** con 6 roles; el alcance de datos lo aplican los Services ([[ADR-026 Autorización sin Policies]]).
- **Dispositivo único** del estudiante con Passkey/WebAuthn; Soporte autoriza los cambios.
- Historial de inicios de sesión; cierre remoto de sesiones; expiración a los 30 min.

## Requisitos
```base
filters:
  and:
    - tipo == "rf"
    - file.hasLink(this.file)
views:
  - type: table
    name: RF del módulo
    order: [file.name, nombre, prioridad, estado]
    sort:
      - property: file.name
        direction: ASC
```

## Roles
[[Administrador]] · [[Soporte Técnico]] · [[Estudiante]]

## Tablas
[[Modelo entidad-relación#Identidad y acceso|Diagrama ER]]: `users`, `historial_carreras`, `login_logs`, `dispositivos_estudiante`, `solicitudes_cambio_dispositivo`, `roles`

## Flujos
[[Flujo Inicio de sesión con Google]] · [[Flujo Carga masiva de usuarios]] · [[Flujo Registro y cambio de dispositivo]]

## Decisiones
[[ADR-007 Inicio de sesión con Google]] · [[ADR-005 Coordinador y Jefe como roles separados]]

## Notas técnicas
- Laravel Socialite (Google) con validación de `hd` en el servidor.
- spatie/laravel-permission + `App\Support\Alcance` en los Services (sin Policies).
- Paquete WebAuthn para Laravel (por elegir en la fase 7).
- Importación en cola con informe por fila.
