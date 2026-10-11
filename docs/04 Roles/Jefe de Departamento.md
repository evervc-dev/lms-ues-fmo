---
tipo: rol
nombre: Jefe de Departamento
slug: jefe-departamento
estado: borrador
fuente: Roles y permisos.pdf p.5
---

# Rol · Jefe de Departamento

> **Enfoque:** Evaluar el desempeño docente, supervisar el departamento y autorizar los cierres.

**Alcance de datos:** Su departamento para la analítica y los reportes. **Global** para la auditoría, igual que el Administrador ([[ADR-004 Acceso a la auditoría]]).

## Funcionalidades
### Rendimiento docente
- Panel de KPIs: puntualidad al abrir la asistencia QR, frecuencia de subida de recursos y tiempo promedio de revisión ([[RF33]]).
### Supervisión y trazabilidad
- Consultar la auditoría completa con el mismo acceso que el Administrador ([[RF05]]).
- Estadísticas de oferta académica para proyectar grupos ([[RF10]]).

## Permisos
Las celdas con su alcance están en [[Matriz RBAC]].
- `auditoria.ver`
- `oferta.estadisticas.ver`
- `reportes.ver`
- `reportes.programar`
- `desempeno-docente.ver`

## Notas
- El enfoque menciona «autorizar cierres» departamentales, pero no hay un permiso ni un RF para eso. Hay que confirmarlo.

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
