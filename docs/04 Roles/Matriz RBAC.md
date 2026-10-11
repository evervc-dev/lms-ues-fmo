---
tipo: matriz
estado: borrador
fuente: Roles y permisos.pdf
---

# Matriz RBAC

Permisos con nombres listos para `spatie/laravel-permission`. Cada celda indica el **alcance** de datos con que se concede el permiso. spatie dice si el usuario tiene el permiso; **el alcance lo aplica cada Service** con `App\Support\Alcance`. No se usan Policies ([[ADR-026 Autorización sin Policies]]).

**Alcances:** **G** = global · **D** = su departamento · **C** = su carrera · **S** = las secciones que imparte · **M** = las asignaturas donde está matriculado · **P** = solo lo propio · vacío = sin permiso.

Roles: [[Administrador]] (Adm) · [[Jefe de Departamento]] (Jefe) · [[Coordinador]] (Coord) · [[Docente]] (Doc) · [[Estudiante]] (Est) · [[Soporte Técnico]] (Sop)

## Identidad, seguridad y auditoría
| Permiso | Adm | Jefe | Coord | Doc | Est | Sop | RF |
|---|---|---|---|---|---|---|---|
| `usuarios.ver` | G | | | | | G | [[RF04]] |
| `usuarios.gestionar` | G | | | | | | [[RF04]] |
| `usuarios.importar` | G | | | | | | [[RF04]] |
| `roles.gestionar` | G | | | | | | [[RF03]] |
| `integraciones.gestionar` | G | | | | | | [[RNF09]] |
| `horizon.ver` | G | | | | | | Panel de colas `/horizon`, vía el Gate `viewHorizon`, la única excepción de [[ADR-026 Autorización sin Policies]] |
| `auditoria.ver` | G | **G** | | | | | [[RF05]], [[ADR-004 Acceso a la auditoría]] |
| `dispositivo.registrar` | | | | | P | | [[RF27]] |
| `dispositivo.solicitar-cambio` | | | | | P | | [[RF27]] |
| `dispositivos.gestionar` | | | | | | G | [[RF27]] |

## Gestión académica
| Permiso | Adm | Jefe | Coord | Doc | Est | Sop | RF |
|---|---|---|---|---|---|---|---|
| `periodos.gestionar` | G | | | | | | [[RF06]] |
| `asignaturas.gestionar` | G | | | | | | [[RF07]] |
| `secciones.gestionar` | G | | C | | | | [[RF08]] |
| `secciones.asignar-docente` | G | | C | | | | [[RF08]] |
| `matricula.gestionar` | G | | C | | | | [[RF09]] |
| `matricula.claves.gestionar` | | | C | | | | [[RF29]] |
| `matricula.automatricular` | | | | | P | | [[RF29]] |
| `matricula.solicitar-cambio` | | | | | P | | [[RF09]] |
| `oferta.estadisticas.ver` | G | D | C | | | | [[RF10]] |
| `areas-asistencia.gestionar` | G | | | | | | [[RF26]] |

## Contenidos y evaluaciones
| Permiso | Adm | Jefe | Coord | Doc | Est | Sop | RF |
|---|---|---|---|---|---|---|---|
| `contenidos.ver` | | | C (lectura) | S | M | | [[RF11]], [[RF03]] |
| `contenidos.gestionar` | | | | S | | | [[RF11]], [[RF12]] |
| `contenidos.reutilizar` | | | | S | | | [[RF14]] |
| `contenidos.analitica.ver` | | | C | S | | | [[RF13]] |
| `tareas.gestionar` | | | | S | | | [[RF15]] |
| `tareas.entregar` | | | | | M | | [[RF15]] |
| `banco-preguntas.gestionar` | | | | S | | | [[RF16]] |
| `cuestionarios.gestionar` | | | | S | | | [[RF16]] |
| `cuestionarios.resolver` | | | | | M | | [[RF16]] |
| `rubricas.gestionar` | | | | S | | | [[RF15]], [[RF17]] |
| `foros.participar` | | | | S | M | | [[RF30]] |
| `foros.moderar` | | | | S | | | [[RF30]] |

## Calificaciones y progreso
| Permiso | Adm | Jefe | Coord | Doc | Est | Sop | RF |
|---|---|---|---|---|---|---|---|
| `calificaciones.ver` | | | C | S | P | | [[RF17]] |
| `calificaciones.gestionar` | | | | S | | | [[RF17]] |
| `calificaciones.corregir` | | | C (período cerrado) | S (período abierto) | | | [[RF03]], [[RF17]] |
| `progreso.ver` | | | C | S | P | | [[RF18]] |

## Asistencia
| Permiso | Adm | Jefe | Coord | Doc | Est | Sop | RF |
|---|---|---|---|---|---|---|---|
| `asistencia.sesion.abrir` | | | | S | | | [[RF19]], [[RF20]] |
| `asistencia.marcar` | | | | | M | | [[RF20]] |
| `asistencia.codigo-temporal.generar` | | | | S | | | [[RF28]] |
| `asistencia.corregir` | | | | S | | | [[RF19]] |
| `asistencia.ver` | | | C | S | P | | [[RF19]], [[RF22]] |
| `videoconferencias.gestionar` | | | | S | | | [[RF21]] |
| `clases.solicitar-cancelacion` | | | | S | | | [[RF32]] |
| `clases.cancelar` | G | | C | | | | [[RF32]] |

## Comunicación, paneles y reportes
| Permiso | Adm | Jefe | Coord | Doc | Est | Sop | RF |
|---|---|---|---|---|---|---|---|
| `mensajes.condicionales.enviar` | | | | S | | | [[RF31]] |
| `reportes.ver` | G | D | C | S | | | [[RF25]] |
| `reportes.programar` | G | D | C | | | | [[RF25]] |
| `desempeno-docente.ver` | | D | | | | | [[RF33]] |

Todos los roles tienen además `notificaciones.preferencias` y `perfil.sesiones.cerrar` sobre lo propio ([[RF23]], [[RNF01]]).

## Decidido
- Notas de un período cerrado: solo las corrige el **Coordinador**, con motivo obligatorio (10/10/2026).

## Por confirmar
- ¿El Jefe necesita `secciones.asignar-docente` en su departamento? La jefatura dijo que «el jefe asigna las asignaturas según una tabla».
- El Administrador **no** tiene acceso a los contenidos ni a las notas. Hay que confirmar si se quiere así.
