---
tipo: modulo
nombre: Gestión académica
estado: borrador
---

# Módulo · Gestión académica

> La estructura que sostiene a los cursos: períodos, catálogo, secciones y matrícula.

## Qué hace
- **Períodos** con etapas (planificación, horarios, asignación); un solo período activo; cierre y reapertura auditados; histórico exportable.
- **Catálogo de asignaturas** con código único, créditos, departamento, prerrequisitos y plan de estudios.
- **Secciones** con horario, aula, cupos y uno o más docentes, **sin choques** de docente ni de aula.
- **Matrícula** manual por el Coordinador y **auto-matrícula con clave** limitada a la carrera y el ciclo.
- **Estadísticas de oferta** para proyectar el número de grupos.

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
[[Administrador]] · [[Coordinador]] · [[Jefe de Departamento]] · [[Estudiante]]

## Tablas
[[Modelo entidad-relación#Gestión académica|Diagrama ER]]: `periodos_academicos`, `departamentos`, `carreras`, `planes_estudio`, `asignaturas`, `secciones`, `horarios`, `aulas`, `computos`, `matriculas`, `solicitudes_cambio_grupo`, `clases_canceladas`

## Flujos
[[Ciclo de vida del período académico]] · [[Flujo Matrícula y cambio de grupo]]

## Decisiones
—

## Notas técnicas
- Restricción de solapamiento de horario validada en una transacción.
- El calendario de evaluaciones se sincroniza con Google Calendar en cola.
