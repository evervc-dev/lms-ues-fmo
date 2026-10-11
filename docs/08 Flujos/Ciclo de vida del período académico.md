---
tipo: flujo
nombre: Ciclo de vida del período académico
modulo: "[[Gestión académica]]"
rf: ["[[RF06]]", "[[RF08]]", "[[RF17]]"]
estado: revisado
---

# Ciclo de vida del período académico

```mermaid
stateDiagram-v2
  state "Planificación" as Planificacion
  state "Horarios" as Horarios
  state "Asignación docente" as Asignacion
  state "En curso" as EnCurso
  state "Cerrado" as Cerrado
  [*] --> Planificacion: Admin crea el período
  Planificacion --> Horarios: Oferta definida
  Horarios --> Asignacion: Secciones con horario y aula
  Asignacion --> EnCurso: Activar (si no hay otro activo)
  EnCurso --> Cerrado: Cerrar
  Cerrado --> EnCurso: Reabrir (solo Admin, con motivo)
  Cerrado --> [*]
```

| Estado | Qué se permite | Quién |
|---|---|---|
| **Planificación** | Elegir asignaturas que se ofrecen; ver la proyección de grupos ([[RF10]]) | Admin, Jefe, Coordinador |
| **Horarios** | Crear secciones con horario, aula y cupos, sin choques ([[RF08]]) | Admin, Coordinador |
| **Asignación docente** | Asignar docentes; configurar claves de matrícula | Coordinador |
| **En curso** | Matrícula, contenidos, evaluaciones y asistencia. Cambio de grupo hasta la **3.ª semana** ([[Flujo Matrícula y cambio de grupo]]) | Todos según su rol |
| **Cerrado** | Solo lectura, exportación e histórico. Las notas solo las corrige el **Coordinador**, con motivo | Coordinador, Admin |

## Reglas
- **Solo un período en curso** a la vez; activar otro se rechaza.
- **Reabrir:** solo el Administrador, con motivo obligatorio y auditoría; se notifica a los Coordinadores.
- Al **cerrar**: se calculan y congelan las notas finales ([[Flujo Cálculo de nota final]]), se bloquea la edición de contenidos y entregas, y se genera el histórico exportable.
- Todo cambio de estado queda en la auditoría ([[RF05]]).
