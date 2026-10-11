---
tipo: modulo
nombre: Asistencia
estado: borrador
---

# Módulo · Asistencia

> El problema número uno de la investigación: registrar la asistencia presencial y virtual de forma confiable y con poco trabajo para el docente.

## Qué hace
- **QR por sesión vigente 15 min**, validado con **GPS dentro del área** y **dispositivo registrado** (WebAuthn); un registro por estudiante.
- **Código temporal de 30 s** para un estudiante que no puede escanear.
- **Marcado manual** e **importación de Excel/CSV**, con correcciones auditadas.
- **Asistencia virtual con el reporte de Meet** que sube el docente: Presente si es al menos 70 % de la duración programada.
- **Justificaciones** de inasistencia con documentos; **clases canceladas** y cambios de modalidad.
- **Alertas** al acercarse al límite del 75 %.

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
[[Docente]] · [[Estudiante]] · [[Coordinador]] · [[Administrador]]

## Tablas
[[Modelo entidad-relación#Asistencia|Diagrama ER]]: `sesiones_asistencia`, `registros_asistencia`, `rechazos_qr`, `codigos_temporales`, `justificaciones`, `areas_autorizadas`, `videoconferencias`, `reportes_meet`, `alertas_inasistencia`

## Flujos
[[Flujo Asistencia con QR]] · [[Flujo Código temporal]] · [[Flujo Asistencia virtual con reporte de Meet]] · [[Flujo Alerta de inasistencias]]

## Decisiones
[[ADR-002 Vigencia del QR]] · [[ADR-003 Asistencia virtual por reporte de Meet]] · [[ADR-011 Prioridad de RF26 a RF28]] · [[ADR-012 Validación con cámara]]

## Notas técnicas
- Restricción única: un registro por estudiante y sesión.
- Cada rechazo de QR guarda su motivo exacto.
- La lectura del reporte de Meet tolera columnas en español e inglés.
- Confirmar con TI que la edición de Workspace de la UES genera el reporte de asistencia.
