---
tipo: flujo
nombre: Carga masiva de usuarios
modulo: "[[Identidad y acceso]]"
rf: ["[[RF04]]"]
estado: revisado
---

# Flujo · Carga masiva de usuarios

**Actor:** [[Administrador]]. **Cuándo:** al iniciar cada período, con los estudiantes de nuevo ingreso.

## Formato (CSV o Excel)
| Columna | Obligatoria | Validación |
|---|---|---|
| `carnet` | Sí | Único, p. ej. `RR19118` |
| `nombres` | Sí | |
| `apellidos` | Sí | |
| `correo` | Sí | Único; termina en `@ues.edu.sv` |
| `rol` | Sí | Uno de los 6 roles |
| `carrera` | Para estudiantes | Debe existir en el catálogo |
| `plan` | Para estudiantes | `98` o `25` |
| `ciclo` | Para estudiantes | Número de ciclo actual |

```mermaid
flowchart TD
  A[Admin sube el archivo] --> B{¿Formato y encabezados válidos?}
  B -- No --> X[Rechazo total con la lista de columnas faltantes]
  B -- Sí --> C[Job en cola procesa fila por fila]
  C --> D{¿Fila válida?}
  D -- Correo fuera de dominio / carrera inexistente / dato vacío --> R[Fila rechazada con motivo]
  D -- Correo o carnet ya existe --> O[Fila omitida: duplicado]
  D -- Sí --> N[Crea usuario activo, asigna rol y carrera]
  N --> Au[Auditoría: alta masiva]
  R & O & Au --> I[Informe: creados / omitidos / rechazados]
  I --> M[Notificación al Admin con el informe descargable]
```

## Reglas
- Cada fila se procesa en su propia transacción: una fila mala no detiene las demás.
- No se envían contraseñas: el usuario entra con Google ([[Flujo Inicio de sesión con Google]]).
- Volver a subir el mismo archivo es seguro: los duplicados se omiten.
