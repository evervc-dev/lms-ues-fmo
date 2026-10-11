---
tipo: rol
nombre: Soporte Técnico
slug: soporte-tecnico
estado: borrador
fuente: Roles y permisos.pdf p.5–6
---

# Rol · Soporte Técnico

> **Enfoque:** Resolver incidencias de acceso, gestionar los dispositivos de asistencia y monitorear la operación.

**Alcance de datos:** Global, pero sin privilegios académicos: no ve notas ni contenidos.

## Funcionalidades
### Dispositivos
- Aprobar o rechazar las solicitudes de cambio de teléfono que los estudiantes hacen con su sesión de Google ([[RF27]], [[Flujo Registro y cambio de dispositivo]]).

## Permisos
Las celdas con su alcance están en [[Matriz RBAC]].
- `usuarios.ver`
- `dispositivos.gestionar`

## Notas
- Con el inicio de sesión de Google, los problemas de contraseña los resuelve TI de la UES, no este rol.
- No se aprobó una mesa de ayuda dentro del sistema (P08); las solicitudes llegan por los canales habituales.

## Requisitos donde participa
```base
filters:
  and:
    - tipo == "rf"
    - file.hasLink(this.file)
views:
  - type: table
    name: RF del rol
    order: [file.name, nombre, prioridad, modulo, estado]
```
